<?php

require_once("./config/config.php");
require_once("functions.php");


// Get Live graph date and shift
if ($todayWeek == 5) {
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

$shift = $live_shift;
if (isset($_POST['graph_shift']))
    $shift = $_POST['graph_shift'];

$graph_date = $live_date;
if (isset($_POST['graph_date']))
    $graph_date = convert_date_string($_POST['graph_date']);

$page_name = "Failure By Check Number";

$time_set = get_start_end_time($graph_date, $shift);
$start_time = $time_set['start'];
$end_time = $time_set['end'];

$data = array();
$table_date = array();
$i = 0;

$colors = ["#4a90e2", "#05438b", "#f5a623", "#c47a00"];

foreach ($gTS70Tags as $index => $tag) {
    if($i < 4) {
        $query = "SELECT * FROM {$tblChecks} WHERE name = '{$tag}' AND timestamp >= '{$start_time}' AND timestamp <= '{$end_time}' AND value = 1";
        $result = $db->query($query);
        $count = mysqli_num_rows($result);
        $fault_name = strtoupper(str_replace("_", " ", $index));
        if($i < 2)
            array_push($data, ['fail' => $fault_name, 'count' => $count, 'color' => $colors[$i], 'fail_kind' => 'water']);
        else
            array_push($data, ['fail' => $fault_name, 'count' => $count, 'color' => $colors[$i], 'fail_kind' => 'oil']);
        if($count > 0) {
            while($row=mysqli_fetch_object($result)) {
                array_push($table_date, ['fail' => $fault_name, 'time' => $row->timestamp, 'type' => $tag]);
            }
        }
    }
    $i++;
}


/*
foreach ($gTS70Tags as $index => $tag0) {
    if($i < 4) {
        $fault_name = strtoupper(str_replace("_", " ", $index));
        if($i < 2){
            //
            $tags = array_slice($gTS70Tags, 4, 5);
            $count = 0;
            foreach ($tags as $key => $tag) {
                $query = "SELECT * FROM {$tblChecks} WHERE name = '{$tag}' AND timestamp >= '{$start_time}' AND timestamp <= '{$end_time}' ORDER BY timestamp DESC";
                $result = $db->query($query);
                $sub_fault_name = strtoupper(str_replace("_", " ", $index));
                $k = 0;
                while($row=mysqli_fetch_object($result)) {
                    array_push($table_date, ['fail' => $sub_fault_name, 'time' => $row->timestamp, 'type' => $tag]);
                    if($k == 0)
                        $count += $row->value;
                    $k++;
                }
            }

            array_push($data, ['fail' => $fault_name, 'count' => $count, 'color' => $colors[$i], 'fail_kind' => 'water']);
        }
        else {
            //
            $tags = array_slice($gTS70Tags, 9);
            $count = 0;
            foreach ($tags as $key => $tag) {
                $query = "SELECT * FROM {$tblChecks} WHERE name = '{$tag}' AND timestamp >= '{$start_time}' AND timestamp <= '{$end_time}' ORDER BY timestamp DESC";
                $result = $db->query($query);
                $sub_fault_name = strtoupper(str_replace("_", " ", $index));
                $k = 0;
                while($row=mysqli_fetch_object($result)) {
                    array_push($table_date, ['fail' => $sub_fault_name, 'time' => $row->timestamp, 'type' => $tag]);
                    if($k == 0)
                        $count += $row->value;
                    $k++;
                }
            }
            array_push($data, ['fail' => $fault_name, 'count' => $count, 'color' => $colors[$i], 'fail_kind' => 'oil']);
        }
    }
    $i++;
}*/

$graph_data = json_encode($data, true);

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
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css"/>
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png"/>

    <style>
        .title-td {
            font-size: 30px;
        }
    </style>
</head>
<body onload="startTime()">
<div class="page-wrapper chiller-theme">
    <?php
    include('menu.php');
    ?>
    <!-- sidebar-wrapper  -->
    <main class="page-content">
        <div class="container-fluid">
            <div class="row">
                <?php
                require_once('header.php');
                ?>
            </div>
            <div class="row">
                <div class="col-md-12" style="padding: 20px;">
                    <form id="graph_form" method="post" action="failure70.php">
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date"
                               id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker"
                               data-date-end-date="0d" autocomplete='off'>
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="fail_kind" id="fail_kind" value="">
                        <button type="button" class="btn btn-primary" id="load_data">Load Data</button>
                    </form>
                </div>

            </div>

            <div class="row" style="padding-top: 10px;">
                <div class="col-md-12">
                    <div id="graph" style="width: 100%; height: 500px;"></div>
                </div>
                <div class="col-md-12" style="padding-left: 50px; padding-right:35px;">
                    <table class="" style="width: 100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <?php
                            foreach($data as $item)
                            {
                                echo "<td style='text-align: center; width: 2.5%;padding: 5px 0px;font-size: 9px; '>";
                                if($item['fail'] == "WATER RETESTS" || $item['fail'] == "OIL RETESTS")
                                    echo '<button type="button" class="btn btn-primary" data-fail_kind="'.$item['fail_kind'].'">'.$item['fail'].'</button>';
                                else
                                    echo '<button type="button" class="btn btn-primary failure-button" data-fail_kind="'.$item['fail_kind'].'">'.$item['fail'].'</button>';
                                echo "</td>";
                            }
                            ?>
                        </tr>
                    </table>
                </div>
                <div class="col-md-12" style="padding-top: 20px;">
                    <table class="table table-bordered table-striped">
                        <tr>
                            <th>Name of fault</th>
                            <th>Type of fault</th>
                            <th>Fault Datetime</th>
                        </tr>
                        <?php
                        if(count($table_date) > 0) {
                            foreach ($table_date as $item) {
                                echo "<tr>";
                                echo "<td>".$item['fail']."</td>";
                                echo "<td>".$item['type']."</td>";
                                echo "<td>". date('d/m/Y H:i:s', strtotime($item['time']))."</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' style='text-align: center'> NO Fault </td></tr>";
                        }
                        ?>
                    </table>
                </div>

            </div>
        </div>
    </main>
</div>

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
</html>
<script>
    $(document).ready(function(){

        $(".datepicker").datepicker({
            format: 'dd-mm-yyyy'
        });

        $("#load_data").on('click', function () {
            $("#graph_form").attr('action', 'failure_total.php');
            $("#graph_form").submit();

        });

        var data = JSON.parse('<?php echo $graph_data; ?>');
        var graph_date = $("#graph_date").val();
        AmCharts.makeChart( "graph", {
            "type": "serial",
            "theme": "none",
            "titles": [
                {
                    "text": "TS70, Total Failure",
                    "size": 15,
                    "color": "#f00"
                }
            ],
            "dataProvider": data,
            "gridAboveGraphs": true,
            "startDuration": 1,
            "graphs": [ {
                "balloonText": "[[category]]: <b>[[value]]</b>",
                "fillAlphas": 0.8,
                "lineAlpha": 0.2,
                "type": "column",
                "valueField": "count",
                "colorField":"color"
            } ],
            "chartCursor": {
                "categoryBalloonEnabled": false,
                "cursorAlpha": 0,
                "zoomable": false
            },
            "categoryField": "fail",
            "categoryAxis": {
                "gridPosition": "start",
                "gridAlpha": 0,
                "tickPosition": "start",
                "tickLength": 20
            },
            "export": {
                "enabled": true
            }
        });

        $(".failure-button").on('click', function () {
            var fail_kind = $(this).data('fail_kind');
            $("#fail_kind").val(fail_kind);
            $("#graph_form").submit();
        });


    });

</script>