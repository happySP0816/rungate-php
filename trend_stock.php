<?php
require_once("./config/config.php");
require_once("functions.php");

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

if(isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    if($current < $today." ".$shift_settings['days']['start']) {
        $shift = "shift2";
    } else if($current >= $today." ".$shift_settings['days']['start'] && $current < $today." ".$shift_settings['night']['start']){
        $shift = "shift1";
    } else {
        $shift = "shift2";
    }
    //$shift = "shift1&2";
}

if(isset($_POST['graph_date'])) {
    $graph_date = convert_date_string($_POST['graph_date']);
} else {
    if($current < $today." ".$shift_settings['days']['start']) {
        $graph_date = $yesterday;
    } else if($current >= $today." ".$shift_settings['days']['start'] && $current < $today." ".$shift_settings['night']['start']){
        $graph_date = $today;
    } else {
        $graph_date = $today;
    }
}

if(isset($_POST['graph'])) {
    $graph = $_POST['graph'];
} else {
    $graph = "zone C";
}

/////////////////////////////////////////////
if($shift == "shift1&2") {
    $g_data = array();
    $g_data[0] = json_decode(get_stock_trend_data_graph($graph_date, "shift1", $graph), true);
    $g_data[1] = json_decode(get_stock_trend_data_graph($graph_date, "shift2", $graph), true);
    $data = array();
    $data = array_merge($g_data[0], $g_data[1]);
    $graph_data = json_encode($data, true);
} else {
    $graph_data = get_stock_trend_data_graph($graph_date, $shift, $graph);
}

$page_name = "Stock Trend";
$page_index = "live";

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
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all" />

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">

</head>
<style>
    .view-button {
        width: 217px;font-size: 20px;margin-right: 33px;
    }

    .view-label {
        font-size: 20px; padding-top:4px;float: left
    }

    .view-value {
        font-size: 26px;float: right;
    }

    .datepicker table tr td span.active{
        background: #04c!important;
        border-color: #04c!important;
    }
    .datepicker .datepicker-days tr td.active {
        background: #04c!important;
    }
    #week-picker-wrapper .datepicker .datepicker-days tr td.active~td, #week-picker-wrapper .datepicker .datepicker-days tr td.active {
        color: #fff;
        background-color: #04c;
        border-radius: 0;
    }

    #week-picker-wrapper .datepicker .datepicker-days tr:hover td, #week-picker-wrapper .datepicker table tr td.day:hover, #week-picker-wrapper .datepicker table tr td.focused {
        color: #000!important;
        background: #e5e2e3!important;
        border-radius: 0!important;
    }

</style>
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
                <form method="post" action="" id="graph_form" name="graph_form">
                    <div class="col-md-6">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date" id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker" data-date-end-date="0d">
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="graph" id="graph" value="<?php echo $graph;?>">
                        <button type="submit" class="btn btn-primary">Load Date</button>
                    </div>
                </form>

                <div class="col-md-3">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift;?>' class="btn-group shift-select" style='width: 120px;'>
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

                <div class="col-md-3">
                    <strong>SELECT :</strong>
                    <div id='select_graph' data-shift='<?php echo $graph;?>' class="btn-group graph-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_graph' style="text-transform: uppercase"><?php echo $graph;?></span>&nbsp;&nbsp;<span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <!--<li data-graph="auto"><a href="#">AUTO</a></li>-->
                            <li data-graph="zone C"><a href="#">Zone C</a></li>
                            <!--<li data-graph="zone A&B"><a href="#">Zone A&B</a></li>-->
                            <li data-graph="s/b"><a href="#">S/B</a></li>
                            <li data-graph="hsa"><a href="#">HSA</a></li>
                            <li data-graph="chg"><a href="#">CHG</a></li>
                            <!--<li data-graph="cold test"><a href="#">Cold Test</a></li>-->
                        </ul>
                    </div>
                </div>
            </div>

            <div class="row" style="display: block;" id="loading">
                <div class="col-md-12" style="text-align: center">
                    <img src="images/loader.png">
                </div>
                <div class="col-md-12" style="text-align: center">
                    <h3>Loading</h3>
                </div>
            </div>

            <div class="row" style="padding: 10px 0px; display: none" id="main_div">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div id="chartdiv" style="height: 600px;"></div>
                </div>
            </div>
        </div>
    </main>

    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>
</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>

<script>
    $(document).ready(function(){
        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy',
        });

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
            console.log("test");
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

        $('.shift-select').find('li').click(function() {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").submit();
        });

        $('.graph-select').find('li').click(function() {
            $('#selected_graph').html($(this).html());
            var graph = $(this).data('graph');
            $('#select_graph').attr('data-graph', graph);
            $("#graph").val(graph);
            $("#graph_form").submit();
        });

        var chartData = JSON.parse('<?php echo $graph_data; ?>');

        var max = 30;
        for(var i=0; i<chartData.length; i++) {
            if(i==0 || i==chartData.length-1){
                chartData[i].ay = 0;
            }
            chartData[i].date = new Date(chartData[i].date);
            if(Math.abs(chartData[i].by) > max) {
                max = Math.abs(chartData[i].by);
            }
        }

        var min = 0- max;
        var graphDate = '<?php echo $graph_date; ?>';
        var shift = '<?php echo $shift; ?>';
        var graph = '<?php echo $graph; ?>';

        var dateString = graphDate.split('-');
        graphDate = dateString[2] + '-' + dateString[1] + '-' + dateString[0];

        var chart = AmCharts.makeChart("chartdiv", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled":true,
            "dataDateFormat": "DD-MM-YYYY JJ:NN",
            //"startDuration": 0.8,
            "legend": {
                "horizontalGap": 10,
                "maxColumns": 1,
                "position": "right",
                "useGraphSettings": true,
                "markerSize": 10
            },
            "titles": [
                {
                    "text": "Stock Trend: "+ graph.toUpperCase() +", Date: " + graphDate + ", " + shift.toUpperCase(),
                    "size": 15,
                    "color": "#fd2000"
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
                "title": graph.toUpperCase(),
                "useLineColorForBulletBorder": true,
                "valueField": "by",
                "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
            },{
                "id": "auto",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineThickness": 2,
                "title": "Auto Zone",
                "useLineColorForBulletBorder": true,
                "valueField": "auto",
                "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
            },{
                "id": "ab",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineThickness": 2,
                "title": "Zone A&B",
                "useLineColorForBulletBorder": true,
                "valueField": "ab",
                "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
            },{
                "id": "cold",
                "lineColor": "#eb40fa",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineThickness": 2,
                "title": "Cold Test",
                "useLineColorForBulletBorder": true,
                "valueField": "cold",
                "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
            },{
                "id": "g2",
                "lineColor": "#ff0000",
                "lineThickness": 2,
                "title": "Zone D",
                "useLineColorForBulletBorder": true,
                "valueField": "ay"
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
            "valueScrollbar":{
                "oppositeAxis":false,
                "offset":50,
                "scrollbarHeight":10
            },
            "valueAxes": [{
                "id": "ValueAxis-1",
                "axisAlpha": 0,
                "minimum": min,
                "maximum": max
            }],
            "categoryField": "date",

            "export": {
                "enabled": true,
                "dateFormat": "YYYY-MM-DD HH:NN:SS"
            },

            "chartCursor":{
                "pan": true,
                "valueLineEnabled": true,
                "valueLineBalloonEnabled": true,
                "cursorAlpha":1,
                "cursorColor":"#258cbb",
                "limitToGraph":"g1",
                "valueLineAlpha":0.2,
                "valueZoomable":true,
                "categoryBalloonDateFormat": "DD-MM-YYYY JJ:NN"
            },

            "categoryAxis": {
                "minPeriod": "mm",
                "parseDates": true,
                "dashLength": 1,
                "minorGridEnabled": true,
                "position": "bottom"

            },

            "dataProvider": chartData,

            "listeners": [{
                "event": "rendered",
                "method": function(e) {
                    e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                }
            }]
        });


        $("#loading").fadeOut();
        $("#main_div").fadeIn();
    });
</script>
</html>