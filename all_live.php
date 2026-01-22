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

//Get shift
if (isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    $shift = $live_shift;
}

if (isset($_POST['graph_date'])) {
    $graph_date = convert_date_string($_POST['graph_date']);
} else {
    $graph_date = $live_date;
}

$page_name = "Andon All Live";
$page_index = "live";

if ($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
    $page_name = "Andon All Live";
} else {
    $page_index = "history";
    $page_name = "Andon All History";
}


if ($shift == "shift1&2") {
    if ($graph_date == $live_date) {
        $box_array = array();

        if ($live_shift == "shift1") {
            $graph_data1 = json_decode(get_live_all_zone($graph_date, "shift1"), true);
            $graph_data2 = json_decode(get_live_all_zone($graph_date, "shift2"), true);
        } else {
            $graph_data1 = json_decode(get_history_data($graph_date, "shift1", "", 'all_zone'), true);
            $graph_data2 = json_decode(get_live_all_zone($graph_date, "shift2"), true);
        }

        $daily_opr = ($graph_data1['daily_opr'] + $graph_data2['daily_opr']) / 2;
        $last15_opr = $graph_data2['last15_opr'];
        $chartData = array_merge($graph_data1['chartData'], $graph_data2['chartData']);
        $graph_data_array = array();

        $graph_data_array['daily_opr'] = $daily_opr;
        $graph_data_array['last15_opr'] = $last15_opr;
        $graph_data_array['chartData'] = $chartData;

        $graph_data = json_encode($graph_data_array, true);

    } else {
        $box_array = array();

        $graph_data1 = json_decode(get_history_data($graph_date, "shift1", "", 'all_zone'), true);
        $graph_data2 = json_decode(get_history_data($graph_date, "shift2", "", 'all_zone'), true);

        $daily_opr = ($graph_data1['daily_opr'] + $graph_data2['daily_opr']) / 2;
        $last15_opr = $graph_data2['last15_opr'];
        $chartData = array_merge($graph_data1['chartData'], $graph_data2['chartData']);
        $graph_data_array = array();

        $graph_data_array['daily_opr'] = $daily_opr;
        $graph_data_array['last15_opr'] = $last15_opr;
        $graph_data_array['chartData'] = $chartData;

        $graph_data = json_encode($graph_data_array, true);
    }

} else {
    if ($page_index == "live") {
        $graph_data = get_live_all_zone($graph_date, $shift);
    } else {
        $graph_data = get_history_data($graph_date, $shift, "", 'all_zone');
    }
}

if(isset($_POST['stop_refresh_status']))
    $stop_refresh_status = $_POST['stop_refresh_status'];
else
    $stop_refresh_status = "refresh";

if($stop_refresh_status == "refresh")
    $refresh_button_text = "RESUME REFRESH";
else
    $refresh_button_text = "STOP REFRESH";

$shift_color = get_shift_color($graph_date, $shift);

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
    <link href="css/select2.min.css" rel="stylesheet">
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
    <script src="js/select2.min.js"></script>
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>
<body onload="startTime()">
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
                <form method="post" action="" id="graph_form" name="graph_form">
                    <div class="col-md-4">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date"
                               id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker"
                               data-date-end-date="0d">
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="graph_zone" id="graph_zone" value="<?php echo $graph_zone; ?>">
                        <input type="hidden" name="stop_refresh_status" id="stop_refresh_status" value="<?php echo $stop_refresh_status; ?>">
                        <button type="button" class="btn btn-primary" id="load_date">Load Date</button>
                    </div>
                </form>
                <div class="col-md-3">
                </div>
                <div class="col-md-5">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift; ?>' class="btn-group shift-select"
                         style='width: 120px;'>
                        <?php
                        if($shift_color != "") {
                            ?>
                            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                    aria-haspopup="true" aria-expanded="false"
                                    style='width: 120px; background-color: <?php echo $shift_color; ?>; color: #fff;'>
                                <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift; ?></span>&nbsp;&nbsp;<span
                                        class="caret"></span>
                            </button>
                            <?php
                        } else {
                            ?>
                            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                    aria-haspopup="true" aria-expanded="false"
                                    style='width: 120px;'>
                                <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift; ?></span>&nbsp;&nbsp;<span
                                        class="caret"></span>
                            </button>
                            <?php
                        }
                        ?>
                        <ul class="dropdown-menu">
                            <li data-shift="shift1&2"><a href="#">SHIFT 1&2</a></li>
                            <li data-shift="shift1"><a href="#">SHIFT 1</a></li>
                            <li data-shift="shift2"><a href="#">SHIFT 2</a></li>
                        </ul>
                    </div>
                </div>

            </div>

            <div class="row" style="">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div id="chartdiv" style="height: 620px;"></div>
                </div>
            </div>
        </div>
    </main>
    <!-- page-content" -->
    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>

<!-- Modal -->

<div class="my-alert alert alert-success" id="success-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="alert_title">Success! </strong>
    <span id="alert_message">Saved successfully.</span>
</div>

<div class="my-alert alert alert-danger" id="fault-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="fault_title">Fail! </strong>
    <span id="fault_message">Saved failed.</span>
</div>
</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function () {

        $(window).scroll(function() {
            var winScrollTop = $(window).scrollTop();
            var winHeight = $(window).height();
            var floaterHeight = $('#stop_refresh').outerHeight(true);
            var fromBottom = 20;
            var top = winScrollTop + winHeight - floaterHeight - fromBottom;
            $('#stop_refresh').css({'top': top + 'px'});
        });

        var page_index = '<?php echo $page_index; ?>';

        var t = window.setInterval(function() {
            //console.log(page_index);
            var stop_refresh_status = $("#stop_refresh_status").val();
            if (page_index == "live" && stop_refresh_status == "refresh") {

                if($("#f_description").is(":focus") || $("#action_taken").is(":focus")) {

                } else {
                    $("#graph_form").attr('action', '');
                    $("#graph_form").attr('target', '_self');
                    $("#graph_form").submit();
                }

            }
        }, 60000);

        $("#stop_refresh").on('click', function(e){
            e.preventDefault();
            var current_state = $(this).data('stop');
            if(current_state == "stop") {
                $(this).data('stop', 'resume');
                $(this).text('RESUME REFRESH');
                $("#stop_refresh_status").val("stop");
            } else{
                $(this).data('stop', 'stop');
                $(this).text('STOP REFRESH');
                $("#stop_refresh_status").val("refresh");
            }
        });


        $("#load_date").on('click', function () {
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });

        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy',
        });

        var graphData = JSON.parse('<?php echo $graph_data; ?>');

        var chartData = graphData.chartData;

        var daily_opr = graphData.daily_opr;
        var last15_opr = graphData.last15_opr;

        $("#daily_opr").text(daily_opr + '%');
        $("#last15_opr").text(last15_opr + '%');

        var chart = AmCharts.makeChart("chartdiv", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled": true,
            "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
            "balloon": {
                "borderThickness": 1,
                "shadowAlpha": 0
            },
            "legend": {
                "equalWidths": false,
                "position": "top",
                "valueAlign": "left",
                "valueWidth": 100
            },
            "graphs": [{
                "id": "g1",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineThickness": 2,
                "lineColor": "#92b24f",
                "useLineColorForBulletBorder": true,
                "valueField": "ay",
                "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
                "title":"Short Block"
            }, {
                "id": "g2",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#5071b8",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "by",
                "balloonFunction": function (graphDataItem, graph) {
                    var value = graphDataItem.values.value;
                    return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                },
                "title":"Head Sub"
            }, {
                "id": "g3",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#f00",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "dy",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error",
                "title":"Zone D"
            }, {
                "id": "g4",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#e67c15",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "aby",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error",
                "title":"Zone A&B"
            }, {
                "id": "g5",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#fcff17",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "cy",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error",
                "title": "Zone C"
            },{
                "id": "g6",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#fc0fc0",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "cold",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error",
                "title":"Cold Test"
            },{
                "id": "g7",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#45256b",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "auto",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error",
                "title": "AutoZone"
            }],
            "chartScrollbar": {
                "graph": "g1",
                "oppositeAxis": false,
                "offset": 30,
                "scrollbarHeight": 80,
                "backgroundAlpha": 0,
                "selectedBackgroundAlpha": 0.1,
                "selectedBackgroundColor": "#888888",
                "graphFillAlpha": 0,
                "graphLineAlpha": 0.5,
                "selectedGraphFillAlpha": 0,
                "selectedGraphLineAlpha": 1,
                "autoGridCount": true,
                "color": "#AAAAAA"
            },
            "valueScrollbar": {
                "oppositeAxis": false,
                "offset": 50,
                "scrollbarHeight": 10
            },
            "valueAxes": [{
                "id": "ValueAxis-1",
                "axisAlpha": 0
            }],
            "categoryField": "date",

            "export": {
                "enabled": true,
                "dateFormat": "YYYY-MM-DD HH:NN:SS"
            },

            "chartCursor": {
                "pan": true,
                "valueLineEnabled": true,
                "valueLineBalloonEnabled": true,
                "cursorAlpha": 1,
                "cursorColor": "#258cbb",
                "limitToGraph": "g1",
                "valueLineAlpha": 0.2,
                "valueZoomable": true,
                "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
            },

            "categoryAxis": {
                "minPeriod": "ss",
                "parseDates": true,
                "dashLength": 1,
                "minorGridEnabled": true,
                "position": "bottom"

            },

            "dataProvider": chartData,

            "listeners": [{
                "event": "rendered",
                "method": function (e) {
                    var page = '<?php echo $page_index; ?>';
                    var opr_time = '<?php echo $opr_time; ?>';
                    var cur = new Date();

                    if (page == 'history')
                        e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                    else {
                        var end = new Date(chartData[chartData.length - 1].date);
                        var curIndex = chartData.length - Math.floor((end.getTime() - cur.getTime()) / 1000 / parseInt(opr_time));
                        if (curIndex > chartData.length)
                            e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                        else
                            e.chart.zoomToIndexes(curIndex - 10, curIndex + 10);
                    }
                }
            }]
        });


        $('.shift-select').find('li').click(function () {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });

        $("#confirm").on('click', function () {
            var form = $("#mf_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#mf_modal").modal('hide');
                    $("#confirm_modal").modal('hide');
                    location.reload();
                }
            });
        });

        window.onbeforeunload = function () {
            //var modal = $("#manning_modal");
            if ($('#manning_modal').hasClass('in') || $('#defects_modal').hasClass('in') || $('#defects_data_modal').hasClass('in')) {
                return false;
            }
        }
    });



    function convert_to_minutes(seconds) {
        var min = Math.floor(seconds / 60);
        var sec = seconds - min * 60;
        var min_str = (min > 9 ? min : "0" + min) + ':' + (sec > 9 ? sec : "0" + sec);
        return min_str;
    }

</script>
</html>