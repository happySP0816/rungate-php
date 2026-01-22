<?php
require_once("./config/config.php");
require_once("functions.php");

// Get Live graph date and shift
if($todayWeek == 5) {
    if ($current < $today . " " . $shift_settings['days']['start']) {
        $live_shift = "shift2";
        $live_date = $yesterday;
    } else if ($current >= $today . " " . $shift_settings['days']['start'] && $current < $today . " " . $shift_settings['fnight']['start']) {
        $live_shift = "shift1";
        $live_date = $today;
    } else {
        $live_shift = "shift2";
        $live_date = $today;
    }
} else {
    if ($current < $today . " " . $shift_settings['days']['start']) {
        $live_shift = "shift2";
        $live_date = $yesterday;
    } else if ($current >= $today . " " . $shift_settings['days']['start'] && $current < $today . " " . $shift_settings['night']['start']) {
        $live_shift = "shift1";
        $live_date = $today;
    } else {
        $live_shift = "shift2";
        $live_date = $today;
    }
}


$page_name = "OPR History";

$date_to = $live_date;
$date_from = date('Y-m-d', strtotime("-7 day", strtotime($live_date)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name; ?></title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-datepicker3.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet"/>
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js')}}"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js')}}"></script>
    <![endif]-->
    <script src="js/jquery-3.2.1.min.js"></script>
    <script src="js/moment.min.js"></script>
    <script src="js/amcharts/amcharts.js"></script>
    <script src="js/amcharts/serial.js"></script>
    <script src="js/amcharts/themes/light.js"></script>
    <script src="js/amcharts/plugins/export/export.min.js"></script>
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>

<body>
<div class="page-wrapper chiller-theme">
    <?php
    include ('menu.php');
    ?>
    <!-- sidebar-wrapper  -->
    <main class="page-content">
        <div class="container-fluid">
            <div class="row">
                <?php
                require_once ('header.php');
                ?>
            </div>
            <div class="row" style="min-height: 40px; background-color: #373950; color: #fff; padding: 10px; margin-top: 10px;">
                <form class="form-inline" id="graph_form">
                    <div class="form-group">
                        <label class="control-label">Date Range</label>
                    </div>
                    <div class="form-group" style="margin-left: 30px;">
                        <label class="control-label">From</label>
                        <input class="form-control datepicker" id="date_from" name="date_from" value="<?php echo convert_date_string($date_from); ?>">
                    </div>
                    <div class="form-group" style="margin-left: 30px;">
                        <label class="control-label">To</label>
                        <input class="form-control datepicker" id="date_to" name="date_to" value="<?php echo convert_date_string($date_to); ?>">
                    </div>
                    <div class="form-group" style="margin-left: 100px;">
                        <label class="control-label">Select Shift</label>
                        <select class="form-control" id="shift" name="shift">
                            <option value="shift1">SHIFT 1</option>
                            <option value="shift2">SHIFT 2</option>
                            <option value="both_shift">BOTH SHIFT</option>
                            <option value="blue">BLUE SHIFT</option>
                            <option value="red">RED SHIFT</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-left: 100px;">
                        <button type="button" class="btn btn-primary" id="load_data">Load Data</button>
                    </div>
                    <input type="hidden" id="action" name="action" value="get_opr_history_data">
                </form>
            </div>
            <div class="row" style="">
                <div class="col-md-12" style="padding-top:10px;">
                    <div id="chartdiv" style="height: 640px;"></div>
                </div>
            </div>
        </div>
    </main>
</div>

<!----------Loading------------>
<style>
    #loading {
        position: fixed;
        top: 0;
        z-index: 100;
        width: 100%;
        height: 100%;
        display: none;
        background: rgba(0, 0, 0, 0.6);
    }

    .cv-spinner {
        height: 100%;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .spinner {
        width: 40px;
        height: 40px;
        border: 4px #ddd solid;
        border-top: 4px #2e93e6 solid;
        border-radius: 50%;
        animation: sp-anime 0.8s infinite linear;
    }

    @keyframes sp-anime {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(359deg);
        }
    }

    .is-hide {
        display: none;
    }
</style>
<div id="loading">
    <div class="cv-spinner">
        <span class="spinner"></span>
    </div>
</div>


</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function () {
        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy',
        });

        load_opr_data();

        $("#load_data").on('click', function () {
            load_opr_data();
        });
    });

    function load_opr_data()
    {
        var form = $("#graph_form");
        var shift = $("#shift").val();
        $("#loading").fadeIn(500);
        $.ajax({
            url: "actions.php",
            method: "post",
            data: form.serialize()
        }).done(function (result) {
            //console.log(JSON.parse(result));
            var graph_data = JSON.parse(result);
            var colour1 = "#fd3e00";
            if($("#date_from").val() == $("#date_to").val()) {
                var title = $("#date_from").val() + ", " + shift.replace("_", " ") + " OPR";
                AmCharts.makeChart("chartdiv", {
                    "type": "serial",
                    "theme": "none",
                    "marginRight": 40,
                    "marginLeft": 40,
                    "autoMarginOffset": 20,
                    "mouseWheelZoomEnabled":true,
                    "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
                    "legend": {
                        "horizontalGap": 10,
                        "maxColumns": 1,
                        "position": "right",
                        "useGraphSettings": true,
                        "markerSize": 10
                    },
                    "valueAxes": [{
                        "id": "v1",
                        "axisAlpha": 0,
                        "position": "left",
                        "ignoreAxisWidth":true
                    }],
                    "titles": [
                        {
                            "text": title,
                            "size": 15,
                            "color": colour1
                        }
                    ],
                    "balloon": {
                        "borderThickness": 1,
                        "shadowAlpha": 0
                    },
                    "graphs": [{
                        "id": "g1",
                        "balloon":{
                            "drop":true,
                            "adjustBorderColor":false,
                            "color":"#ffffff"
                        },
                        "bullet": "round",
                        "bulletBorderAlpha": 1,
                        "bulletColor": "#FFFFFF",
                        "bulletSize": 5,
                        "hideBulletsCount": 50,
                        "lineThickness": 2,
                        "title": "Zone D",
                        "useLineColorForBulletBorder": true,
                        "valueField": "zone_d",
                        "lineColor": "#09970d",
                        "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                    },{
                        "id": "g2",
                        "balloon":{
                            "drop":true,
                            "adjustBorderColor":false,
                            "color":"#ffffff"
                        },
                        "bullet": "round",
                        "bulletBorderAlpha": 1,
                        "bulletColor": "#FFFFFF",
                        "bulletSize": 5,
                        "hideBulletsCount": 50,
                        "lineThickness": 2,
                        "title": "Zone C",
                        "useLineColorForBulletBorder": true,
                        "valueField": "zone_c",
                        "lineColor": "#4a90e2",
                        "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                    },{
                        "id": "g3",
                        "balloon":{
                            "drop":true,
                            "adjustBorderColor":false,
                            "color":"#ffffff"
                        },
                        "bullet": "round",
                        "bulletBorderAlpha": 1,
                        "bulletColor": "#FFFFFF",
                        "bulletSize": 5,
                        "hideBulletsCount": 50,
                        "lineThickness": 2,
                        "title": "Zone A&B",
                        "useLineColorForBulletBorder": true,
                        "valueField": "zone_ab",
                        "lineColor": "#d0021b",
                        "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                    },{
                        "id": "g4",
                        "balloon":{
                            "drop":true,
                            "adjustBorderColor":false,
                            "color":"#ffffff"
                        },
                        "bullet": "round",
                        "bulletBorderAlpha": 1,
                        "bulletColor": "#FFFFFF",
                        "bulletSize": 5,
                        "hideBulletsCount": 50,
                        "lineThickness": 2,
                        "title": "Short Block",
                        "useLineColorForBulletBorder": true,
                        "valueField": "short_block",
                        "lineColor": "#d0bb02",
                        "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                    }],
                    "chartScrollbar": {
                        "graph": "g1",
                        "oppositeAxis":false,
                        "offset":30,
                        "scrollbarHeight": 80,
                        "backgroundAlpha": 0,
                        "selectedBackgroundAlpha": 0.1,
                        "selectedBackgroundColor": "#888888",
                        "graphFillAlpha": 0,
                        "graphLineAlpha": 0.5,
                        "selectedGraphFillAlpha": 0,
                        "selectedGraphLineAlpha": 1,
                        "autoGridCount":true,
                        "color":"#AAAAAA"
                    },
                    "chartCursor": {
                        "pan": true,
                        "valueLineEnabled": true,
                        "valueLineBalloonEnabled": true,
                        "cursorAlpha":1,
                        "cursorColor":"#258cbb",
                        "limitToGraph":"g1",
                        "valueLineAlpha":0.2,
                        "valueZoomable":true
                    },
                    "valueScrollbar":{
                        "oppositeAxis":false,
                        "offset":50,
                        "scrollbarHeight":10
                    },
                    "categoryField": "g_date",
                    "categoryAxis": {
                        "dashLength": 1,
                        "minorGridEnabled": true
                    },
                    "export": {
                        "enabled": true
                    },
                    "dataProvider": graph_data
                });
            } else {
                var title = $("#date_from").val() + " to " + $("#date_to").val() + ", " + shift.replace("_", " ") + " OPR";
                if(shift == "both_shift") {
                    var i = 0;
                    var guides = [];
                    for(var key in graph_data) {
                        if(i % 2 == 0) {
                            var next_key = parseInt(key) + 1;
                            if(graph_data[next_key]) {
                                guides.push({
                                    "category": graph_data[key].category,
                                    "toCategory": graph_data[next_key].category,
                                    "lineAlpha": 0.5,
                                    "tickLength": 30,
                                    "expand": true,
                                    "label": graph_data[key].g_date
                                });
                            }
                        }
                        i++;
                    }

                    //console.log(guides);

                    AmCharts.makeChart("chartdiv", {
                        "type": "serial",
                        "theme": "light",
                        "titles": [
                            {
                                "text": title,
                                "size": 15,
                                "color": colour1
                            }
                        ],
                        "legend": {
                            "horizontalGap": 10,
                            "maxColumns": 1,
                            "position": "right",
                            "useGraphSettings": true,
                            "markerSize": 10
                        },

                        "dataProvider": graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "id": "zone_d",
                            "lineThickness": 2,
                            "useLineColorForBulletBorder": true,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "valueField": "zone_d",
                            "dashLengthField": "dashLengthLine",
                            "title": "Zone D",
                            "lineColor": "#09970d"
                        }, {
                            "id": "zone_c",
                            "lineThickness": 2,
                            "useLineColorForBulletBorder": true,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "valueField": "zone_c",
                            "dashLengthField": "dashLengthLine",
                            "title": "Zone C",
                            "lineColor": "#4a90e2"
                        }, {
                            "id": "zone_ab",
                            "lineThickness": 2,
                            "useLineColorForBulletBorder": true,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "valueField": "zone_ab",
                            "dashLengthField": "dashLengthLine",
                            "title": "Zone A&B",
                            "lineColor": "#d0021b"
                        }, {
                            "id": "short_block",
                            "lineThickness": 2,
                            "useLineColorForBulletBorder": true,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "valueField": "short_block",
                            "dashLengthField": "dashLengthLine",
                            "title": "Short Block",
                            "lineColor": "#d0bb02"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "category",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "guides": guides,
                            "labelFunction": function (label, item) {
                                return item.dataContext.quarter;
                            }
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart("chartdiv", {
                        "type": "serial",
                        "theme": "none",
                        "marginRight": 40,
                        "marginLeft": 40,
                        "autoMarginOffset": 20,
                        "mouseWheelZoomEnabled":true,
                        "dataDateFormat": "YYYY-MM-DD",
                        "legend": {
                            "horizontalGap": 10,
                            "maxColumns": 1,
                            "position": "right",
                            "useGraphSettings": true,
                            "markerSize": 10
                        },
                        "valueAxes": [{
                            "id": "v1",
                            "axisAlpha": 0,
                            "position": "left",
                            "ignoreAxisWidth":true
                        }],
                        "titles": [
                            {
                                "text": title,
                                "size": 15,
                                "color": colour1
                            }
                        ],
                        "balloon": {
                            "borderThickness": 1,
                            "shadowAlpha": 0
                        },
                        "graphs": [{
                            "id": "g1",
                            "balloon":{
                                "drop":true,
                                "adjustBorderColor":false,
                                "color":"#ffffff"
                            },
                            "bullet": "round",
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "bulletSize": 5,
                            "hideBulletsCount": 50,
                            "lineThickness": 2,
                            "title": "Zone D",
                            "useLineColorForBulletBorder": true,
                            "valueField": "zone_d",
                            "lineColor": "#09970d",
                            "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                        },{
                            "id": "g2",
                            "balloon":{
                                "drop":true,
                                "adjustBorderColor":false,
                                "color":"#ffffff"
                            },
                            "bullet": "round",
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "bulletSize": 5,
                            "hideBulletsCount": 50,
                            "lineThickness": 2,
                            "title": "Zone C",
                            "useLineColorForBulletBorder": true,
                            "valueField": "zone_c",
                            "lineColor": "#4a90e2",
                            "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                        },{
                            "id": "g3",
                            "balloon":{
                                "drop":true,
                                "adjustBorderColor":false,
                                "color":"#ffffff"
                            },
                            "bullet": "round",
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "bulletSize": 5,
                            "hideBulletsCount": 50,
                            "lineThickness": 2,
                            "title": "Zone A&B",
                            "useLineColorForBulletBorder": true,
                            "valueField": "zone_ab",
                            "lineColor": "#d0021b",
                            "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                        } ,{
                            "id": "g4",
                            "balloon":{
                                "drop":true,
                                "adjustBorderColor":false,
                                "color":"#ffffff"
                            },
                            "bullet": "round",
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "bulletSize": 5,
                            "hideBulletsCount": 50,
                            "lineThickness": 2,
                            "title": "Short Block",
                            "useLineColorForBulletBorder": true,
                            "valueField": "short_block",
                            "lineColor": "#d0bb02",
                            "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                        }],
                        "chartScrollbar": {
                            "graph": "g1",
                            "oppositeAxis":false,
                            "offset":30,
                            "scrollbarHeight": 80,
                            "backgroundAlpha": 0,
                            "selectedBackgroundAlpha": 0.1,
                            "selectedBackgroundColor": "#888888",
                            "graphFillAlpha": 0,
                            "graphLineAlpha": 0.5,
                            "selectedGraphFillAlpha": 0,
                            "selectedGraphLineAlpha": 1,
                            "autoGridCount":true,
                            "color":"#AAAAAA"
                        },
                        "chartCursor": {
                            "pan": true,
                            "valueLineEnabled": true,
                            "valueLineBalloonEnabled": true,
                            "cursorAlpha":1,
                            "cursorColor":"#258cbb",
                            "limitToGraph":"g1",
                            "valueLineAlpha":0.2,
                            "valueZoomable":true
                        },
                        "valueScrollbar":{
                            "oppositeAxis":false,
                            "offset":50,
                            "scrollbarHeight":10
                        },
                        "categoryField": "g_date",
                        "categoryAxis": {
                            "parseDates": true,
                            "dashLength": 1,
                            "minorGridEnabled": true
                        },
                        "export": {
                            "enabled": true
                        },
                        "dataProvider": graph_data
                    });
                }
            }
            $("#loading").fadeOut(500);

        });

    }
</script>
</html>