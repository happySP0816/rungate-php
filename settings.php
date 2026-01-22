<?php
$set_zone = "d";
if(isset($_GET['zone'])) {
    $set_zone = $_GET['zone'];
    /*if($set_zone == 'a_b')
        $set_zone = str_replace('_', '&', $set_zone);*/
}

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

//=======================OPR===============================
$opr_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'opr' AND set_zone='{$set_zone}'";
$opr_result = $db->query($opr_query);
$opr_obj = mysqli_fetch_object($opr_result);
if($opr_obj) {
    $opr = $opr_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('46','opr', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $opr = 46;
}

//=====================OWN Fault Amount===============================
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'own_fault_amount' AND set_zone='{$set_zone}'";
$f_result = $db->query($f_query);
$f_obj = mysqli_fetch_object($f_result);
if($f_obj) {
    $own_fault_amount = $f_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('10','own_fault_amount', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $own_fault_amount = 10;
}

//=====================FW Fault Amount===============================
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'fw_fault_amount' AND set_zone='{$set_zone}'";
$f_result = $db->query($f_query);
$f_obj = mysqli_fetch_object($f_result);
if($f_obj) {
    $fw_fault_amount = $f_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('10','fw_fault_amount', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $fw_fault_amount = 10;
}

//=====================NW_SPS Fault Amount===============================
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'nw_fault_amount' AND set_zone='{$set_zone}'";
$f_result = $db->query($f_query);
$f_obj = mysqli_fetch_object($f_result);
if($f_obj) {
    $nw_fault_amount = $f_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('10','nw_fault_amount', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $nw_fault_amount = 10;
}


//=====================Andon Time and Count Trend Setting=====================
$time_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'time_trend' AND set_zone='{$set_zone}'";
$time_trend_res = $db->query($time_trend_query);
$time_trend_obj = mysqli_fetch_object($time_trend_res);

if($time_trend_obj) {
    $time_trend = $time_trend_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('60','time_trend', '{$set_zone}','{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $time_trend = 40;
}

$count_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'count_trend' AND set_zone='{$set_zone}'";
$count_trend_res = $db->query($count_trend_query);
$count_trend_obj = mysqli_fetch_object($count_trend_res);

if($count_trend_obj) {
    $count_trend = $count_trend_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('25','count_trend', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $count_trend = 15;
}


//========================AutoZone Time and Count Trend Setting=============================
$time_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'az_time_trend' AND set_zone='{$set_zone}'";
$time_trend_res = $db->query($time_trend_query);
$time_trend_obj = mysqli_fetch_object($time_trend_res);

if($time_trend_obj) {
    $az_time_trend = $time_trend_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_zone, set_shift, set_date) VALUES ('50','az_time_trend', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $az_time_trend = 50;
}

$count_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'az_count_trend' AND set_zone='{$set_zone}'";
$count_trend_res = $db->query($count_trend_query);
$count_trend_obj = mysqli_fetch_object($count_trend_res);

if($count_trend_obj) {
    $az_count_trend = $count_trend_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('15','az_count_trend', '{$set_zone}','{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $az_count_trend = 15;
}

//==========================Stock Amount Trend Line=========================
$stock_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'stock_amount' AND set_zone='{$set_zone}'";
$stock_trend_res = $db->query($stock_trend_query);
$stock_trend_obj = mysqli_fetch_object($stock_trend_res);

if($stock_trend_obj) {
    $stock_trend = $stock_trend_obj->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('50','stock_amount', '{$set_zone}', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
    $stock_trend = 50;
}


//===================================Solvent TARGET==================================
$sovant_target_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'sovant_target'";
$sovant_target_res = $db->query($sovant_target_query);
$sovant_target_obj = mysqli_fetch_object($sovant_target_res);

if($sovant_target_obj) {
    $sovant_targets = json_decode($sovant_target_obj->set_value, true);
} else {
    $sovant_targets = ['shift1'=>1000, 'shift2'=>1000];
    $set_val = json_encode($sovant_targets, true);
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_shift, set_date) VALUES ('{$set_val}','sovant_target', '{$live_shift}', '{$live_date}')";
    $result = $db->query($insert);
}

//========================OUTPUT VALUE Color===========================
$output_value = -9;
$output_live_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'output_live' limit 1";
$output_live_res = $db->query($output_live_query);
$output_live = mysqli_fetch_object($output_live_res);

if($output_live) {
    $output_value = $output_live->set_value;
} else {
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('-9','output_live', '', '', NULL)";
    $result = $db->query($insert);
}

//GET SHIFT Color

$page_name = "Setting";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Andon Settings</title>
    <!-- Fonts -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-timepicker.min.css" rel="stylesheet">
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
<style>
    h4{
        font-weight: bold;
        text-align: left;
        font-size: 16px;
    }

    .table tr > td {
        text-align: left;
    }

    .table tr > td.action-td {
        width: 80px;
        text-align: center;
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
            <div class="row">
                <div class="col-md-12">
                    <h1 style="text-transform: uppercase; color: #2b669a">Zone <?php echo $set_zone;?> SETTINGS</h1>
                    <input type="hidden" id="set_zone" name="set_zone" value="<?php echo $set_zone;?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-2">
                    <h4>OPR Setting</h4>
                    <div>
                        <input class="form-control" name="opr_setting" id="opr_setting" type="number" value="<?php echo $opr;?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary" id="opr_save"> Save </button>
                    </div>
                </div>

                <div class="col-md-2">
                    <h4>OWN Fault Amount Time</h4>
                    <div>
                        <input class="form-control" name="own_fault_amount" id="own_fault_amount" type="number" value="<?php echo $own_fault_amount;?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary fault-amount" data-kind="own_fault_amount"> Save </button>
                    </div>
                </div>

                <div class="col-md-2">
                    <h4>FW Fault Amount Time</h4>
                    <div>
                        <input class="form-control" name="fw_fault_amount" id="fw_fault_amount" type="number" value="<?php echo $fw_fault_amount;?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary fault-amount" data-kind="fw_fault_amount"> Save </button>
                    </div>
                </div>

                <div class="col-md-3">
                    <h4>NW(SPS) Fault Amount Time</h4>
                    <div>
                        <input class="form-control" name="nw_fault_amount" id="nw_fault_amount" type="number" value="<?php echo $nw_fault_amount;?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary fault-amount" data-kind="nw_fault_amount"> Save </button>
                    </div>
                </div>

                <div class="col-md-3">
                    <h4>Machine Fault Amount Time</h4>
                    <div>
                        <input class="form-control" name="machine_fault_amount" id="machine_fault_amount" type="number" value="<?php echo $machine_fault_amount;?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary fault-amount" data-kind="machine_fault_amount"> Save </button>
                    </div>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;margin-bottom: 20px;"></div>

                <div class="col-md-8">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">Man Fault Type</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary btn-sm" id="add_new_button"> New Fault </button></div>
                        <div class="panel-body">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone='{$set_zone}' ORDER BY set_value";
                            $fault_result = $db->query($fault_query);
                            $i = 0;
                            echo '<div class="col-md-6">';
                            while($row=mysqli_fetch_array($fault_result)){
                                if($i == 0) {
                                    echo '<table class="table table-bordered table-striped">';
                                }
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='fault' data-label='Man Reason'>".$row['set_value']."</td>";
                                echo "<td class='action-td'><a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td></tr>";
                                $i++;
                                if($i == 11) {
                                    echo '</table>';
                                    echo '</div>';
                                    echo '<div class="col-md-6">';
                                    echo '<table class="table table-bordered table-striped">';
                                }

                            }
                            echo '</table>';
                            echo '</div>';
                            ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">Machine Fault Type</h4>&nbsp;<button class="btn btn-primary add-new btn-sm" id="machine_fault" data-label="New Type"> New </button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Machine Fault Reason'>".$row['set_value']."</td>";
                                    echo "<td class='action-td'><a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td></tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;margin-bottom: 20px;"></div>
                <div class="col-md-6">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">FW Fault Type</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary btn-sm" id="add_fw_button">New Fault</button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <tr><th>Fault Type</th><th>Time Tag</th><th>Count Tag</th></tr>
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'fw_fault' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='" . $row['set_value'] . "' id='reason" . $row['id'] . "' style='cursor: pointer;'>";
                                    echo "<td class='fault' data-label=' FW Reason'>" . $row['set_value'] . "</td>";
                                    echo "<td class='' data-label=' FW Reason'><input type='text' class='form-control' name='set_shift' value='" . $row['set_shift'] . "'></td>";
                                    echo "<td class='' data-label=' FW Reason'><input type='text' class='form-control' name='other' value='" . $row['other'] . "'></td>";
                                    echo "<td class='action-td'><a class='btn btn-success btn-xs reason_save' style='cursor: pointer;'><i class='fa fa-save'></i></a>&nbsp;<a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td>";
                                    echo "</tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">NW Fault Type</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary btn-sm" id="add_nw_button">New Fault</button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <thead>
                                <tr><th>Fault Type</th><th>Time Tag</th><th>Count Tag</th></tr>
                                </thead>
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'nw_fault' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='" . $row['set_value'] . "' id='reason" . $row['id'] . "' style='cursor: pointer;'>";
                                    echo "<td class='fault' data-label=' NW Reason'>" . $row['set_value'] . "</td>";
                                    echo "<td class='' data-label=' NW Reason'><input type='text' class='form-control' name='set_shift' value='" . $row['set_shift'] . "'></td>";
                                    echo "<td class='' data-label=' NW Reason'><input type='text' class='form-control' name='other' value='" . $row['other'] . "'></td>";
                                    echo "<td class='action-td'><a class='btn btn-success btn-xs reason_save' style='cursor: pointer;'><i class='fa fa-save'></i></a>&nbsp;<a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td>";

                                    echo "</tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2; margin-bottom: 20px;"></div>

                <div class="col-md-3">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">Action Take Setting</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="action_take" data-label="New Action Take"> New </button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'action_take' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Action Take'>".$row['set_value']."</td><td><a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td></tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">Machine Faults Setting</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="machine_fault_values" data-label="New Fault"> New </button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault_values' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Fault'>".$row['set_value']."</td><td><a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td></tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">Machine Axis Setting</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="axis_values" data-label="New Axis"> New </button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'axis_values' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Axis'>".$row['set_value']."</td><td><a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td></tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 style="display: inline-block">Machine Other Setting</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="other_values" data-label="New Other"> New </button></div>
                        <div class="panel-body">
                            <table class="table table-bordered table-striped">
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'other_values' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Other'>".$row['set_value']."</td><td><a class='btn btn-danger btn-xs reason_del' style='cursor: pointer;'><i class='fa fa-remove'></i></a></td></tr>";
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>

                <div class="col-md-12">
                    <h3>Planned Line Stops</h3>
                    <div style="width: 100%;">
                        <?php
                        $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='{$set_zone}' AND set_date = '{$live_date}'";
                        $result = $db->query($dummy_query);
                        $dummy_setting = mysqli_fetch_object($result);
                        if($dummy_setting)
                            $dummy = json_decode($dummy_setting->set_value, true);
                        //var_dump($shifts);
                        $shiftKinds = array('days', 'night', 'fnight');
                        ?>
                        <form method="post" id="dummy_setting_form">
                            <table class="table table-bordered ">
                                <thead>
                                <tr>
                                    <th></th>
                                    <th colspan="2" style="text-align: center;">Days(Shift1)</th>
                                    <th colspan="2" style="text-align: center;">Night(Shift2)</th>
                                    <th colspan="2" style="text-align: center;">Friday Night(Shift2)</th>
                                </tr>
                                <tr>
                                    <th></th>
                                    <th style="text-align: center;">Start</th>
                                    <th style="text-align: center;">End</th>
                                    <th style="text-align: center;">Start</th>
                                    <th style="text-align: center;">End</th>
                                    <th style="text-align: center;">Start</th>
                                    <th style="text-align: center;">End</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                for($i = 1; $i<4; $i++){
                                    echo "<tr>";
                                    echo "<td style='text-align: center;'>Dummy ".$i."</td>";
                                    foreach ($shiftKinds as $key=>$kinds) {
                                        echo "<td>";
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        if(isset($dummy[$kinds]['dummy']['start'.$i]))
                                            echo '<input type="text" class="time-picker form-control input-small" name="'.$kinds.'_dummy_start[]" value="'.$dummy[$kinds]['dummy']['start'.$i].'" style="min-width:70px;">';
                                        else
                                            echo '<input type="text" class="time-picker form-control input-small" name="'.$kinds.'_dummy_start[]" value="" style="min-width:70px;">';
                                        echo '</div>';
                                        echo "</td>";

                                        echo "<td>";
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        if(isset($dummy[$kinds]['dummy']['end'.$i]))
                                            echo '<input type="text" class="time-picker form-control input-small" name="'.$kinds.'_dummy_end[]" value="'.$dummy[$kinds]['dummy']['end'.$i].'" style="min-width:70px;">';
                                        else
                                            echo '<input type="text" class="time-picker form-control input-small" name="'.$kinds.'_dummy_end[]" value="" style="min-width:70px;">';

                                        echo '</div>';
                                        echo "</td>";

                                    }
                                    echo "<tr>";
                                }
                                ?>
                                </tbody>
                            </table>
                            <input type="hidden" name="action" value="dummy_setting">
                            <input type="hidden" name="dummy_zone" value="<?php echo $set_zone; ?>">
                        </form>
                    </div>
                    <div style="width: 100%; text-align: right;padding-top: 10px;">
                        <button class="btn btn-primary" id="dummy_save" style="width: 200px;"> Save </button>
                    </div>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>

                <div class="col-md-12">
                    <h3>Shift Setting</h3>
                    <div style="width: 100%;">
                        <?php
                        $shift_query = "SELECT * FROM {$tblSettings} WHERE set_type='shift' AND set_zone='{$set_zone}'";
                        $result = $db->query($shift_query);
                        $shift_setting = mysqli_fetch_object($result);
                        if($shift_setting)
                            $shifts = json_decode($shift_setting->set_value, true);
                        else{
                            $string = file_get_contents("./config/shift.json");
                            $shifts = json_decode($string, true);
                        }

                        //var_dump($shifts);
                        $shiftKinds = array('days', 'night', 'fnight');
                        ?>
                        <form method="post" id="shift_setting_form">
                            <table class="table table-bordered ">
                                <thead>
                                <tr>
                                    <th></th>
                                    <th colspan="2" style="text-align: center;">
                                        Days(Shift1)
                                    </th>
                                    <th colspan="2" style="text-align: center;">
                                        Night(Shift2)
                                    </th>
                                    <th colspan="2" style="text-align: center;">
                                        Friday Night(Shift2)
                                    </th>
                                </tr>
                                <tr>
                                    <th></th>
                                    <th style="text-align: center;">Start</th>
                                    <th style="text-align: center;">End</th>
                                    <th style="text-align: center;">Start</th>
                                    <th style="text-align: center;">End</th>
                                    <th style="text-align: center;">Start</th>
                                    <th style="text-align: center;">End</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td style="text-align: center;">Time</td>
                                    <td style="text-align: center;">
                                        <?php
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="days_start" value="'.$shifts['days']['start'].'" style="min-width:70px;">';
                                        echo '</div>';
                                        ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="days_end" value="'.$shifts['days']['end'].'" style="min-width:70px;">';
                                        echo '</div>';
                                        ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="night_start" value="'.$shifts['night']['start'].'" style="min-width:70px;">';
                                        echo '</div>';
                                        ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="night_end" value="'.$shifts['night']['end'].'" style="min-width:70px;">';
                                        echo '</div>';
                                        ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="fnight_start" value="'.$shifts['fnight']['start'].'" style="min-width:70px;">';
                                        echo '</div>';
                                        ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php
                                        echo '<div class="input-group bootstrap-timepicker timepicker"  style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="fnight_end" value="'.$shifts['fnight']['end'].'" style="min-width:70px;">';
                                        echo '</div>';
                                        ?>
                                    </td>
                                </tr>

                                <?php
                                for($i = 1; $i<5; $i++){
                                    echo "<tr>";
                                    echo "<td style=\"text-align: center;\">Break ".$i."</td>";
                                    foreach ($shiftKinds as $key=>$kinds) {
                                        echo "<td>";
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="'.$kinds.'_break_start[]" value="'.$shifts[$kinds]['breaks']['start'.$i].'" style="min-width:70px;">';
                                        echo '</div>';
                                        echo "</td>";

                                        echo "<td>";
                                        echo '<div class="input-group bootstrap-timepicker timepicker" style="width: 100%">';
                                        echo '<input type="text" class="time-picker form-control input-small" name="'.$kinds.'_break_end[]" value="'.$shifts[$kinds]['breaks']['end'.$i].'" style="min-width:70px;">';
                                        echo '</div>';
                                        echo "</td>";

                                    }
                                    echo "<tr>";
                                }
                                ?>
                                </tbody>
                            </table>
                            <input type="hidden" name="action" value="shift_time_setting">
                            <input type="hidden" name="shift_zone" value="<?php echo $set_zone; ?>">
                        </form>
                    </div>
                    <div style="width: 100%; text-align: right;padding-top: 10px;">
                        <button class="btn btn-primary" id="shift_save" style="width: 200px;"> Save </button>
                    </div>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>

                <div class="col-md-4" style="margin-bottom: 20px;">
                    <h3>Andon Trend Line</h3>
                    <div style="margin-bottom: 10px;">
                        <label>Time: </label>&nbsp;&nbsp;&nbsp;
                        <input class="form-control" name="time_trend" id="time_trend" type="number" value="<?php echo $time_trend;?>" min="0" step="1" max="1000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary" id="time_trend_save"> Save </button>
                    </div>

                    <div>
                        <label>Count: </label>&nbsp;
                        <input class="form-control" name="count_trend" id="count_trend" type="number" value="<?php echo $count_trend;?>" min="0" step="1" max="1000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary" id="count_trend_save"> Save </button>
                    </div>
                </div>

                <div class="col-md-4" style="margin-bottom: 20px;">
                    <h3>Auto Zone Trend Line</h3>
                    <div style="margin-bottom: 10px;">
                        <label>Time: </label>&nbsp;&nbsp;&nbsp;
                        <input class="form-control" name="az_time_trend" id="az_time_trend" type="number" value="<?php echo $az_time_trend;?>" min="0" step="1" max="1000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary" id="az_time_trend_save"> Save </button>
                    </div>

                    <div>
                        <label>Count: </label>&nbsp;
                        <input class="form-control" name="az_count_trend" id="az_count_trend" type="number" value="<?php echo $az_count_trend;?>" min="0" step="1" max="1000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary" id="az_count_trend_save"> Save </button>
                    </div>
                </div>

                <div class="col-md-4" style="margin-bottom: 20px;">
                    <h3>Solvent Target Figure</h3>
                    <div style="margin-bottom: 10px;">
                        <label>Shift1: </label>&nbsp;&nbsp;&nbsp;
                        <input class="form-control" name="sovant_target1" id="sovant_target1" type="number" value="<?php echo $sovant_targets['shift1'];?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        <br/><br/>

                        <label>Shift2: </label>&nbsp;&nbsp;&nbsp;
                        <input class="form-control" name="sovant_target2" id="sovant_target2" type="number" value="<?php echo $sovant_targets['shift2'];?>" min="0" step="1" max="10000" style="display: inline-block; width: 100px;">
                        &nbsp;
                        <button class="btn btn-primary" id="sovant_target"> Save </button>
                    </div>

                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>

                <div class="col-md-4" style="margin-bottom: 30px;">
                    <h3 style="display: inline-block">Defect Dropdown list</h3>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary" id="add_defect_drop"> New </button>
                    <table class="table table-bordered table-striped">
                        <?php
                        $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_dropdown' AND set_zone='{$set_zone}'";
                        $fault_result = $db->query($fault_query);
                        while($row=mysqli_fetch_array($fault_result)){
                            echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Supplier'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                        }
                        ?>
                    </table>
                </div>

                <div class="col-md-4" style="margin-bottom: 30px;">
                    <h3 style="display: inline-block">CP Dropdown list</h3>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary" id="add_cp_drop"> New </button>
                    <table class="table table-bordered table-striped">
                        <?php
                        $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'cp_dropdown' AND set_zone='{$set_zone}'";
                        $fault_result = $db->query($fault_query);
                        while($row=mysqli_fetch_array($fault_result)){
                            echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='CP'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                        }
                        ?>
                    </table>
                </div>

                <div class="col-md-4" style="margin-bottom: 30px;">
                    <h3 style="display: inline-block">WHO Dropdown list</h3>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary" id="add_who_drop"> New </button>
                    <table class="table table-bordered table-striped">
                        <?php
                        $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'who_dropdown' AND set_zone='{$set_zone}'";
                        $fault_result = $db->query($fault_query);
                        while($row=mysqli_fetch_array($fault_result)){
                            echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Who for CP'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                        }
                        ?>
                    </table>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>
                <?php
                if($set_zone == 'ab') {
                    ?>
                    <div class="col-md-12">
                        <h3>Andon - Machine Setting</h3>
                        <form id="andon_machines">
                            <div class="col-md-2">

                                <select name="andon_number" id="andon_number" class="form-control">
                                    <option value="0" disabled selected>[Select Andon]</option>
                                    <?php
                                    for ($i = 1; $i < 18; $i++) {
                                        echo '<option value="'.$i.'">Andon '.$i.'</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-9">
                                <select name="machine_number[]" id="machine_number" class="form-control" multiple>
                                    <option disabled>[select machines]</option>
                                    <option value="EMZY0102">EMZY0102</option>
                                    <option value="EMAM0081">EMAM0081</option>
                                    <option value="EMTS0069">EMTS0069</option>
                                    <option value="EMZY0054">EMZY0054</option>
                                    <option value="EMAM0078">EMAM0078</option>
                                    <option value="EMZY0194">EMZY0194</option>
                                    <option value="EMAM0079">EMAM0079</option>
                                    <option value="EMZK0098">EMZK0098</option>
                                    <option value="EMZY0101">EMZY0101</option>
                                    <option value="EMAM0080">EMAM0080</option>
                                    <option value="EMAM0086">EMAM0086</option>
                                    <option value="EMAM0085">EMAM0085</option>
                                    <option value="EMAM0082">EMAM0082</option>
                                    <option value="EMAM0083">EMAM0083</option>
                                    <option value="CUMZY28569">CUMZY28569</option>
                                </select>
                            </div>
                            <div class="col-md-1">
                                <input type="hidden" name="action" value="andon_machines">
                                <button class="btn btn-primary" type="button" id="andon_machine_save">Save</button>

                            </div>
                        </form>
                    </div>
                    <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>
                    <?php
                }
                ?>
                <div class="col-md-12">
                    <h3>Defect Section</h3>
                    <div class="col-md-4">
                        <h4 style="display: inline-block">Type list</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="defect_type" data-label="New Type"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_type' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while($row=mysqli_fetch_array($fault_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Type'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <h4 style="display: inline-block">Who</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="defect_who"  data-label="New Who"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_who' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while($row=mysqli_fetch_array($fault_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;' data-red='".$row['activated']."'><td class='defect' data-label='Who for Defect'>".$row['set_value']."</td>";
                                if($row['activated'] == 1)
                                    echo "<td style='color: red'>RED</td>";
                                else
                                    echo "<td style='color: blue'>BLUE</td>";
                                echo "<td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <h4 style="display: inline-block">Overcheck</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="defect_overcheck" data-label="New Overcheck"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_overcheck' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while($row=mysqli_fetch_array($fault_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Overcheck'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>

                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;"></div>

                <div class="col-md-12">
                    <h3>Manning Section</h3>
                    <div class="col-md-4">
                        <h4 style="display: inline-block">Team Leaders</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="manning_team_leader" data-label="New Team Leader"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_team_leader' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while($row=mysqli_fetch_array($fault_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;' data-red='".$row['activated']."'><td class='defect' data-label='Team Leader'>".$row['set_value']."</td>";
                                if($row['activated'] == 1)
                                    echo "<td style='color: red'>RED</td>";
                                else
                                    echo "<td style='color: blue'>BLUE</td>";
                                echo "<td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <h4 style="display: inline-block">Members</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="manning_member"  data-label="New Member"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_member' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while($row=mysqli_fetch_array($fault_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;' data-red='".$row['activated']."'><td class='defect' data-label='Member'>".$row['set_value']."</td>";
                                if($row['activated'] == 1)
                                    echo "<td style='color: red'>RED</td>";
                                else
                                    echo "<td style='color: blue'>BLUE</td>";
                                echo "<td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <h4 style="display: inline-block">Other Process</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="manning_process"  data-label="New Process"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_process' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while($row=mysqli_fetch_array($fault_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Process'>".$row['set_value']."</td><td>";
                                if($row['activated'])
                                    echo "<a class='change_status' style='cursor: pointer;'>OFF</a></td>";
                                else
                                    echo "<a class='change_status' style='cursor: pointer;'>ON</a></td>";

                                echo "<td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                        <br/>
                        <br/>

                        <form id="member_processes_form">
                            <h4 style="display: inline-block">Memeber - Process</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary" type="button" id="member_processes_save">Save</button>
                            <select name="process" id="process" class="form-control">
                                <option disabled>[select process]</option>
                                <option value="QG">QG</option>
                                <?php
                                for ($i=1; $i<26; $i++) {
                                    echo '<option value="'.$i.'">'.$i.'</option>';
                                }
                                ?>
                            </select>
                            <br/>
                            <select name="m_member[]" id="m_member" class="form-control" multiple>
                                <option value="0" disabled>[Select Member]</option>
                                <?php
                                $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_member' AND set_zone='{$set_zone}'";
                                $fault_result = $db->query($fault_query);
                                while($row=mysqli_fetch_array($fault_result)){
                                    echo "<option value='".$row['id']."'>".$row['set_value']."</option>";
                                }
                                ?>
                            </select>

                            <input type="hidden" name="action" value="member_processes">
                            <input type="hidden" name="mp_zone" id="mp_zone" value="<?php echo $set_zone; ?>">
                        </form>
                    </div>
                </div>

                <div class="col-md-12" style="height: 50px;"></div>

                <div class="col-md-12">
                    <h3>USER MANAGEMENT(Raised BY and Closed BY for Andon Faults)</h3>
                    <div class="col-md-6">
                        <h4 style="display: inline-block">Raised By</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="raised_by" data-label="New User"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $u_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'raised_by'";
                            $u_result = $db->query($u_query);
                            while($row=mysqli_fetch_array($u_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Raised By'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h4 style="display: inline-block">Closed By</h4>&nbsp;&nbsp;&nbsp;<button class="btn btn-primary add-new" id="closed_by"  data-label="New User"> New </button>
                        <table class="table table-bordered table-striped">
                            <?php
                            $u_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'closed_by'";
                            $u_result = $db->query($u_query);
                            while($row=mysqli_fetch_array($u_result)){
                                echo "<tr data-reason='".$row['set_value']."' id='reason".$row['id']."' style='cursor: pointer;'><td class='defect' data-label='Closed By'>".$row['set_value']."</td><td><a class='reason_del' style='cursor: pointer;'>Delete</a></td></tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>

                <div class="col-md-12" style="height: 50px;"></div>

                <!---------Shift Color Setting------------->
                <div class="col-md-12">

                <?php
                $year = date('Y');
                echo '<h3>Shift Color Setting </h3>';
                echo '<select class="form-control" id="shift_color_year" name="shift_color_year" style="margin-bottom: 10px;">';
                for ($i=$year-1; $i<$year+3; $i++) {
                    if($i == $year)
                        echo '<option value="'.$i.'" selected>'.$i.'</option>';
                    else
                        echo '<option value="'.$i.'">'.$i.'</option>';
                }
                echo '</select>';


                echo '<table class="table table-bordered table-striped" id="shift_color_table">';
                echo '<thead>';
                echo '<tr>';
                echo '<th>Week</th><th>From</th><th>To</th><th>Shift1</th><th>Shift2</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                for($i=1; $i<53; $i++) {
                    $week_array = getStartAndEndDate($i,$year);
                    echo '<tr>';
                    echo '<td>Week'.$i.'</td>';
                    echo '<td>'.date('F j, Y', strtotime($week_array['week_start'])).'</td>';
                    echo '<td>'.date('F j, Y', strtotime($week_array['week_end'])).'</td>';

                    $shift1_color = 'white';
                    $shift2_color = 'white';

                    $q = "SELECT * FROM {$tblShiftColors} WHERE week = $i AND g_year = '{$year}'";
                    $r = $db->query($q);
                    $color = mysqli_fetch_object($r);
                    if($color) {
                        $shift1_color = $color->shift1;
                        $shift2_color = $color->shift2;
                    }


                    //Shift 1
                    echo '<td style="background-color: '.$shift1_color.'">';
                    echo '<select class="form-control shift-color" id="shift1_color'.$i.'" data-shift="shift1">';
                    if($shift1_color == "red") {
                        echo '<option value="red" selected>Red</option>';
                        echo '<option value="blue">Blue</option>';
                    } else if($shift1_color == "blue") {
                        echo '<option value="red">Red</option>';
                        echo '<option value="blue" selected>Blue</option>';
                    } else {
                        echo '<option value="" selected disabled>[SELECT COLOR]</option>';
                        echo '<option value="red">Red</option>';
                        echo '<option value="blue">Blue</option>';
                    }

                    echo '</select>';
                    echo '</td>';

                    //Shift 2
                    echo '<td style="background-color: '.$shift2_color.'">';
                    echo '<select class="form-control shift-color" id="shift2_color'.$i.'" data-shift="shift2">';
                    if($shift2_color == "red") {
                        echo '<option value="red" selected>Red</option>';
                        echo '<option value="blue">Blue</option>';
                    } else if($shift2_color == "blue")  {
                        echo '<option value="red">Red</option>';
                        echo '<option value="blue" selected>Blue</option>';
                    } else {
                        echo '<option value="" selected disabled>[SELECT COLOR]</option>';
                        echo '<option value="red">Red</option>';
                        echo '<option value="blue">Blue</option>';
                    }

                    echo '</select>';
                    echo '</td>';
                    echo '</tr>';
                }
                echo '</tbody>';
                echo '</table>';

                ?>
                </div>
                <div class="col-md-12" style="height: 50px;"></div>
                <div class="col-md-12">
                    <h4>SET OUTPUT Value Color</h4>
                    <div>
                        <input class="form-control" name="output_value" id="output_value" type="number" value="<?php echo $output_value;?>" step="1" style="display: inline-block; width: 150px;">
                        &nbsp;
                        <button class="btn btn-primary" id="output_value_save"> Save </button>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>


<div class="modal fade" id="reason_modal" tabindex="-1" role="dialog" aria-labelledby="reasonModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reasonModalLabel">Modal title</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="form-horizontal" action="">
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Fault:</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="reason" placeholder="Enter Text">
                        </div>
                    </div>
                    <div class="form-group" id="select_shift_kind" style="display: none">
                        <label class="control-label col-sm-3 shift-kind" for="shift_kind">Select Shift</label>
                        <div class="col-sm-9">
                            <select class="form-control" id="shift_kind" name="shift_kind">
                                <option value="1">Red</option>
                                <option value="0">Blue</option>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" id="reason_id" name="reason_id" value="0">
                    <input type="hidden" id="fault_kind" name="fault_kind" value="0">
                    <input type="hidden" id="old_reason" name="old_reason" value="0">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="save_tool">Save changes</button>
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

<div id="password_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Password</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" id="password_alert" style="display: none">
                    <strong>Warning!</strong> Password is incorrect.
                </div>
                <input class="form-control" name="unlock_password" id="unlock_password" placeholder="Enter Password">
            </div>
            <div class="modal-footer">

                <button type="button" class="btn btn-primary" id="check_password">Confirm</button>
            </div>
        </div>
    </div>
</div>
<?php
if(isset($_SESSION['setting_password'])){
    echo '<input type="hidden" id="setting_password" name="setting_password" value="'.$_SESSION['setting_password'].'">';
} else{
    echo '<input type="hidden" id="setting_password" name="setting_password" value="">';
}
?>

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-timepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function(){

        var password = $("#setting_password").val();
        if(password == "") {
            $("#password_modal").modal({backdrop: 'static', keyboard: false});
        }


        $("#check_password").on('click', function () {
            var password = $("#unlock_password").val();
            if(password == "") {
                $("#unlock_password").focus();
                return false;
            }

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {password:password, action:'check_admin_password'}
            }).done(function (res) {
                if(res == "fail") {
                    $("#password_alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#password_alert").slideUp(500);
                    });

                    return false;
                } else {
                    $("#password_modal").modal('hide');
                }
            });
        });

        $("#machine_number").select2();
        $("#m_member").select2();

        $('.time-picker').timepicker({
            minuteStep: 1,
            template: 'modal',
            appendWidgetTo: 'body',
            showSeconds: false,
            showMeridian: false,
            defaultTime: false
        });

        $(document).on('click', '.fault', function () {
            var tr = $(this).closest('tr');
            var id = tr.attr('id').replace('reason','');
            var reason = tr.data('reason');
            var label = $(this).data('label');
            $("#reasonModalLabel").text("Edit Reason: " + reason);
            $("#reason_id").val(id);
            $(".fault-label").text(label + ': ');
            $("#reason").val(reason);
            $("#old_reason").val(reason);
            $("#reason_modal").modal('show');
        });

        $(document).on('click', '.defect', function () {
            var tr = $(this).closest('tr');
            var id = tr.attr('id').replace('reason','');
            var label = $(this).data('label');
            var reason = tr.data('reason');
            var shift_kind = tr.data('red');

            $("#reasonModalLabel").text("Edit: " + reason);
            $(".fault-label").text(label + ': ');
            $("#reason_id").val(id);

            $("#shift_kind").val(shift_kind);
            if(label=="Who for Defect" || label=="Member" || label=="Team Leader" ) {
                $("#select_shift_kind").show();
            } else{
                $("#select_shift_kind").hide();
            }

            $("#reason").val(reason);
            $("#old_reason").val(reason);
            $("#reason_modal").modal('show');
        });

        $(document).on('click', '#add_new_button', function () {
            $("#reasonModalLabel").text("New Man Fault");
            $("#reason_id").val('0');
            $("#fault_kind").val('man_fault');
            $("#old_reason").val('0');
            $("#reason").val('');
            $("#reason_modal").modal('show');
        });

        $(document).on('click', '#add_nw_button', function () {
            $("#reasonModalLabel").text("New NW Fault");
            $("#reason_id").val('0');
            $("#fault_kind").val('nw_fault');
            $("#old_reason").val('0');
            $("#reason").val('');
            $("#reason_modal").modal('show');
        });


        $(document).on('click', '#add_fw_button', function () {
            $("#reasonModalLabel").text("New FW Fault");
            $("#reason_id").val('0');
            $("#fault_kind").val('fw_fault');
            $("#old_reason").val('0');
            $("#reason").val('');
            $("#reason_modal").modal('show');
        });


        $(document).on('click', '#add_defect_drop', function () {
            $("#reasonModalLabel").text("New Defect Dropdown");
            $(".fault-label").text('New');
            $("#reason_id").val('0');
            $("#fault_kind").val('defect_dropdown');
            $("#old_reason").val('0');
            $("#reason").val('');
            $("#reason_modal").modal('show');
        });

        $(document).on('click', '#add_cp_drop', function () {
            $("#reasonModalLabel").text("New CP Dropdown");
            $(".fault-label").text('New');
            $("#reason_id").val('0');
            $("#fault_kind").val('cp_dropdown');
            $("#old_reason").val('0');
            $("#reason").val('');
            $("#reason_modal").modal('show');
        });

        $(document).on('click', '#add_who_drop', function () {
            $("#reasonModalLabel").text("New Who Dropdown");
            $(".fault-label").text('New');
            $("#reason_id").val('0');
            $("#fault_kind").val('who_dropdown');
            $("#old_reason").val('0');
            $("#reason").val('');
            $("#reason_modal").modal('show');
        });

        $(document).on('click', '.add-new', function () {
            var modal_title = $(this).data('label');
            var id = $(this).attr('id');
            $("#reasonModalLabel").text(modal_title);
            $(".fault-label").text(modal_title);
            $("#reason_id").val('0');
            $("#fault_kind").val(id);
            $("#old_reason").val('0');
            $("#reason").val('');

            if(id=="defect_who" || id=="manning_member" || id=="manning_team_leader" ) {
                $("#select_shift_kind").show();
            } else{
                $("#select_shift_kind").hide();
            }

            $("#reason_modal").modal('show');
        });



        $("#andon_machine_save").on('click', function () {
            var form = $("#andon_machines");
            var andon = $("#andon_number").val();
            var machines = $("#machine_number").val();

            if(!andon) {
                $("#andon_number").focus();
                return false;
            }

            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize(),
            }).done(function (res) {
                if(res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                }
            });

        });

        $("#andon_number").on('change', function () {
            var val = $(this).val();
            if(val == 0) {
                return false;
            } else {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {
                        action:"get_andon_machines",
                        andon_number:val,
                    },
                }).done(function (res) {
                    if(res == "fail") {
                        return false;
                    } else {
                        var machines = res.split(",");
                        //$('#machine_number').select2();
                        $("#machine_number").val(machines);
                        $('#machine_number').select2();
                    }
                });
            }

        });


        $("#process").on('change', function () {
            var val = $(this).val();
            var zone = $("#mp_zone").val();
            if(val == 0) {
                return false;
            } else {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {
                        action:"get_members",
                        process:val,
                        zone: zone
                    },
                }).done(function (res) {
                    if(res == "fail") {
                        return false;
                    } else {
                        console.log(res);
                        var m_member = res.split(",");
                        //$('#machine_number').select2();
                        $("#m_member").val(m_member);
                        $('#m_member').select2();
                    }
                });
            }

        });


        $("#member_processes_save").on('click', function () {
            var form = $("#member_processes_form");
            var member = $("#m_member").val();
            var process = $("#process").val();

            if(!process) {
                $("#process").focus();
                return false;
            }
            if(!member || member.length == 0) {
                $("#m_member").focus();
                return false;
            }

            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize(),
            }).done(function (res) {
                if(res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                }
            });

        });


        $(document).on('click', '#save_tool', function () {
            var reason_id = $("#reason_id").val();
            var reason = $("#reason").val();
            var old_reason = $("#old_reason").val();
            var fault_kind = $("#fault_kind").val();
            var set_zone = $("#set_zone").val();
            var activated = $("#shift_kind").val();
            if(reason == "") {
                $("#reason").focus();
                return;
            }
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    action:"update_reason",
                    reason_id:reason_id,
                    fault_kind:fault_kind,
                    reason:reason,
                    old_reason:old_reason,
                    set_zone:set_zone,
                    activated:activated
                    },
            }).done(function (res) {
                if(res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#reason_modal").modal('hide');
                    location.reload();
                }
            });
        });

        $(document).on('click', '.reason_save', function () {
            var tr = $(this).closest('tr');
            var id = tr.attr('id').replace('reason','');
            var set_shift = tr.find('input[name="set_shift"]').val()
            var other = tr.find('input[name="other"]').val()
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    action:"save_reason_tag",
                    reason_id:id,
                    set_shift:set_shift,
                    other:other
                },
            }).done(function (res) {
                if(res == "fail") {
                    $("#fault-message").text('Save failed.');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                }
            });
        });

        $(document).on('click', '.reason_del', function () {
            var tr = $(this).closest('tr');
            var id = tr.attr('id').replace('reason','');
            if(confirm("Are you sure?")) {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {
                        action:"delete_reason",
                        reason_id:id,
                    },
                }).done(function (res) {
                    if(res == "fail") {
                        $("#fault-message").text('Delete failed.');
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                            $("#fault-alert").slideUp(500);
                        });
                    } else {
                        $("#reason_modal").modal('hide');
                        location.reload();
                    }
                });
            }
        });


        $(document).on('click', '.change_status', function () {
            var tr = $(this).closest('tr');
            var id = tr.attr('id').replace('reason','');

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    action:"change_status_setting",
                    reason_id:id,
                },
            }).done(function (res) {
                if(res == "fail") {
                    $("#fault-message").text('Delete failed.');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#reason_modal").modal('hide');
                    location.reload();
                }
            });

        });

        $(document).on('click', '#shift_save', function () {
            var form = $("#shift_setting_form")
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if(res =="ok") {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                } else {
                    $("#fault-message").text(res);
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });

        $(document).on('click', '#dummy_save', function () {
            var form = $("#dummy_setting_form")
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if(res =="ok") {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                } else {
                    $("#fault-message").text(res);
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });

                }
            });
        });

        $(document).on('click', '#sovant_target', function () {
            var shift1 = $("#sovant_target1").val();
            var shift2 = $("#sovant_target2").val();
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {shift1:shift1, shift2:shift2, action:"sovant_target_save"}
            }).done(function (res) {
                if(res =="ok") {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                } else {
                    $("#fault-message").text(res);
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });

                }
            });
        });

        $(document).on('change', '.shift-color', function () {
            var color = $(this).val();
            var shift = $(this).data('shift');
            var week = $(this).attr('id').replace("shift1_color", "").replace("shift2_color", "");
            var td = $(this).closest('td');
            var year = $("#shift_color_year").val();
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {shift:shift, color:color, week:week, year:year, action:"shift_color_setting"}
            }).done(function (res) {
                if(res =="ok") {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });

                    td.css('background-color', color);

                } else {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                }
            });

        });

        $(document).on('change', '#shift_color_year', function () {
            var year = $(this).val();
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {year:year,action:"get_shift_colors_full_year_weeks"},
                dataType: "HTML"
            }).done(function (html) {
                $("#shift_color_table").find('tbody').html(html);

            });

        });
    });
</script>
</html>

