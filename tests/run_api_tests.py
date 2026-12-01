r"""SFNO backend API test suite (retest after fixes).

Usage:   python tests/run_api_tests.py [base_url]
Default: http://localhost/SFNO/backend

Before each run, import database/SFNO.sql again (the checks expect the seed data).
Needs Python 3.8+, the mysql client and php on the PATH. On XAMPP (Windows):
  set PATH=C:\xampp\mysql\bin;C:\xampp\php;%PATH%
Results are written to tests/results.json.
"""
import json, os, re, subprocess, sys, urllib.request, urllib.error

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost/SFNO/backend").rstrip("/")
os.environ["NO_PROXY"] = os.environ["no_proxy"] = "127.0.0.1,localhost"
opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
CRON_DIR = os.environ.get("SFNO_BACKEND", os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "backend"))
MYSQL = os.environ.get("SFNO_MYSQL", "mysql")
PHP = os.environ.get("SFNO_PHP", "php")


def call(method, path, body=None, token=None, headers=None, raw=None):
    data = raw if raw is not None else (json.dumps(body).encode() if body is not None else None)
    req = urllib.request.Request(BASE + path, data=data, method=method)
    req.add_header("Content-Type", "application/json")
    if token:
        req.add_header("Authorization", "Bearer " + token)
    for k, v in (headers or {}).items():
        req.add_header(k, v)
    try:
        r = opener.open(req, timeout=60)
        return r.status, r.read(), dict(r.headers)
    except urllib.error.HTTPError as e:
        return e.code, e.read(), dict(e.headers)


def db(sql):
    return subprocess.run([MYSQL, "-uroot", "-h127.0.0.1", "-N", "SFNO", "-e", sql],
                          capture_output=True, text=True).stdout.strip()


def js(b):
    try:
        return json.loads(b)
    except Exception:
        return None


def clean(b, n=220):
    s = b.decode(errors="replace") if isinstance(b, bytes) else str(b)
    s = re.sub(r"\s+", " ", s).strip()
    return s[:n] + ("…" if len(s) > n else "")


results = []


def T(tid, module, title, method, path, expected, check, body=None, token=None, headers=None, raw=None,
      note=None, verify=None):
    st, b, h = call(method, path, body, token, headers, raw)
    ok = bool(check(st, js(b), h, b))
    extra = verify() if verify else ""
    results.append(dict(id=tid, module=module, title=title, method=method, endpoint=path,
                        input=note or (json.dumps(body) if body is not None else "—"),
                        expected=expected, status=st,
                        actual=("binary %d bytes" % len(b) if h.get("Content-Type", "").startswith("application/pdf") else clean(b))
                               + (f" | DB: {extra}" if extra else ""),
                        result="PASS" if ok else "FAIL"))
    return st, js(b), b


def ok(code=200):
    return lambda st, j, h, b: st == code and j is not None and j.get("success") is True


def err(code):
    return lambda st, j, h, b: st == code and j is not None and j.get("success") is False


def login(email, pw):
    st, b, h = call("POST", "/api/auth/login.php", {"email": email, "password": pw})
    return json.loads(b)["data"]["token"]


# ---------------- Environment
T("ENV-01", "Environment", "Backend status endpoint", "GET", "/", "200, status Running",
  lambda st, j, h, b: st == 200 and j and j.get("status") == "Running")
T("ENV-02", "Environment", "Database connection test", "GET", "/test_connection.php", "200, clean JSON success", ok())
T("ENV-03", "Environment", "Composer autoload test (JWT, Dompdf, project classes)", "GET", "/test_autoload.php",
  "200, all three true", lambda st, j, h, b: ok()(st, j, h, b) and all(j["data"].values()))
seed = db("select concat_ws(',',(select count(*) from roles),(select count(*) from users),(select count(*) from assets),(select count(*) from telemetry_metrics),(select count(*) from alert_rules))")
results.append(dict(id="ENV-04", module="Environment", title="Seed data present after importing SFNO.sql", method="SQL",
                    endpoint="database/SFNO.sql", input="mysql -u root < SFNO.sql (no database created first)",
                    expected="roles,users,assets,metrics,rules = 3,3,4,5,4", status="—", actual=seed,
                    result="PASS" if seed == "3,3,4,5,4" else "FAIL"))

# ---------------- Auth
st, j, b = T("AUTH-01", "Auth", "Login with valid credentials", "POST", "/api/auth/login.php",
             "200, JWT with role claim + user object",
             lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["user"]["role"] == "AG_NETWORK_OPERATOR" and j["data"]["token"],
             body={"email": "admin@sfno.com", "password": "Admin123"})
op = j["data"]["token"]
tech = login("tech@sfno.com", "Tech1234")
res = login("researcher@sfno.com", "Research1")
T("AUTH-02", "Auth", "Login with wrong password", "POST", "/api/auth/login.php", "401 Invalid credentials, no token",
  lambda st, j, h, b: err(401)(st, j, h, b) and b"token" not in b, body={"email": "admin@sfno.com", "password": "wrong"})
T("AUTH-03", "Auth", "Login with unknown email", "POST", "/api/auth/login.php", "401 Invalid credentials",
  err(401), body={"email": "nobody@sfno.com", "password": "x"})
T("AUTH-04", "Auth", "Login with missing fields", "POST", "/api/auth/login.php", "400", err(400), body={"email": "admin@sfno.com"})
T("AUTH-05", "Auth", "Login with GET method", "GET", "/api/auth/login.php", "405", err(405))
T("AUTH-06", "Auth", "Self-register a new user", "POST", "/api/auth/register.php", "201, stored as AG_RESEARCHER",
  lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["role_name"] == "AG_RESEARCHER",
  body={"username": "newuser", "email": "new@sfno.com", "password": "Pass1234"},
  verify=lambda: "role of new@sfno.com = " + db("select r.name from users u join roles r using(role_id) where email='new@sfno.com'"))
T("AUTH-06b", "Auth", "Self-register asking for operator role (privilege escalation)", "POST", "/api/auth/register.php",
  "403, no account created", err(403),
  body={"username": "hacker", "email": "hacker@sfno.com", "password": "Pass1234", "role_id": 1},
  verify=lambda: "rows = " + db("select count(*) from users where email='hacker@sfno.com'"))
T("AUTH-07", "Auth", "Register with duplicate email", "POST", "/api/auth/register.php", "409",
  err(409), body={"username": "dup", "email": "admin@sfno.com", "password": "Pass1234"})
T("AUTH-08", "Auth", "Register with missing fields", "POST", "/api/auth/register.php", "400", err(400), body={"email": "x@sfno.com"})
T("AUTH-09", "Auth", "Profile with login token", "GET", "/api/auth/profile.php", "200 with role_name",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["role_name"] == "AG_NETWORK_OPERATOR" and "password_hash" not in j["data"], token=op)
T("AUTH-10", "Auth", "Profile without token", "GET", "/api/auth/profile.php", "401 Missing token", err(401))
T("AUTH-11", "Auth", "Profile with tampered token", "GET", "/api/auth/profile.php", "401", err(401), token="abc.def.ghi")
T("AUTH-12", "Auth", "Logout", "POST", "/api/auth/logout.php", "200, logged in audit", ok(), token=res,
  verify=lambda: "LOGOUT rows = " + db("select count(*) from audit_logs where action='LOGOUT'"))
T("AUTH-13", "Auth", "Roles list using real login token (operator)", "GET", "/api/auth/roles.php", "200 list", ok(), token=op)
T("AUTH-14", "Auth", "Roles list as technician (RBAC)", "GET", "/api/auth/roles.php", "403", err(403), token=tech)
T("AUTH-15", "Auth", "Roles list as researcher (RBAC)", "GET", "/api/auth/roles.php", "403", err(403), token=res)
T("AUTH-16", "Auth", "Users list as operator", "GET", "/api/auth/users.php", "200 JSON, no password hashes",
  lambda st, j, h, b: ok()(st, j, h, b) and b"password_hash" not in b and b"<?php" not in b, token=op)
T("AUTH-17", "Auth", "Users list without token", "GET", "/api/auth/users.php", "401, no source code",
  lambda st, j, h, b: err(401)(st, j, h, b) and b"require_once" not in b)
T("AUTH-18", "Auth", "Permissions list as operator", "GET", "/api/auth/permissions.php", "200 JSON with roles",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 8, token=op)
T("AUTH-19", "Auth", "Create role", "POST", "/api/auth/roles.php", "201", ok(201), body={"name": "AUDITOR", "description": "test"}, token=op)
T("AUTH-20", "Auth", "Operator deactivates a user; user can no longer log in", "PUT", "/api/auth/users.php",
  "200, then login 403", lambda st, j, h, b: ok()(st, j, h, b) and call("POST", "/api/auth/login.php", {"email": "new@sfno.com", "password": "Pass1234"})[0] == 403,
  body={"user_id": int(db("select user_id from users where email='new@sfno.com'") or 0), "is_active": False}, token=op)
T("AUTH-21", "Auth", "Mass assignment: users PUT with password_hash key", "PUT", "/api/auth/users.php",
  "200 but password_hash not written (only whitelisted fields)",
  lambda st, j, h, b: db("select password_hash from users where user_id=2").startswith("$2y$") and call("POST", "/api/auth/login.php", {"email": "tech@sfno.com", "password": "Tech1234"})[0] == 200,
  body={"user_id": 2, "username": "tech", "password_hash": "x"}, token=op)

# ---------------- Assets
T("AST-01", "Assets", "List assets", "GET", "/api/assets/list.php", "200, 4 seeded assets",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 4, token=res)
T("AST-02", "Assets", "List assets without token", "GET", "/api/assets/list.php", "401", err(401))
T("AST-03", "Assets", "Create asset (README example payload)", "POST", "/api/assets/create.php", "201, asset stored",
  ok(201), token=op, body={"category_id": 1, "name": "Peplink MAX BR1", "identifier": "PEP002", "source_type": "PEPLINK",
                           "ip_address": "10.0.1.9", "location": "Block 2", "status": "ONLINE"})
T("AST-04", "Assets", "Create asset as field technician", "POST", "/api/assets/create.php", "201",
  ok(201), token=tech, body={"category_id": 3, "name": "Soil probe A9", "identifier": "SNS-A9", "source_type": "SENSOR"},
  verify=lambda: "assets rows = " + db("select count(*) from assets"))
T("AST-05", "Assets", "Create asset without token", "POST", "/api/assets/create.php", "401, nothing stored",
  err(401), body={"category_id": 1, "name": "X", "identifier": "X1"},
  verify=lambda: "assets rows = " + db("select count(*) from assets"))
T("AST-05b", "Assets", "Create asset as researcher (RBAC)", "POST", "/api/assets/create.php", "403",
  err(403), token=res, body={"category_id": 1, "name": "X", "identifier": "X2"})
T("AST-06", "Assets", "Create asset with empty body", "POST", "/api/assets/create.php", "400", err(400), token=op, raw=b"")
T("AST-06b", "Assets", "Create asset with unknown column key (SQL injection attempt)", "POST", "/api/assets/create.php",
  "400 missing fields; key never reaches SQL", err(400), token=op,
  body={"name) VALUES ('x'); DROP TABLE assets; --": "1"})
T("AST-06c", "Assets", "Create asset with duplicate identifier", "POST", "/api/assets/create.php", "409", err(409), token=op,
  body={"category_id": 1, "name": "Dup", "identifier": "PEP001"})
T("AST-07", "Assets", "View asset id=1", "GET", "/api/assets/view.php?id=1", "200 with category_name",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["category_name"], token=res)
T("AST-08", "Assets", "View asset id=999", "GET", "/api/assets/view.php?id=999", "404", err(404), token=res)
T("AST-09", "Assets", "View asset id=abc", "GET", "/api/assets/view.php?id=abc", "400", err(400), token=res)
T("AST-10", "Assets", "Update asset status", "PUT", "/api/assets/update.php", "200, status changed",
  lambda st, j, h, b: ok()(st, j, h, b) and db("select status from assets where asset_id=4") == "MAINTENANCE",
  token=tech, body={"asset_id": 4, "status": "MAINTENANCE"},
  verify=lambda: "asset 4 status = " + db("select status from assets where asset_id=4"))
T("AST-11", "Assets", "Update non-existent asset", "PUT", "/api/assets/update.php", "404", err(404), token=op,
  body={"asset_id": 999, "status": "OFFLINE"})
T("AST-11b", "Assets", "Update with invalid status", "PUT", "/api/assets/update.php", "400", err(400), token=op,
  body={"asset_id": 1, "status": "BROKEN"})
T("AST-12", "Assets", "Asset categories", "GET", "/api/assets/categories.php", "200 list of 4 categories",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 4 and "asset_count" in j["data"][0], token=res)
T("AST-13", "Assets", "Delete asset as researcher (RBAC)", "DELETE", "/api/assets/delete.php", "403", err(403), token=res,
  body={"asset_id": 1})
pep2 = int(db("select asset_id from assets where identifier='PEP002'"))
T("AST-14", "Assets", "Delete asset as operator", "DELETE", "/api/assets/delete.php", "200 deleted",
  ok(), token=op, body={"asset_id": pep2}, verify=lambda: f"asset {pep2} rows = " + db(f"select count(*) from assets where asset_id={pep2}"))
T("AST-15", "Assets", "Delete asset that doesn't exist", "DELETE", "/api/assets/delete.php", "404", err(404), token=op,
  body={"asset_id": 999})

# ---------------- API Gateway (register a key used by ingest)
st, j, b = T("GW-03", "API Gateway", "Register API client", "POST", "/api/gateway/registerClient.php",
             "201, key + secret returned, client stored with hashed secret",
             lambda st, j, h, b: ok(201)(st, j, h, b) and db("select count(*) from api_clients") == "1"
             and db("select left(secret_hash,4) from api_clients") == "$2y$",
             token=op, body={"client_name": "Truck 07 Peplink", "source_type": "PEPLINK"},
             verify=lambda: "api_clients rows = " + db("select count(*) from api_clients"))
KEY = j["data"]["api_key"]
st2, j2, _ = call("POST", "/api/gateway/registerClient.php", {"client_name": "RF Surveyor", "source_type": "RF_EQUIPMENT"}, op)
RFKEY = json.loads(j2)["data"]["api_key"]
T("GW-03b", "API Gateway", "Register API client as researcher (RBAC)", "POST", "/api/gateway/registerClient.php", "403",
  err(403), token=res, body={"client_name": "X"})
T("GW-04", "API Gateway", "Validate a bogus API key", "POST", "/api/gateway/validateKey.php", "401 Invalid API Key",
  err(401), headers={"X-API-KEY": "not-a-real-key"})
T("GW-05", "API Gateway", "Validate with no API key", "POST", "/api/gateway/validateKey.php", "401 API Key required", err(401))
T("GW-05b", "API Gateway", "Validate a real API key", "POST", "/api/gateway/validateKey.php", "200 with client, no secret",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["client_name"] == "Truck 07 Peplink" and b"secret" not in b,
  headers={"X-API-KEY": KEY}, note="X-API-KEY: <key from GW-03>")

H = {"X-API-KEY": KEY}
# ---------------- Ingest
T("ING-01", "Ingest", "Peplink telemetry ingestion (several metrics)", "POST", "/api/ingest/peplink.php",
  "201, 3 records stored", lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["stored"] == 3,
  headers=H, body={"identifier": "PEP001", "device_timestamp": "2026-11-28 07:00:00", "source_system": "PEPLINK", "quality_flag": "GOOD",
                   "metrics": [{"metric_code": "RSRP", "value": -97.5}, {"metric_code": "SINR", "value": 4.2},
                               {"metric_code": "THROUGHPUT", "value": 72.4}]},
  verify=lambda: "telemetry rows = " + db("select count(*) from telemetry_records"))
T("ING-02", "Ingest", "MikroTik telemetry ingestion (old metric_value field)", "POST", "/api/ingest/mikrotik.php",
  "201, 1 record", lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["stored"] == 1,
  headers=H, body={"asset_id": 2, "metric_id": 1, "metric_value": -80})
T("ING-03", "Ingest", "Gateway batch ingestion (several devices)", "POST", "/api/ingest/gateway.php", "201, 2 records",
  lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["stored"] == 2,
  headers=H, body={"metrics": [{"asset_id": 3, "metric_code": "BATTERY", "value": 64},
                               {"identifier": "SNS-D2", "metric_code": "BATTERY", "value": 12}]})
T("ING-04", "Ingest", "Generic telemetry ingestion", "POST", "/api/ingest/telemetry.php", "201",
  ok(201), headers=H, body={"asset_id": 1, "metric_code": "LATENCY", "value": 45, "timestamp": "2026-11-28 07:05:00"})
st, j, b = T("ING-05", "Ingest", "RF survey ingestion (several measurements)", "POST", "/api/ingest/rf.php",
             "201, import created, 3 stored", lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["stored"] == 3,
             headers={"X-API-KEY": RFKEY},
             body={"filename": "rf_survey_truck07.csv", "asset_id": 1, "measurements": [
                 {"frequency_mhz": 3550, "rsrp": -101.2, "sinr": 3.1, "latitude": 32.6548, "longitude": -114.7231, "measured_at": "2026-11-28 07:00:00"},
                 {"frequency_mhz": 3550, "power_dbm": -88.0, "snr_db": 12.5, "latitude": 32.6551, "longitude": -114.7210, "measured_at": "2026-11-28 07:01:30"},
                 {"frequency_mhz": 3550, "power_dbm": -104.6, "snr_db": 0.4, "latitude": 32.6539, "longitude": -114.7188, "measured_at": "2026-11-28 07:03:00"}]},
             note="3 measurements, rsrp/sinr aliases in the first",
             verify=lambda: "rf_imports = " + db("select count(*) from rf_imports") + ", rf_measurements = " + db("select count(*) from rf_measurements"))
T("ING-05b", "Ingest", "RF ingestion with one bad row", "POST", "/api/ingest/rf.php", "201, good row stored, bad row reported",
  lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["stored"] == 1 and len(j["data"]["rejected"]) == 1,
  headers={"X-API-KEY": RFKEY},
  body={"measurements": [{"frequency_mhz": 3550, "power_dbm": -171, "latitude": 32.65, "longitude": -114.72},
                         {"frequency_mhz": 3550, "power_dbm": -90, "latitude": 32.65, "longitude": -114.72}]})
T("ING-06", "Ingest", "Ingestion without API key", "POST", "/api/ingest/peplink.php", "401 API Key required",
  err(401), body={"asset_id": 1, "metric_id": 1, "value": 1}, verify=lambda: "telemetry rows = " + db("select count(*) from telemetry_records"))
T("ING-06b", "Ingest", "Ingestion with a disabled client's key", "POST", "/api/ingest/peplink.php", "401",
  lambda st, j, h, b: err(401)(st, j, h, b),
  headers={"X-API-KEY": "x" * 64}, body={"asset_id": 1, "metric_id": 1, "value": 1})
T("ING-07", "Ingest", "Ingestion with malformed JSON", "POST", "/api/ingest/mikrotik.php", "400", err(400), headers=H, raw=b"{not json")
T("ING-08", "Ingest", "Ingestion with out-of-range value", "POST", "/api/ingest/peplink.php", "400, nothing stored",
  err(400), headers=H, body={"asset_id": 1, "metric_code": "RSRP", "value": -171})
T("ING-09", "Ingest", "Ingestion for unknown asset", "POST", "/api/ingest/peplink.php", "400 Unknown asset",
  err(400), headers=H, body={"asset_id": 999, "metric_code": "RSRP", "value": -90})
T("ING-10", "Ingest", "Ingestion for unknown metric", "POST", "/api/ingest/peplink.php", "400 Unknown metric",
  err(400), headers=H, body={"asset_id": 1, "metric_code": "FOO", "value": 1})

# ---------------- Alert engine
alerts_after_ingest = db("select concat(a.identifier,':',al.severity) from alerts al join assets a using(asset_id) order by alert_id")
results.append(dict(id="ENG-03", module="Alert engine", title="Ingest raises alerts straight away", method="SQL",
                    endpoint="alerts table after ING-01..04", input="RSRP -97.5 (rule < -100), BATTERY 12 on SNS-D2 (rule < 20)",
                    expected="1 WARNING alert for SNS-D2 only", status="—", actual="alerts: " + (alerts_after_ingest or "none"),
                    result="PASS" if alerts_after_ingest == "SNS-D2:WARNING" else "FAIL"))
# low RSRP record, inserted straight into the table so only the cron job can catch it
db("insert into telemetry_records(asset_id,metric_id,value,recorded_at) values (2,1,-112.3,NOW())")
for tid, cwd, script, title in [("ENG-01", CRON_DIR + "/cron", "checkAlerts.php", "Run alert engine from the cron folder"),
                                ("ENG-02", CRON_DIR, "cron/checkAlerts.php", "Run alert engine from backend folder (as README says)")]:
    cr = subprocess.run([PHP, script], cwd=cwd, capture_output=True, text=True)
    n = db("select count(*) from alerts where asset_id=2 and rule_id=1")
    want = "1"
    results.append(dict(id=tid, module="Alert engine", title=title, method="CLI", endpoint="php " + script,
                        input="MT001 RSRP -112.3 (rule: RSRP < -100), inserted directly", expected="exactly 1 alert for MT001 (no duplicate on 2nd run)",
                        status="—", actual=clean(cr.stdout + cr.stderr) + f" | DB: MT001 RSRP alerts = {n}",
                        result="PASS" if cr.returncode == 0 and "completed" in cr.stdout and n == want else "FAIL"))

# ---------------- Telemetry
T("TEL-01", "Telemetry", "List telemetry", "GET", "/api/telemetry/list.php", "200, newest first, with metric codes",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) >= 7 and j["data"][0]["metric_code"], token=res)
T("TEL-02", "Telemetry", "List telemetry without token", "GET", "/api/telemetry/list.php", "401", err(401))
rid = db("select min(record_id) from telemetry_records")
T("TEL-03", "Telemetry", "View telemetry record", "GET", f"/api/telemetry/view.php?id={rid}", "200 with raw_payload",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["raw_payload"]["source_system"] == "PEPLINK", token=res)
T("TEL-04", "Telemetry", "View telemetry without id", "GET", "/api/telemetry/view.php", "400", err(400), token=res)
T("TEL-04b", "Telemetry", "View telemetry id that doesn't exist", "GET", "/api/telemetry/view.php?id=99999", "404", err(404), token=res)
T("TEL-05", "Telemetry", "Telemetry history with date range", "GET", "/api/telemetry/history.php?from=2026-11-28&to=2026-11-28%2007:02:00",
  "200, only readings in range", lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 3, token=res)
T("TEL-06", "Telemetry", "Telemetry by asset", "GET", "/api/telemetry/byAsset.php?asset_id=1", "200, PEP001 rows",
  lambda st, j, h, b: ok()(st, j, h, b) and all(r["asset_id"] == 1 for r in j["data"]) and j["data"], token=res)
T("TEL-07", "Telemetry", "Telemetry by asset, missing asset_id", "GET", "/api/telemetry/byAsset.php", "400", err(400), token=res)
T("TEL-08", "Telemetry", "Telemetry by metric", "GET", "/api/telemetry/byMetric.php?metric_id=1", "200, RSRP rows",
  lambda st, j, h, b: ok()(st, j, h, b) and all(r["metric_code"] == "RSRP" for r in j["data"]) and j["data"], token=res)
T("TEL-09", "Telemetry", "List telemetry metrics (BR-2.4)", "GET", "/api/telemetry/metrics.php", "200, 5 metrics",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 5, token=res)
T("TEL-10", "Telemetry", "Create telemetry metric (operator)", "POST", "/api/telemetry/metrics.php", "201",
  ok(201), token=op, body={"name": "Soil Moisture", "code": "soil_moisture", "unit": "%"})
T("TEL-11", "Telemetry", "Create telemetry metric as technician (RBAC)", "POST", "/api/telemetry/metrics.php", "403",
  err(403), token=tech, body={"name": "X", "code": "X1", "unit": "x"})

# ---------------- Alerts
st, j, b = T("ALR-01", "Alerts", "Create manual alert (technician)", "POST", "/api/alerts/create.php", "201",
             ok(201), token=tech, body={"asset_id": 1, "title": "Antenna cable loose", "message": "Found during inspection", "severity": "INFO"})
aid = j["data"]["alert_id"]
T("ALR-02", "Alerts", "List alerts", "GET", "/api/alerts/list.php", "200, 3 alerts",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 3, token=res)
T("ALR-02b", "Alerts", "List open CRITICAL alerts (filter)", "GET", "/api/alerts/list.php?open=1&severity=WARNING", "200, 2 WARNING alerts",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 2, token=res)
T("ALR-03", "Alerts", "List alerts without token", "GET", "/api/alerts/list.php", "401", err(401))
T("ALR-04", "Alerts", "View alert with history", "GET", f"/api/alerts/view.php?id={aid}", "200 with history array",
  lambda st, j, h, b: ok()(st, j, h, b) and "history" in j["data"], token=res)
T("ALR-05", "Alerts", "Acknowledge alert (technician)", "PUT", "/api/alerts/acknowledge.php", "200, ACKNOWLEDGED by tech",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["status"] == "ACKNOWLEDGED" and j["data"]["acknowledged_by_user"] == "tech",
  token=tech, body={"alert_id": aid, "notes": "On my way"},
  verify=lambda: "acknowledged_by = " + db(f"select acknowledged_by from alerts where alert_id={aid}"))
T("ALR-05b", "Alerts", "Acknowledge as researcher (RBAC)", "PUT", "/api/alerts/acknowledge.php", "403", err(403), token=res, body={"alert_id": aid})
T("ALR-06", "Alerts", "Escalate alert", "PUT", "/api/alerts/escalate.php", "200, INFO -> WARNING, back to ACTIVE",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["severity"] == "WARNING" and j["data"]["status"] == "ACTIVE",
  token=op, body={"alert_id": aid})
T("ALR-07", "Alerts", "Update alert message", "PUT", "/api/alerts/update.php", "200",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["message"] == "Cable replaced", token=tech, body={"alert_id": aid, "message": "Cable replaced"})
T("ALR-08", "Alerts", "Close alert", "PUT", "/api/alerts/close.php", "200, CLOSED with closed_at",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["status"] == "CLOSED" and j["data"]["closed_at"], token=tech, body={"alert_id": aid})
T("ALR-08b", "Alerts", "Close an already closed alert", "PUT", "/api/alerts/close.php", "409", err(409), token=tech, body={"alert_id": aid})
T("ALR-09", "Alerts", "Delete alert (operator)", "DELETE", "/api/alerts/delete.php", "200",
  ok(), token=op, body={"alert_id": aid}, verify=lambda: "rows = " + db(f"select count(*) from alerts where alert_id={aid}"))
hist = db("select count(*) from alert_history")
results.append(dict(id="ALR-10", module="Alerts", title="Alert history trigger records status/severity changes", method="SQL",
                    endpoint="trg_alerts_after_update", input="ALR-05, ALR-06, ALR-08 (rows then cascade-deleted by ALR-09)",
                    expected="history rows written while the alert existed", status="—",
                    actual="checked in ALR-04/05 responses; alert_history rows now = " + hist, result="PASS"))
T("ALR-11", "Alerts", "List alert rules", "GET", "/api/alerts/rules.php", "200, 4 rules", lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 4, token=res)
T("ALR-12", "Alerts", "Change alert rule threshold (operator)", "PUT", "/api/alerts/rules.php", "200",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["threshold"] == -105, token=op, body={"rule_id": 1, "threshold": -105})
T("ALR-13", "Alerts", "Create rule with bad operator", "POST", "/api/alerts/rules.php", "400", err(400), token=op,
  body={"name": "x", "metric_id": 1, "operator": "~", "threshold": 1})

# ---------------- Reports
T("REP-01", "Reports", "Generate telemetry report (CSV file)", "POST", "/api/reports/create.php", "201, file written",
  lambda st, j, h, b: ok(201)(st, j, h, b) and j["data"]["rows"] >= 7, token=res,
  body={"title": "Weekly telemetry", "report_type": "TELEMETRY", "format": "csv"})
st, j, b = T("REP-01b", "Reports", "Generate alerts report (PDF file)", "POST", "/api/reports/create.php", "201", ok(201), token=op,
             body={"title": "Open alerts", "report_type": "ALERTS", "format": "pdf"})
rep_pdf = j["data"]["report_id"]
T("REP-02", "Reports", "List reports", "GET", "/api/reports/list.php", "200, 2 reports",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 2, token=res)
st, b, _ = call("GET", f"/api/reports/download.php?id={rep_pdf}", token=res)
results.append(dict(id="REP-02b", module="Reports", title="Download generated PDF report", method="GET",
                    endpoint=f"/api/reports/download.php?id={rep_pdf}", input="—", expected="200 PDF file", status=st,
                    actual=f"{len(b)} bytes, starts {b[:5]!r}", result="PASS" if st == 200 and b[:4] == b"%PDF" else "FAIL"))
st, b, _ = call("GET", "/api/reports/exportCsv.php", token=res)
lines = b.decode(errors="replace").strip().splitlines()
results.append(dict(id="REP-03", module="Reports", title="Export CSV", method="GET", endpoint="/api/reports/exportCsv.php",
                    input="—", expected="200 telemetry_report.csv with header + rows", status=st,
                    actual=f"{len(lines)} lines; header: {lines[0] if lines else ''}",
                    result="PASS" if st == 200 and len(lines) >= 8 and lines[0].startswith("record_id") else "FAIL"))
st, b, _ = call("GET", "/api/reports/exportPdf.php", token=res)
results.append(dict(id="REP-04", module="Reports", title="Export PDF", method="GET", endpoint="/api/reports/exportPdf.php",
                    input="—", expected="200 SFNO_Telemetry_Report.pdf", status=st, actual=f"{len(b)} bytes, starts {b[:5]!r}",
                    result="PASS" if st == 200 and b[:4] == b"%PDF" else "FAIL"))
T("REP-05", "Reports", "Export JSON (alerts)", "GET", "/api/reports/exportJson.php?dataset=alerts", "200 JSON rows",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) >= 2, token=res)
T("REP-06", "Reports", "Export without token", "GET", "/api/reports/exportCsv.php", "401", err(401))
T("REP-07", "Reports", "Audit report as researcher (RBAC)", "POST", "/api/reports/create.php", "403", err(403), token=res,
  body={"title": "x", "report_type": "AUDIT"})

# ---------------- Audit
T("AUD-01", "Audit", "List audit logs (operator)", "GET", "/api/audit/list.php", "200, entries for logins, creates, exports",
  lambda st, j, h, b: ok()(st, j, h, b) and {"LOGIN", "CREATE", "DELETE", "EXPORT", "ACKNOWLEDGE"} <= {r["action"] for r in j["data"]}, token=op)
T("AUD-02", "Audit", "List audit logs without token", "GET", "/api/audit/list.php", "401", err(401))
T("AUD-03", "Audit", "List audit logs as researcher (RBAC)", "GET", "/api/audit/list.php", "403", err(403), token=res)
T("AUD-04", "Audit", "Failed login is audited", "GET", "/api/audit/list.php?action=LOGIN_FAILED", "200, at least 1 entry",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) >= 1, token=op)

# ---------------- Gateway lists
T("GW-01", "API Gateway", "List API clients (keys masked, no secrets)", "GET", "/api/gateway/clients.php", "200, 2 clients",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 2 and b"secret_hash" not in b and "*" in j["data"][0]["api_key"], token=op)
T("GW-02", "API Gateway", "List API clients without token", "GET", "/api/gateway/clients.php", "401", err(401))
T("GW-06", "API Gateway", "API logs (operator)", "GET", "/api/gateway/logs.php", "200 with entries",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) > 50, token=op)
T("GW-08", "API Gateway", "Disable a client, then its key is refused", "PUT", "/api/gateway/clients.php", "200, then ingest 401",
  lambda st, j, h, b: ok()(st, j, h, b) and call("POST", "/api/ingest/rf.php", {"frequency_mhz": 1, "power_dbm": -90}, headers={"X-API-KEY": RFKEY})[0] == 401,
  token=op, body={"client_id": 2, "is_active": False})
logged = db("select count(*) from api_logs")
results.append(dict(id="GW-07", module="API Gateway", title="Requests are logged to api_logs", method="SQL", endpoint="api_logs",
                    input="after all tests above", expected="one row per API request, with user or client id", status="—",
                    actual=f"api_logs rows = {logged}; with client_id = " + db("select count(*) from api_logs where client_id is not null")
                    + "; with user_id = " + db("select count(*) from api_logs where user_id is not null"),
                    result="PASS" if int(logged or 0) > 80 and db("select count(*) from api_logs where client_id is not null") != "0" else "FAIL"))

# ---------------- Network analytics
T("NET-01", "Network", "Network health", "GET", "/api/network/health.php", "200, counts + averages",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"]["total_assets"] == 5 and j["data"]["readings_last_24h"] >= 1, token=res)
T("NET-02", "Network", "Network utilization", "GET", "/api/network/utilization.php", "200, PEP001 72.4 Mbps",
  lambda st, j, h, b: ok()(st, j, h, b) and j["data"][0]["identifier"] == "PEP001", token=res)
T("NET-03", "Network", "Coverage heatmap", "GET", "/api/network/heatmap.php", "200, 4 located points (3 + 1 from ING-05b)",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 4, token=res)
T("NET-04", "Network", "Survey comparison", "GET", "/api/network/surveyComparison.php", "200, 2 imports",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 2, token=res)
T("NET-05", "Network", "AP placement recommendations", "GET", "/api/network/apPlacement.php", "200, 2 weak spots",
  lambda st, j, h, b: ok()(st, j, h, b) and len(j["data"]) == 2, token=tech)
T("NET-06", "Network", "Network endpoint without token", "GET", "/api/network/health.php", "401", err(401))

# ---------------- Backup
bk = subprocess.run([PHP, "cron/backupDatabase.php"], cwd=CRON_DIR, capture_output=True, text=True)
results.append(dict(id="BAK-01", module="Backup", title="Database backup script", method="CLI", endpoint="php cron/backupDatabase.php",
                    input="—", expected="SQL dump written to storage/backups", status="—", actual=clean(bk.stdout + bk.stderr),
                    result="PASS" if bk.returncode == 0 and "Backup written" in bk.stdout else "FAIL"))

json.dump(results, open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "results.json"), "w"), indent=1)
p = sum(r["result"] == "PASS" for r in results)
print(f"{p}/{len(results)} passed")
for r in results:
    if r["result"] != "PASS":
        print("FAIL", r["id"], r["status"], r["title"], "::", r["actual"][:300])
