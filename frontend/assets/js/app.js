/* =======================================
   Mobile Sidebar
======================================= */

function toggleSidebar() {

    const sidebar =
        document.getElementById(
            "sidebar"
        );

    if(sidebar){

        sidebar.classList.toggle(
            "active"
        );
    }
}

/* =======================================
   Dashboard Charts
======================================= */

function buildTelemetryChart(
    labels,
    values
){

    const canvas =
        document.getElementById(
            "telemetryChart"
        );

    if(!canvas){
        return;
    }

    new Chart(
        canvas,
        {
            type:"line",

            data:{
                labels:labels,

                datasets:[
                {
                    label:
                        "Telemetry",

                    data:
                        values,

                    borderColor:
                        "#2563eb",

                    backgroundColor:
                        "rgba(37,99,235,.2)",

                    fill:true,

                    tension:.4
                }]
            },

            options:{
                responsive:true,

                maintainAspectRatio:false
            }
        }
    );
}

/* =======================================
   Alert Chart
======================================= */

function buildAlertChart(
    openCount,
    ackCount,
    closedCount
){

    const canvas =
        document.getElementById(
            "alertChart"
        );

    if(!canvas){
        return;
    }

    new Chart(
        canvas,
        {
            type:"doughnut",

            data:{
                labels:[
                    "Open",
                    "Acknowledged",
                    "Closed"
                ],

                datasets:[
                {
                    data:[
                        openCount,
                        ackCount,
                        closedCount
                    ],

                    backgroundColor:[
                        "#dc2626",
                        "#2563eb",
                        "#16a34a"
                    ]
                }]
            },

            options:{
                responsive:true
            }
        }
    );
}

/* =======================================
   Confirm Delete
======================================= */

function confirmDelete(){

    return confirm(
        "Are you sure you want to delete this record?"
    );
}

/* =======================================
   Data Refresh
======================================= */

function autoRefresh(){

    setInterval(
        function(){

            if(
                window.location.href.includes(
                    "dashboard"
                )
            ){

                location.reload();
            }

        },
        60000
    );
}

autoRefresh();
