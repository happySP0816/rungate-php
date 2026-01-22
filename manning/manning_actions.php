<?php
require_once("../config/config.php");
require_once("../functions.php");

$action = $_POST['action'];
if($action == "" || $action == NULL){
    echo "Action died";
    exit;
}

else if($action == "take_time_save") {
    $set_value = $_POST['set_value'];
    $set_type = $_POST['set_type'];

    $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = '{$set_type}'";
    $result = $db->query($query);
    $object = mysqli_fetch_object($result);

    if($object) {
        $update = "UPDATE {$tblManningSetting} SET set_value='{$set_value}' WHERE set_type = '{$set_type}'";
        $result = $db->query($update);
    } else {
        $insert = "INSERT INTO {$tblManningSetting} (set_value, set_type, image, shift_type, member_type, activated) VALUES ('{$set_value}','{$set_type}', '','','',1)";
        $result = $db->query($insert);
    }

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }

}

else if($action == "update_set_value") {
    $set_id = $_POST['set_id'];
    $set_value = $_POST['set_value'];
    $set_type = $_POST['set_type'];
    $shift_type = $_POST['shift_type'];
    $member_type = $_POST['member_type'];

    if($set_id != 0) {
        $query = "UPDATE {$tblManningSetting} SET set_value = '{$set_value}', shift_type='{$shift_type}', member_type='{$member_type}' WHERE id = {$set_id}";

    } else {
        $query = "INSERT INTO {$tblManningSetting} (set_value, set_type, image, shift_type, member_type, activated) VALUES ('{$set_value}','{$set_type}', '', '{$shift_type}', '{$member_type}', 1)";
    }

    $result = $db->query($query);

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action == "delete_item") {
    $set_id = $_POST['set_id'];
    if($set_id) {
        $delete = "DELETE FROM {$tblManningSetting} WHERE id = {$set_id}";
        $result = $db->query($delete);
        if($result) {
            echo "ok";
        } else {
            echo "fail";
        }
    }
}

else if($action == "get_shift_info") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $shift = $_POST['shift'];
    $query = "UPDATE {$tblManningInfo} SET g_shift_type = '{$shift}' WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);


    $query = "SELECT * FROM {$tblManningInfo} WHERE g_shift = '{$g_shift}' AND g_date='{$g_date}'";
    $result = $db->query($query);
    $manning = mysqli_fetch_object($result);

    $ot_number = 5;
    $tl_a = array();
    $tl_b = array();
    $tl_c = array();
    $tl_d = array();
    $processes = array();
    $allocated = array();
    $allocated['gl'] = 0;
    if($manning) {
        $ot_number = $manning->ot_number + 1 ;
        $tl_boxes = json_decode($manning->tl_boxes, true);
        $processes = json_decode($manning->processes, true);
        $other_processes = json_decode($manning->other_processes, true);
        $shift = $manning->g_shift_type;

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

    //GROUP
    echo '<div class="col-md-12">';
        echo '<h5 style="font-weight: bold; font-size: 16px;">Group Leader</h5>';
        echo '<div style="height: 10px;border-top: 1px solid #c5c5c5;"></div>';
        echo '<div id="gl_div" class="col-md-12" style="min-height: 100px;">';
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
        echo '</div>';
    echo '</div>';

    echo '<div style="margin-top: 20px;" class="col-md-12">';
        echo '<h5 style="font-weight: bold; font-size: 16px;">Team Leader</h5>';
        echo '<div style="height: 10px;border-top: 1px solid #c5c5c5;"></div>';
        echo '<div id="tl_div" class="col-md-12" style="min-height: 100px;">';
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
        echo '</div>';
    echo '</div>';

    echo '<div style="margin-top: 20px;" class="col-md-12">';
        echo '<h5 style="font-weight: bold; font-size: 16px;">Members</h5>';
        echo '<div style="height: 10px;border-top: 1px solid #c5c5c5;"></div>';
        echo '<div id="member_div" class="col-md-12" style="min-height: 100px;">';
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

        echo '</div>';
    echo '</div>';
}

else if($action == "set_group_leader") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $gl_id = $_POST['gl_id'];
    $shift = $_POST['shift_type'];

    $query = "SELECT * FROM {$tblManningInfo} WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);
    $object = mysqli_fetch_object($result);

    if($object) {
        $query = "UPDATE {$tblManningInfo} SET g_shift_type='{$shift}', group_leader='{$gl_id}' WHERE id = '{$object->id}'";
    } else {
        $query = "INSERT INTO {$tblManningInfo} (group_leader, tl_boxes, processes, other_processes, g_date, g_shift, g_shift_type) 
                    VALUES ('{$gl_id}','', '','', '{$g_date}', '{$g_shift}', '{$shift}')";
    }

    $result = $db->query($query);
    if($result)
        echo "ok";
    else
        echo "fail";
}

else if($action == "set_process_member") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $shift = $_POST['shift_type'];
    $member_id = $_POST['member'];
    $save_kind = $_POST['save_kind'];

    $process_member = explode("_", $_POST['process_member']);

    $process_id = $process_member[0];
    $p_number = $process_member[1];

    $query = "SELECT * FROM {$tblManningInfo} WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);
    $object = mysqli_fetch_object($result);
    $process_info = "";

    if($object) {

        if($save_kind == "process") {
            $process_info = $object->processes;
        } else {
            $process_info = $object->tl_boxes;
        }

        if($process_info != null && $process_info != "") {
            $process_data = json_decode($process_info, true);

            if (array_key_exists($process_id, $process_data)) {
                foreach($process_data as $index=>$data){
                    if($index == $process_id) {
                        if(array_key_exists($p_number, $data)){
                            foreach($data as $key=>$member){
                                if($key == $p_number){
                                    $process_data[$index][$key] = $member_id;
                                }
                            }
                        } else{
                            $process_data[$index][$p_number] = $member_id;
                        }

                    }
                }
            } else{
                $process_data[$process_id][$p_number] = $member_id;
            }

        } else{
            $process_data[$process_id][$p_number] = $member_id;
        }

        $process_info = json_encode($process_data, true);

        if($save_kind == "process") {
            $query = "UPDATE {$tblManningInfo} SET g_shift_type = '{$shift}', processes ='{$process_info}' WHERE id = '{$object->id}'";
        } else {
            $query = "UPDATE {$tblManningInfo} SET g_shift_type = '{$shift}', tl_boxes ='{$process_info}' WHERE id = '{$object->id}'";
        }



    } else {
        $process_data[$process_id][$p_number] = $member_id;
        $process_info = json_encode($process_data, true);

        if($save_kind == "process") {
            $query = "INSERT INTO {$tblManningInfo} (group_leader, tl_boxes, processes, other_processes, g_date, g_shift, g_shift_type) 
                    VALUES ('', '', '{$process_info}', '', '{$g_date}', '{$g_shift}', '{$shift}')";
        } else {
            $query = "INSERT INTO {$tblManningInfo} (group_leader, tl_boxes, processes, other_processes, g_date, g_shift, g_shift_type) 
                    VALUES ('', '{$process_info}', '', '', '{$g_date}', '{$g_shift}', '{$shift}')";
        }


    }

    $result = $db->query($query);
    if($result)
        echo "ok";
    else
        echo "fail";
}

else if($action == "reset_manning_input") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $query = "UPDATE {$tblManningInfo} SET group_leader = NULL, tl_boxes = NULL, processes = NULL, other_processes = NULL, g_shift_type = 'red', ot_number = 4 WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);

    //Insert Reset info
    $query = "INSERT INTO {$tblManningReset} (reset_timestamp, g_date, g_shift) 
                    VALUES ('{$current}', '{$g_date}', '{$g_shift}')";
    $result = $db->query($query);

    if($result)
        echo "ok";
    else
        echo "fail";
}

else if($action =="set_ot_member") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $ot_number = $_POST['ot_number'];

    $query = "UPDATE {$tblManningInfo} SET ot_number = {$ot_number} WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);
    if($result)
        echo "ok";
    else
        echo "fail";
}

else if($action == "remove_manning_input") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $kind = $_POST['kind'];
    $column = $_POST['column'];
    $row = $_POST['row'];
    $del_member = $_POST['del_member'];

    $query = "SELECT * FROM {$tblManningInfo} WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);
    $object = mysqli_fetch_object($result);

    if($kind == "gl") {
        $query = "UPDATE {$tblManningInfo} SET group_leader = NULL WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    } else if($kind == "tl_box") {
        $tl_boxes = json_decode($object->tl_boxes, true);
        foreach($tl_boxes as $index => $tl_box) {
            if($index == $column) {
                unset($tl_box[$row]);
                $tl_boxes[$index] = $tl_box;
            }
        }
        $tl_boxes = json_encode($tl_boxes, true);
        $query = "UPDATE {$tblManningInfo} SET tl_boxes = '{$tl_boxes}' WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    } else if($kind == "member"){
        $processes = json_decode($object->processes, true);
        foreach($processes as $index => $process) {
            if($index == $column) {
                unset($process[$row]);
                $processes[$index] = $process;
            }
        }

        $processes = json_encode($processes, true);
        $query = "UPDATE {$tblManningInfo} SET processes = '{$processes}' WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    } else {
        $other_processes = json_decode($object->other_processes, true);
        foreach($other_processes as $index => $process) {
            if($index == $column) {
                foreach($process as $key => $data) {
                    if($key == $row) {
                        $members = explode(",", $data);
                        foreach ($members as $k=>$member) {
                            if($member == $del_member) {
                                unset($members[$k]);
                            }
                        }
                        $members = implode(",", $members);

                        if(!empty($members)) {
                            $process[$key] = $members;
                        } else{
                            unset($process[$key]);
                        }

                    }
                }
                $other_processes[$index] = $process;
            }
        }

        $other_processes = json_encode($other_processes, true);
        $query = "UPDATE {$tblManningInfo} SET other_processes = '{$other_processes}' WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    }

    $result = $db->query($query);
    if($result)
        echo "ok";
    else
        echo "fail";
}

else if($action == "set_other_process_member") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $shift = $_POST['shift_type'];
    $member_id = $_POST['member'];
    $process_member = explode("_", $_POST['process_member']);

    $process_id = $process_member[0];
    $p_number = $process_member[1];

    $query = "SELECT * FROM {$tblManningInfo} WHERE g_date = '{$g_date}' AND g_shift='{$g_shift}'";
    $result = $db->query($query);
    $object = mysqli_fetch_object($result);
    $process_info = "";

    if($object) {
        $process_info = $object->other_processes;

        if($process_info != null && $process_info != "") {
            $process_data = json_decode($process_info, true);

            if (array_key_exists($process_id, $process_data)) {
                foreach($process_data as $index=>$data){
                    if($index == $process_id) {
                        if(array_key_exists($p_number, $data)){
                            foreach($data as $key=>$member){
                                if($key == $p_number){
                                    $process_data[$index][$key] .= ",".$member_id;
                                }
                            }
                        } else{
                            $process_data[$index][$p_number] = $member_id;
                        }

                    }
                }
            } else{
                $process_data[$process_id][$p_number] = $member_id;

            }

        } else{
            $process_data[$process_id][$p_number] = $member_id;
        }

        $process_info = json_encode($process_data, true);

        $query = "UPDATE {$tblManningInfo} SET g_shift_type = '{$shift}', other_processes ='{$process_info}' WHERE id = '{$object->id}'";

    } else {
        $process_data[$process_id][$p_number] = $member_id;
        $process_info = json_encode($process_data, true);

        $query = "INSERT INTO {$tblManningInfo} (group_leader, tl_boxes, processes, other_processes, g_date, g_shift, g_shift_type) 
                    VALUES ('', '', '', '{$process_info}', '{$g_date}', '{$g_shift}', '{$shift}')";
    }

    $result = $db->query($query);
    if($result)
        echo "ok";
    else
        echo "fail";

}