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
if(isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    $shift = $live_shift;
}

if(isset($_POST['graph_date'])) {
    $graph_date = convert_date_string($_POST['graph_date']);
} else {
    $graph_date = $live_date;
}

$page_index = "live";

if($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
} else {
    $page_index = "history";
}

/////////////////////////////////////////////

if($shift == "shift1&2") {

    if($graph_date == $live_date) {
        $g_data = array();
        if($live_shift == "shift1") {
            $g_data[0] = json_decode(get_stock_data($graph_date, "shift1"), true);
            $g_data[1] = json_decode(get_stock_data($graph_date, "shift2"), true);
        } else {
            $g_data[0] = json_decode(get_history_data($graph_date, "shift1", "", "stock_data"), true);
            $g_data[1] = json_decode(get_stock_data($graph_date, "shift2"), true);
        }

    } else{
        $g_data[0] = json_decode(get_history_data($graph_date, "shift1", "", "stock_data"), true);
        $g_data[1] = json_decode(get_history_data($graph_date, "shift2", "", "stock_data"), true);
    }

    $data = array();

    array_walk_recursive($g_data, function($item, $key) use (&$data){
        $data[$key] = isset($data[$key]) ?  $item + $data[$key] : $item;
    });

    $graph_data = json_encode($data, true);
    $view_data = json_decode($graph_data);

} else {
    if($page_index == "live") {
        $graph_data = get_stock_data($graph_date, $shift);
        $view_data = json_decode($graph_data);
    } else {
        $graph_data = get_history_data($graph_date, $shift, "", "stock_data");
        $view_data = json_decode($graph_data);
    }
}

$page_name = "Stock";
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
        width: 200px;font-size: 20px;margin-right: 10px;
    }

    .view-label {
        font-size: 18px; padding-top:4px;float: left
    }

    .view-value {
        font-size: 20px;float: right;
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
                        <input type="hidden" name="graph" id="graph"  value="auto">
                        <button type="submit" class="btn btn-primary">Load Date</button>
                    </div>
                </form>

                <div class="col-md-6">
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
                    <div style="text-align: center; width: 100%;padding: 20px;">
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">Zone D Total:</span><span class="view-value"><?php echo $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">Auto Total:</span><span class="view-value"><?php echo $view_data->auto; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">Zone C Total:</span><span class="view-value"><?php echo $view_data->c; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">Zone A&B Total:</span><span class="view-value"><?php echo $view_data->ab; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">S / B Total:</span><span class="view-value"><?php echo $view_data->sb; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">HSA Total:</span><span class="view-value"><?php echo $view_data->hsa; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button" href="drill_down_stock.php">
                            <span class="view-label">CHG Total:</span><span class="view-value"><?php echo $view_data->chg; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary" style="width: 200px;font-size: 20px;" href="drill_down_stock.php">
                            <span class="view-label">Cold Test:</span><span class="view-value"><?php echo $view_data->cold; ?></span>
                        </a>
                    </div>
                    <div style="text-align: center; width: 100%;padding: 20px;">
                        <a type="button" class="btn btn-primary view-button" style="opacity: 0; cursor: auto">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->zoneD - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button stock-trend" data-graph="auto">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->auto - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button stock-trend" data-graph="zone C">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->c - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button stock-trend" data-graph="zone A&B">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->ab - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button stock-trend" data-graph="s/b">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->sb - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button stock-trend" data-graph="hsa">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->hsa - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary view-button stock-trend" data-graph="chg">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->chg - $view_data->zoneD; ?></span>
                        </a>
                        <a type="button" class="btn btn-primary stock-trend" style="width: 200px;font-size: 20px;" data-graph="cold test">
                            <span class="view-label">From Zone D:</span><span class="view-value"><?php echo $view_data->cold - $view_data->zoneD; ?></span>
                        </a>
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

        $(".stock-trend").on('click', function () {
            var graph = $(this).data("graph");
            $("#graph").val(graph);
            $("#graph_form").attr('action', 'trend_stock.php');
            $("#graph_form").submit();

        });

        var data = JSON.parse('<?php echo $graph_data; ?>');
        var stock_trend = data.trendVal;
        var graphDate = '<?php echo $graph_date; ?>';


        var dateString = graphDate.split('-');
        graphDate = dateString[2] + '-' + dateString[1] + '-' + dateString[0];

        var chart = AmCharts.makeChart( "chartdiv", {
            "type": "serial",
            "theme": "light",
            "titles": [
                {
                    "text": "Stock Amount, Date: " + graphDate,
                    "size": 15,
                    "color": "#fd2000"
                }
            ],
            "dataProvider": [ {
                "category": "Zone D",
                "value": data.zoneD,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#025983"
            }, {
                "category": "Auto",
                "value": data.auto,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#0379b1"
            }, {
                "category": "C",
                "value": data.c,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#0292d6"
            }, {
                "category": "A+B",
                "value": data.ab,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#03a2ee"
            }, {
                "category": "S/B",
                "value": data.sb,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#25b4f8"
            }, {
                "category": "HSA",
                "value": data.hsa,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#56c8fe"
            }, {
                "category": "CHG",
                "value": data.chg,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#a3e0fd"
            },{
                "category": "Cold Test",
                "value": data.cold,
                "trend": stock_trend,
                "date": graphDate,
                "color": "#d6f1fd"
            }],
            "valueAxes": [ {
                "gridColor": "#FFFFFF",
                "gridAlpha": 0.2,
                "dashLength": 0
            } ],
            "gridAboveGraphs": true,
            "startDuration": 1,
            "graphs": [ {
                "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                "fillAlphas": 0.8,
                "fillColorsField": "color",
                "lineAlpha": 0.2,
                "type": "column",
                "valueField": "value",
                "dateField": "date"
            },{
                "id": "amount_trend",
                "lineThickness": 3,
                "useLineColorForBulletBorder": true,
                "fillAlphas": 0,
                "lineAlpha": 1,
                "valueField": "trend",
                "dashLengthField": "dashLengthLine"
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
                "tickLength": 20
            },
            "export": {
                "enabled": true
            }

        } );


        $("#loading").fadeOut();
        $("#main_div").fadeIn();
    });
</script>
</html>
