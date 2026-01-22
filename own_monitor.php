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



//Get Trend Value of time and count
$time_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'time_trend' AND set_zone='{$graph_zone}'";
$time_trend_res = $db->query($time_trend_query);
$time_trend_obj = mysqli_fetch_object($time_trend_res);

if($time_trend_obj) {
    $time_trend = $time_trend_obj->set_value;
} else {
    $time_trend = 40;
}

$count_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'count_trend' AND set_zone='{$graph_zone}'";
$count_trend_res = $db->query($count_trend_query);
$count_trend_obj = mysqli_fetch_object($count_trend_res);

if($count_trend_obj) {
    $count_trend = $count_trend_obj->set_value;
} else {
    $count_trend = 15;
}

/////////////////////////////////////////////

$page_index = "live";

if($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
} else {
    $page_index = "history";
}


$filter_count = "time";
$filter_time = "shift";

if(isset($_POST['filter_count'])) {
    $filter_count = $_POST['filter_count'];
}

if(isset($_POST['filter_time'])) {
    $filter_time = $_POST['filter_time'];
}


if($shift == "shift1&2") {
    $small_data = get_own_graph_data1($graph_date, "shift2", $graph_zone, $filter_count, $filter_time);
    //$graph_data = get_own_graph_data($graph_date, "shift1&2", $graph_zone, $filter_count, $filter_time);
    //$view_data = json_decode($graph_data);

} else {
    $small_data = get_own_graph_data1($graph_date, $shift, $graph_zone, $filter_count, $filter_time);
    //$graph_data = get_own_graph_data($graph_date, $shift, $graph_zone, $filter_count, $filter_time);

}

$view_data = json_decode($small_data);

$page_name = "Own Fault Page";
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
    .andon {
        width: 60%;
        background-color: #fff;
        height: 30px;margin: 0 auto;
        border-bottom-left-radius: 15px;
        border-bottom-right-radius: 15px;
        text-align: center;
        padding: 5px;
        font-weight: bold
    }

    .andon-title {
        width: 33%;
        color: #fff;
        text-align: center;
        font-size: 12px;
        font-weight: bold;
        padding-top: 5px;
    }

    .andon-content {
        background-color: #fff;
        color:#000;
        height: 30px;
        text-align: center;
    }
</style>
<style>
    .graph-div {
        border: 1px solid #585858; border-radius: 5px; height: 210px; width: 98%; margin: 0 auto; background-color: #fff;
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
                    <div class="col-md-3">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date" id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker" data-date-end-date="0d">
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="graph_zone" id="graph_zone"  value="<?php echo $graph_zone;?>">
                        <input type="hidden" name="filter_count" id="filter_count" value="<?php echo $filter_count; ?>">
                        <input type="hidden" name="filter_time" id="filter_time" value="<?php echo $filter_time; ?>">
                        <button type="submit" class="btn btn-primary">Load Date</button>
                    </div>
                </form>
                <div class="col-md-3">
                    <strong>SELECT ZONE:</strong>&nbsp;&nbsp;
                    <!--<input type="text" style="width: 150px; display: inline-block" class="form-control" value="ZONE D">-->
                    <div id='select_zone' data-zone="<?php echo $graph_zone;?>" class="btn-group zone-select" style='width: 120px;'>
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
                            <li data-zone="a&b"><a href="#">Zone A&B</a></li>
                            <li data-zone="c"><a href="#">Zone C</a></li>
                            <li data-zone="d"><a href="#">Zone D</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-3">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift;?>' class="btn-group shift-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift;?></span>&nbsp;&nbsp;<span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-shift="shift1&2"><a href="#">SHIFT 1&2</a></li>
                            <li data-shift="shift1"><a href="#">SHIFT 1</a></li>
                            <li data-shift="shift2"><a href="#">SHIFT 2</a></li>
                        </ul>
                    </div>
                </div>
            </div>


            <div class="row" style="padding: 10px 0px;" id="main_div">
                <div class="col-md-12">
                    <div class="col-md-2">
                        <h3>Filter & Sort</h3>
                    </div>
                    <div class="col-md-4" style="padding-top: 10px;">
                        <select class="form-control filter-select" id="count_time">
                            <?php
                            if($filter_count == "count") {
                                echo '  <option value="count" selected>Red Count</option>
                                <option value="time">Red Time</option>
                                <option value="yellow_count">Yellow Count</option>';
                            } else if($filter_count == "time") {
                                echo '  <option value="count">Red Count</option>
                                <option value="time" selected>Red Time</option>
                                <option value="yellow_count">Yellow Count</option>';
                            } else {
                                echo '  <option value="count">Red Count</option>
                                <option value="time">Red Time</option>
                                <option value="yellow_count" selected>Yellow Count</option>';
                            }
                            ?>

                        </select>
                    </div>
                    <div class="col-md-4" style="padding-top: 10px;">
                        <select class="form-control filter-select" id="time_kind">
                            <?php
                            if($filter_time == "shift") {
                                echo '  <option value="shift" selected>Full shift</option>
                                <option value="30mins">Last 30 minutes</option>
                                <option value="2hours">Last 2 hours</option>';
                            } else if($filter_time == "30mins") {
                                echo '  <option value="shift">Full shift</option>
                                <option value="30mins" selected>Last 30 minutes</option>
                                <option value="2hours">Last 2 hours</option>';
                            } else {
                                echo '  <option value="shift">Full shift</option>
                                <option value="30mins">Last 30 minutes</option>
                                <option value="2hours" selected>Last 2 hours</option>';
                            }
                            ?>


                        </select>
                    </div>
                </div>
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div style="width: 100%; padding: 20px;">
                        <table class="table table-bordered opr-table"  style="border-collapse: separate; border-spacing: 0px 10px;">
                            <thead>
                            <tr>
                                <th style="width: 100px;">Andon#</th>
                                <th>Stop Time</th>
                                <th>Stop Count</th>
                                <th>Yellow Count</th>
                                <?php
                                if($graph_zone == 'a&b') {
                                    echo '<th>Machine Count</th>';
                                }
                                ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            foreach($view_data as $key => $data){
                                if($graph_zone == 'a&b') {
                                    echo '<tr>';
                                    echo '<td style="width: 100px;background-color: #373951; color:#fff;"><a href="andon_red.php" style="color: #fff;">'.$key.'</a></td>';
                                    echo '<td style="background-color: #eef0f0; width: 24%; cursor:pointer;" class="graph-td" id="td_time_'.$key.'" >';
                                    echo '<div class="graph-div" id="time_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '<td style="background-color: #eef0f0; width: 24%; cursor:pointer;" class="graph-td" id="td_count_'.$key.'" >';
                                    echo '<div class="graph-div" id="count_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '<td style="background-color: #eef0f0; width: 24%; cursor:pointer;" class="graph-td" id="td_yellow_'.$key.'" >';
                                    echo '<div class="graph-div" id="yellow_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '<td style="background-color: #eef0f0; width: 24%; cursor:pointer;" class="graph-td" id="td_machine_'.$key.'" >';
                                    echo '<div class="graph-div" id="machine_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '</tr>';
                                } else{
                                    echo '<tr>';
                                    echo '<td style="width: 100px;background-color: #373951; color:#fff;">'.$key.'</td>';
                                    echo '<td style="background-color: #eef0f0; width: 32%; cursor:pointer;" class="graph-td" id="td_time_'.$key.'" >';
                                    echo '<div class="graph-div" id="time_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '<td style="background-color: #eef0f0; width: 32%; cursor:pointer;" class="graph-td" id="td_count_'.$key.'" >';
                                    echo '<div class="graph-div" id="count_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '<td style="background-color: #eef0f0; width: 32%; cursor:pointer;" class="graph-td" id="td_yellow_'.$key.'" >';
                                    echo '<div class="graph-div" id="yellow_'.$key.'"></div>';
                                    echo '</td>';
                                    echo '</tr>';
                                }

                            }

                            ?>
                            </tbody>
                        </table>
                    </div>


                    <div class="col-md-12" style="width: 100%;padding: 20px;">
                        <h3>Own Fault List</h3>
                        <?php
                        if ($shift == "shift1&2")
                            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type = 'man_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                        else
                            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'man_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                        $result = $db->query($query);
                        $count = mysqli_num_rows($result);
                        echo "<table class='table-bordered table table-stripped'>";
                        echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                        if ($count > 0) {
                            while ($row = mysqli_fetch_object($result)) {
                                if($row->stop_time > $own_fault_amount && $row->reason == "") {
                                    echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='man_fault'>";
                                } else {
                                    echo "<tr>";
                                }
                                echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                echo "<td class='f_part'>" . $row->part_name . "</td>";
                                echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                                if ($row->stop_time > $own_fault_amount) {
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

<div id="graph_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg" style="min-width: 1200px">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Andon Fault Graph</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <select class="form-control" id="shift_range" name="shift_range">
                            <option value="0">Current Shift</option>
                            <option value="2">2 Shift</option>
                            <option value="4">4 Shift</option>
                            <option value="6">6 Shift</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <div style="width: 100%; height: 400px;" id="large_graph"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
            </div>
        </div>
        <input type="hidden" id="cat" name="cat">
        <input type="hidden" id="kind" name="kind">
    </div>
</div>

<div class="my-alert alert alert-success" id="success-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="alert_title">Success! </strong>
    <span id="alert_message">Saved successfully.</span>
</div>

<div class="my-alert alert alert-danger" id="fault-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="fault_title">No Data! </strong>
    <span id="fault_message">No machines associated or no machine data.</span>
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

        $(".filter-select").on('change', function () {
            var count = $("#count_time").val();
            var time = $("#time_kind").val();

            $("#filter_count").val(count);
            $("#filter_time").val(time);

            $("#graph_form").submit();

        });

        var zone = '<?php echo $graph_zone; ?>';

        var small_data = JSON.parse('<?php echo $small_data; ?>');

        $(document).find(".graph-div").each(function () {

            var id = $(this).attr('id');
            var colour1 = "#257bba";
            var colour2 = "#ed1d24";
            var colour3 = "#dfd823";
            var colour4 = "#4a4a4a";
            var chartData = [];

            var cat = id.replace('time_', '').replace('count_', '').replace('yellow_','').replace('machine_', '');

            var kind = id.replace('_'+cat, '');

            for (var andon in small_data) {

                if(andon == cat) {
                    chartData = small_data[andon];
                }
            }



            if(kind == "time") {
                var chart = AmCharts.makeChart( id, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": chartData,
                    "mouseWheelZoomEnabled": true,
                    "valueAxes": [ {
                        "autoGridCount":false,
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0,
                        "gridCount": 5,
                        "maximum":100
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "time",
                        "lineColor": colour1
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "d_time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20,
                        "autoGridCount": false,
                        "gridCount": 20
                    },
                    "export": {
                        "enabled": true
                    }

                } );
            } else if(kind == "count"){
                var chart = AmCharts.makeChart( id, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": chartData,
                    "mouseWheelZoomEnabled": true,
                    "valueAxes": [ {
                        "autoGridCount":false,
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0,
                        "gridCount": 5,
                        "maximum":5
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "count",
                        "lineColor": colour2
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "d_time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20,
                        "autoGridCount": false,
                        "gridCount": 20
                    },
                    "export": {
                        "enabled": true
                    }

                } );
            } else if(kind == "yellow"){
                var chart = AmCharts.makeChart( id, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": chartData,
                    "mouseWheelZoomEnabled": true,
                    "valueAxes": [ {
                        "autoGridCount":false,
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0,
                        "gridCount": 5,
                        "maximum":5
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "yellow",
                        "lineColor": colour3
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "d_time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20,
                        "autoGridCount": false,
                        "gridCount": 20
                    },
                    "export": {
                        "enabled": true
                    }

                } );
            } else {
                var chart = AmCharts.makeChart( id, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": chartData,
                    "mouseWheelZoomEnabled": true,
                    "valueAxes": [ {
                        "autoGridCount":false,
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0,
                        "gridCount": 5,
                        "maximum":5
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "machine",
                        "lineColor": colour4
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "d_time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20,
                        "autoGridCount": false,
                        "gridCount": 20
                    },
                    "export": {
                        "enabled": true
                    }

                } );
            }


        });


        $(".graph-td").on('click', function () {
            var id = $(this).attr('id');
            var colour1 = "#257bba";
            var colour2 = "#ed1d24";
            var colour3 = "#dfd823";
            var colour4 = "#4a4a4a";
            var chartData = [];

            var cat = id.replace('td_time_', '').replace('td_count_', '').replace('td_yellow_', '').replace('td_machine_', '');
            var kind = id.replace('_'+cat, '');

            $("#cat").val(cat);
            $("#kind").val(kind);

            var shift_range = 0;

            $("#shift_range").val(0);

            var form = $("#graph_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data : form.serialize() + "&cat="+cat+"&kind="+kind+"&action=own_monitor_graph&shift_range="+shift_range
            }).done(function (g_data) {
                chartData = JSON.parse(g_data);

                if(kind == "td_time") {
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":100
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "time",
                            "lineColor": colour1
                        },{
                            "id": "graph2",
                            "balloonText": "<span style='font-size:12px;'>[[category]]<br><span style='font-size:20px;'>[[description]]</span> </span>",
                            "bullet": "round",
                            "lineThickness": 3,
                            "bulletSize": 7,
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "useLineColorForBulletBorder": true,
                            "bulletBorderThickness": 3,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "descriptionField": "taken",
                            "valueField": "fault_time",
                            "dashLengthField": "dashLengthLine"
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                } else if(kind == "td_count"){
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":5
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "count",
                            "lineColor": colour2
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                } else if(kind == "td_yellow"){
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":5
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "yellow",
                            "lineColor": colour3
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                } else {
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":5
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "machine",
                            "lineColor": colour4
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                }
                $("#graph_modal").modal();
            });


        });

        $("#shift_range").on('change', function () {
            var cat = $("#cat").val();
            var kind = $("#kind").val();
            var shift_range = $(this).val();
            var colour1 = "#257bba";
            var colour2 = "#ed1d24";
            var chartData = [];
            var form = $("#graph_form");

            $.ajax({
                url: "actions.php",
                method: "post",
                data : form.serialize() + "&cat="+cat+"&kind="+kind+"&action=own_monitor_graph&shift_range="+shift_range
            }).done(function (g_data) {
                chartData = JSON.parse(g_data);

                if(kind == "td_time") {
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":100
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "time",
                            "lineColor": colour1
                        },{
                            "id": "graph2",
                            "balloonText": "<span style='font-size:12px;'>[[category]]<br><span style='font-size:20px;'>[[description]]</span> </span>",
                            "bullet": "round",
                            "lineThickness": 3,
                            "bulletSize": 7,
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "useLineColorForBulletBorder": true,
                            "bulletBorderThickness": 3,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "descriptionField": "taken",
                            "valueField": "fault_time",
                            "dashLengthField": "dashLengthLine"
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                } else if(kind == "td_count"){
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":5
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "count",
                            "lineColor": colour2
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                } else if(kind == "td_yellow"){
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":5
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "yellow",
                            "lineColor": colour3
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                } else {
                    var chart = AmCharts.makeChart( "large_graph", {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": chartData,
                        "valueAxes": [ {
                            "autoGridCount":false,
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0,
                            "gridCount": 5,
                            "maximum":5
                        } ],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [ {
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "machine",
                            "lineColor": colour4
                        } ],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "d_time",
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
                }

            });


        });

    });
</script>
</html>
