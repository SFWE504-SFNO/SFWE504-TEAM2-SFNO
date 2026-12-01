r"""Black-box UI tests for frontend/agtech-hmi.html (FR-01..FR-15) in headless Chrome.

Setup:  pip install playwright   then   python -m playwright install chromium
Run:    python tests/run_ui_tests.py
Results are written to tests/ui_results.json.
"""
import json, os, pathlib, re, sys, time
from playwright.sync_api import sync_playwright

HERE = pathlib.Path(__file__).resolve().parent
PAGE = (HERE.parent / "frontend" / "agtech-hmi.html").as_uri()
results, console_errors = [], []


def rec(tid, fr, title, expected, ok, actual):
    results.append(dict(id=tid, fr=fr, title=title, expected=expected, actual=str(actual)[:240],
                        result="PASS" if ok else "FAIL"))


def login(p, email, pw="demo"):
    p.goto(PAGE)
    p.fill("#lgEmail", email)
    p.fill("#lgPass", pw)
    p.click("button[type=submit]")
    p.wait_for_timeout(150)


def nav(p, label):
    p.click(f".nav button:has-text('{label}')")
    p.wait_for_timeout(200)


def nav_labels(p):
    return [t.strip() for t in p.locator(".nav button span:first-child").all_inner_texts()]


def toast(p):
    return p.locator("#toast").inner_text() if p.locator("#toast").is_visible() else ""


def canvas_painted(p, sel):
    return p.evaluate(f"""() => {{ const c=document.querySelector('{sel}'); if(!c) return 0;
        const d=c.getContext('2d').getImageData(0,0,c.width,c.height).data; const s=new Set();
        for(let i=0;i<d.length;i+=4*97) s.add(d[i]+','+d[i+1]+','+d[i+2]); return s.size; }}""")


with sync_playwright() as pw:
    b = pw.chromium.launch()
    p = b.new_page(viewport={"width": 1400, "height": 1000})
    failed = []
    p.on("requestfailed", lambda r: failed.append(r.url))
    p.on("console", lambda m: console_errors.append(m.text) if m.type == "error" and "Failed to load resource" not in m.text else None)
    p.on("pageerror", lambda e: console_errors.append(str(e)))
    p.route(re.compile(r"https://fonts\..*"), lambda r: r.abort())

    # ---------- FR-01 Login
    login(p, "dana.ortiz@agnet.edu", "wrong")
    err = p.locator(".error").inner_text()
    rec("FE-01", "FR-01", "Wrong password is rejected", "Error, stays on sign-in", "Incorrect password" in err, err)
    login(p, "nobody@agnet.edu")
    err = p.locator(".error").inner_text()
    rec("FE-02", "FR-01", "Unknown email is rejected", "Error message", "No account" in err, err)
    login(p, "", "")
    err = p.locator(".error").inner_text()
    rec("FE-03", "FR-01", "Empty fields are rejected", "Error message", "Enter your email" in err, err)
    login(p, "sam.reyes@agnet.edu")
    err = p.locator(".error").inner_text()
    rec("FE-04", "FR-01", "Deactivated account is blocked", "Error message", "deactivated" in err, err)
    login(p, "dana.ortiz@agnet.edu")
    ok = p.locator(".app").is_visible() and "Dana Ortiz" in p.locator(".top-meta").inner_text()
    rec("FE-05", "FR-01", "Valid demo login (admin)", "App shell with user name", ok, p.locator("h1").inner_text())
    p.click("[data-act=logout]"); p.wait_for_timeout(100)
    rec("FE-06", "FR-01", "Sign out returns to sign-in", "Login form shown", p.locator("#loginForm").is_visible(), "")

    # ---------- FR-02 Role-based views
    expect = {
        "dana.ortiz@agnet.edu": ["Live HMI", "Alerts", "Asset registry", "RF log import", "Coverage map", "Survey vs telemetry", "AP placement", "Reports & export", "Audit log", "Users & roles"],
        "luis.herrera@agnet.edu": ["Live HMI", "Alerts", "Asset registry", "Coverage map", "AP placement"],
        "priya.nair@agnet.edu": ["Asset registry", "RF log import", "Coverage map", "Survey vs telemetry"],
        "mei.chen@agnet.edu": ["RF log import", "Coverage map", "Survey vs telemetry", "Reports & export"],
        "tom.becker@agnet.edu": ["Reports & export"],
    }
    for i, (email, views) in enumerate(expect.items()):
        login(p, email)
        got = nav_labels(p)
        rec(f"FE-{7+i:02d}", "FR-02", f"Menu for {email.split('.')[0].title()} ({p.locator('.rail-foot span').nth(1).inner_text()})",
            ", ".join(views), got == views, ", ".join(got))

    # ---------- FR-03 / FR-04 / FR-06 Live HMI (operator)
    login(p, "luis.herrera@agnet.edu")
    rows = p.locator("#stream tbody tr").count()
    rec("FE-12", "FR-03", "Live telemetry stream shows readings", "Rows in stream table", rows > 0, f"{rows} rows")
    first = p.locator("#stream tbody tr").first.inner_text()
    p.wait_for_timeout(4500)
    rec("FE-13", "FR-03", "Stream updates every 2 seconds", "Top row changes", p.locator("#stream tbody tr").first.inner_text() != first, "")
    p.click("[data-act=src][data-src=peplink]"); p.wait_for_timeout(200)
    srcs = set(p.locator("#stream tbody tr td:nth-child(3)").all_inner_texts())
    rec("FE-14", "FR-03", "Source filter (Peplink)", "Only Peplink rows", srcs <= {"Peplink"} and srcs, srcs)
    p.click("[data-act=src][data-src=all]"); p.wait_for_timeout(100)
    p.click("[data-act=pause]"); top = p.locator("#stream tbody tr").first.inner_text(); p.wait_for_timeout(4500)
    rec("FE-15", "FR-03", "Pause stream freezes the table", "Top row unchanged", p.locator("#stream tbody tr").first.inner_text() == top, "")
    p.click("[data-act=pause]")
    p.select_option("#selDev", "G1"); p.wait_for_timeout(200)
    trend = p.locator("#devTrend").inner_text()
    rec("FE-16", "FR-03", "Device trend for selected device", "Shows RSRP + throughput sparklines", p.locator("#devTrend svg").count() == 2, trend[:80])
    tiles = p.locator("#tiles .tile .lbl").all_inner_texts()
    rec("FE-17", "FR-04", "Network health panel tiles", "6 tiles: online, RSRP, SINR, battery, critical, uptime",
        len(tiles) == 6, ", ".join(tiles))
    util_rows = p.locator("#util tbody tr").count()
    classes = set(p.locator("#util tbody tr td:nth-child(3)").all_inner_texts())
    rec("FE-18", "FR-06", "Device utilization table", "14 devices with class", util_rows == 14 and classes <= {"Active", "Underused", "Idle", "Offline"}, f"{util_rows} rows, classes {classes}")

    # ---------- FR-05 Alerts
    nav(p, "Alerts")
    badge0 = int(p.locator("#navBadge").inner_text() or 0)
    open_rows = p.locator("#alertList tbody tr").count()
    rec("FE-19", "FR-05", "Open alerts listed", "At least the 2 seeded open alerts", open_rows >= 2, f"{open_rows} open; badge {badge0}")
    p.click("[data-act=asev][data-v=warn]"); p.wait_for_timeout(100)
    sevs = set(p.locator("#alertList tbody tr td:nth-child(2)").all_inner_texts())
    rec("FE-20", "FR-05", "Severity filter (Warning)", "Only Warning", sevs <= {"Warning"} and sevs, sevs)
    p.click("[data-act=asev][data-v=all]"); p.wait_for_timeout(100)
    p.locator("[data-act=ack]").first.click(); p.wait_for_timeout(150)
    t = toast(p)
    rec("FE-21", "FR-05", "Acknowledge an alert", "Toast + removed from Open list", "acknowledged" in t, t)
    p.click("[data-act=astat][data-v=ack]"); p.wait_for_timeout(100)
    acked = p.locator("#alertList").inner_text()
    rec("FE-22", "FR-05", "Acknowledged filter shows who acknowledged", "'Acknowledged by Luis Herrera'", "Acknowledged by Luis Herrera" in acked, "")
    p.click("[data-act=astat][data-v=open]"); p.wait_for_timeout(100)
    p.click("[data-act=ackall]"); p.wait_for_timeout(150)
    rec("FE-23", "FR-05", "Acknowledge all shown", "Open list empty, badge hidden",
        p.locator("#alertList .empty").count() == 1 and p.locator("#navBadge").is_hidden(), toast(p))
    login(p, "priya.nair@agnet.edu")
    rec("FE-24", "FR-05", "Technician has no Alerts view", "No Alerts menu item", "Alerts" not in nav_labels(p), "")

    # ---------- FR-07 Asset registry
    login(p, "luis.herrera@agnet.edu"); nav(p, "Asset registry")
    p.fill("#assetQ", "Truck"); p.wait_for_timeout(100)
    cnt = p.locator("#assetCount").inner_text()
    rec("FE-25", "FR-07", "Search assets ('Truck')", "4 of 14 devices", cnt == "4 of 14 devices", cnt)
    p.fill("#assetQ", ""); p.select_option("#assetType", "lora"); p.wait_for_timeout(100)
    rec("FE-26", "FR-07", "Filter by type (LoRaWAN)", "4 of 14 devices", p.locator("#assetCount").inner_text() == "4 of 14 devices", p.locator("#assetCount").inner_text())
    p.select_option("#assetType", "all"); p.locator("tr[data-act=asset][data-id=M1]").click(); p.wait_for_timeout(150)
    dr = p.locator("#drawer").inner_text()
    rec("FE-27", "FR-07", "Device details drawer (M1)", "Hardware, firmware, location, trend", all(k in dr for k in ["Hardware", "Firmware", "Location", "° N"]), dr[:90])
    p.click("[data-act=drawer-close]"); p.wait_for_timeout(100)
    p.fill("#naName", "Soil probe A9"); p.fill("#naX", "45"); p.click("#assetForm button[type=submit]"); p.wait_for_timeout(100)
    rec("FE-28", "FR-07", "Register device with grid X out of range", "Validation error", "Grid X must be" in p.locator(".error").inner_text(), p.locator(".error").inner_text())
    p.fill("#naName", "Soil probe A9"); p.fill("#naX", "12"); p.fill("#naY", "10"); p.click("#assetForm button[type=submit]"); p.wait_for_timeout(100)
    rec("FE-29", "FR-07", "Register device inside an obstacle", "Validation error", "Packing shed" in p.locator(".error").inner_text(), p.locator(".error").inner_text())
    p.fill("#naName", "Soil probe A9"); p.select_option("#naType", "lora"); p.fill("#naX", "5"); p.fill("#naY", "5"); p.click("#assetForm button[type=submit]"); p.wait_for_timeout(150)
    rec("FE-30", "FR-07", "Register a valid device", "15 of 15 devices, new L5", p.locator("#assetCount").inner_text() == "15 of 15 devices" and "L5" in toast(p), toast(p))
    login(p, "priya.nair@agnet.edu"); nav(p, "Asset registry")
    rec("FE-31", "FR-07", "Technician sees registry but no Register form", "No form", p.locator("#assetForm").count() == 0, "")

    # ---------- FR-08 / FR-09 RF import (technician)
    nav(p, "RF log import")
    p.click("[data-act=sample]"); p.wait_for_timeout(1800)
    vals = p.locator(".tiles .tile .val").all_inner_texts()
    reasons = p.locator(".panel.span-7 tbody tr td:nth-child(2)").all_inner_texts()
    rec("FE-32", "FR-08", "Upload sample RF Surveyor log", "Import stored, appears in history", p.locator(".panel.span-12 tbody tr").count() == 2, f"history rows {p.locator('.panel.span-12 tbody tr').count()}")
    rec("FE-33", "FR-09", "Validation results with row-level reasons", "6 rejected rows with reasons",
        len(reasons) == 6 and vals[2] == "6", f"read/accepted/rejected = {vals}; reasons: {reasons}")
    p.set_input_files("#fileIn", files=[{"name": "log.pdf", "mimeType": "application/pdf", "buffer": b"x"}]); p.wait_for_timeout(200)
    rec("FE-34", "FR-08", "Reject a non-CSV file", "Error message", "not a CSV" in p.locator(".error").inner_text(), p.locator(".error").inner_text())
    p.set_input_files("#fileIn", files=[{"name": "bad.csv", "mimeType": "text/csv", "buffer": b"a,b,c\n1,2,3"}]); p.wait_for_timeout(1500)
    rec("FE-35", "FR-09", "Reject a CSV with the wrong header", "Header error", "header" in p.locator(".error").inner_text(), p.locator(".error").inner_text())
    good = b"timestamp,x,y,rsrp,sinr\n2026-10-06T09:00:00,2,3,-78.4,14.2\n2026-10-06T09:01:00,4,3,-80.1,12.0\n"
    p.set_input_files("#fileIn", files=[{"name": "clean.csv", "mimeType": "text/csv", "buffer": good}]); p.wait_for_timeout(1500)
    vals = p.locator(".tiles .tile .val").all_inner_texts()
    rec("FE-36", "FR-09", "Upload a clean CSV", "2 read, 2 accepted, 0 rejected", vals[:3] == ["2", "2", "0"], vals)

    # ---------- FR-10 Coverage map
    nav(p, "Coverage map")
    colours = canvas_painted(p, "#mapCv")
    rec("FE-37", "FR-10", "Coverage heatmap is drawn", "Canvas painted in many colours", colours > 20, f"{colours} distinct colours sampled")
    p.fill("#hour", "3"); p.dispatch_event("#hour", "input"); p.wait_for_timeout(150)
    rec("FE-38", "FR-10", "Hour slider changes the time shown", "Label 03:00", p.locator("#hourLbl").inner_text() == "03:00", p.locator("#hourLbl").inner_text())
    p.click("[data-act=play]"); p.wait_for_timeout(2000); p.click("[data-act=play]")
    rec("FE-39", "FR-10", "Play 24 h animates the hours", "Hour moved past 03:00", p.locator("#hourLbl").inner_text() != "03:00", p.locator("#hourLbl").inner_text())
    p.click("[data-act=layer][data-v=survey]"); p.wait_for_timeout(200)
    rec("FE-40", "FR-10", "Survey layer shows imported points", "Canvas painted", canvas_painted(p, "#mapCv") > 3, "")
    rec("FE-41", "FR-10", "Field summary table", "4 crop blocks", p.locator("#fieldStats tbody tr").count() == 4, "")
    box = p.locator("#mapCv").bounding_box(); p.mouse.move(box["x"] + 50, box["y"] + 50); p.wait_for_timeout(100)
    rec("FE-42", "FR-10", "Hover tooltip with latitude/longitude", "Tooltip shows ° N", "° N" in p.locator("#tip").inner_text(), p.locator("#tip").inner_text())

    # ---------- FR-11 Survey vs telemetry
    nav(p, "Survey vs telemetry")
    t = p.locator(".tiles").inner_text()
    n = int(p.locator(".tiles .tile .val").first.inner_text())
    rec("FE-43", "FR-11", "Comparison statistics", "Matched points, mean diff, RMSE, weaker count", n > 0 and "RMSE" in t, t.replace("\n", " ")[:120])
    rec("FE-44", "FR-11", "Side-by-side maps and largest gaps table", "2 canvases + 8 rows",
        canvas_painted(p, "#cvPas") > 3 and canvas_painted(p, "#cvSur") > 3 and 1 <= p.locator("tbody tr").count() <= 8, f"{p.locator('tbody tr').count()} gap rows (selected survey: {p.locator('#cmpSel option:checked').inner_text()})")
    opts = p.locator("#cmpSel option").count()
    rec("FE-45", "FR-11", "Choose which survey to compare", "One option per import (3)", opts == 3, f"{opts} options")

    # ---------- FR-12 AP placement (operator)
    login(p, "luis.herrera@agnet.edu"); nav(p, "AP placement")
    p.click("[data-act=ap-best]"); p.wait_for_timeout(4000)
    kv = p.locator(".panel.span-4").inner_text()
    rec("FE-46", "FR-12", "Suggest best spot", "Location, backhaul, line of sight, coverage gain", "Coverage after" in kv and "Clear" in kv, toast(p) + " | " + kv.replace("\n", " ")[:120])
    box = p.locator("#apCv").bounding_box(); c = box["width"] / 40
    p.mouse.click(box["x"] + 12.5 * c, box["y"] + 11 * c); p.wait_for_timeout(200)
    rec("FE-47", "FR-12", "Clicking inside an obstacle is refused", "Toast: pick open ground", "open ground" in toast(p), toast(p))
    p.mouse.click(box["x"] + 37.5 * c, box["y"] + 24.5 * c); p.wait_for_timeout(300)
    kv = p.locator(".panel.span-4").inner_text()
    rec("FE-48", "FR-12", "Manual placement shows line-of-sight check", "Placement check filled", "Line of sight" in kv, kv.replace("\n", " ")[:120])

    # ---------- FR-13 Reports (researcher)
    login(p, "mei.chen@agnet.edu"); nav(p, "Reports & export")
    t = p.locator(".tiles").first.inner_text()
    rec("FE-49", "FR-13", "Uptime report tiles and per-device table", "Network uptime + 14 device rows",
        "network uptime" in t.lower() and p.locator(".panel.span-7 tbody tr").count() == 14, t.replace("\n", " ")[:100])
    p.click("[data-act=range][data-v='7']"); p.wait_for_timeout(100)
    rec("FE-50", "FR-13", "Change report range to 7 days", "Range chip pressed", p.locator("[data-act=range][data-v='7']").get_attribute("aria-pressed") == "true", "")
    p.click("[data-act=export]"); p.wait_for_timeout(150)
    csv = p.locator("#expOut").input_value()
    rec("FE-51", "FR-13", "Export telemetry as CSV", "Header + 14 rows", csv.splitlines()[0].startswith("id,name,type") and len(csv.splitlines()) == 15, csv.splitlines()[0])
    for ds, n_min in [("alerts", 2), ("survey", 50), ("uptime", 14)]:
        p.select_option("#expSet", ds); p.select_option("#expFmt", "json"); p.click("[data-act=export]"); p.wait_for_timeout(150)
        try:
            rows = json.loads(p.locator("#expOut").input_value()); okj = len(rows) >= n_min
        except Exception as e:
            rows, okj = str(e), False
        rec(f"FE-{52 + ['alerts','survey','uptime'].index(ds)}", "FR-13", f"Export {ds} as JSON", f"Valid JSON, ≥ {n_min} rows", okj, f"{len(rows) if isinstance(rows, list) else rows} rows")

    # ---------- FR-14 Audit log (admin)
    login(p, "dana.ortiz@agnet.edu"); nav(p, "Audit log")
    entries = p.locator("#auditTable tbody tr").count()
    rec("FE-55", "FR-14", "Audit log lists actions", "Seeded entries + this session's sign-in", entries >= 5, f"{entries} entries")
    p.fill("#auditQ", "Mei"); p.wait_for_timeout(100)
    rec("FE-56", "FR-14", "Search audit log ('Mei')", "Only Mei Chen rows", set(p.locator("#auditTable tbody td:nth-child(2)").all_inner_texts()) == {"Mei Chen"}, "")
    rec("FE-57", "FR-14", "Audit log keeps entries across sign-ins", "Entries from earlier users in this page session",
        p.locator("#auditTable tbody tr").count() >= 1, "Note: the log is in-browser only and is lost on reload")

    # ---------- FR-15 Users & roles (admin)
    nav(p, "Users & roles")
    p.fill("#nuName", "Test User"); p.fill("#nuEmail", "not-an-email"); p.click("#userForm button[type=submit]"); p.wait_for_timeout(100)
    rec("FE-58", "FR-15", "Add user with invalid email", "Validation error", "valid email" in p.locator(".error").inner_text(), p.locator(".error").inner_text())
    p.fill("#nuName", "Test User"); p.fill("#nuEmail", "dana.ortiz@agnet.edu"); p.click("#userForm button[type=submit]"); p.wait_for_timeout(100)
    rec("FE-59", "FR-15", "Add user with duplicate email", "Validation error", "already exists" in p.locator(".error").inner_text(), p.locator(".error").inner_text())
    p.fill("#nuName", "Test User"); p.fill("#nuEmail", "test.user@agnet.edu"); p.select_option("#nuRole", "researcher"); p.click("#userForm button[type=submit]"); p.wait_for_timeout(150)
    rec("FE-60", "FR-15", "Add a valid user", "User row added", "test.user@agnet.edu" in p.locator("table").first.inner_text(), toast(p))
    p.select_option("select[data-role-user='4']", "manager"); p.wait_for_timeout(100)
    rec("FE-61", "FR-15", "Change a user's role (Mei → Program Manager)", "Toast confirms", "Program Manager" in toast(p), toast(p))
    rec("FE-62", "FR-15", "Admin can't change own role", "Own role select disabled", p.locator("select[data-role-user='1']").is_disabled(), "")
    p.click("[data-act=toggle-user][data-id='2']"); p.wait_for_timeout(100)
    rec("FE-63", "FR-15", "Deactivate a user (Luis)", "Toast + Deactivated pill", "deactivated" in toast(p), toast(p))
    p.click("[data-act=logout]"); p.wait_for_timeout(100)
    p.fill("#lgEmail", "luis.herrera@agnet.edu"); p.fill("#lgPass", "demo"); p.click("button[type=submit]"); p.wait_for_timeout(150)
    rec("FE-64", "FR-15", "Deactivated user can no longer sign in", "Error on sign-in", "deactivated" in (p.locator(".error").inner_text() if p.locator(".error").count() else ""), "")
    p.reload(); login(p, "test.user@agnet.edu")
    rec("FE-65", "FR-15", "Added user still exists after page reload", "User can sign in after reload",
        p.locator(".app").count() == 1, "In-browser data only: the new user is gone after reload" if p.locator(".app").count() == 0 else "")

    console_errors += [u for u in set(failed) if "fonts.googleapis" not in u]
    b.close()

rec("FE-66", "All", "No JavaScript errors during the run", "0 console/page errors (Google Fonts blocked on purpose: no internet in the test)", not console_errors, console_errors[:3] or "none")
json.dump(results, open(HERE / "ui_results.json", "w"), indent=1)
passed = sum(r["result"] == "PASS" for r in results)
print(f"{passed}/{len(results)} passed")
for r in results:
    if r["result"] != "PASS":
        print("FAIL", r["id"], r["fr"], r["title"], "::", r["actual"])
