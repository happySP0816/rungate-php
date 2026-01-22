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


if (isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    if ($current < $today . " " . $shift_settings['days']['start']) {
        $shift = "shift2";
    } else if ($current >= $today . " " . $shift_settings['days']['start'] && $current < $today . " " . $shift_settings['night']['start']) {
        $shift = "shift1";
    } else {
        $shift = "shift2";
    }
    //$shift = "shift1&2";
}


$kind = "week";
if (isset($_POST['kind'])) {
    $kind = $_POST['kind'];
}

$start_date = $today;
if (isset($_POST['start_date'])) {
    $start_date = $_POST['start_date'];
}

$graph_date = $today;
$graph_month = date("m-Y");
if (isset($_POST['graph_month'])) {
    $graph_month = $_POST['graph_month'];
    $graph_date = $graph_month;
}

if (isset($_POST['graph_week'])) {
    $graph_week = $_POST['graph_week'];
    $graph_date = $graph_week;
}

////////////////////////////////////////////
if($shift == "shift1&2") {
    $g_data = array();
    $g_data[0] = json_decode(get_stock_drill_data($graph_date, "shift1", $kind), true);
    $g_data[1] = json_decode(get_stock_drill_data($graph_date, "shift2", $kind), true);

    $data = array();

    foreach($g_data[0] as $key=>$sub_array){
        for($i=0; $i<count($sub_array); $i++) {
            $data[$key][$i] = $sub_array[$i] + $g_data[1][$key][$i];
        }
    }

    /*array_walk_recursive($g_data, function($item, $key) use (&$data){
        $data[$key] = isset($data[$key]) ?  $item + $data[$key] : $item;
    });*/

    $graph_data = json_encode($data, true);
    $view_data = json_decode($graph_data);

} else {
    $graph_data = get_stock_drill_data($graph_date, $shift, $kind);
    $view_data = json_decode($graph_data);
}


$page_name = "Stock Drill Down";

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
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">

</head>
<style>
    .view-button {
        width: 217px;
        font-size: 20px;
        margin-right: 33px;
    }

    .view-label {
        font-size: 20px;
        padding-top: 4px;
        float: left
    }

    .view-value {
        font-size: 26px;
        float: right;
    }

    .datepicker table tr td span.active {
        background: #04c !important;
        border-color: #04c !important;
    }

    .datepicker .datepicker-days tr td.active {
        background: #04c !important;
    }

    #week-picker-wrapper .datepicker .datepicker-days tr td.active ~ td, #week-picker-wrapper .datepicker .datepicker-days tr td.active {
        color: #fff;
        background-color: #04c;
        border-radius: 0;
    }

    #week-picker-wrapper .datepicker .datepicker-days tr:hover td, #week-picker-wrapper .datepicker table tr td.day:hover, #week-picker-wrapper .datepicker table tr td.focused {
        color: #000 !important;
        background: #e5e2e3 !important;
        border-radius: 0 !important;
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
            <div class="row" style="min-height: 40px; background-color: #373950; padding: 10px; margin-top: 10px;">
                <form method="post" action="" id="graph_form" name="graph_form">
                    <div class="col-md-8">
                        <div class="col-md-4">
                            <?php

                            if ($kind == "week") {
                                echo '<div class="col-md-10" id="month_picker" style="display: none">
                                <input style="width: 150px; display: inline-block; float: right;" disabled class="form-control monthpicker" name="graph_month" id="graph_month" value="' . $graph_month . '" data-provide="datepicker" data-date-end-date="0d">
                            </div>
            
                            <div class="col-md-10" id="week-picker-wrapper">
            
                                <div class="input-group">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-rm week-prev">&laquo;</button>
                                    </span>
                                    <input type="text" id="graph_week" name="graph_week" class="form-control week-picker" placeholder="Select a Week">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-rm week-next">&raquo;</button>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                            <button type="submit" class="btn btn-default">Load</button>
                            </div>';
                            }

                            if ($kind == "month") {
                                echo '<div class="col-md-10" id="month_picker">
                                <input style="width: 150px; display: inline-block;float: right;" class="form-control monthpicker" name="graph_month" id="graph_month" value="' . $graph_month . '" data-provide="datepicker" data-date-end-date="0d">
                            </div>
            
                            <div class="col-md-10" id="week-picker-wrapper" style="display: none">
            
                                <div class="input-group">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-rm week-prev">&laquo;</button>
                                    </span>
                                    <input type="text" id="graph_week" name="graph_week" class="form-control week-picker" placeholder="Select a Week" disabled>
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-rm week-next">&raquo;</button>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                            <button type="submit" class="btn btn-default">Load</button>
                            </div>';
                            }
                            ?>


                        </div>
                        <div class="col-md-8">
                            <?php

                            if ($kind == "week") {
                                echo '
                    <button type="button" class="btn btn-primary" style="width:100px" name="week" id="btn_week">Week</button>
                    <button type="button" class="btn btn-default" style="width:100px" name="month" id="btn_month">Month</button>
                    ';
                            }

                            if ($kind == "month") {
                                echo '
                    <button type="button" class="btn btn-default" style="width:100px" name="week" id="btn_week">Week</button>
                    <button type="button" class="btn btn-primary" style="width:100px" name="month" id="btn_month">Month</button>
                    ';
                            }

                            ?>
                        </div>

                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="kind" id="kind" value="<?php echo $kind; ?>">
                        <input type="hidden" name="start_date" id="start_date" value="<?php echo $start_date; ?>">
                    </div>
                </form>

                <div class="col-md-4">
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
                    <div style="text-align: center; width: 100%;padding: 20px;" id="list_view">
                        <?php drill_down_list($view_data, $kind); ?>
                    </div>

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

    var weekpicker, start_date, end_date;

    function set_week_picker(date) {
        start_date = new Date(date.getFullYear(), date.getMonth(), date.getDate() - date.getDay() + 1);
        $("#start_date").val(start_date);

        end_date = new Date(date.getFullYear(), date.getMonth(), date.getDate() - date.getDay() + 7);
        weekpicker.datepicker('update', start_date);
        weekpicker.val(start_date.getDate() + '-' + (start_date.getMonth() + 1) + '-' + start_date.getFullYear() + ' to ' + end_date.getDate() + '-' + (end_date.getMonth() + 1) + '-' + end_date.getFullYear());
    }

    $(document).ready(function () {

        $(window).scroll(function() {
            var winScrollTop = $(window).scrollTop();
            var winHeight = $(window).height();
            var floaterHeight = $('#stop_refresh').outerHeight(true);
            var fromBottom = 20;
            var top = winScrollTop + winHeight - floaterHeight - fromBottom;
            $('#stop_refresh').css({'top': top + 'px'});
        });

        var t = window.setInterval(function() {
            console.log("test");
            var stop_refresh_status = $("#stop_refresh_status").val();
            if (stop_refresh_status == "refresh") {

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


        $('#graph_month').datepicker({
            autoclose: true,
            forceParse: false,
            minViewMode: 1,
            format: 'mm-yyyy'
        });

        weekpicker = $('.week-picker');

        //console.log(weekpicker);
        weekpicker.datepicker({
            autoclose: true,
            forceParse: false,
            format: 'dd-mm-yyyy',
            weekStart: 1,
            container: '#week-picker-wrapper',
        }).on("changeDate", function (e) {
            set_week_picker(e.date);
        });

        $('.week-prev').on('click', function () {
            var prev = new Date(start_date.getTime());
            prev.setDate(prev.getDate() - 2);
            set_week_picker(prev);
        });
        $('.week-next').on('click', function () {
            var next = new Date(end_date.getTime());
            next.setDate(next.getDate() + 1);
            set_week_picker(next);
        });

        set_week_picker(new Date('<?php echo $start_date;?>'));

        $('.shift-select').find('li').click(function () {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").submit();
        });


        $("#btn_week").on('click', function () {
            $("#kind").val("week");

            $(document).find("button").each(function () {
                $(this).removeClass('btn-primary');
                $(this).addClass('btn-default');
            });

            $(this).removeClass('btn-default');
            $(this).addClass('btn-primary');

            $("#graph_month").prop('disabled', true);
            $("#month_picker").hide();

            $("#graph_week").prop('disabled', false);
            $("#week-picker-wrapper").show();


        });

        $("#btn_month").on('click', function () {
            $("#kind").val("month");

            $(document).find("button").each(function () {
                $(this).removeClass('btn-primary');
                $(this).addClass('btn-default');
            });

            $(this).removeClass('btn-default');
            $(this).addClass('btn-primary');

            $("#graph_month").prop('disabled', false);
            $("#month_picker").show();

            $("#graph_week").prop('disabled', true);
            $("#week-picker-wrapper").hide();

        });

        var kind = '<?php echo $kind; ?>';
        var chartData = JSON.parse('<?php echo $graph_data; ?>');
        var shift = '<?php echo $shift; ?>';
        var graph_month = '<?php echo $graph_month; ?>';

        if (kind == "week") {
            var chart = AmCharts.makeChart("chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Week View, Date: " + start_date.getDate() + '-' + (start_date.getMonth() + 1) + '-' + start_date.getFullYear() + ' to ' + end_date.getDate() + '-' + (end_date.getMonth() + 1) + '-' + end_date.getFullYear() + ", " + shift.toUpperCase() ,
                        "size": 15,
                        "color": "#fd2000"
                    }
                ],
                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10
                },
                "dataProvider": [{
                    "zone": 'Auto',
                    "monday": chartData.auto[0],
                    "tuesday": chartData.auto[1],
                    "wednesday": chartData.auto[2],
                    "thursday": chartData.auto[3],
                    "friday": chartData.auto[4],
                    "saturday": chartData.auto[5],
                    "sunday": chartData.auto[6]
                }, {
                    "zone": 'Zone C',
                    "monday": chartData.c[0],
                    "tuesday": chartData.c[1],
                    "wednesday": chartData.c[2],
                    "thursday": chartData.c[3],
                    "friday": chartData.c[4],
                    "saturday": chartData.c[5],
                    "sunday": chartData.c[6]
                }, {
                    "zone": 'Zone A&B',
                    "monday": chartData.ab[0],
                    "tuesday": chartData.ab[1],
                    "wednesday": chartData.ab[2],
                    "thursday": chartData.ab[3],
                    "friday": chartData.ab[4],
                    "saturday": chartData.ab[5],
                    "sunday": chartData.ab[6]
                }, {
                    "zone": 'S/B',
                    "monday": chartData.sb[0],
                    "tuesday": chartData.sb[1],
                    "wednesday": chartData.sb[2],
                    "thursday": chartData.sb[3],
                    "friday": chartData.sb[4],
                    "saturday": chartData.sb[5],
                    "sunday": chartData.sb[6]
                }, {
                    "zone": 'HSA',
                    "monday": chartData.hsa[0],
                    "tuesday": chartData.hsa[1],
                    "wednesday": chartData.hsa[2],
                    "thursday": chartData.hsa[3],
                    "friday": chartData.hsa[4],
                    "saturday": chartData.hsa[5],
                    "sunday": chartData.hsa[6]
                }, {
                    "zone": 'CHG',
                    "monday": chartData.chg[0],
                    "tuesday": chartData.chg[1],
                    "wednesday": chartData.chg[2],
                    "thursday": chartData.chg[3],
                    "friday": chartData.chg[4],
                    "saturday": chartData.chg[5],
                    "sunday": chartData.chg[6]
                }, {
                    "zone": 'Cold Test',
                    "monday": chartData.cold[0],
                    "tuesday": chartData.cold[1],
                    "wednesday": chartData.cold[2],
                    "thursday": chartData.cold[3],
                    "friday": chartData.cold[4],
                    "saturday": chartData.cold[5],
                    "sunday": chartData.cold[6]
                }],
                "valueAxes": [{
                    "stackType": "regular",
                    "axisAlpha": 0.3,
                    "gridAlpha": 0
                }],
                "graphs": [{
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Monday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "monday"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Tuesday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "tuesday"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Wednesday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "wednesday"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Thursday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "thursday"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Friday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "friday"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Saturday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "saturday"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Sunday",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "sunday"
                }],
                "categoryField": "zone",
                "categoryAxis": {
                    "gridPosition": "start",
                    "axisAlpha": 0,
                    "gridAlpha": 0,
                    "position": "left"
                },
                "export": {
                    "enabled": true
                }

            });
        }

        if(kind == "month") {
            var chart = AmCharts.makeChart("chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Month View, Date: " + graph_month + ", " + shift.toUpperCase(),
                        "size": 15,
                        "color": "#fd2000"
                    }
                ],
                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10
                },
                "dataProvider": [{
                    "zone": 'Auto',
                    "week1": chartData.auto[0],
                    "week2": chartData.auto[1],
                    "week3": chartData.auto[2],
                    "week4": chartData.auto[3],
                    "week5": chartData.auto[4],

                }, {
                    "zone": 'Zone C',
                    "week1": chartData.c[0],
                    "week2": chartData.c[1],
                    "week3": chartData.c[2],
                    "week4": chartData.c[3],
                    "week5": chartData.c[4],

                }, {
                    "zone": 'Zone A&B',
                    "week1": chartData.ab[0],
                    "week2": chartData.ab[1],
                    "week3": chartData.ab[2],
                    "week4": chartData.ab[3],
                    "week5": chartData.ab[4],

                }, {
                    "zone": 'S/B',
                    "week1": chartData.sb[0],
                    "week2": chartData.sb[1],
                    "week3": chartData.sb[2],
                    "week4": chartData.sb[3],
                    "week5": chartData.sb[4],

                }, {
                    "zone": 'HSA',
                    "week1": chartData.hsa[0],
                    "week2": chartData.hsa[1],
                    "week3": chartData.hsa[2],
                    "week4": chartData.hsa[3],
                    "week5": chartData.hsa[4],

                }, {
                    "zone": 'CHG',
                    "week1": chartData.chg[0],
                    "week2": chartData.chg[1],
                    "week3": chartData.chg[2],
                    "week4": chartData.chg[3],
                    "week5": chartData.chg[4],

                }, {
                    "zone": 'Cold Test',
                    "week1": chartData.cold[0],
                    "week2": chartData.cold[1],
                    "week3": chartData.cold[2],
                    "week4": chartData.cold[3],
                    "week5": chartData.cold[4],

                }],
                "valueAxes": [{
                    "stackType": "regular",
                    "axisAlpha": 0.3,
                    "gridAlpha": 0
                }],
                "graphs": [{
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Week1",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "week1"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Week2",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "week2"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Week3",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "week3"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Week4",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "week4"
                }, {
                    "balloonText": "<b>[[title]]</b><br><span style='font-size:14px'>[[category]]: <b>[[value]]</b></span>",
                    "fillAlphas": 0.8,
                    "labelText": "[[value]]",
                    "lineAlpha": 0.3,
                    "title": "Week5",
                    "type": "column",
                    "color": "#000000",
                    "valueField": "week5"
                }],
                "categoryField": "zone",
                "categoryAxis": {
                    "gridPosition": "start",
                    "axisAlpha": 0,
                    "gridAlpha": 0,
                    "position": "left"
                },
                "export": {
                    "enabled": true
                }

            });
        }


        $("#loading").fadeOut();
        $("#main_div").fadeIn();
    });
</script>
</html>
