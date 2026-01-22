<?php

require_once("./config/config.php");
require_once("functions.php");

// Get Live graph date and shift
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

$page_name = "Andon Live";
$page_index = "live";

if ($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
    $page_name = "Andon Live";
} else {
    $page_index = "history";
    $page_name = "Andon History";
}


if ($shift == "shift1&2") {
    if ($graph_date == $live_date) {
        $box_array = array();

        if ($live_shift == "shift1") {
            $graph_data1 = json_decode(get_live_data($graph_date, "shift1", $graph_zone), true);
            $graph_data2 = json_decode(get_live_data($graph_date, "shift2", $graph_zone), true);
        } else {
            $graph_data1 = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'graph'), true);
            $graph_data2 = json_decode(get_live_data($graph_date, "shift2", $graph_zone), true);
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

        $graph_data1 = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'graph'), true);
        $graph_data2 = json_decode(get_history_data($graph_date, "shift2", $graph_zone, 'graph'), true);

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
        
        $graph_data = get_live_data($graph_date, $shift, $graph_zone);
    } else {
       
        $graph_data = get_history_data($graph_date, $shift, $graph_zone, 'graph');
        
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
                <div class="col-md-4">
                    <strong>SELECT ZONE:</strong>&nbsp;&nbsp;
                    <div id='select_zone' data-zone='d' class="btn-group zone-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_zone' style="text-transform: uppercase">Zone <?php echo $graph_zone; ?></span>&nbsp;&nbsp;<span
                                    class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-zone="a&b"><a href="#">ZONE A&B</a></li>
                            <li data-zone="c"><a href="#">ZONE C</a></li>
                            <li data-zone="d"><a href="#">ZONE D</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift; ?>' class="btn-group shift-select"
                         style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift; ?></span>&nbsp;&nbsp;<span
                                    class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-shift="shift1&2"><a href="#">SHIFT 1&2</a></li>
                            <li data-shift="shift1"><a href="#">SHIFT 1</a></li>
                            <li data-shift="shift2"><a href="#">SHIFT 2</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="row" style="padding: 10px 0px;">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div style="width:100%;padding: 10px;" class="row">
                        <div class="col-md-2"
                             style="height:40px; margin:10px;padding:10px;background-color: #373950; color: #fff">
                            <div style="width: 65%; text-transform: uppercase;dding-top: 10px; float: left;">Daily OPR Result
                            </div>
                            <div style="width: 100px;margin: -12px -15px 0px 0px;font-size: 24px;
                                        background-color: #8eae4b;padding: 05px 1px 5px 15px;float: right;"
                                 id="daily_opr"></div>
                        </div>
                        <div class="col-md-2"
                             style="height:40px;  margin:10px;padding: ;background-color: #373950; color: #fff">
                            <div style="width: 65%; text-transform: uppercase;padding-top: 10px;float: left;">Last 15" OPR Result</div>
                            <div style="width: 100px;margin: -2px -15px 0px 0px;font-size: 24px;background-color: #8eae4b;padding: 5px 1px 5px 15px;float: right;"
                                 id="last15_opr"></div>
                        </div>
                        <div class="col-md-2"
                             style="height:40px;  margin:10px;padding: ;background-color: #373950; color: #fff">
                            <div style="width: 65%; text-transform: uppercase;padding-top: 10px;float: left;">Build Amount</div>
                            <div style="width: 100px;margin: -2px -15px 0px 0px;font-size: 24px;background-color: #8eae4b;padding: 5px 1px 5px 15px;float: right;"
                                 id="build_amount">000</div>
                        </div>
                        <div class="topbtn" id="topbtn">

                            <button class='btn btn-danger2 mf_add_button main-button-last'>Add Change Point</button>
                            <button type="button" class="btn btn-warning main-button-last" data-toggle="modal"
                                    data-target="#defects_modal">Defects
                            </button>
                        </div>
                    </div>

                    <div style="text-align: ; width: 100%;padding:0px;">

                        <a type="button" class="btn btn-primary main-button">
                            <span class="main-button-span">Total Time:</span>
                            <span class="main-button-span2" id="total_faults_time"></span>
                        </a>
                        <button type="button" class="btn btn-primary main-button nw-button">
                            <span class="main-button-span">NW Time:</span>
                            <span class="main-button-span2" id="nw_time"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button fw-button">
                            <span class="main-button-span">FW Time:</span>
                            <span class="main-button-span2" id="fw_time"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button own-button">
                            <span class="main-button-span">Own Time:</span>
                            <span class="main-button-span2" id="man_time"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button other_button">
                            <?php
                            if ($graph_zone == 'a&b') {
                                echo '<span class="main-button-span">Machine:</span>';
                            } else {
                                echo '<span class="main-button-span">Other:</span>';
                            }
                            ?>
                            <span class="main-button-span2" id="other_time"></span>
                        </button>
                    </div>

                    <div style="text-align: ; width: 100%;padding: 0px;">
                        <a type="button" class="btn btn-primary main-button">
                            <span class="main-button-span">Total Faults:</span>
                            <span class="main-button-span2" id="total_faults_count"></span>
                        </a>
                        <button type="button" class="btn btn-primary main-button nw-button">
                            <span class="main-button-span">NW Line Stops:</span>
                            <span class="main-button-span2" id="nw_count"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button fw-button">
                            <span class="main-button-span">FW Lines Stops:</span>
                            <span class="main-button-span2" id="fw_count"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button own-button">
                            <span class="main-button-span">Own Lines Stops:</span>
                            <span class="main-button-span2" id="man_count"></span></button>
                        <button type="button" class="btn btn-primary main-button other_button">
                            <?php
                            if ($graph_zone == 'a&b') {
                                echo '<span class="main-button-span">Machine:</span>';
                            } else {
                                echo '<span class="main-button-span">Other:</span>';
                            }
                            ?>
                            <span class="main-button-span2" id="other_count">0</span>

                    </div>
                    <div class="stopbtn" id="stopbtn">
                        <form id="stop_form">
                            <?php
                            //Get Stop time
                            $stop_time = $current;
                            $stop_time_id = 0;
                            $query = "SELECT * FROM {$tblStops} WHERE graph_date='{$graph_date}' AND graph_shift='{$shift}' AND graph_zone='{$graph_zone}'";
                            $result = $db->query($query);
                            $row = mysqli_fetch_object($result);
                            if ($row) {
                                $stop_time = $row->stop_time;
                                $stop_time_id = $row->id;
                            }
                            ?>
                            <?php
                            if ($shift != 'shift1&2' && $page_index == "live") {
                                if ($stop_time_id > 0) {
                                    echo '<button type="button" class="btn btn-danger3" id="reset_button">Restart</button>&nbsp;&nbsp;';
                                } else {
                                    echo '<button type="button" class="btn btn-danger3" id="stop_button">Stop</button>&nbsp;&nbsp;';
                                }
                                ?>

                                <input type="hidden" name="action" value="update_stop_time">
                                <input type="hidden" id="stop_id" name="stop_id" value="<?php echo $stop_time_id; ?>">
                                <input type="hidden" id="stop_time" name="stop_time" value="<?php echo $stop_time; ?>">
                                <input type="hidden" id="s_date" name="s_date" value="<?php echo $graph_date; ?>">
                                <input type="hidden" id="s_shift" name="s_shift" value="<?php echo $shift; ?>">
                                <input type="hidden" id="s_zone" name="s_zone" value="<?php echo $graph_zone; ?>">
                                <span id="stop_time_change" style="cursor: pointer"><?php if ($stop_time != $current) {
                                        echo date('d-m-Y H:i:s', strtotime($stop_time));
                                    } ?></span>
                                <?php
                            } else {
                                if (isset($stop_time) && !empty($stop_time)) {
                                    echo '<button type="button" class="btn btn-danger3">Stop Time</button>&nbsp;&nbsp;';
                                    echo date('d-m-Y H:i:s', strtotime($stop_time));
                                }
                            }
                            ?>
                        </form>
                    </div>
                    <div style="text-align: left; padding-right: 50px;">
                        <div class="col-md-5" style="padding-top: ; font-size: 14px;text-align: left;">
                            <div style="width: 30px; height: 10px; background-color: #92b24f; display: inline-block "></div>
                            Target @ 100%
                            &nbsp;&nbsp;
                            <div style="width: 30px; height: 10px; background-color: #5071b8; display: inline-block "></div>
                            Target @ 96%
                            &nbsp;&nbsp;
                            <div style="width: 30px; height: 10px; background-color: #ff0000; display: inline-block "></div>
                            Actual
                        </div>
                    </div>

                    <div id="chartdiv" style="height: 540px;"></div>

                    <div style="margin-top: 50px;">
                        <ul class="nav nav-tabs">
                            <li class="active"><a data-toggle="tab" href="#all_fault">ALL</a></li>
                            <li><a data-toggle="tab" href="#defects">Defects</a></li>
                            <li><a data-toggle="tab" href="#change_point">Change Point</a></li>
                            <li><a data-toggle="tab" href="#own_faults">Own</a></li>
                            <li><a data-toggle="tab" href="#fw_faults">FW</a></li>
                            <li><a data-toggle="tab" href="#nw_faults">NW & SPS</a></li>
                            <?php
                            if ($graph_zone == 'a&b') {
                                echo '<li><a data-toggle="tab" href="#machine_faults">Machine</a></li>';
                            }
                            ?>
                        </ul>
                    </div>
                    <div class="tab-content">
                        <div id="all_fault" class="tab-pane fade in active">
                            <h3>All Fault List</h3>
                            <div id="error_list" style="margin-bottom: 10px;">
                                <?php
                                echo "<h4>Defects List</h4>";
                                echo '<table class="table table-bordered">
                                        <thead>
                                            <tr  style=\'background: #eae8e8\'>
                                                <th>Supplier</th>
                                                <th>Engine Number</th>
                                                <th>Type</th>
                                                <th>Whats the defect</th>
                                                <th>How Required</th>
                                                <th>Who</th>
                                                <th>Overcheck</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>';

                                $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' ORDER BY created_at DESC ";
                                $defect_res = $db->query($defect_query);
                                $num_rows = mysqli_num_rows($defect_res);
                                if ($num_rows > 0) {
                                    while ($row = mysqli_fetch_object($defect_res)) {
                                        echo '<tr>';
                                        echo '<td>' . $row->supplier . '</td>';
                                        echo '<td>' . $row->engine_number . '</td>';

                                        if (!$row->type)
                                            $row_type = 0;
                                        else
                                            $row_type = $row->type;

                                        //Type
                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                        $result = $db->query($query);
                                        $type = mysqli_fetch_object($result);
                                        if ($type)
                                            echo '<td>' . $type->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo '<td>' . $row->description . '</td>';
                                        echo '<td>' . $row->repaired . '</td>';

                                        //Who
                                        if (!$row->who)
                                            $row_who = 0;
                                        else
                                            $row_who = $row->who;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                        $result = $db->query($query);
                                        $who = mysqli_fetch_object($result);
                                        if ($who)
                                            echo '<td>' . $who->set_value . '</td>';
                                        else
                                            echo '<td></td>';

                                        //Overcheck

                                        if (!$row->over_check)
                                            $row_over_check = 0;
                                        else
                                            $row_over_check = $row->over_check;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                        $result = $db->query($query);
                                        $over_check = mysqli_fetch_object($result);
                                        if ($over_check)
                                            echo '<td>' . $over_check->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo "<td><button class='btn btn-primary btn-xs def-edit' data-def='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs def-delete' data-def='" . $row->id . "'>Delete</button></td>";
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="8" style="text-align: center; padding: 10px 0px;">No Defects</td></tr>';
                                }

                                echo '</table>';

                                if ($shift == "shift1&2") {
                                    echo "<h3>Shift 1</h3>";
                                    get_error_list($graph_date, "shift1", $graph_zone);
                                    echo "<h3>Shift2</h3>";
                                    get_error_list($graph_date, "shift2", $graph_zone);
                                } else {
                                    get_error_list($graph_date, $shift, $graph_zone);
                                }


                                ?>
                            </div>
                        </div>

                        <div id="defects" class="tab-pane fade">
                            <h3>Defects</h3>
                            <div id="error_list" style="margin-bottom: 10px;">
                                <?php
                                echo '<table class="table table-bordered">
                                        <thead>
                                            <tr style=\'background: #eae8e8;\'>
                                                <th>Supplier</th>
                                                <th>Engine Number</th>
                                                <th>Type</th>
                                                <th>Whats the defect</th>
                                                <th>How Required</th>
                                                <th>Who</th>
                                                <th>Overcheck</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>';

                                $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' ORDER BY created_at DESC ";
                                $defect_res = $db->query($defect_query);
                                $num_rows = mysqli_num_rows($defect_res);
                                if ($num_rows > 0) {
                                    while ($row = mysqli_fetch_object($defect_res)) {
                                        echo '<tr>';
                                        echo '<td>' . $row->supplier . '</td>';
                                        echo '<td>' . $row->engine_number . '</td>';

                                        if (!$row->type)
                                            $row_type = 0;
                                        else
                                            $row_type = $row->type;

                                        //Type
                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                        $result = $db->query($query);
                                        $type = mysqli_fetch_object($result);
                                        if ($type)
                                            echo '<td>' . $type->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo '<td>' . $row->description . '</td>';
                                        echo '<td>' . $row->repaired . '</td>';

                                        //Who
                                        if (!$row->who)
                                            $row_who = 0;
                                        else
                                            $row_who = $row->who;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                        $result = $db->query($query);
                                        $who = mysqli_fetch_object($result);
                                        if ($who)
                                            echo '<td>' . $who->set_value . '</td>';
                                        else
                                            echo '<td></td>';

                                        //Overcheck

                                        if (!$row->over_check)
                                            $row_over_check = 0;
                                        else
                                            $row_over_check = $row->over_check;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                        $result = $db->query($query);
                                        $over_check = mysqli_fetch_object($result);
                                        if ($over_check)
                                            echo '<td>' . $over_check->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo "<td><button class='btn btn-primary btn-xs def-edit' data-def='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs def-delete' data-def='" . $row->id . "'>Delete</button></td>";
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="8" style="text-align: center; padding: 10px 0px;">No Defects</td></tr>';
                                }

                                echo '</table>';
                                ?>
                            </div>
                        </div>

                        <div id="change_point" class="tab-pane fade">
                            <h3>Change Point</h3>
                            <div id="error_list" style="margin-bottom: 10px;">
                                <?php
                                echo "<button class='btn btn-primary mf_add_button' style='margin-bottom: 10px;'>Add Change Point</button>";
                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>CP</th><th>Start Eng No</th><th>What</th><th>Who</th><th>Finish ENG No</th><th>Other Info</th><th></th></tr>";
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' AND g_zone='{$graph_zone}' ORDER BY reg_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' AND g_shift = '{$shift}' AND g_zone='{$graph_zone}' ORDER BY reg_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        echo "<tr>";
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->reg_datetime)) . "</td>";
                                        echo "<td>" . $row->cp . "</td>";
                                        echo "<td>" . $row->start_eng_no . "</td>";
                                        echo "<td>" . $row->what . "</td>";
                                        echo "<td>" . $row->who . "</td>";
                                        echo "<td>" . $row->finish_eng_no . "</td>";
                                        echo "<td>" . $row->other_info . "</td>";
                                        echo "<td><button class='btn btn-primary btn-xs cp-edit' data-cp='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs cp-delete' data-cp='" . $row->id . "'>Delete</button></td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8'>No Data</td></tr>";
                                }
                                echo "</table>";
                                ?>
                            </div>
                        </div>

                        <div id="own_faults" class="tab-pane fade">
                            <h3>Own Faults</h3>
                            <div id="error_list" style="margin-bottom: 10px;">
                                <?php
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type ='man_fault' AND zone='{$graph_zone}' ORDER BY fault_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone='{$graph_zone}' ORDER BY fault_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);

                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        if ($row->stop_time > $own_fault_amount && $row->reason == "") {
                                            echo "<tr style='background-color: #fedbdb;'>";
                                        } else {
                                            echo "<tr>";
                                        }
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                        echo "<td>" . $row->part_name . "</td>";
                                        echo "<td>" . $row->stop_time . " seconds</td>";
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
                                                    echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                    if($description['action_taken'])
                                                        echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='" . $description['action_taken'] . "'></td>";
                                                    else
                                                        echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                                } else{
                                                    echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                    echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                                }

                                            } else{
                                                echo "<td style='width: 15%'><input name='description_" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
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

                        <div id="fw_faults" class="tab-pane fade">
                            <h3>FW Faults</h3>
                            <div id="error_list" style="margin-bottom: 10px;">
                                <?php
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type = 'fw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);
                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        if ($row->stop_time > $own_fault_amount && $row->reason == "") {
                                            echo "<tr style='background-color: #fedbdb;'>";
                                        } else {
                                            echo "<tr>";
                                        }
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                        echo "<td>" . $row->part_name . "</td>";
                                        echo "<td>" . $row->stop_time . " seconds</td>";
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
                                                    echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                    if($description['action_taken'])
                                                        echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='" . $description['action_taken'] . "'></td>";
                                                    else
                                                        echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                                } else{
                                                    echo "<td style='width: 15%'><input name='description_" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                    echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                                }

                                            } else{
                                                echo "<td style='width: 15%'><input name='description_" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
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

                        <div id="nw_faults" class="tab-pane fade">
                            <h3>NW & SPS Faults</h3>
                            <div id="error_list" style="margin-bottom: 10px;">
                                <?php
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type ='nw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);

                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        if ($row->stop_time > $own_fault_amount && $row->reason == "") {
                                            echo "<tr style='background-color: #fedbdb;'>";
                                        } else {
                                            echo "<tr>";
                                        }
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                        echo "<td>" . $row->part_name . "</td>";
                                        echo "<td>" . $row->stop_time . " seconds</td>";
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
                                                    echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                    if($description['action_taken'])
                                                        echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='" . $description['action_taken'] . "'></td>";
                                                    else
                                                        echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                                } else{
                                                    echo "<td style='width: 15%'><input name='description_" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                    echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                                }

                                            } else{
                                                echo "<td style='width: 15%'><input name='description_" . $row->id . "' id='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 15%'><input name='action_taken_" . $row->id . "' id='action_taken_" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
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

                        <?php
                        if ($graph_zone == 'a&b') {
                            ?>

                            <div id="machine_faults" class="tab-pane fade">
                                <h3>Machine Faults</h3>
                                <div id="error_list" style="margin-bottom: 10px;">
                                    <?php
                                    if ($shift == "shift1&2")
                                        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type ='machine_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                    else
                                        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='machine_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";

                                    $result = $db->query($query);
                                    $count = mysqli_num_rows($result);

                                    echo "<table class='table-bordered table table-stripped'>";
                                    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='6'>Reason</th></tr>";
                                    if ($count > 0) {
                                        while ($row = mysqli_fetch_object($result)) {
                                            if ($row->stop_time > $own_fault_amount && $row->reason == "") {
                                                echo "<tr style='background-color: #fedbdb;'>";
                                            } else {
                                                echo "<tr>";
                                            }
                                            echo "<td>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                            echo "<td>" . $row->part_name . "</td>";
                                            echo "<td>" . $row->stop_time . " seconds</td>";
                                            if ($row->stop_time > $own_fault_amount) {
                                                echo "<td>";
                                                echo "<select class='form-control' id='reason" . $row->id . "'>";
                                                echo "<option disabled selected>[Select Reason]</option>";
                                                $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault' AND set_zone='{$graph_zone}'";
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
                                                $info = json_decode($row->description, true);
                                                echo "<td><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='" . $info['description'] . "' placeholder='Fault'></td>";
                                                echo "<td><input name='axis" . $row->id . "' id='axis" . $row->id . "' type='text' class='form-control' value='" . $info['axis'] . "' placeholder='Axis'></td>";
                                                echo "<td><input name='engine_number" . $row->id . "' id='engine_number" . $row->id . "' type='text' class='form-control' value='" . $info['engine_number'] . "' placeholder='Engine Number'></td>";
                                                echo "<td><input name='other" . $row->id . "' id='other" . $row->id . "' type='text' class='form-control' value='" . $info['other'] . "' placeholder='Other'></td>";
                                                echo "<td><button class='btn btn-primary save-reason' id='reason_save" . $row->id . "'>Save</button> </td>";

                                            } else {
                                                echo "<td colspan='6'></td>";
                                            }

                                            echo "</tr>";

                                        }
                                    } else {
                                        echo "<tr><td colspan='9'>No faults</td></tr>";
                                    }
                                    echo "</table>";
                                    ?>
                                </div>
                            </div>
                            <?php
                        }
                        ?>
                    </div>


                </div>
            </div>
        </div>
    </main>
    <!-- page-content" -->
    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>


<!-- Modal -->

<div id="defects_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Select Supplier and Own</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <label>Supplier</label>
                        <select class="form-control supplier" id="supplier" name="supplier">
                            <option value="0" selected disabled>[Select]</option>
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_dropdown' AND set_zone='{$graph_zone}'";
                            $fault_result = $db->query($fault_query);
                            while ($row = mysqli_fetch_array($fault_result)) {
                                if ($row['set_value'] == $defect_supplier)
                                    echo "<option selected>" . $row['set_value'] . "</option>";
                                else
                                    echo "<option>" . $row['set_value'] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" id="close_defect" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div id="defects_data_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Enter Fault</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <form name="defect_form" id="defect_form">
                            <table class="table">
                                <tbody>
                                <tr id="supplier_tr" style="display: none;">
                                    <td>Supplier</td>
                                    <td>
                                        <select class="form-control supplier" name="defect_supplier">
                                            <option value="0" selected disabled>[Select]</option>
                                            <?php
                                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_dropdown' AND set_zone='{$graph_zone}'";
                                            $fault_result = $db->query($fault_query);
                                            while ($row = mysqli_fetch_array($fault_result)) {
                                                echo "<option>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Engine Number</td>
                                    <td><input class="form-control" id="engine_number" name="engine_number"></td>
                                </tr>
                                <tr>
                                    <td>Type</td>
                                    <td>
                                        <select name="type" id="type" class="form-control">
                                            <option selected disabled>[Select Type]</option>
                                            <?php
                                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_type' AND set_zone='{$graph_zone}'";
                                            $result = $db->query($query);
                                            while ($row = mysqli_fetch_array($result)) {
                                                echo "<option value='" . $row['id'] . "'>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Whats the defect</td>
                                    <td><input class="form-control" name="description" id="description"></td>
                                </tr>
                                <tr>
                                    <td>How Repaired</td>
                                    <td><input class="form-control" name="repaired" id="repaired"></td>
                                </tr>
                                <tr>
                                    <td>Who</td>
                                    <td>
                                        <select name="def_who" id="def_who" class="form-control">
                                            <option selected disabled>[Select Type]</option>
                                            <?php
                                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_who' AND set_zone='{$graph_zone}'";
                                            $result = $db->query($query);
                                            while ($row = mysqli_fetch_array($result)) {
                                                echo "<option value='" . $row['id'] . "'>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Overcheck</td>
                                    <td>
                                        <select name="over_check" id="over_check" class="form-control">
                                            <option selected disabled>[Select Type]</option>
                                            <?php
                                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_overcheck' AND set_zone='{$graph_zone}'";
                                            $result = $db->query($query);
                                            while ($row = mysqli_fetch_array($result)) {
                                                echo "<option value='" . $row['id'] . "'>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                </tbody>
                            </table>

                            <table class="table table-bordered">
                                <thead>
                                <tr>
                                    <th>Engine Number</th>
                                    <th>Type</th>
                                    <th>Whats the defect</th>
                                    <th>How Repaired</th>
                                    <th>Who</th>
                                    <th>Overcheck</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' AND g_zone ='{$graph_zone}' ORDER BY created_at DESC ";
                                $defect_res = $db->query($defect_query);
                                while ($row = mysqli_fetch_object($defect_res)) {
                                    echo '<tr>';
                                    echo '<td>' . $row->engine_number . '</td>';

                                    if (!$row->type)
                                        $row_type = 0;
                                    else
                                        $row_type = $row->type;

                                    //Type
                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                    $result = $db->query($query);
                                    $type = mysqli_fetch_object($result);
                                    if ($type)
                                        echo '<td>' . $type->set_value . '</td>';
                                    else
                                        echo '<td></td>';
                                    echo '<td>' . $row->description . '</td>';
                                    echo '<td>' . $row->repaired . '</td>';

                                    //Who
                                    if (!$row->who)
                                        $row_who = 0;
                                    else
                                        $row_who = $row->who;

                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                    $result = $db->query($query);
                                    $who = mysqli_fetch_object($result);
                                    if ($who)
                                        echo '<td>' . $who->set_value . '</td>';
                                    else
                                        echo '<td></td>';

                                    //Overcheck

                                    if (!$row->over_check)
                                        $row_over_check = 0;
                                    else
                                        $row_over_check = $row->over_check;

                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                    $result = $db->query($query);
                                    $over_check = mysqli_fetch_object($result);
                                    if ($over_check)
                                        echo '<td>' . $over_check->set_value . '</td>';
                                    else
                                        echo '<td></td>';
                                    echo '</tr>';
                                }
                                ?>

                                </tbody>
                            </table>

                            <input type="hidden" name="action" value="defect_save">
                            <input type="hidden" name="defect_own" id="defect_own">
                            <input type="hidden" name="defect_id" id="defect_id">
                            <input type="hidden" name="d_shift" id="d_shift" value="<?php echo $shift; ?>">
                            <input type="hidden" name="d_date" id="d_date" value="<?php echo $graph_date; ?>">
                            <input type="hidden" name="d_zone" id="d_zone" value="<?php echo $graph_zone; ?>">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="defect_save">Save</button>
            </div>
        </div>
    </div>
</div>

<div id="mf_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">RED FAULT - ENTER DATA</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <form name="mf_form" id="mf_form">
                            <?php
                            echo "<table class='table-bordered table table-stripped'>";
                            echo "<tr><td>Date & Time</td><td><input class='form-control' name='reg_datetime' type='text' value='" . date('d-m-Y H:i:s') . "'></td></tr>";
                            echo "<tr><td>CP</td>";
                            echo "<td>";
                            echo "<select class='form-control' name='cp' id='cp'>";
                            echo "<option disabled selected>[Select CP]</option>";
                            $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'cp_dropdown' AND set_zone='{$graph_zone}'";
                            $option_result = $db->query($option_query);
                            while ($reason = mysqli_fetch_array($option_result)) {
                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                            }
                            echo "</select>";
                            echo "</td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Start ENG no</td>";
                            echo "<td><input class='form-control' name='start_eng_no' id='start_eng_no' type='number' step='1' min='0'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>What</td>";
                            echo "<td><input class='form-control' name='what' id='what'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Who</td>";
                            echo "<td>";
                            echo "<select class='form-control' id='who' name='who'>";
                            echo "<option disabled selected>[Who]</option>";
                            $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'who_dropdown' AND set_zone='{$graph_zone}'";
                            $option_result = $db->query($option_query);
                            while ($reason = mysqli_fetch_array($option_result)) {
                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                            }
                            echo "</select>";
                            echo "</td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Finish ENG no</td>";
                            echo "<td><input class='form-control' name='finish_eng_no' id='finish_eng_no' type='number' step='1' min='0'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Other Info</td>";
                            echo "<td><input name='other_info' id='other_info' type='text' class='form-control' value=''></td>";
                            echo "</tr>";
                            echo "</table>";
                            ?>
                            <input type="hidden" name="action" value="change_point_add">
                            <input type="hidden" name="g_zone" id="g_zone" value="<?php echo $graph_zone; ?>">
                            <input type="hidden" name="g_shift" id="g_shift" value="<?php echo $shift; ?>">
                            <input type="hidden" name="g_date" id="g_date" value="<?php echo $graph_date; ?>">
                            <input type="hidden" name="change_point_id" id="change_point_id">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="cp_save">Save</button>
            </div>
        </div>
    </div>
</div>

<div id="confirm_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure to save this data</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="confirm">Yes</button>
            </div>
        </div>
    </div>
</div>

<div id="stop_time_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <form id="update_stop_time_form">
                    Password : <input id="time_password" name="time_password" type="password" class="form-control"><br/>
                    Stop Time : <input name="stop_time" type="text" class="form-control"
                                       value="<?php echo date('d-m-Y H:i:s', strtotime($current)); ?>">
                    <input type="hidden" name="stop_id" value="<?php echo $stop_time_id; ?>">
                    <input type="hidden" name="action" value="update_stop_time">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="change_stop_time">Change</button>
            </div>
        </div>

    </div>
</div>

<div id="password_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <form id="reset_stop_time_form">
                    Password : <input id="reset_password" name="reset_password" type="password"
                                      class="form-control"><br/>
                    <input type="hidden" name="stop_id" value="<?php echo $stop_time_id; ?>">
                    <input type="hidden" name="action" value="reset_stop_time">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="reset_stop_time">Restart</button>
            </div>
        </div>

    </div>
</div>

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

<div id="fault_data_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header" style="background-color: red; color: #fff;">
                <!--<button type="button" class="close" data-dismiss="modal">&times;</button>-->
                <h4 class="modal-title">RED FAULT - Enter Data</h4>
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
                            echo "<tr><td>Reason</td><td id='f_reason'></td></tr>";
                            echo "<tr>";
                            echo "<td>Description</td>";
                            echo "<td><input class='form-control' name='f_description' id='f_description' type='text'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Action Taken</td>";
                            echo "<td><input class='form-control' name='action_taken' id='action_taken' type='text'></td>";
                            echo "</tr>";
                            echo "</table>";
                            ?>
                            <input type="hidden" name="action" value="save_reason">
                            <input type="hidden" name="fault_id" id="fault_id">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="reason_save">Save</button>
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
var liveGraphData;
var liveChartData;

    var    live_daily_opr;
    var    live_last15_opr;
    var    live_build_amount;
    var    live_graph_title;
    $(document).ready(function () {

        $(".other-member").select2();

        if ($(".amount-over").length > 0) {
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
                data: {fault_type: fault_type, zone: '<?php echo $graph_zone; ?>', action: 'get_fault_reason'},
                dataType: 'html'
            }).done(function (html) {
                $("#f_reason").html(html);
                $("#fault_data_modal").modal();
            });
        }


        $(window).scroll(function() {
            var winScrollTop = $(window).scrollTop();
            var winHeight = $(window).height();
            var floaterHeight = $('#floater').outerHeight(true);
            var fromBottom = 20;
            var top = winScrollTop + winHeight - floaterHeight - fromBottom;
            $('#floater').css({'top': top + 'px'});
        });

        var isPaused = false;
        var page_index = '<?php echo $page_index; ?>';


        var t = window.setInterval(function() {
            console.log("loading:"+page_index);
          /*  var stop_refresh_status = $("#stop_refresh_status").val();
            if (page_index == "live" && stop_refresh_status == "refresh") {

                if($("#f_description").is(":focus") || $("#action_taken").is(":focus")) {

                } else {
                    $("#graph_form").attr('action', '');
                    $("#graph_form").attr('target', '_self');
                    $("#graph_form").submit();
                }

            }
            */
            get_fault_boxes();
            
        /*    $.ajax({
		url: "http://ams.kerroumi.website/index-ajax.php#",
		success: function( data ) {
		//	alert( 'Your home page has ' + $(data).find('div').length + ' div elements.');
		}
	})
           */ 
            
            
        }, 10000);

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

        get_fault_boxes();

        var graphData = JSON.parse('<?php echo $graph_data; ?>');

        var chartData = graphData.chartData;
        var daily_opr = graphData.daily_opr;
        var last15_opr = graphData.last15_opr;
        var build_amount = graphData.build_amount;
        var graph_title = graphData.title;


        $("#daily_opr").text(daily_opr + '%');
        $("#last15_opr").text(last15_opr + '%');
        $("#build_amount").text(build_amount);

        for (var i = 0; i < chartData.length; i++) {
            chartData[i].date = new Date(chartData[i].date);
        }
       // console.log('first load: ');
       // console.log(chartData);

        var chart = AmCharts.makeChart("chartdiv", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled": true,
            "dataDateFormat": "DD-MM-YYYY JJ:NN",
            "titles": [
                {
                    "text": graph_title,
                    "size": 15,
                    "color":"#f00"
                }
            ],
            "balloon": {
                "borderThickness": 1,
                "shadowAlpha": 0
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
                "balloonText": "<span style='font-size:14px;'>[[value]]</span>"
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
                }

            }, {
                "id": "g3",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#ff0000",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "cy",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error"
            }, {
                "id": "g4",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "grey",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "dy",
                "balloonText": "<div style='margin:5px;'>ZoneD:[[value]]</div>",
                "eField": "error"
            }, {
                "id": "stop",
                "balloonText": "Stop Line",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#ff0000",
                "lineThickness": 10,
                "useLineColorForBulletBorder": true,
                "valueField": "stop"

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
                "axisAlpha": 0,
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
                "categoryBalloonDateFormat": "DD-MM-YYYY JJ:NN"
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
        
        //update chart
        var ajax_updates = 1;
        var liveChart = window.setInterval(function() {
            console.log("updating chart");
            
            //getting new data
            

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {graph_date: '<?php echo $graph_date; ?>', graph_shift: '<?php echo $shift; ?>', graph_zone: '<?php echo $graph_zone; ?>', action: '<?php echo ($page_index=='live'?'get_live_data':'get_history_data'); ?>'},
                dataType: 'json'
            }).done(function (res) {
               // $("#f_reason").html(html);
               // $("#fault_data_modal").modal();
               
               
                liveGraphData = JSON.parse(res);

            liveChartData = liveGraphData.chartData;
        live_daily_opr = liveGraphData.daily_opr;
        live_last15_opr = liveGraphData.last15_opr;
        live_build_amount = liveGraphData.build_amount;
        live_graph_title = liveGraphData.title;
console.log(live_daily_opr);

        $("#daily_opr").text(live_daily_opr + '%');
        $("#last15_opr").text(live_last15_opr + '%');
        $("#build_amount").text(live_build_amount);
            });
            
            console.log(liveChartData);
            
            var live_opr_time = '<?php echo $opr_time; ?>';
            
         
         /*var page = '<?php echo $page_index; ?>';
         var live_cur = new Date();
         console.log('live_opr_timeee:'+live_opr_time);
         if (page == 'history')
                        chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                    else {
                        var end = new Date(chartData[chartData.length - 1].date);
                        var curIndex = chartData.length - Math.floor((end.getTime() - live_cur.getTime()) / 1000 / parseInt(live_opr_time));
                        if (curIndex > chartData.length)
                            chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                        else
                            chart.zoomToIndexes(curIndex - 10, curIndex + 10);
                    }
                    */
             chart.ignoreZoomed = false;
chart.addListener("zoomed", function(event) {
  if (chart.ignoreZoomed) {
    chart.ignoreZoomed = false;
    return;
  }
  chart.zoomStartDate = event.startDate;
  chart.zoomEndDate = event.endDate;
});

chart.addListener("dataUpdated", function(event) {
 // console.log('startindex: '+event.chart.startIndex);
//  chart.zoomToDates(chart.zoomStartDate, chart.zoomEndDate);
  chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
//chart.zoomToIndexes(event.chart.startIndex, chart.endIndex);
});       

             chart.ignoreZoomed = true;
             chart.dataProvider = liveChartData;
             console.log('ajax updates '+ajax_updates);
             if(ajax_updates==1){
         //chart.validateData();
             }else{
                 chart.validateData();
             }
             ajax_updates++;
        }, 10000);
        


        $('.zone-select').find('li').click(function () {
            $('#selected_zone').html($(this).html());
            var zone = $(this).data('zone');
            $('#select_zone').attr('data-zone', zone);
            $("#graph_zone").val(zone);
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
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

        $("#close_defect").on('click', function (e) {
            //var own = $("#own").val();
            e.preventDefault();
            var supplier = $("#supplier").val();
            if (supplier != null) {
                $("#defect_supplier").val(supplier);
                //$("#defect_own").val(own);
                $("#defects_data_modal").modal();
            } else {
                $("#defects_modal").modal('hide');
            }
        });

        $("#supplier").on('change', function (e) {
            //var own = $("#own").val();
            e.preventDefault();
            var supplier = $("#supplier").val();

            if (supplier != null) {
                $("#defects_modal").modal('hide');
                $("#defect_supplier").val(supplier);
                $(".supplier").val(supplier);
                //$("#defect_own").val(own);
                $("#defects_data_modal").modal();
            }
            else
                return;
        });


        $("#defect_save").on('click', function () {
            var form = $("#defect_form");
            var engine_number = $("#engine_number").val();
            if (engine_number == "") {
                $("#engine_number").focus();
                return false;
            }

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
                    $("#defects_data_modal").modal('hide');
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#success-alert").slideUp(500);
                    });

                    location.reload();
                }
            });
        });

        $(".mf_add_button").on('click', function () {
            $("#mf_modal").modal();
        });

        $("#cp_save").on('click', function () {

            if ($("#cp").val() == null) {
                $("#cp").focus();
                return false;
            }

            if ($("#start_eng_no").val() == '') {
                $("#start_eng_no").focus();
                return false;
            }

            if ($("#finish_eng_no").val() == '') {
                $("#finish_eng_no").focus();
                return false;
            }

            if ($("#what").val() == '') {
                $("#what").focus();
                return false;
            }

            if ($("#who").val() == null) {
                $("#who").focus();
                return false;
            }

            $("#confirm_modal").modal();

            setTimeout(function () {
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
            }, 10000);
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

        $(".other_button").on('click', function () {
            var zone = $("#graph_zone").val();
            if(zone == 'a&b') {
                $("#graph_form").attr('action', 'machine_monitor.php');
                $("#graph_form").attr('target', '_blank');
                $("#graph_form").submit();
            } else{
                return false;
            }
        });

        $(".fw-button").on('click', function () {
            var zone = $("#graph_zone").val();
            if(zone == 'a&b') {
                $("#graph_form").attr('action', 'fw.php');
            } else{
                $("#graph_form").attr('action', 'fw_monitor.php');
                $("#graph_form").attr('target', '_blank');
            }

            $("#graph_form").submit();

        });

        $(".nw-button").on('click', function () {
            var zone = $("#graph_zone").val();

            if(zone == 'a&b') {
                $("#graph_form").attr('action', 'nw_sps.php');
            } else{
                $("#graph_form").attr('action', 'nw_monitor.php');
                $("#graph_form").attr('target', '_blank');
            }

            $("#graph_form").submit();
        });

        $(".own-button").on('click', function () {
            $("#graph_form").attr('action', 'own_monitor.php');
            $("#graph_form").attr('target', '_blank');

            $("#graph_form").submit();
        });

        $("#stop_button").on('click', function () {
            var form = $("#stop_form");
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
                    location.reload();
                }
            });
        });

        $("#reset_button").on('click', function () {
            $("#password_modal").modal();
        });

        $("#stop_time_change").on('click', function () {
            $("#stop_time_modal").modal();
        });

        $("#change_stop_time").on('click', function () {
            var form = $("#update_stop_time_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "password") {
                    $("#stop_time_modal").modal('hide');
                    $("#fault_message").text('Password is incorrect!');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else if (res == "ok") {
                    $("#stop_time_modal").modal('hide');
                    location.reload();
                } else {
                    $("#stop_time_modal").modal('hide');
                    $("#fault_message").text('Change failed.');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });


        $("#reset_stop_time").on('click', function () {
            var form = $("#reset_stop_time_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "password") {
                    $("#password_modal").modal('hide');
                    $("#fault_message").text('Password is incorrect!');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else if (res == "ok") {
                    $("#password_modal").modal('hide');
                    location.reload();
                } else {
                    $("#password_modal").modal('hide');
                    $("#fault_message").text('Restart failed.');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });


        $(document).on('click', '.def-edit', function () {
            var id = $(this).data('def');
            $("#defect_id").val(id);
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {id: id, action: "get_defect"}
            }).done(function (res) {
                var data = JSON.parse(res);
                $(".supplier").val(data.supplier);
                $("#engine_number").val(data.engine_number);
                $("#type").val(data.type);
                $("#description").val(data.description);
                $("#def_who").val(data.who);
                $("#repaired").val(data.repaired);
                $("#over_check").val(data.over_check);
                $("#supplier_tr").show();
                $("#defects_data_modal").modal();
            });
        });

        $(document).on('click', '.cp-edit', function () {
            var id = $(this).data('cp');
            $("#def_id").val(id);
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {id: id, action: "get_change_point"}
            }).done(function (res) {
                //console.log(res);
                var data = JSON.parse(res);
                $("#reg_datetime").val(data.reg_datetime);
                $("#cp").val(data.cp);
                $("#start_eng_no").val(data.start_eng_no);
                $("#what").val(data.what);
                $("#who").val(data.who);
                $("#finish_eng_no").val(data.finish_eng_no);
                $("#other_info").val(data.other_info);
                $("#mf_modal").modal();
            });
        });

        $(document).on('click', '.cp-delete, .def-delete', function () {
            var id = 0;
            var delete_kind = 'cp';
            if ($(this).hasClass('cp-delete')) {
                id = $(this).data('cp');
                delete_kind = 'cp';
            } else {
                id = $(this).data('def');
                delete_kind = 'def';
            }

            if (confirm("Are you sure?")) {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {id: id, action: "del_cp_def", kind: delete_kind}
                }).done(function (res) {
                    if (res == "ok")
                        location.reload();
                });
            }
        });
    });

    function get_fault_boxes() {
        //Get Faults box data
        var g_zone = '<?php echo $graph_zone; ?>';
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {
                graph_date: '<?php echo $graph_date; ?>',
                graph_shift: '<?php echo $shift; ?>',
                graph_zone: g_zone,
                action: 'get_box_data'
            }
        }).done(function (res) {
            var total_faults_time = res;

            var man_count = 0;
            if ($("#hidden_man_faults_count").length > 0) {
                man_count = $("#hidden_man_faults_count").val();
            }

            var fw_count = 0;
            if ($("#hidden_fw_faults_count").length > 0) {
                fw_count = $("#hidden_fw_faults_count").val();
            }

            var nw_count = 0;
            if ($("#hidden_nw_faults_count").length > 0) {
                nw_count = $("#hidden_nw_faults_count").val();
            }

            var machine_count = 0;
            if ($("#hidden_machine_fault_count").length > 0) {
                machine_count = $("#hidden_machine_fault_count").val();
            }

            if (g_zone != 'a&b') {
                var total_faults_count = parseInt(nw_count) + parseInt(fw_count) + parseInt(man_count);

            } else {
                //var total_faults_count = parseInt(nw_count) + parseInt(fw_count) + parseInt(man_count) + parseInt(machine_count);
                var total_faults_count = parseInt(nw_count) + parseInt(fw_count) + parseInt(man_count);
                $("#other_count").text(machine_count);
            }

            $("#total_faults_count").text(total_faults_count);
            $("#nw_count").text(nw_count);
            $("#fw_count").text(fw_count);
            $("#man_count").text(man_count);

            var man_time = 0;
            if ($("#hidden_man_faults_time").length > 0) {
                man_time = $("#hidden_man_faults_time").val();
            }

            var fw_time = 0;
            if ($("#hidden_fw_faults_time").length > 0) {
                fw_time = $("#hidden_fw_faults_time").val();
            }

            var nw_time = 0;
            if ($("#hidden_nw_faults_time").length > 0) {
                nw_time = $("#hidden_nw_faults_time").val();
            }

            var machine_time = 0;
            if ($("#hidden_machine_fault_time").length > 0) {
                machine_time = $("#hidden_machine_fault_time").val();
            }

            var sum_time = parseInt(nw_time) + parseInt(fw_time) + parseInt(man_time);
            man_time = convert_to_minutes(man_time);
            fw_time = convert_to_minutes(fw_time);
            nw_time = convert_to_minutes(nw_time);

            var other_time = 0;

            if (g_zone != 'a&b') {
                if (total_faults_time - sum_time > 0) {
                    other_time = total_faults_time - sum_time;
                }

                other_time = convert_to_minutes(other_time);

                $("#total_faults_time").text(convert_to_minutes(total_faults_time));

            } else {
                other_time = convert_to_minutes(machine_time);
                //sum_time = parseInt(sum_time) + parseInt(machine_time);
                $("#total_faults_time").text(convert_to_minutes(sum_time));
            }

            $("#man_time").text(man_time);
            $("#fw_time").text(fw_time);
            $("#nw_time").text(nw_time);
            $("#other_time").text(other_time);

        });
    }

    function convert_to_minutes(seconds) {
        var min = Math.floor(seconds / 60);
        var sec = seconds - min * 60;
        var min_str = (min > 9 ? min : "0" + min) + ':' + (sec > 9 ? sec : "0" + sec);
        return min_str;
    }


    function get_process_member_options(i, member_kind, m_shift, m_date, m_zone)
    {
        var process = "";
        if(i==0)
            process = "QG";
        else
            process = i;
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {
                action: 'get_manning_process_options',
                member_kind: member_kind,
                m_shift: m_shift,
                m_date: m_date,
                m_zone: m_zone,
                process:process
            },
            dataType: "HTML"
        }).done(function (html) {
            for(var j=1; j<6; j++){
                $("select[name='"+ process +"_period"+ j+"'").each(function () {
                    $(this).html(html);
                });
            }
        });
    }

</script>
</html>