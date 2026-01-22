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


if($shift == "shift1&2") {
    if($graph_date == $live_date) {
        $g_data = array();
        if($live_shift == "shift1") {
            $g_data[0] = json_decode(get_nw_sps_data($graph_date, "shift1", $graph_zone), true);
            $g_data[1] = json_decode(get_nw_sps_data($graph_date, "shift2", $graph_zone), true);
        } else {
            $g_data[0] = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'nw_sps'), true);
            $g_data[1] = json_decode(get_nw_sps_data($graph_date, "shift2", $graph_zone), true);
        }

    } else{
        $g_data[0] = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'nw_sps'), true);
        $g_data[1] = json_decode(get_history_data($graph_date, "shift2", $graph_zone, 'nw_sps'), true);
    }

    $data = array();

    array_walk_recursive($g_data, function($item, $key) use (&$data){
        $data[$key] = isset($data[$key]) ?  $item + $data[$key] : $item;
    });

    $graph_data = json_encode($data, true);
    $view_data = json_decode($graph_data);

} else {
    if($page_index == "live") {
        $graph_data = get_nw_sps_data($graph_date, $shift, $graph_zone);
        $view_data = json_decode($graph_data);
    } else {
        $graph_data = get_history_data($graph_date, $shift, $graph_zone, 'nw_sps');
        $view_data = json_decode($graph_data);
    }
}

$page_name = "NoWork+SPS";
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
                    <div class="col-md-4">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date" id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker" data-date-end-date="0d">
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="graph_zone" id="graph_zone" value="<?php echo $graph_zone; ?>">
                        <button type="submit" class="btn btn-primary">Load Date</button>
                    </div>
                </form>
                <div class="col-md-4">
                    <strong>SELECT ZONE:</strong>&nbsp;&nbsp;
                    <!--<input type="text" style="width: 150px; display: inline-block" class="form-control" value="ZONE D">-->
                    <div id='select_zone' data-zone='d' class="btn-group zone-select" style='width: 150px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style='width: 150px;'>
                            <span id='selected_zone' style="text-transform: uppercase">
                                <?php
                                if($graph_zone == 'short_block')
                                    echo $graph_zone;
                                else
                                    echo 'Zone '.$graph_zone;
                                ?>
                            </span>&nbsp;&nbsp;
                            <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-zone="a&b"><a href="#">Zone A&B</a></li>
                            <li data-zone="c"><a href="#">Zone C</a></li>
                            <li data-zone="d"><a href="#">Zone D</a></li>
                            <li data-zone="short_block"><a href="#">SHORT BLOCK</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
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

            <div class="row" style="display:none;padding: 10px 0px;" id="main_div">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div id="chartdiv" style="height: 540px;"></div>
                    <div style="text-align: center; width: 100%;padding: 20px;">
                        <a type="button" class="btn btn-primary view-kind-chart" style="width: 250px;font-size: 20px;margin-right: 20px;" href="#">
                            <span style="font-size: 20px; padding-top:4px;float: left">NW Count:</span><span style="font-size: 26px;float: right;"><?php echo $view_data->nw_count; ?></span></a>
                        <a type="button" class="btn btn-primary view-kind-chart" style="width: 250px;font-size: 20px;margin-right: 20px;" href="#">
                            <span style="font-size: 20px; padding-top:4px;float: left">NW Time:</span><span style="font-size: 26px;float: right;"><?php echo gmdate("i:s", $view_data->nw_time); ?></span></a>
                    </div>
                    <?php
                    if($graph_zone == "d") {
                        ?>
                        <div style="text-align: center; width: 100%;padding:;">
                            <a type="button" class="btn btn-primary" style="width: 250px;font-size: 20px;margin-right: 20px;" href="auto_zone.php">
                                <span style="font-size: 20px; padding-top:4px;float: left">SPS Count:</span><span style="font-size: 26px;float: right;"><?php echo $view_data->sps_count; ?></span></a>
                            <a type="button" class="btn btn-primary" style="width: 250px;font-size: 20px;margin-right: 20px;" href="auto_zone.php">
                                <span style="font-size: 20px; padding-top:4px;float: left">SPS Time:</span><span style="font-size: 26px;float: right;"><?php echo gmdate("i:s", $view_data->sps_time); ?></span></a>
                        </div>
                        <?php
                    }
                    ?>
                    <div id="faultchart" style="height: 540px; margin-top: 20px; display:none;"></div>
                    <div style="width: 100%;padding: 20px;">
                        <h3>NW & SPS Fault List</h3>
                        <?php
                        if ($shift == "shift1&2")
                            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type = 'nw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                        else
                            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'nw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                        $result = $db->query($query);
                        $count = mysqli_num_rows($result);
                        echo "<table class='table-bordered table table-stripped'>";
                        echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                        $total = 0;
                        if ($count > 0) {
                            while ($row = mysqli_fetch_object($result)) {
                                if($row->stop_time > 0) {
                                    if($row->stop_time > $nw_fault_amount && $row->reason == "") {
                                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='nw_fault'>";
                                    } else {
                                        echo "<tr>";
                                    }
                                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                                    if ($row->stop_time > $nw_fault_amount) {
                                        echo "<td>";
                                        echo "<select class='form-control' id='reason" . $row->id . "'>";
                                        echo "<option disabled selected>[Select Reason]</option>";
                                        $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone='{$graph_zone}'";
                                        $option_result = $db->query($option_query);
                                        while ($reason = mysqli_fetch_array($option_result)) {
                                            if ($row->reason != "" && $row->reason == $reason['set_value']) {
                                                echo "<option selected value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                            } else {
                                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                            }
                                        }
                                        echo "</select>";
                                        echo "</td>";
                                        if($row->description != "") {
                                            $description = json_decode($row->description, true);
                                            if($description != null){
                                                echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                if($description['action_taken'])
                                                    echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='" . $description['action_taken'] . "'></td>";
                                                else
                                                    echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                            } else{
                                                echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                            }

                                        } else{
                                            echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                            echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                        }
                                        echo "<td><button class='btn btn-primary save-reason' id='reason_save" . $row->id . "'>Save</button> </td>";
                                    } else {
                                        echo "<td colspan='4'></td>";
                                    }

                                    echo "</tr>";
                                    $total += $row->stop_time;
                                }

                            }
                        } else {
                            echo "<tr><td colspan='7'>No faults</td></tr>";
                        }
                        echo "</table>";
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>



<div id="fault_data_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header" style="background-color: red; color: #fff;">
                <!--<button type="button" class="close" data-dismiss="modal">&times;</button>-->
                <h4 class="modal-title">FAULT INFORMATION</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <form name="fault_data_form" id="fault_data_form">
                            <?php
                            echo "<table class='table-bordered table table-stripped'>";
                            echo "<tr><td>Date & Time</td><td id='f_datetime'></td></tr>";
                            echo "<tr><td>Tag Name</td><td id='tag_name'></td></tr>";
                            echo "<tr><td>Fault Seconds</td><td id='f_seconds'></td></tr>";
                            /*echo "<tr><td>Reason</td><td id='f_reason'></td></tr>";
                            echo "<tr>";
                            echo "<td>Description</td>";
                            echo "<td><input class='form-control' name='f_description' id='f_description' type='text'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Action Taken</td>";
                            echo "<td><input class='form-control' name='action_taken' id='action_taken' type='text'></td>";
                            echo "</tr>";*/
                            echo "</table>";
                            ?>
                            <input type="hidden" name="action" value="save_reason">
                            <input type="hidden" name="fault_id" id="fault_id">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <!--<button type="button" class="btn btn-primary" id="reason_save">Save</button>-->
                <button type="button" class="btn btn-primary" id="cancel_fault_reason_modal" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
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

        if($(".amount-over").length > 0)
        {
            var tr = $(".amount-over").first();
            var fault_id = tr.data('fault');
            $("#fault_id").val(fault_id);

            var fault_date = tr.find('.f_date').text();
            $("#f_datetime").text(fault_date);

            var fault_part = tr.find('.f_part').text();
            $("#tag_name").text(fault_part);

            var fault_time = tr.find('.f_time').text();
            $("#f_seconds").text(fault_time);

            var fault_type = tr.data('fault_type');
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {fault_type:fault_type, zone:'<?php echo $graph_zone; ?>', action:'get_fault_reason'},
                dataType: 'html'
            }).done(function (html) {
                $("#f_reason").html(html);
            });

            $("#fault_data_modal").modal();
        }

        $('.zone-select').find('li').click(function() {
            $('#selected_zone').html($(this).html());
            var zone = $(this).data('zone');
            $('#select_zone').attr('data-zone', zone);
            $("#graph_zone").val(zone);
            $("#graph_form").submit();
        });

        $('.shift-select').find('li').click(function() {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").submit();

        });

        $(".view-kind-chart").on('click', function () {
            $("#faultchart").toggle();
        });

        var data = JSON.parse('<?php echo $graph_data; ?>');
        var graphDate = '<?php echo $graph_date; ?>';
        var zone = '<?php echo $graph_zone; ?>';

        var dateString = graphDate.split('-');
        graphDate = dateString[2] + '-' + dateString[1] + '-' + dateString[0];

        var key = 0;
        var fault_chart_data = [];
        var guides = [];
        for(var i=0; i<data.options.length; i++){
            fault_chart_data[key] = {
                'category' : data.options[i].name + "-count",
                'value' : data.options[i].count,
                "quarter": "Count",
                "date": graphDate,
                "color": "#FF0000",
            };
            key++;

            fault_chart_data[key] = {
                'category' : data.options[i].name + "-time",
                'value' : data.options[i].time,
                "quarter": "Time",
                "date": graphDate,
                "color": "#2d2d2d",
            };
            key++;

            guides[i] = {
                "category": data.options[i].name + "-count",
                "toCategory": data.options[i].name + "-time",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": data.options[i].name.toUpperCase()
            }
        }

        if(zone == "d") {
            var chart = AmCharts.makeChart( "chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "No Work and SPS Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": "#47679b"
                    }
                ],
                "dataProvider": [ {
                    "kind": "NW Count",
                    "value": data.nw_count,
                    "date": graphDate,
                    "color": "#FF0000"
                }, {
                    "kind": "NW Time",
                    "value": data.nw_time,
                    "date": graphDate,
                    "color": "#2d2d2d"
                }, {
                    "kind": "SPS Count",
                    "value": data.sps_count,
                    "date": graphDate,
                    "color": "#FF0000"
                }, {
                    "kind": "SPS Time",
                    "value": data.sps_time,
                    "date": graphDate,
                    "color": "#2d2d2d"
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
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value",
                    "dateField": "date",
                    "colorField": "color"
                } ],
                "chartCursor": {
                    "categoryBalloonEnabled": false,
                    "cursorAlpha": 0,
                    "zoomable": false
                },
                "categoryField": "kind",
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
        } else {

            var chart = AmCharts.makeChart( "chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "No Work and SPS Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": "#47679b"
                    }
                ],
                "dataProvider": [ {
                    "kind": "NW Count",
                    "value": data.nw_count,
                    "date": graphDate,
                    "color": "#FF0000",
                }, {
                    "kind": "NW Time",
                    "value": data.nw_time,
                    "date": graphDate,
                    "color": "#2d2d2d",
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
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value",
                    "dateField": "date",
                    "colorField": "color"
                } ],
                "chartCursor": {
                    "categoryBalloonEnabled": false,
                    "cursorAlpha": 0,
                    "zoomable": false
                },
                "categoryField": "kind",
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
        }

        var faultchart = AmCharts.makeChart( "faultchart", {
            "type": "serial",
            "theme": "light",
            "titles": [
                {
                    "text": "NW Fault Kind, Date: " + graphDate,
                    "size": 15,
                    "color": "#47679b"
                }
            ],
            "dataProvider": fault_chart_data,
            "gridAboveGraphs": true,
            "startDuration": 1,
            "graphs": [ {
                "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                "fillAlphas": 0.8,
                "lineAlpha": 0.2,
                "type": "column",
                "valueField": "value",
                "dateField": "date",
                "colorField": "color"
            } ],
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

        } );


        $("#loading").fadeOut();
        $("#main_div").fadeIn();


    });




</script>
</html>
