<?php
require_once("../config/config.php");
require_once("../functions.php");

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



//Take Time
$take_time = 1;
$query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'take_time'";
$result = $db->query($query);
$object = mysqli_fetch_object($result);
if($object) {
    $take_time = $object->set_value;
}

//Actual Take Time
$actual_take_time = 1;
$query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'actual_take_time'";
$result = $db->query($query);
$object = mysqli_fetch_object($result);
if($object) {
    $actual_take_time = $object->set_value;
}

$g_shift = $live_shift;
if(isset($_POST['select_g_shift']))
    $g_shift = $_POST['select_g_shift'];

$shift1_color = get_shift_color($live_date, "shift1");
$shift2_color = get_shift_color($live_date, "shift2");

if($g_shift == "shift1")
    $shift = $shift1_color;
else
    $shift = $shift2_color;

if($shift == "")
    $shift = "red";

if(isset($_POST['shift_type']))
    $shift = $_POST['shift_type'];

$query = "SELECT * FROM {$tblManningInfo} WHERE g_shift = '{$g_shift}' ORDER BY g_date DESC limit 1";
$result = $db->query($query);
$manning = mysqli_fetch_object($result);
$ot_number = 5;
$tl_a = array();
$tl_b = array();
$tl_c = array();
$tl_d = array();
$processes = array();
$other_processes = array();
$allocated = array();
$allocated['gl'] = 0;
$manning_date = $live_date;

if($manning && $manning->g_date != $manning_date) {
    $query = "INSERT INTO {$tblManningInfo} (group_leader, tl_boxes, processes, other_processes, ot_number, g_date, g_shift, g_shift_type) 
                    VALUES ('{$manning->group_leader}','{$manning->tl_boxes}', '{$manning->processes}', '{$manning->other_processes}', '{$manning->ot_number}', '{$manning_date}', '{$manning->g_shift}', '{$manning->g_shift_type}')";
    $db->query($query);
}

$query = "SELECT * FROM {$tblManningInfo} WHERE g_shift = '{$g_shift}' ORDER BY g_date DESC limit 1";
$result = $db->query($query);
$manning = mysqli_fetch_object($result);

if($manning) {
    $manning_date = $manning->g_date;
    $ot_number = $manning->ot_number + 1 ;
    $tl_boxes = json_decode($manning->tl_boxes, true);
    $processes = json_decode($manning->processes, true);
    $other_processes = json_decode($manning->other_processes, true);
    //$shift = $manning->g_shift_type;

    //Current GL
    $allocated['gl'] = $manning->group_leader;
    $query = "SELECT * FROM {$tblManningSetting} WHERE (set_type = 'team_leader' OR set_type = 'group_leader' OR set_type = 'member')  AND shift_type='{$shift}'";
    $result = $db->query($query);
    while($row=mysqli_fetch_object($result)){
        $key = $row->set_type;
        if($tl_boxes) {
            foreach ($tl_boxes as $tl) {
                foreach ($tl as $member){
                    if($member == $row->id){
                        if(isset($allocated[$key][$member]))
                            $allocated[$key][$member] += 1;
                        else
                            $allocated[$key][$member] = 1;
                    }
                }
            }
        }

        if($processes) {
            foreach ($processes as $process) {
                foreach ($process as $member){
                    if($member == $row->id){
                        if(isset($allocated[$key][$member]))
                            $allocated[$key][$member] += 1;
                        else
                            $allocated[$key][$member] = 1;
                    }
                }
            }
        }

        if($other_processes) {
            foreach ($other_processes as $process) {
                foreach ($process as $member){
                    $members = explode(",", $member);
                    foreach($members as $m) {
                        if($m == $row->id){
                            if(isset($allocated[$key][$m]))
                                $allocated[$key][$m] += 1;
                            else
                                $allocated[$key][$m] = 1;
                        }
                    }

                }
            }
        }
    }
}

//Get last reset datetime
$reset_datetime = "";
$query = "SELECT * FROM {$tblManningReset} WHERE g_shift = '{$g_shift}' ORDER BY reset_timestamp DESC limit 1";
$result = $db->query($query);
$reset = mysqli_fetch_object($result);
if($reset)
    $reset_datetime = date('d-m-Y H:i:s', strtotime($reset->reset_timestamp));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Andon Settings</title>
    <!-- Fonts -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-timepicker.min.css" rel="stylesheet">
    <link href="../css/select2.min.css" rel="stylesheet">
    <link href="../js/jquery-ui.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet"/>
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js')}}"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js')}}"></script>
    <![endif]-->
    <script src="../js/jquery-3.2.1.min.js"></script>
    <script src="../js/moment.min.js"></script>
    <script src="../js/amcharts/amcharts.js"></script>
    <script src="../js/amcharts/serial.js"></script>
    <script src="../js/amcharts/themes/light.js"></script>
    <script src="../js/amcharts/plugins/export/export.min.js"></script>
    <script src="../js/select2.min.js"></script>
    <link rel="stylesheet" href="../js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="../css/font-awesome.css">
    <link rel="stylesheet" href="../assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="../assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="../assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>
<style>
    h4, h5 {
        font-weight: bold;
    }

    .left-div{
        cursor: move;
        text-align:center;
        color:#fff;
        margin-top: 10px;
    }

    .leader {
        background-color:#2d3192;
    }

    .member1{
        background-color:#2d3192;
        padding: 20px;
    }

    .member2{
        background-color:#0e74bc;
        padding: 20px;
    }

    .member3 {
        background-color:#4ec9f2;
        padding: 20px;
    }

    .td-title{
        font-size: 16px;
        font-weight: bold;
        background-color: #f2f0f0;
        height: 70px;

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
                <div class="col-md-3" style="padding-left: 25px;">
                    <h3>Manning Input</h3>
                </div>
                <div class="col-md-5" style="padding-top: 10px; font-weight: bold; font-size: 16px;">
                    SELECT SHIFT :
                    <?php
                    if($shift == "red") {
                        echo '
                    <button class="btn btn-danger select-shift" type="button" style="width:120px;" data-shift="red">RED</button>
                    <button class="btn btn-primary select-shift" type="button" style="width:120px; opacity: 0.5" data-shift="blue">BLUE</button>';
                    } else {
                        echo '
                    <button class="btn btn-danger select-shift" type="button" style="width:120px; opacity: 0.5" data-shift="red">RED</button>
                    <button class="btn btn-primary select-shift" type="button" style="width:120px; " data-shift="blue">BLUE</button>';

                    }
                    ?>
                </div>
                <div class="col-md-2" style="padding-top: 10px; text-align: center;">
                    <a title="Reset" id="reset_input" class="btn btn-danger2" type="button" style="width:120px;">RESET ALL</a><br/>
                    <span id="reset_datetime"><?php echo $reset_datetime;?></span>
                </div>

                <div class="col-md-2" style="padding-top: 10px; text-align: left;">
                    <form id="g_shift_form" method="post" action="manning_input.php">
                        <select class="form-control" id="select_g_shift" name="select_g_shift">
                            <?php
                            if($g_shift == "shift1") {
                                echo "<option value='shift1' selected data-color='".$shift1_color."'>Shift 1</option>";
                                echo "<option value='shift2' data-color='".$shift2_color."'>Shift 2</option>";
                            } else {
                                echo "<option value='shift1' data-color='".$shift1_color."'>Shift 1</option>";
                                echo "<option value='shift2' selected data-color='".$shift2_color."'>Shift 2</option>";
                            }
                            ?>
                        </select>
                        <input id="g_shift" name="g_shift" value="<?php echo $g_shift; ?>" type="hidden">
                        <input id="g_date" name="g_date" value="<?php echo $manning_date; ?>" type="hidden">
                        <input id="shift_type" name="shift_type" type="hidden" value="<?php echo $shift; ?>">
                        <input id="ot_number" name="ot_number" type="hidden" value="<?php echo $ot_number-1; ?>">
                    </form>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3" style="position: fixed; height: 89%;z-index: 9999999999;overflow-y: scroll;">
                    <h4>MEMBERS TO ALLOCATE</h4>
                    <div class="row" id="allocation_div" style="">
                        <div class="col-md-12">
                            <h5 style="font-weight: bold; font-size: 16px;">Group Leader</h5>
                            <div style="height: 10px;border-top: 1px solid #c5c5c5;"></div>
                            <div id="gl_div" class="col-md-12" style="min-height: 100px;">
                                <?php
                                $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'group_leader' AND shift_type='{$shift}' AND id != '{$allocated['gl']}'";
                                $result = $db->query($query);
                                $num = mysqli_num_rows($result);
                                if($num > 0) {
                                    while ($row = mysqli_fetch_array($result)) {
                                        if(!isset($allocated['group_leader'][$row['id']])) {
                                            echo "<div class='col-md-6' style='padding: 10px;'>";
                                            echo "<div class='left-div leader' id='gl_".$row['id']."' data-count='1'>";
                                            echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                            echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                            echo "<div style='padding: 7px;'>";
                                            echo $row['set_value'];
                                            echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                            echo "</div>";
                                            echo "</div>";
                                            echo "</div>";
                                        } else {
                                            if($allocated['group_leader'][$row['id']] < 4) {
                                                $count = $allocated['group_leader'][$row['id']] + 1;
                                                echo "<div class='col-md-6' style='padding: 10px;'>";
                                                echo "<div class='left-div leader' id='gl_" . $row['id'] . "' data-count='".$count."'>";
                                                echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $row['set_value'];
                                                echo " (" . strtoupper(substr($row['shift_type'], 0, 1)) . ")";
                                                echo "</div>";
                                                echo "</div>";
                                                echo "</div>";
                                            }
                                        }

                                    }
                                } else {
                                    echo "No Group Leaders!";
                                }

                                ?>
                            </div>
                        </div>

                        <div style="margin-top: 20px;" class="col-md-12">
                            <h5 style="font-weight: bold; font-size: 16px;">Team Leader</h5>
                            <div style="height: 10px;border-top: 1px solid #c5c5c5;"></div>
                            <div id="tl_div" class="col-md-12" style="min-height: 100px;">
                                <?php
                                $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'team_leader' AND shift_type='{$shift}' AND id != '{$allocated['gl']}'";
                                $result = $db->query($query);
                                $num = mysqli_num_rows($result);
                                if($num > 0) {
                                    while ($row = mysqli_fetch_array($result)) {
                                        if(!isset($allocated['team_leader'][$row['id']])) {
                                            echo "<div class='col-md-6' style='padding: 10px;'>";
                                            echo "<div class='left-div leader' id='tl_".$row['id']."' data-count='1'>";
                                            echo "<div class='team-leader' style='width: 100%; height: 10px;'></div>";
                                            echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                            echo "<div class='team-leader' style='width: 100%; height: 5px;'></div>";
                                            echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                            echo "<div style='padding: 7px;'>";
                                            echo $row['set_value'];
                                            echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                            echo "</div>";
                                            echo "</div>";
                                            echo "</div>";
                                        } else{
                                            if($allocated['team_leader'][$row['id']] < 4) {
                                                $count = $allocated['team_leader'][$row['id']] + 1;
                                                echo "<div class='col-md-6' style='padding: 10px;'>";
                                                echo "<div class='left-div leader' id='tl_".$row['id']."' data-count='".$count."'>";
                                                echo "<div class='team-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                echo "<div class='team-leader' style='width: 100%; height: 5px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $row['set_value'];
                                                echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                                echo "</div>";
                                            }
                                        }
                                    }
                                } else {
                                    echo "No Team Leaders!";
                                }
                                ?>
                            </div>
                        </div>

                        <div style="margin-top: 20px;" class="col-md-12">
                            <h5 style="font-weight: bold; font-size: 16px;">Members</h5>
                            <div style="height: 10px;border-top: 1px solid #c5c5c5;"></div>
                            <div id="member_div" class="col-md-12" style="min-height: 100px;">
                                <?php
                                $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'member' AND shift_type='{$shift}' AND id != '{$allocated['gl']}'";
                                $result = $db->query($query);
                                $num = mysqli_num_rows($result);
                                if($num > 0) {
                                    while ($row = mysqli_fetch_array($result)) {
                                        if(!isset($allocated['member'][$row['id']])) {
                                            echo "<div class='col-md-6' style='padding: 10px;'>";
                                            if($row['member_type'] == "dark_blue")
                                                echo "<div class='left-div member1' id='member_".$row['id']."' data-count='1'>";
                                            else if($row['member_type'] == "blue")
                                                echo "<div class='left-div member2' id='member_".$row['id']."' data-count='1'>";
                                            else
                                                echo "<div class='left-div member3' id='member_".$row['id']."' data-count='1'>";
                                            echo $row['set_value'];
                                            echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                            echo "</div>";
                                            echo "</div>";
                                        } else {
                                            if($allocated['member'][$row['id']] < 4) {
                                                $count = $allocated['member'][$row['id']] + 1;
                                                echo "<div class='col-md-6' style='padding: 10px;'>";
                                                if($row['member_type'] == "dark_blue")
                                                    echo "<div class='left-div member1' id='member_".$row['id']."' data-count='".$count."'>";
                                                else if($row['member_type'] == "blue")
                                                    echo "<div class='left-div member2' id='member_".$row['id']."' data-count='".$count."'>";
                                                else
                                                    echo "<div class='left-div member3' id='member_".$row['id']."' data-count='".$count."'>";
                                                echo $row['set_value'];
                                                echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                            }
                                        }
                                    }
                                } else {
                                    echo "No Members!";
                                }

                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-9" style="padding-top: 10px; float:right;">
                    <div class="col-md-12"><!---------GL Div------------>
                        <div style="height:60px; display: table-cell; padding: 20px;">
                            <span style="font-size: 18px; font-weight: bold">Group Leader</span>
                        </div>
                        <div style="height:60px; padding: 10px; border: 1px solid #c5c5c5; width: 250px; display: table-cell" id="selected_gl">

                            <?php
                            if($manning && $manning->group_leader){
                                $query = "SELECT * FROM {$tblManningSetting} WHERE id = '{$manning->group_leader}'";
                                $result = $db->query($query);
                                $row = mysqli_fetch_array($result);

                                if($row['set_type'] == "group_leader") {
                                    echo "<div class='left-div leader' id='gl_".$row['id']."'>";
                                    echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='gl'>remove</a>";
                                    echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                    echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                    echo "<div style='padding: 7px;'>";
                                    echo $row['set_value'];
                                    echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                    echo "</div>";
                                    echo "</div>";
                                } else if($row['set_type'] == 'team_leader') {
                                    echo "<div class='left-div leader' id='tl_".$row['id']."'>";
                                    echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='gl'>remove</a>";
                                    echo "<div class='team-leader' style='width: 100%; height: 10px;'></div>";
                                    echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                    echo "<div class='team-leader' style='width: 100%; height: 5px;'></div>";
                                    echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                    echo "<div style='padding: 7px;'>";
                                    echo $row['set_value'];
                                    echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                    echo "</div>";
                                    echo "</div>";
                                } else {
                                    if($row['member_type'] == "dark_blue")
                                        echo "<div class='left-div member1' id='member_".$row['id']."'>";
                                    else if($row['member_type'] == "blue")
                                        echo "<div class='left-div member2' id='member_".$row['id']."'>";
                                    else
                                        echo "<div class='left-div member3' id='member_".$row['id']."'>";

                                    echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='gl'>remove</a>";

                                    echo $row['set_value'];
                                    echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                    echo "</div>";
                                }
                            }
                            ?>

                        </div>
                    </div>

                    <div class="col-md-12" style="padding-top: 20px;"> <!---------TL Table------------>
                        <div style="position: absolute; top 120px; left: 100%;padding-top: 10px;font-size: 16px; font-weight: bold"><a class="add_ot" style="cursor: pointer">+OT</a></div>
                        <table class="table table-bordered" id="allocate_table">
                            <thead>
                            <tr>
                                <th style="width: 200px;"></th>
                                <?php
                                for($i=1; $i<$ot_number; $i++){
                                    echo "<th style='width: 18%;'>P".$i."</th>";
                                }
                                ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'tl_box'";
                            $result = $db->query($query);
                            $num = mysqli_num_rows($result);
                            if($num > 0) {
                                while ($row = mysqli_fetch_array($result)) {
                                    echo "<tr class='process-tr' data-process='".$row['id']."'>";
                                    echo "<td class='td-title' style='vertical-align: middle;'>";
                                    echo $row['set_value'];
                                    echo "</td>";
                                    for($i=1; $i<$ot_number; $i++){
                                        echo "<td class='member-td member-"."p".$i."' id='member_".$row['id']."_p".$i."' data-column='".$row['id']."' data-save='tl_box'>";
                                        if(isset($tl_boxes[$row['id']]['p'.$i])) {
                                            $sql = "SELECT * FROM {$tblManningSetting} WHERE id = '{$tl_boxes[$row['id']]['p'.$i]}'";
                                            $res = $db->query($sql);
                                            $tl_box = mysqli_fetch_array($res);

                                            if($tl_box['set_type'] == "group_leader") {
                                                echo "<div class='left-div leader st-".$tl_box['id']."' id='sm_".$tl_box['id']."' style='min-width:100px;'>";
                                                echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='tl_box'>remove</a>";
                                                echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $tl_box['set_value'];
                                                echo " (".strtoupper(substr($tl_box['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                            } else if($tl_box['set_type'] == "team_leader") {
                                                echo "<div class='left-div leader st-".$tl_box['id']."' id='sm_".$tl_box['id']."' style='min-width:100px;'>";
                                                echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='tl_box'>remove</a>";
                                                echo "<div class='team-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                echo "<div class='team-leader' style='width: 100%; height: 5px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $tl_box['set_value'];
                                                echo " (".strtoupper(substr($tl_box['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                            } else {
                                                if($tl_box['member_type'] == "dark_blue")
                                                    echo "<div class='left-div member1 sm-".$tl_box['id']."' id='sm_".$tl_box['id']."'>";
                                                else if($tl_box['member_type'] == "blue")
                                                    echo "<div class='left-div member2 sm-".$tl_box['id']."' id='sm_".$tl_box['id']."'>";
                                                else
                                                    echo "<div class='left-div member3 sm-".$tl_box['id']."' id='sm_".$tl_box['id']."'>";

                                                echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='tl_box'>remove</a>";
                                                echo $tl_box['set_value'];
                                                echo " (".strtoupper(substr($tl_box['shift_type'],0,1)).")";
                                                echo "</div>";
                                            }
                                        } else{
                                            echo "&nbsp;";
                                        }
                                        echo "</td>";
                                    }

                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='".$ot_number."'>No TL Boxes!</td></tr>";
                            }
                            ?>
                            <tr>
                                <td colspan="<?php echo $ot_number;?>" style="border: 0px; text-align: left; font-weight: bold; font-size: 20px;" id="process_title">PROCESSES</td>
                            </tr>

                            <?php
                            $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'process'";
                            $result = $db->query($query);
                            $num = mysqli_num_rows($result);
                            if($num > 0) {
                                while ($row = mysqli_fetch_array($result)) {
                                    echo "<tr class='process-tr' data-process='".$row['id']."'>";
                                    echo "<td class='td-title' style='vertical-align: middle;'>";
                                    echo $row['set_value'];
                                    echo "</td>";
                                    for($i=1; $i<$ot_number; $i++){
                                        echo "<td class='member-td member-"."p".$i."' id='member_".$row['id']."_p".$i."' data-column='".$row['id']."' data-save='process'>";

                                        if(isset($processes[$row['id']]['p'.$i])) {
                                            $sql = "SELECT * FROM {$tblManningSetting} WHERE id = '{$processes[$row['id']]['p'.$i]}'";
                                            $res = $db->query($sql);
                                            $pro = mysqli_fetch_array($res);

                                            if($pro['set_type'] == "group_leader") {
                                                echo "<div class='left-div leader st-".$pro['id']."' id='sm_".$pro['id']."' style='min-width:100px;'>";
                                                echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='member'>remove</a>";
                                                echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $pro['set_value'];
                                                echo " (".strtoupper(substr($pro['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                            } else if($pro['set_type'] == "team_leader") {
                                                echo "<div class='left-div leader st-".$pro['id']."' id='sm_".$pro['id']."' style='min-width:100px;'>";
                                                echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='member'>remove</a>";
                                                echo "<div class='team-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                echo "<div class='team-leader' style='width: 100%; height: 5px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $pro['set_value'];
                                                echo " (".strtoupper(substr($pro['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                            } else {
                                                if($pro['member_type'] == "dark_blue")
                                                    echo "<div class='left-div member1 sm-".$pro['id']."' id='sm_".$pro['id']."'>";
                                                else if($pro['member_type'] == "blue")
                                                    echo "<div class='left-div member2 sm-".$pro['id']."' id='sm_".$pro['id']."'>";
                                                else
                                                    echo "<div class='left-div member3 sm-".$pro['id']."' id='sm_".$pro['id']."'>";

                                                echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='member'>remove</a>";
                                                echo $pro['set_value'];
                                                echo " (".strtoupper(substr($pro['shift_type'],0,1)).")";
                                                echo "</div>";
                                            }


                                        } else{
                                            echo "&nbsp;";
                                        }
                                        echo "</td>";
                                    }

                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='".$ot_number."'>No Processes!</td></tr>";
                            }

                            ?>

                            <tr>
                                <td colspan="<?php echo $ot_number;?>" style="border: 0px; text-align: left; font-weight: bold; font-size: 20px;" id="process_title">Other PROCESSES</td>
                            </tr>

                            <?php
                            $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'other_process'";
                            $result = $db->query($query);
                            $num = mysqli_num_rows($result);
                            if($num > 0) {
                                while ($row = mysqli_fetch_array($result)) {
                                    echo "<tr class='process-tr' data-process='".$row['id']."'>";
                                    echo "<td class='td-title' style='vertical-align: middle;'>";
                                    echo $row['set_value'];
                                    echo "</td>";
                                    for($i=1; $i<$ot_number; $i++){
                                        echo "<td class='other-process member-"."p".$i."' id='member_".$row['id']."_p".$i."' data-column='".$row['id']."'>";

                                        if(isset($other_processes[$row['id']]['p'.$i])) {

                                            $members = explode(",", $other_processes[$row['id']]['p'.$i]);

                                            foreach($members as $member){
                                                $sql = "SELECT * FROM {$tblManningSetting} WHERE id = '{$member}'";
                                                $res = $db->query($sql);
                                                $pro = mysqli_fetch_array($res);

                                                if($pro['set_type'] == "group_leader") {
                                                    echo "<div class='left-div leader st-".$pro['id']."' id='sm_".$pro['id']."' style='min-width:100px;' data-period='".$i."'>";
                                                    echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='other_process'>remove</a>";
                                                    echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                                    echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                                    echo "<div style='padding: 7px;'>";
                                                    echo $pro['set_value'];
                                                    echo " (".strtoupper(substr($pro['shift_type'],0,1)).")";
                                                    echo "</div>";
                                                    echo "</div>";
                                                } else if($pro['set_type'] == "team_leader") {
                                                    echo "<div class='left-div leader st-".$pro['id']."' id='sm_".$pro['id']."' style='min-width:100px;' data-period='".$i."'>";
                                                    echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='other_process'>remove</a>";
                                                    echo "<div class='team-leader' style='width: 100%; height: 10px;'></div>";
                                                    echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                    echo "<div class='team-leader' style='width: 100%; height: 5px;'></div>";
                                                    echo "<div style='width: 100%; background-color: yellow; height: 6px;'></div>";
                                                    echo "<div style='padding: 7px;'>";
                                                    echo $pro['set_value'];
                                                    echo " (".strtoupper(substr($pro['shift_type'],0,1)).")";
                                                    echo "</div>";
                                                    echo "</div>";
                                                } else {
                                                    if($pro['member_type'] == "dark_blue")
                                                        echo "<div class='left-div member1 sm-".$pro['id']."' id='sm_".$pro['id']."' data-period='".$i."'>";
                                                    else if($pro['member_type'] == "blue")
                                                        echo "<div class='left-div member2 sm-".$pro['id']."' id='sm_".$pro['id']."' data-period='".$i."'>";
                                                    else
                                                        echo "<div class='left-div member3 sm-".$pro['id']."' id='sm_".$pro['id']."' data-period='".$i."'>";

                                                    echo "<a class='btn btn-xs btn-danger pull-right reset remove' data-item='other_process'>remove</a>";
                                                    echo $pro['set_value'];
                                                    echo " (".strtoupper(substr($pro['shift_type'],0,1)).")";
                                                    echo "</div>";
                                                }
                                            }
                                        } else{
                                            echo "&nbsp;";
                                        }
                                        echo "</td>";
                                    }

                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='".$ot_number."'>No Other Processes!</td></tr>";
                            }

                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-md-12" style="height: 50px;"></div>
            </div>
        </div>
    </main>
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


</body>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/bootstrap-timepicker.min.js"></script>
<script src="../js/jquery-ui.js"></script>
<script src="../js/custom.js"></script>
<script src="../assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="../assets/js/custom.js"></script>
<script>
    $(document).ready(function () {

        $(document).on('click', '#reset_input', function () {
            var g_shift = $("#g_shift").val();
            var g_date = $("#g_date").val();
            $.ajax({
                url: "manning_actions.php",
                method: "post",
                data: {g_shift: g_shift, g_date:g_date, action: 'reset_manning_input'},
            }).done(function (res) {
                if(res == "ok") {
                    location.reload();
                } else {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });

        $(".left-div").draggable({
            revert: "invalid",
            helper: 'clone',
            opacity:0.7,
            zIndex:10000,
            start: function() {
                $(this).draggable({ revert: "invalid" });
            }
        });


        $(".remove").on('click', function () {
            var div = $(this).closest('div');
            var kind = $(this).data('item');
            var column = 0, row = 0 , del_member = 0;
            if(kind != "gl") {
                var item_id = $(this).closest('td').attr('id').split("_");

                column = item_id[1];
                row = item_id[2];

                var del_member_str = div.attr('id').split("_");
                del_member = del_member_str[1];
            }

            var g_shift = $("#g_shift").val();
            var g_date = $("#g_date").val();
            $.ajax({
                url: "manning_actions.php",
                method: "post",
                data: {
                    g_shift: g_shift,
                    g_date:g_date,
                    kind: kind,
                    column: column,
                    row: row,
                    del_member:del_member,
                    action: 'remove_manning_input'}
            }).done(function (res) {
                if(res == "ok") {
                    div.remove();
                    var shift = $("#shift_type").val();
                    read_left(shift);
                } else {
                    $("#fault_message").text("Remove Failed!");
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });

        $("#selected_gl").droppable({
            drop: function( event, ui ) {
                if($(this).find('.left-div').length > 0) {
                    $(ui.draggable).draggable({ revert: "valid" });
                    $(this).droppable( "option", "disabled", false );
                } else{
                    var gl_id = $(ui.draggable).attr("id");
                    var g_shift = $("#g_shift").val();
                    var g_date = $("#g_date").val();
                    var shift_type = $("#shift_type").val();
                    var gls = gl_id.split('_');
                    var gl = gls[1];

                    if($(".sm-"+gl).length > 0 || $(".st-"+gl).length > 0) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        $(this).droppable( "option", "disabled", false );
                        return false;
                    }

                    $(ui.draggable).clone().appendTo($(this));
                    $(this).droppable( "option", "disabled", true );

                    $.ajax({
                        url: "manning_actions.php",
                        method: "post",
                        data: {g_shift: g_shift, g_date:g_date, gl_id:gl, shift_type:shift_type, action: 'set_group_leader'},
                    }).done(function (res) {
                        if(res == "ok") {
                            $(ui.draggable).remove();
                            $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                $("#success-alert").slideUp(500);
                            });
                        } else {
                            $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                $("#fault-alert").slideUp(500);
                            });
                        }

                    });
                }
            }
        });

        $(".member-td").droppable({
            drop: function( event, ui ) {

                if($(this).find('.left-div').length > 0) {
                    $(ui.draggable).draggable({ revert: "valid" });
                    $(this).droppable( "option", "disabled", false );
                } else{
                    var period = $(this).attr('id').split('_');
                    var period_id = period[2];
                    var periods = "";

                    if($(ui.draggable).data('period') == period_id){
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    }

                    var member_id = $(ui.draggable).attr("id");
                    var members = member_id.split('_');
                    var member = members[1];

                    var p_member = 0;
                    $(".member-"+period_id).each(function () {
                        if($(this).find('.left-div').length > 0){
                            var m = $(this).find('.left-div').attr('id').replace('sm_','');
                            m = m.replace('gl_','');
                            m = m.replace('tl_','');
                            m = m.replace('member_','');

                            if(m == member) {
                                p_member ++;
                            }
                        }
                    });

                    if( p_member > 0 ){
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    } else {
                        $(ui.draggable).data("period", period_id);
                    }

                    var already = $(document).find(".sm-"+member).length;
                    if(already > 3) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    }

                    var ot_number = $("#ot_number").val();
                    var count = parseInt(ui.draggable.data('count'));

                    if(already > count) {
                        count = already + 1;
                    }

                    if(ot_number < count) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    } else{
                        ui.draggable.data('count', count + 1);
                    }

                    $(this).droppable( "option", "disabled", true );

                    $(ui.draggable).clone().appendTo($(this));

                    if(ot_number == count) {
                        $(ui.draggable).remove();
                    }

                    var g_shift = $("#g_shift").val();
                    var g_date = $("#g_date").val();
                    var shift_type = $("#shift_type").val();
                    var process_member = $(this).attr('id').replace('member_', '');
                    var save_kind = $(this).data('save');

                    $.ajax({
                        url: "manning_actions.php",
                        method: "post",
                        data: {
                            g_shift: g_shift,
                            g_date:g_date,
                            shift_type:shift_type,
                            member:member,
                            process_member:process_member,
                            save_kind:save_kind,
                            action: 'set_process_member'}
                    }).done(function (res) {
                        if(res == "ok") {
                            //$("#g_shift_form").submit();
                            $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                $("#success-alert").slideUp(500);
                            });
                        } else {
                            $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                $("#fault-alert").slideUp(500);
                            });
                        }
                    });
                }
            }
        });

        $(".other-process").droppable({
            drop: function( event, ui ) {
                var period = $(this).attr('id').split('_');
                var period_id = period[2];

                var e_id = $(ui.draggable).attr('id').split("_");
                if($(this).find('#sm_'+e_id[1]).length > 0) {
                    $(ui.draggable).draggable({ revert: "valid" });
                    return false;
                }

                if($(ui.draggable).data('period') == period_id){
                    $(ui.draggable).draggable({ revert: "valid" });
                    return false;
                }

                var member_id = $(ui.draggable).attr("id");
                var members = member_id.split('_');
                var member = members[1];

                var p_member = 0;
                $(".member-"+period_id).each(function () {
                    if($(this).find('.left-div').length > 0){
                        var m = $(this).find('.left-div').attr('id').replace('sm_','');
                        m = m.replace('gl_','');
                        m = m.replace('tl_','');
                        m = m.replace('member_','');
                        if(m == member) {
                            p_member ++;
                        }
                    }
                });

                if( p_member > 0 ){
                    $(ui.draggable).draggable({ revert: "valid" });
                    return false;
                } else {
                    $(ui.draggable).data("period", period_id);
                }

                var already = $(document).find(".sm-"+member).length;
                if(already > 3) {
                    $(ui.draggable).draggable({ revert: "valid" });
                    return false;
                }

                var ot_number = $("#ot_number").val();
                var count = parseInt(ui.draggable.data('count'));

                if(already > count) {
                    count = already + 1;
                }

                if(ot_number < count) {
                    $(ui.draggable).draggable({ revert: "valid" });
                    return false;
                } else{
                    ui.draggable.data('count', count + 1);
                }

                $(ui.draggable).clone().appendTo($(this));

                if(ot_number == count) {
                    $(ui.draggable).remove();
                }

                var g_shift = $("#g_shift").val();
                var g_date = $("#g_date").val();
                var shift_type = $("#shift_type").val();
                var process_member = $(this).attr('id').replace('member_', '');

                $.ajax({
                    url: "manning_actions.php",
                    method: "post",
                    data: {
                        g_shift: g_shift,
                        g_date:g_date,
                        shift_type:shift_type,
                        member:member,
                        process_member:process_member,
                        action: 'set_other_process_member'}
                }).done(function (res) {
                    if(res == "ok") {
                        //$("#g_shift_form").submit();
                        $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                            $("#success-alert").slideUp(500);
                        });
                    } else {
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                            $("#fault-alert").slideUp(500);
                        });
                    }
                });
            }
        });

        $(document).on('click', ".select-shift", function () {
            var shift = $(this).data('shift');
            $(".select-shift").css('opacity', '0.5');
            $(this).css('opacity', '1.0');
            $("#shift_type").val(shift);

            var g_shift = $("#select_g_shift option[data-color='" + shift +"']").val();
            $("#select_g_shift").val(g_shift);
            $("#g_shift_form").submit();
            //read_left(shift);
        });

        $(document).on('click', ".add_ot", function () {
            var table = $("#allocate_table");
            var tds = $("#process_title").attr('colspan');
            var number = parseInt(tds);
            var g_shift = $("#g_shift").val();
            var g_date = $("#g_date").val();

            if(number > 5) {
                $("#fault_message").text("Can't plus more than 5.");
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                    $("#fault-alert").slideUp(500);
                });
                return false;
            } else{
                $.ajax({
                    url: "manning_actions.php",
                    method: "post",
                    data: {
                        g_shift: g_shift,
                        g_date:g_date,
                        ot_number:number,
                        action: 'set_ot_member'
                    }
                }).done(function (res) {

                    $("#ot_number").val(number);

                    if(res == "ok") {
                        table.find('thead').find('tr').append('<th>P'+number+'</th>');
                        table.find('tbody').find('tr.process-tr').each(function () {
                            var process = $(this).data('process');
                            $(this).append('<td class="member-td" id="member_'+process+'_p'+number+'"></td>');
                        });
                        table.find('tbody').find('tr.tl-tr').each(function () {
                            var tl = $(this).data('tl');
                            $(this).append('<td class="tl-td" id="tl_'+tl+'_p'+number+'"></td>');
                        });

                        $("#process_title").attr('colspan', number+1);

                        $(".left-div").draggable({
                            revert: "invalid",
                            helper: 'clone',
                            opacity:0.7,
                            zIndex:10000,
                            start: function() {
                                $(this).draggable({ revert: "invalid" });
                            },
                        });

                        $("#selected_gl").droppable({
                            drop: function( event, ui ) {
                                if($(this).find('.left-div').length > 0) {
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    $(this).droppable( "option", "disabled", false );
                                } else{
                                    var gl_id = $(ui.draggable).attr("id");
                                    var g_shift = $("#g_shift").val();
                                    var g_date = $("#g_date").val();
                                    var shift_type = $("#shift_type").val();
                                    var gls = gl_id.split('_');
                                    var gl = gls[1];

                                    if($(".sm-"+gl).length > 0 || $(".st-"+gl).length > 0) {
                                        $(ui.draggable).draggable({ revert: "valid" });
                                        $(this).droppable( "option", "disabled", false );
                                        return false;
                                    }

                                    $(ui.draggable).clone().appendTo($(this));
                                    $(this).droppable( "option", "disabled", true );

                                    $.ajax({
                                        url: "manning_actions.php",
                                        method: "post",
                                        data: {g_shift: g_shift, g_date:g_date, gl_id:gl, shift_type:shift_type, action: 'set_group_leader'},
                                    }).done(function (res) {
                                        if(res == "ok") {
                                            //$("#g_shift_form").submit();
                                            $(ui.draggable).remove();
                                            $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                                $("#success-alert").slideUp(500);
                                            });
                                        } else {
                                            $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                                $("#fault-alert").slideUp(500);
                                            });
                                        }

                                    });
                                }
                            }
                        });

                        $(".member-td").droppable({
                            drop: function( event, ui ) {

                                if($(this).find('.left-div').length > 0) {
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    $(this).droppable( "option", "disabled", false );
                                } else{
                                    var period = $(this).attr('id').split('_');
                                    var period_id = period[2];
                                    var periods = "";

                                    if($(ui.draggable).data('period') == period_id){
                                        $(ui.draggable).draggable({ revert: "valid" });
                                        return false;
                                    }

                                    var member_id = $(ui.draggable).attr("id");
                                    var members = member_id.split('_');
                                    var member = members[1];

                                    var p_member = 0;
                                    $(".member-"+period_id).each(function () {
                                        if($(this).find('.left-div').length > 0){
                                            var m = $(this).find('.left-div').attr('id').replace('sm_','');
                                            m = m.replace('gl_','');
                                            m = m.replace('tl_','');
                                            m = m.replace('member_','');
                                            if(m == member) {
                                                p_member ++;
                                            }
                                        }
                                    });

                                    if( p_member > 0 ){
                                        $(ui.draggable).draggable({ revert: "valid" });
                                        return false;
                                    } else {
                                        $(ui.draggable).data("period", period_id);
                                    }

                                    var already = $(document).find(".sm-"+member).length;
                                    if(already > 3) {
                                        $(ui.draggable).draggable({ revert: "valid" });
                                        return false;
                                    }

                                    var ot_number = $("#ot_number").val();
                                    var count = parseInt(ui.draggable.data('count'));

                                    if(already > count) {
                                        count = already + 1;
                                    }

                                    if(ot_number < count) {
                                        $(ui.draggable).draggable({ revert: "valid" });
                                        return false;
                                    } else{
                                        ui.draggable.data('count', count + 1);
                                    }

                                    $(this).droppable( "option", "disabled", true );

                                    $(ui.draggable).clone().appendTo($(this));

                                    if(ot_number == count) {
                                        $(ui.draggable).remove();
                                    }

                                    var g_shift = $("#g_shift").val();
                                    var g_date = $("#g_date").val();
                                    var shift_type = $("#shift_type").val();
                                    var process_member = $(this).attr('id').replace('member_', '');
                                    var save_kind = $(this).data('save');

                                    $.ajax({
                                        url: "manning_actions.php",
                                        method: "post",
                                        data: {
                                            g_shift: g_shift,
                                            g_date:g_date,
                                            shift_type:shift_type,
                                            member:member,
                                            process_member:process_member,
                                            save_kind:save_kind,
                                            action: 'set_process_member'}
                                    }).done(function (res) {
                                        console.log(res);
                                        if(res == "ok") {
                                            //$("#g_shift_form").submit();
                                            $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                                $("#success-alert").slideUp(500);
                                            });
                                        } else {
                                            $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                                $("#fault-alert").slideUp(500);
                                            });
                                        }
                                    });
                                }
                            }
                        });

                        $(".other-process").droppable({
                            drop: function( event, ui ) {
                                var period = $(this).attr('id').split('_');
                                var period_id = period[2];

                                var e_id = $(ui.draggable).attr('id').split("_");
                                if($(this).find('#sm_'+e_id[1]).length > 0) {
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    return false;
                                }

                                if($(ui.draggable).data('period') == period_id){
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    return false;
                                }

                                var member_id = $(ui.draggable).attr("id");
                                var members = member_id.split('_');
                                var member = members[1];

                                var p_member = 0;
                                $(".member-"+period_id).each(function () {
                                    if($(this).find('.left-div').length > 0){
                                        var m = $(this).find('.left-div').attr('id').replace('sm_','');
                                        m = m.replace('gl_','');
                                        m = m.replace('tl_','');
                                        m = m.replace('member_','');
                                        if(m == member) {
                                            p_member ++;
                                        }
                                    }
                                });

                                if( p_member > 0 ){
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    return false;
                                } else {
                                    $(ui.draggable).data("period", period_id);
                                }

                                var already = $(document).find(".sm-"+member).length;
                                if(already > 3) {
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    return false;
                                }

                                var ot_number = $("#ot_number").val();
                                var count = parseInt(ui.draggable.data('count'));

                                if(already > count) {
                                    count = already + 1;
                                }

                                if(ot_number < count) {
                                    $(ui.draggable).draggable({ revert: "valid" });
                                    return false;
                                } else{
                                    ui.draggable.data('count', count + 1);
                                }

                                $(ui.draggable).clone().appendTo($(this));

                                if(ot_number == count) {
                                    $(ui.draggable).remove();
                                }

                                var g_shift = $("#g_shift").val();
                                var g_date = $("#g_date").val();
                                var shift_type = $("#shift_type").val();
                                var process_member = $(this).attr('id').replace('member_', '');

                                $.ajax({
                                    url: "manning_actions.php",
                                    method: "post",
                                    data: {
                                        g_shift: g_shift,
                                        g_date:g_date,
                                        shift_type:shift_type,
                                        member:member,
                                        process_member:process_member,
                                        action: 'set_other_process_member'}
                                }).done(function (res) {
                                    if(res == "ok") {
                                        //$("#g_shift_form").submit();
                                        $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                            $("#success-alert").slideUp(500);
                                        });
                                    } else {
                                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                            $("#fault-alert").slideUp(500);
                                        });
                                    }
                                });
                            }
                        });


                    } else {
                        $("#fault_message").text('OT Plus Failed!');
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                            $("#fault-alert").slideUp(500);
                        });
                    }
                });
            }
        });

        $("#select_g_shift").on('change', function () {
            var shift = $(this).find(':selected').attr('data-color')
            $("#shift_type").val(shift);
            $("#g_shift_form").submit();
        });
    });

    function read_left(shift) {
        var g_shift = $("#g_shift").val();
        var g_date = $("#g_date").val();

        $.ajax({
            url: "manning_actions.php",
            method: "post",
            data: {shift: shift, g_shift:g_shift, g_date:g_date, action: 'get_shift_info'},
            dataType:'HTML'
        }).done(function (html) {
            $("#allocation_div").html(html);
            $(".left-div").draggable({
                revert: "invalid",
                opacity:0.7,
                helper: 'clone',
                zIndex:10000,
                start: function() {
                    $(this).draggable({ revert: "invalid" });
                },
            });


            $("#selected_gl").droppable({
                drop: function( event, ui ) {
                    if($(this).find('.left-div').length > 0) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        $(this).droppable( "option", "disabled", false );
                    } else{
                        var gl_id = $(ui.draggable).attr("id");
                        var g_shift = $("#g_shift").val();
                        var g_date = $("#g_date").val();
                        var shift_type = $("#shift_type").val();
                        var gls = gl_id.split('_');
                        var gl = gls[1];

                        if($(".sm-"+gl).length > 0 || $(".st-"+gl).length > 0) {
                            $(ui.draggable).draggable({ revert: "valid" });
                            $(this).droppable( "option", "disabled", false );
                            return false;
                        }

                        $(ui.draggable).clone().appendTo($(this));
                        $(this).droppable( "option", "disabled", true );

                        $.ajax({
                            url: "manning_actions.php",
                            method: "post",
                            data: {g_shift: g_shift, g_date:g_date, gl_id:gl, shift_type:shift_type, action: 'set_group_leader'},
                        }).done(function (res) {
                            if(res == "ok") {
                                //$("#g_shift_form").submit();
                                $(ui.draggable).remove();
                                $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                    $("#success-alert").slideUp(500);
                                });
                            } else {
                                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                    $("#fault-alert").slideUp(500);
                                });
                            }

                        });
                    }
                }
            });

            $(".member-td").droppable({
                drop: function( event, ui ) {

                    if($(this).find('.left-div').length > 0) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        $(this).droppable( "option", "disabled", false );
                    } else{
                        var period = $(this).attr('id').split('_');
                        var period_id = period[2];
                        var periods = "";

                        if($(ui.draggable).data('period') == period_id){
                            $(ui.draggable).draggable({ revert: "valid" });
                            return false;
                        }

                        var member_id = $(ui.draggable).attr("id");
                        var members = member_id.split('_');
                        var member = members[1];

                        var p_member = 0;
                        $(".member-"+period_id).each(function () {
                            if($(this).find('.left-div').length > 0){
                                var m = $(this).find('.left-div').attr('id').replace('sm_','');
                                m = m.replace('gl_','');
                                m = m.replace('tl_','');
                                m = m.replace('member_','');
                                if(m == member) {
                                    p_member ++;
                                }
                            }
                        });

                        if( p_member > 0 ){
                            $(ui.draggable).draggable({ revert: "valid" });
                            return false;
                        } else {
                            $(ui.draggable).data("period", period_id);
                        }

                        var already = $(document).find(".sm-"+member).length;
                        if(already > 3) {
                            $(ui.draggable).draggable({ revert: "valid" });
                            return false;
                        }

                        var ot_number = $("#ot_number").val();
                        var count = parseInt(ui.draggable.data('count'));

                        if(already > count) {
                            count = already + 1;
                        }

                        if(ot_number < count) {
                            $(ui.draggable).draggable({ revert: "valid" });
                            return false;
                        } else{
                            ui.draggable.data('count', count + 1);
                        }

                        $(this).droppable( "option", "disabled", true );

                        $(ui.draggable).clone().appendTo($(this));

                        if(ot_number == count) {
                            $(ui.draggable).remove();
                        }

                        var g_shift = $("#g_shift").val();
                        var g_date = $("#g_date").val();
                        var shift_type = $("#shift_type").val();
                        var process_member = $(this).attr('id').replace('member_', '');
                        var save_kind = $(this).data('save');

                        $.ajax({
                            url: "manning_actions.php",
                            method: "post",
                            data: {
                                g_shift: g_shift,
                                g_date:g_date,
                                shift_type:shift_type,
                                member:member,
                                process_member:process_member,
                                save_kind:save_kind,
                                action: 'set_process_member'}
                        }).done(function (res) {
                            console.log(res);
                            if(res == "ok") {
                                //$("#g_shift_form").submit();
                                $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                    $("#success-alert").slideUp(500);
                                });
                            } else {
                                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                    $("#fault-alert").slideUp(500);
                                });
                            }
                        });
                    }
                }
            });

            $(".other-process").droppable({
                drop: function( event, ui ) {
                    var period = $(this).attr('id').split('_');
                    var period_id = period[2];

                    var e_id = $(ui.draggable).attr('id').split("_");
                    if($(this).find('#sm_'+e_id[1]).length > 0) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    }

                    if($(ui.draggable).data('period') == period_id){
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    }

                    var member_id = $(ui.draggable).attr("id");
                    var members = member_id.split('_');
                    var member = members[1];

                    var p_member = 0;
                    $(".member-"+period_id).each(function () {
                        if($(this).find('.left-div').length > 0){
                            var m = $(this).find('.left-div').attr('id').replace('sm_','');
                            m = m.replace('gl_','');
                            m = m.replace('tl_','');
                            m = m.replace('member_','');
                            if(m == member) {
                                p_member ++;
                            }
                        }
                    });

                    if( p_member > 0 ){
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    } else {
                        $(ui.draggable).data("period", period_id);
                    }

                    var already = $(document).find(".sm-"+member).length;
                    if(already > 3) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    }

                    var ot_number = $("#ot_number").val();
                    var count = parseInt(ui.draggable.data('count'));

                    if(already > count) {
                        count = already + 1;
                    }

                    if(ot_number < count) {
                        $(ui.draggable).draggable({ revert: "valid" });
                        return false;
                    } else{
                        ui.draggable.data('count', count + 1);
                    }

                    $(ui.draggable).clone().appendTo($(this));

                    if(ot_number == count) {
                        $(ui.draggable).remove();
                    }

                    var g_shift = $("#g_shift").val();
                    var g_date = $("#g_date").val();
                    var shift_type = $("#shift_type").val();
                    var process_member = $(this).attr('id').replace('member_', '');

                    $.ajax({
                        url: "manning_actions.php",
                        method: "post",
                        data: {
                            g_shift: g_shift,
                            g_date:g_date,
                            shift_type:shift_type,
                            member:member,
                            process_member:process_member,
                            action: 'set_other_process_member'}
                    }).done(function (res) {
                        if(res == "ok") {
                            //$("#g_shift_form").submit();
                            $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                                $("#success-alert").slideUp(500);
                            });
                        } else {
                            $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                                $("#fault-alert").slideUp(500);
                            });
                        }
                    });
                }
            });
        });
    }
</script>
</html>

