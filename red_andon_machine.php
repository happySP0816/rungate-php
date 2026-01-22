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
//Get shift
if(isset($_POST['graph_month'])) {
    $graph_month_string = explode("-", $_POST['graph_month']);
    $graph_month = $graph_month_string[1]."-".$graph_month_string[0];
} else {
    $graph_month = date('Y-m', strtotime($live_date));
}

$page_name = "Total Red Andons Machine";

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
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_month" id="graph_month" value="<?php echo date('m-Y', strtotime($graph_month)); ?>" data-provide="datepicker" data-date-end-date="0d" autocomplete="off">
                        <button type="button" class="btn btn-primary" id="load_data">Load Date</button>
                    </div>
                </form>
            </div>

            <div class="row" id="main_div">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <h3 style="text-align: center">Total Red Andons Machine</h3>
                    <div class="" id="total_by_machine" style="width: 100%; height: 600px;"></div>
                </div>
            </div>
        </div>
    </main>
</div>
<div id="overlay">
    <div class="cv-spinner">
        <span class="spinner"></span>
    </div>
</div>
<style>

    #overlay {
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

    .go-page{
        cursor: pointer;
    }
</style>
</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>

<script>
    $(document).ready(function(){
        $('.datepicker').datepicker({
            autoclose: true,
            forceParse: false,
            minViewMode: 1,
            format: 'mm-yyyy'
        });

        draw_graph_shift();

        setInterval(draw_graph_shift, 60000);

        function draw_graph_shift()
        {
            $("#overlay").fadeIn(300);
            var month = $("#graph_month").val();
            var date_string = month.split('-');
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {action:'get_total_machine_red_andons', month:month}
            }).done(function (result) {
                var data = JSON.parse(result);
                var per_shift_graph = [];
                var by_machine_graph = [];

                for(var key in data) {
                    var red_value = 0;
                    var blue_value = 0;
                    var red_array = data[key].red;
                    var blue_array = data[key].blue;

                    for(var index in red_array) {
                        for(var machine in red_array[index]) {
                            if(typeof by_machine_graph[machine] === 'undefined') {
                                by_machine_graph[machine] = [];
                                by_machine_graph[machine]['red_value'] = 0;
                            }
                            red_value += parseInt(red_array[index][machine]);
                            if(typeof by_machine_graph[machine]['red_value'] === 'undefined') {
                                by_machine_graph[machine]['red_value'] = 0;
                            }
                            by_machine_graph[machine]['red_value'] += parseInt(red_array[index][machine]);
                        }
                    }

                    for(var index in blue_array) {
                        for(var machine in blue_array[index]) {
                            if(typeof by_machine_graph[machine] === 'undefined') {
                                by_machine_graph[machine] = [];
                                by_machine_graph[machine]['blue_value'] = 0;
                            }
                            blue_value += parseInt(blue_array[index][machine]);
                            if(typeof by_machine_graph[machine]['blue_value'] === 'undefined') {
                                by_machine_graph[machine]['blue_value'] = 0;
                            }
                            by_machine_graph[machine]['blue_value'] += parseInt(blue_array[index][machine]);

                        }
                    }

                    per_shift_graph.push({
                        category: date_string[1] + '-' + date_string[0] + '-' + key,
                        red_value:  red_value,
                        blue_value:  blue_value
                    });
                }

                var by_machine_graph_data = [];
                var guides = [];

                for(var machine in by_machine_graph) {

                    by_machine_graph_data.push({
                        'category': machine + '_red',
                        'value': by_machine_graph[machine]['red_value'],
                        'color': "#ff0000",
                        "quarter": ""
                    });

                    by_machine_graph_data.push({
                        'category': machine + '_blue',
                        'value': by_machine_graph[machine]['blue_value'],
                        'color': "#0070c0",
                        "quarter": ""

                    });

                    guides.push({
                        "category": machine + "_red",
                        "toCategory": machine + "_blue",
                        "lineAlpha": 0.5,
                        "tickLength": 0,
                        "expand": true,
                        "label": machine.toUpperCase(),
                        "labelRotation": 90
                    });
                }

                guides.push({
                    "category": "ZY102_red",
                    "toCategory":"TS69_blue",
                    "lineAlpha": 1,
                    "tickLength": 60,
                    "expand": true,
                    "label": "Zone A",
                    "labelOffset" : 10
                });

                guides.push({
                    "category": "ZY101_red",
                    "toCategory":"AM83_blue",
                    "lineAlpha": 1,
                    "tickLength": 60,
                    "expand": true,
                    "label": "Zone B",
                    "labelOffset" : 10
                });

                guides.push({
                    "category": "CUMZY286569_red",
                    "toCategory":"CUMZY286569_blue",
                    "lineAlpha": 1,
                    "tickLength": 60,
                    "expand": true,
                    "label": "CK2",
                    "labelOffset" : 10
                });

                guides.push({
                    "category": "TS97_red",
                    "toCategory":"TS93_blue",
                    "lineAlpha": 1,
                    "tickLength": 60,
                    "expand": true,
                    "label": "Auto Zone",
                    "labelOffset" : 10
                });

                AmCharts.makeChart("total_by_machine", {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": by_machine_graph_data,
                    "valueAxes": [ {
                        "stackType":"3d",
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "balloonText": "<b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "fillColorsField": "color",
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value",
                        "colorField": "color"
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
                        "labelFunction": function( label, item ) {
                            return item.dataContext.quarter;
                        }
                    },
                    "export": {
                        "enabled": true
                    }

                });
            });

            $("#overlay").fadeOut(300);
        }


    });
</script>
</html>
