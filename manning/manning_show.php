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

$manning_date = $live_date;
if(isset($_POST['manning_date']))
    $manning_date = convert_date_string($_POST['manning_date']);

//Get Manning info
$query = "SELECT * FROM {$tblManningInfo} WHERE g_shift = '{$g_shift}' AND g_date='{$manning_date}'";
$result = $db->query($query);
$manning = mysqli_fetch_object($result);



$ot_number = 5;
$tl_a = array();
$tl_b = array();
$tl_c = array();
$tl_d = array();
$processes = array();
$other_processes = array();

if($manning) {
    $ot_number = $manning->ot_number + 1 ;
    $tl_boxes = json_decode($manning->tl_boxes, true);
    $processes = json_decode($manning->processes, true);
    $other_processes = json_decode($manning->other_processes, true);
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="600">
    <title>Manning Show</title>
    <!-- Fonts -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-datepicker3.min.css" rel="stylesheet">
    <link href="../css/select2.min.css" rel="stylesheet">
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

    .left-div {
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
                <div class="col-md-2" style="padding-left: 25px;">
                    <h3>Manning Show</h3>
                </div>
                <div class="col-md-6" style="padding-top: 10px; font-weight: bold; font-size: 16px;">
                    SHIFT :

                    <?php
                    if($manning)  {
                        if($manning->g_shift_type == "red") {
                            echo '<button class="btn btn-danger select-shift" type="button" style="width:120px;" data-shift="red">RED</button>';
                        } else{
                            echo '<button class="btn btn-primary select-shift" type="button" style="width:120px;" data-shift="blue">BLUE</button>';
                        }
                    }

                    echo "&nbsp;&nbsp;";echo $live_shift;
                    ?>

                </div>

                <div class="col-md-4" style="padding-top: 10px; text-align: left;">
                    <form id="g_shift_form" method="post" action="manning_show.php">
                        <div class="col-md-6"><input type="text" class="datepicker form-control" name="manning_date" id="manning_date" placeholder="Date Select" value="<?php echo convert_date_string($manning_date); ?>"></div>
                        <div class="col-md-6">
                            <select class="form-control " id="select_g_shift" name="select_g_shift">
                                <?php
                                if($g_shift == "shift1") {
                                    echo "<option value='shift1' selected>Shift 1</option>";
                                    echo "<option value='shift2'>Shift 2</option>";
                                } else {
                                    echo "<option value='shift1'>Shift 1</option>";
                                    echo "<option value='shift2' selected>Shift 2</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
            <div class="row" style="padding-top: 20px;">
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="take_time">Take Time</label>
                        <input type="number" step="1" min="0" class="form-control" id="take_time" name="take_time" value="<?php echo $take_time; ?>" readonly>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="actual_take_time">Actual Take Time</label>
                        <input type="number" step="1" min="0" class="form-control" id="actual_take_time" name="actual_take_time" value="<?php echo $actual_take_time; ?>" readonly>
                    </div>
                </div>
                <div class="col-md-8"><!---------GL Div------------>
                    <div style="height:60px; display: table-cell; padding: 20px;">
                        <span style="font-size: 18px; font-weight: bold">Group Leader</span>
                    </div>
                    <div style="height:60px; border: 1px solid #c5c5c5; width: 250px; display: table-cell; padding: 10px;" id="selected_gl">
                        <?php
                        if($manning && $manning->group_leader){
                            $query = "SELECT * FROM {$tblManningSetting} WHERE id = '{$manning->group_leader}'";
                            $result = $db->query($query);
                            $row = mysqli_fetch_array($result);
                            if($row['set_type'] == "group_leader") {
                                echo "<div class='left-div leader' id='gl_".$row['id']."'>";
                                echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                echo "<div style='padding: 7px;'>";
                                echo $row['set_value'];
                                echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                echo "</div>";
                                echo "</div>";
                            } else if($row['set_type'] == 'team_leader') {
                                echo "<div class='left-div leader' id='tl_".$row['id']."'>";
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
                                echo $row['set_value'];
                                echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                echo "</div>";
                            }
                        }
                        ?>
                    </div>
                </div>

                <div class="col-md-12" style="padding-top: 20px;"> <!---------TL Table------------>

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
                                            echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                            echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                            echo "<div style='padding: 7px;'>";
                                            echo $tl_box['set_value'];
                                            echo " (".strtoupper(substr($tl_box['shift_type'],0,1)).")";
                                            echo "</div>";
                                            echo "</div>";
                                        } else if($tl_box['set_type'] == "team_leader") {
                                            echo "<div class='left-div leader st-".$tl_box['id']."' id='sm_".$tl_box['id']."' style='min-width:100px;'>";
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
                            <td colspan="<?php echo $ot_number;?>" style="border: 0px; text-align: left; font-weight: bold; font-size: 20px;" id="process_title">PROCESS</td>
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
                                    echo "<td class='member-td' id='member_".$row['id']."_p".$i."' data-column='".$row['id']."'>";
                                    if(isset($processes[$row['id']]['p'.$i])) {
                                        $sql = "SELECT * FROM {$tblManningSetting} WHERE id = '{$processes[$row['id']]['p'.$i]}'";
                                        $res = $db->query($sql);
                                        $pro = mysqli_fetch_array($res);
                                        if($pro['set_type'] == "group_leader") {
                                            echo "<div class='left-div leader st-".$pro['id']."' id='st_".$pro['id']."' style='min-width:100px;'>";
                                            echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                            echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                            echo "<div style='padding: 7px;'>";
                                            echo $pro['set_value'];
                                            echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                            echo "</div>";
                                            echo "</div>";
                                        } else if($pro['set_type'] == "team_leader") {
                                            echo "<div class='left-div leader st-".$pro['id']."' id='st_".$pro['id']."' style='min-width:100px;'>";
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
                            <td colspan="<?php echo $ot_number;?>" style="border: 0px; text-align: left; font-weight: bold; font-size: 20px;" id="process_title">Other PROCESS</td>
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
                                    echo "<td class='member-td' id='member_".$row['id']."_p".$i."' data-column='".$row['id']."'>";
                                    if(isset($other_processes[$row['id']]['p'.$i])) {
                                        $members = explode(",", $other_processes[$row['id']]['p'.$i]);
                                        foreach($members as $member){
                                            $sql = "SELECT * FROM {$tblManningSetting} WHERE id = '{$member}'";
                                            $res = $db->query($sql);
                                            $pro = mysqli_fetch_array($res);
                                            if($pro['set_type'] == "group_leader") {
                                                echo "<div class='left-div leader st-".$pro['id']."' id='st_".$pro['id']."' style='min-width:100px;'>";
                                                echo "<div class='group-leader' style='width: 100%; height: 10px;'></div>";
                                                echo "<div style='width: 100%; background-color: yellow; height: 15px;'></div>";
                                                echo "<div style='padding: 7px;'>";
                                                echo $pro['set_value'];
                                                echo " (".strtoupper(substr($row['shift_type'],0,1)).")";
                                                echo "</div>";
                                                echo "</div>";
                                            } else if($pro['set_type'] == "team_leader") {
                                                echo "<div class='left-div leader st-".$pro['id']."' id='st_".$pro['id']."' style='min-width:100px;'>";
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
        </div>
    </main>
</div>

</body>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/bootstrap-datepicker.min.js"></script>
<script src="../js/custom.js"></script>
<script src="../assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="../assets/js/custom.js"></script>
<script>
    $(document).ready(function () {
        $("#select_g_shift").on('change', function () {
            $("#g_shift_form").submit();
        });

        $(".datepicker").datepicker({
            format: 'dd-mm-yyyy'
        });

        $("#manning_date").on('change', function () {
            $("#g_shift_form").submit();
        });
    });
</script>
</html>