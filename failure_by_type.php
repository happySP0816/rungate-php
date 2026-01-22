<?php

require_once("./config/config.php");
require_once("functions.php");

if (!isset($_POST['machine'])) {
    echo "ERROR";
    exit;
}

$machine = $_POST['machine'];
$check_number = $_POST['check_number'];
if(isset($_POST['tag_name']))
    $tag_name = $_POST['tag_name'];
else
    $tag_name = '';

//GET tag_name
foreach ($g_check_numbers as $checks) {
    if($checks['machine'] == $machine) {
        $tags = $checks['check_numbers'];
        foreach ($tags as $tag) {
            if($tag['number'] == $check_number) {
                $tag_name = $tag['tag_name'];
                break;
            }
        }
        break;
    }
}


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
    $graph_date =convert_date_string($_POST['graph_date']);

$page_name = "Failure By Check Number";

$time_set = get_start_end_time($graph_date, $shift);
$start_time = $time_set['start'];
$end_time = $time_set['end'];

$data = array();
$type_tags = array();
foreach ($g_fault_types as $item) {
    if($item['machine'] == $machine) {
        $type_tags = $item['types'];
        break;
    }
}

foreach ($type_tags as $tag) {
    $type_number = substr($tag, -3);
    array_push($data, ['number' => $type_number, 'count' => 0, 'name' => $tag]);
}

$tag_names = join("','",$type_tags);

$query = "SELECT * FROM {$tblChecks} WHERE name = '{$tag_name}' AND timestamp >= '{$start_time}' AND timestamp <= '{$end_time}' AND value = 1";
$result = $db->query($query);
$table_data = array();
while($row = mysqli_fetch_object($result)){
    $fault_time = $row->timestamp;

    $sql = "SELECT * FROM {$tblChecks} WHERE name IN ('$tag_names') AND timestamp >= '{$start_time}' AND timestamp <= '{$fault_time}' AND value = 1 ORDER BY timestamp DESC limit 1";
    $res = $db->query($sql);
    $t = mysqli_fetch_object($res);
    if($t){
        foreach ($data as $index => $item){
            if($item['name'] == $t->name) {
                $data[$index]['count'] += 1;
                array_push($table_data, ['number' => $item['number'], 'name' => $t->name, 'fault_datetime'=>$t->timestamp]);
                break;
            }
        }
    }

}

usort($data, function($a, $b) {
    return  $b['count'] <=> $a['count'];
});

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
                <form method="post" action="" id="graph_form" name="graph_form" class="form-horizontal">
                    <div class="col-md-12" style="padding-top: 20px;">
                        <div class="form-group">
                            <label class="col-md-2 control-label">Date:</label>
                            <div class="col-md-2">
                                <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date"
                                       id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker"
                                       data-date-end-date="0d" autocomplete='off'>
                                <button type="submit" class="btn btn-primary" id="load_data">Load Data</button>
                            </div>
                            <label class="col-md-2 control-label">Check Number:</label>
                            <div class="col-md-6">
                                <select class="form-control" name="check_number" id="check_number">
                                    <?php
                                    for($i=1; $i<41;$i++){
                                        if($i == $check_number)
                                            echo "<option value='".$i."' selected>".$i."</option>";
                                        else
                                            echo "<option value='".$i."'>".$i."</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <input type="hidden" name="machine" id="machine" value="<?php echo $machine; ?>">
                    </div>
                </form>

            <div class="row" style="padding-top: 10px;">
                <div class="col-md-12">
                    <div id="graph" style="width: 100%; height: 500px;"></div>
                </div>


                <div class="col-md-12" style="padding-top: 20px;">
                    <table class="table table-bordered table-striped">
                        <tr>
                            <th>Type Number</th>
                            <th>Name of fault</th>
                            <th>Fault Datetime</th>
                        </tr>
                        <?php
                        if(count($table_data) > 0) {
                            foreach ($table_data as $item) {
                                echo "<tr>";
                                echo "<td>".$item['number']."</td>";
                                echo "<td>".$item['name']."</td>";
                                echo "<td>". date('d/m/Y H:i:s', strtotime($item['fault_datetime']))."</td>";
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


        $("#check_number").on('change', function () {
           $("#graph_form").submit();
        });
        var data = JSON.parse('<?php echo $graph_data; ?>');
        var check_number = $("#check_number").val();
        var machine = $("#machine").val();
        var graph_date = $("#graph_date").val();
        AmCharts.makeChart( "graph", {
            "type": "serial",
            "theme": "none",
            "titles": [
                {
                    "text": "Check failure occurrences by Type, " + graph_date + ", Machine: " + machine + ", Check Number: " + check_number,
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
                "valueField": "count"
            } ],
            "chartCursor": {
                "categoryBalloonEnabled": false,
                "cursorAlpha": 0,
                "zoomable": false
            },
            "categoryField": "number",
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
    });

</script>