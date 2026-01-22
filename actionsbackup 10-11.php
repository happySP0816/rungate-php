<?php
require_once("./config/config.php");
require_once("./functions.php");

$action = $_POST['action'];
if($action == "" || $action == NULL){
    echo "Action died";
    exit;
}

if($action == "fault_amount_setting") {
    $set_zone = $_POST['set_zone'];
    $set_type = $_POST['kind'];
    $amount = $_POST['amount'];

    $query = "SELECT * FROM {$tblSettings} WHERE set_type = '{$set_type}' AND set_zone = '{$set_zone}'";
    $result = $db->query($query);
    $object = mysqli_fetch_object($result);

    if($object) {
        $update = "UPDATE {$tblSettings} SET set_value='{$amount}' WHERE set_type = '{$set_type}' AND set_zone = '{$set_zone}'";
        $result = $db->query($update);
    } else {
        $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$amount}','{$set_type}', '{$set_zone}')";
        $result = $db->query($insert);
    }

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action == "opr_setting") {
    $opr = $_POST['opr'];
    $set_zone = $_POST['set_zone'];
    $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'opr' AND set_zone = '{$set_zone}'";
    $opr_result = $db->query($opr_query);
    $opr_obj = mysqli_fetch_object($opr_result);

    if($opr_obj) {
        $insert = "UPDATE {$tblSettings} SET set_value='{$opr}' WHERE set_type = 'opr' AND set_zone = '{$set_zone}'";
        $result = $db->query($insert);
    } else {
        $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$opr}','opr', '{$set_zone}')";
        $result = $db->query($insert);
    }

   if($result) {
        echo "ok";
   } else{
        echo "fail";
   }
}

else if($action == "get_faults"){
    $date = $_POST['date'];
    $beforeTime = date('Y-m-d H:i:s', strtotime("-46 seconds", strtotime($date)));
    $query = "SELECT * FROM {$tblAndon} WHERE timestamp <= '{$date}' AND timestamp > '{$beforeTime}' AND 
              ( name = 'ZR_Assembly.Andon.ZDYSTOPTIME21' || 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME22' ||
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME23'||
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME24'||
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME25'||
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME26' )";
    $result = $db->query($query);
    $total = 0;
    while($row=mysqli_fetch_array($result)){
        $sql = "SELECT * FROM {$tblAndon} WHERE timestamp <= '{$beforeTime}' AND name = '{$row['name']}' ORDER BY timestamp DESC limit 1";
        $res = $db->query($sql);
        $pre = mysqli_fetch_object($res);
        if($pre && $pre->value > 0) {
            $stopTime = $row['value'] - $pre->value;
        } else {
            $stopTime = $row['value'];
        }
        $total += $stopTime;
    }
    echo $total;
}

else if($action == "save_reason") {
    $id = $_POST['id'];
    $reason = $_POST['reason'];
    $description = $_POST['description'];
    $action_taken = $_POST['action_taken'];
    $info = array();

    if(isset($_POST['axis'])) {
        $info['axis'] = $_POST['axis'];
    }

    if(isset($_POST['engine_number'])) {
        $info['engine_number'] = $_POST['engine_number'];
    }

    if(isset($_POST['other'])) {
        $info['other'] = $_POST['other'];
    }

    if(isset($_POST['action_taken'])) {
        $info['action_taken'] = $_POST['action_taken'];
    }

    if(count($info) > 0 ) {
        $info['description'] = $description;
        $description = json_encode($info, true);
    }

    $sql = "UPDATE {$tblFaults} SET reason = '{$reason}', description = '{$description}' WHERE id = {$id}";

    $res = $db->query($sql);

    if($res) {
        echo "ok";
    } else {
        echo "fail";
    }
}

else if($action == "update_reason") {
    $reason_id = $_POST['reason_id'];
    $reason = $_POST['reason'];
    $old_reason = $_POST['old_reason'];
    $fault_kind = $_POST['fault_kind'];
    $set_zone = $_POST['set_zone'];
    $activated = $_POST['activated'];

    if($reason_id != 0) {
        $update = "UPDATE {$tblSettings} SET set_value = '{$reason}', activated='{$activated}' WHERE id = {$reason_id}";
        $update_result = $db->query($update);
        if(!$update_result) {
            echo "fail";
        } else {
            $query = "SELECT * FROM {$tblFaults} WHERE reason = '{$old_reason}' AND zone='{$set_zone}'";
            $res = $db->query($query);

            while($row=mysqli_fetch_object($res)) {
                $update = "UPDATE {$tblFaults} SET reason = '{$reason}' WHERE id = {$row->id}";
                $update_result = $db->query($update);
            }
            echo "ok";
        }
    } else {
        $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, activated) VALUES ('{$reason}','{$fault_kind}', '{$set_zone}', '{$activated}')";
        $result = $db->query($insert);
        if(!$result) {
            echo "fail";
        } else {
            echo "ok";
        }
    }
}

else if($action == "delete_reason") {
    $reason_id = $_POST['reason_id'];

    if($reason_id) {
        $delete = "DELETE FROM {$tblSettings} WHERE id={$reason_id}";
        $result = $db->query($delete);
        if($result) {
            echo "ok";
        } else {
            echo "fail";
        }
    }
}

else if($action=="shift_time_setting") {
    $settings = array();
    $set_zone = $_POST['shift_zone'];

    //Start and End Time
    $settings['days']['start'] = make_time_string($_POST['days_start']).":00";
    $settings['days']['end'] = make_time_string($_POST['days_end']).":00";

    $settings['night']['start'] = make_time_string($_POST['night_start']).":00";
    $settings['night']['end'] = make_time_string($_POST['night_end']).":00";

    $settings['fnight']['start'] = make_time_string($_POST['fnight_start']).":00";
    $settings['fnight']['end'] = make_time_string($_POST['fnight_end']).":00";

    for($i=0; $i<4; $i++) {
        $index = $i + 1;
        $settings['days']['breaks']['start'.$index] = make_time_string($_POST['days_break_start'][$i]).":00";
        $settings['days']['breaks']['end'.$index] = make_time_string($_POST['days_break_end'][$i]).":00";

        $settings['night']['breaks']['start'.$index] = make_time_string($_POST['night_break_start'][$i]).":00";
        $settings['night']['breaks']['end'.$index] = make_time_string($_POST['night_break_end'][$i]).":00";

        $settings['fnight']['breaks']['start'.$index] = make_time_string($_POST['fnight_break_start'][$i]).":00";
        $settings['fnight']['breaks']['end'.$index] = make_time_string($_POST['fnight_break_end'][$i]).":00";
    }

    $shift_setting = json_encode($settings, true);

    $chk_query = "SELECT * FROM {$tblSettings} WHERE set_type='shift' AND set_zone='{$set_zone}'";
    $r = $db->query($chk_query);
    $n = mysqli_num_rows($r);
    if($n > 0 ) {
        $sql = "UPDATE {$tblSettings} SET set_value = '{$shift_setting}' WHERE set_type = 'shift' AND set_zone='{$set_zone}'";
        $res = $db->query($sql);
    } else {
        $sql = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$shift_setting}', 'shift', '{$set_zone}')";
        $res = $db->query($sql);
    }

    if($res)
    {
        echo "ok";
    } else {
        echo "fail";
    }


}

else if($action=="dummy_setting") {
    $settings = array();
    $set_zone = $_POST['dummy_zone'];
    //Start and End Time

    for($i=0; $i<3; $i++) {
        $index = $i + 1;
        $settings['days']['dummy']['start'.$index] = make_time_string($_POST['days_dummy_start'][$i]).":00";
        $settings['days']['dummy']['end'.$index] = make_time_string($_POST['days_dummy_end'][$i]).":00";

        $settings['night']['dummy']['start'.$index] = make_time_string($_POST['night_dummy_start'][$i]).":00";
        $settings['night']['dummy']['end'.$index] = make_time_string($_POST['night_dummy_end'][$i]).":00";

        $settings['fnight']['dummy']['start'.$index] = make_time_string($_POST['fnight_dummy_start'][$i]).":00";
        $settings['fnight']['dummy']['end'.$index] = make_time_string($_POST['fnight_dummy_end'][$i]).":00";
    }

    $shift_setting = json_encode($settings, true);

    $chk_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='{$set_zone}'";
    $r = $db->query($chk_query);
    $n = mysqli_num_rows($r);
    if($n > 0 ) {
        $sql = "UPDATE {$tblSettings} SET set_value = '{$shift_setting}' WHERE set_type = 'dummy' AND set_zone='{$set_zone}'";
        $res = $db->query($sql);
    } else {
        $sql = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$shift_setting}', 'dummy', '{$set_zone}')";
        $res = $db->query($sql);
    }

    if($res)
    {
        echo "ok";
    } else {
        echo "fail";
    }
}

else if($action == "time_trend_setting") {
    $time_trend = $_POST['time_trend'];
    $kind = $_POST['kind'];
    $set_zone = $_POST['set_zone'];

    if($kind == "andon") {
        $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'time_trend' AND set_zone='{$set_zone}'";
        $opr_result = $db->query($opr_query);
        $opr_obj = mysqli_fetch_object($opr_result);

        if($opr_obj) {
            $insert = "UPDATE {$tblSettings} SET set_value='{$time_trend}' WHERE set_type = 'time_trend' AND set_zone='{$set_zone}'";
            $result = $db->query($insert);
        } else {
            $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$time_trend}','time_trend', '{$set_zone}')";
            $result = $db->query($insert);
        }

        if($result) {
            echo "ok";
        } else{
            echo "fail";
        }
    } else if($kind == "az") {
        $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'az_time_trend'  AND set_zone='{$set_zone}'";
        $opr_result = $db->query($opr_query);
        $opr_obj = mysqli_fetch_object($opr_result);

        if($opr_obj) {
            $insert = "UPDATE {$tblSettings} SET set_value='{$time_trend}' WHERE set_type = 'az_time_trend' AND set_zone='{$set_zone}'";
            $result = $db->query($insert);
        } else {
            $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$time_trend}','az_time_trend', '{$set_zone}')";
            $result = $db->query($insert);
        }

        if($result) {
            echo "ok";
        } else{
            echo "fail";
        }
    }

}

else if($action == "count_trend_setting") {
    $count_trend = $_POST['count_trend'];
    $set_zone = $_POST['set_zone'];
    $kind = $_POST['kind'];
    if($kind == "andon") {
        $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'count_trend' AND set_zone='{$set_zone}'";
        $opr_result = $db->query($opr_query);
        $opr_obj = mysqli_fetch_object($opr_result);

        if($opr_obj) {
            $insert = "UPDATE {$tblSettings} SET set_value='{$count_trend}' WHERE set_type = 'count_trend' AND set_zone='{$set_zone}'";
            $result = $db->query($insert);
        } else {
            $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$count_trend}','count_trend', '{$set_zone}')";
            $result = $db->query($insert);
        }

        if($result) {
            echo "ok";
        } else{
            echo "fail";
        }
    } else if($kind == "az"){
        $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'az_count_trend' AND set_zone='{$set_zone}'";
        $opr_result = $db->query($opr_query);
        $opr_obj = mysqli_fetch_object($opr_result);

        if($opr_obj) {
            $insert = "UPDATE {$tblSettings} SET set_value='{$count_trend}' WHERE set_type = 'az_count_trend' AND set_zone='{$set_zone}'";
            $result = $db->query($insert);
        } else {
            $insert = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone) VALUES ('{$count_trend}','az_count_trend', '{$set_zone}')";
            $result = $db->query($insert);
        }

        if($result) {
            echo "ok";
        } else{
            echo "fail";
        }
    }
}

else if($action=="manning_save") {

    $shift = $_POST['m_shift'];
    $g_date = $_POST['m_date'];
    $g_zone = $_POST['m_zone'];
    $tl_name['a'] = $_POST['tl_name_a'];
    $tl_name['b'] = $_POST['tl_name_b'];
    $tl_name['c'] = $_POST['tl_name_c'];
    $tl_name['d'] = $_POST['tl_name_d'];

    $tl = json_encode($tl_name, true);
    $member = $_POST['member'];

    $query = "SELECT * FROM {$tblManning} WHERE shift = '{$shift}' AND g_date='{$g_date}' AND g_zone='{$g_zone}' limit 1";
    $result = $db->query($query);
    $number = mysqli_num_rows($result);

    $select = "SELECT * FROM {$tblMemberProcesses} WHERE member = '{$member}' limit 1";
    $res = $db->query($select);
    $row = mysqli_fetch_object($res);
    $processes = explode(",", $row->processes);

    $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_process' AND set_zone='{$g_zone}'";
    $result = $db->query($query);

    $data = array();
    for($i=1; $i<6; $i++){
        $data['period'.$i]['QG'] = $_POST['QG_period'.$i];
        for ($k=1;$k<26;$k++)
        {
            $data['period'.$i][$k] = $_POST[$k.'_period'.$i];
        }
    }


    $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_process' AND set_zone='{$graph_zone}' AND activated = 1";
    $result = $db->query($query);

    while($row=mysqli_fetch_array($result)){
        for($i=1; $i<6; $i++) {
            $data['period' . $i][$row['set_value']] = $_POST[$row['set_value'] . '_period' . $i];
        }
    }

    $manning = json_encode($data);

    if($number == 0){
        $sql = "INSERT INTO {$tblManning} (tl_name, member, shift, g_date, g_zone, manning) VALUES ('{$tl}',0, '{$shift}', '{$g_date}', '{$g_zone}', '{$manning}')";
        $result = $db->query($sql);

    } else {
        $sql = "UPDATE {$tblManning} SET tl_name='{$tl}', manning='{$manning}' WHERE shift = '{$shift}' AND g_date='{$g_date}' AND g_zone='{$g_zone}'";
        $result = $db->query($sql);
    }

    if($result) {
        echo "success";
    } else{
        echo "fail";
    }
}

else if($action=="defect_save") {

    $shift = $_POST['d_shift'];
    $g_date = $_POST['d_date'];
    $g_zone = $_POST['d_zone'];
    $supplier = $_POST['defect_supplier'];
    $own = $_POST['defect_own'];
    $engine_number = $_POST['engine_number'];
    $type = $_POST['type'];
    $description = $_POST['description'];
    $repaired = $_POST['repaired'];
    $who = $_POST['def_who'];
    $over_check = $_POST['over_check'];
    $id = $_POST['defect_id'];

    if($id) {
        $sql = "UPDATE {$tblDefects} SET 
          shift = '{$shift}', 
          g_date = '{$g_date}', 
          supplier = '{$supplier}', 
          engine_number = '{$engine_number}', 
          type = '{$type}', 
          description = '{$description}', 
          repaired = '{$repaired}', 
          who = '{$who}', 
          over_check = '{$over_check}'
          WHERE id='{$id}'";
    } else {
        $sql = "INSERT INTO {$tblDefects} (shift, g_date, supplier, engine_number, type, description, repaired, who, over_check, created_at, g_zone) 
                VALUES ('{$shift}','{$g_date}', '{$supplier}', '{$engine_number}', '{$type}', '{$description}', '{$repaired}', '{$who}', '{$over_check}', NOW(), '{$g_zone}')";
    }

    $result = $db->query($sql);

    if($result) {
        echo "success";
    } else{
        echo "fail";
    }
}

else if($action == "change_point_add") {
    $created_at = $_POST['reg_datetime'];
    $tmp = explode(" ", $created_at);
    $date = convert_date_string($tmp[0]);

    $reg_datetime = $date." ".$tmp[1];
    $cp = $_POST['cp'];
    $start_eng_no = $_POST['start_eng_no'];
    $finish_eng_no = $_POST['finish_eng_no'];
    $what = $_POST['what'];
    $who = $_POST['who'];
    $other_info = $_POST['other_info'];
    $g_zone = $_POST['g_zone'];
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];

    $id = $_POST['change_point_id'];

    if($id) {
        $query = "UPDATE {$tblChangePoint} SET 
          reg_datetime = '{$reg_datetime}', 
          cp = '{$cp}', 
          start_eng_no = '{$start_eng_no}', 
          what = '{$what}', 
          who = '{$who}', 
          finish_eng_no = '{$finish_eng_no}', 
          other_info = '{$other_info}' 
          WHERE id='{$id}'";
    } else {
        $query = "INSERT INTO {$tblChangePoint} (reg_datetime, cp, start_eng_no, what, who, finish_eng_no, other_info, g_date, g_zone, g_shift) 
                                        VALUES ('{$reg_datetime}', '{$cp}', '{$start_eng_no}', '{$what}', '{$who}', '{$finish_eng_no}', '{$other_info}', '{$g_date}', '{$g_zone}', '{$g_shift}')";
    }

    $result = $db->query($query);

    if($result) {
        echo "success";
    } else{
        echo "fail";
    }
}

else if($action == "get_box_data") {
    $shift = $_POST['graph_shift'];
    $g_date = $_POST['graph_date'];
    $zone = $_POST['graph_zone'];

    if ($shift == "shift1&2") {
        $box_total1 = get_faults_box($g_date, "shift1", $zone);
        $box_total2 = get_faults_box($g_date, "shift2", $zone);
        $box_data = $box_total1 + $box_total2;

    } else {
        $box_data = get_faults_box($g_date, $shift, $zone);
    }

    echo $box_data;
}

else if($action == "get_all_box_data") {
    $shift = $_POST['graph_shift'];
    $g_date = $_POST['graph_date'];

    if ($shift == "shift1&2") {
        $box_total1 = get_all_faults_box($g_date, "shift1");
        $box_total2 = get_all_faults_box($g_date, "shift2");
        $box_data = $box_total1 + $box_total2;

    } else {
        $box_data = get_all_faults_box($g_date, $shift);
    }

    echo $box_data;
}



else if($action == "get_all_box_data_report") {
    $shift = $_POST['graph_shift'];
    $g_date = $_POST['graph_date'];
    $g_zones = $_POST['zones'];

    $box_data = get_all_faults_box_report($g_date, $shift, $g_zones);

    echo $box_data;
}

else if($action == "update_stop_time") {
    $stop_id = $_POST['stop_id'];
    $stop_time = $_POST['stop_time'];


    if($stop_id > 0){
        $password = $_POST['time_password'];
        if($password != "rta1") {
            echo "password";
            exit;
        } else {
            $stop_time = date('Y-m-d H:i:s', strtotime($stop_time));
            $query = "Update {$tblStops} SET stop_time = '{$stop_time}' WHERE id='{$stop_id}'";
        }


    } else {
        $stop_time = $_POST['stop_time'];
        $s_date = $_POST['s_date'];
        $s_shift = $_POST['s_shift'];
        $s_zone = $_POST['s_zone'];

        $query = "INSERT INTO {$tblStops} (stop_time, graph_date, graph_shift, graph_zone) 
                                        VALUES ('{$stop_time}', '{$s_date}', '{$s_shift}', '{$s_zone}')";
    }

    $result = $db->query($query);

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action == "reset_stop_time") {
    $stop_id = $_POST['stop_id'];
    $password = $_POST['reset_password'];

    if($password != "rta1") {
        echo "password";
        exit;
    } else {
        $query = "DELETE FROM {$tblStops} WHERE id='{$stop_id}'";
        $result = $db->query($query);

        if($result) {
            echo "ok";
        } else{
            echo "fail";
        }
    }
}

else if($action == "andon_machines") {
    $andon_number = $_POST['andon_number'];
    $machines = implode($_POST['machine_number'], ',');

    $select = "SELECT * FROM {$tblAndonMachines} WHERE andon = '{$andon_number}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);
    if($num == 0) {
        $query = "INSERT INTO {$tblAndonMachines} (andon, machines) VALUES ('{$andon_number}', '{$machines}')";
    } else {
        $row = mysqli_fetch_object($res);
        $id = $row->id;
        $query = "UPDATE {$tblAndonMachines} SET machines = '{$machines}' WHERE id={$id}";
    }

    $result = $db->query($query);

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action == "member_processes") {
    $process = $_POST['process'];
    $members = implode($_POST['m_member'], ',');
    $zone = $_POST['mp_zone'];

    $select = "SELECT * FROM {$tblMemberProcesses} WHERE process = '{$process}' AND mp_zone ='{$zone}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);
    if($num == 0) {
        $query = "INSERT INTO {$tblMemberProcesses} (process, members, mp_zone) VALUES ('{$process}', '{$members}', '{$zone}')";
    } else {
        $row = mysqli_fetch_object($res);
        $id = $row->id;
        $query = "UPDATE {$tblMemberProcesses} SET members = '{$members}' WHERE id={$id}";
    }

    $result = $db->query($query);

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action =="get_andon_machines") {
    $andon_number = $_POST['andon_number'];

    $select = "SELECT * FROM {$tblAndonMachines} WHERE andon = '{$andon_number}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);
    if($num == 0) {
        echo "";
    } else {
        $row = mysqli_fetch_object($res);
        $machines = $row->machines;
        echo $machines;
    }
}

else if($action =="get_members") {
    $process = $_POST['process'];
    $zone = $_POST['zone'];

    $select = "SELECT * FROM {$tblMemberProcesses} WHERE process = '{$process}' AND mp_zone='{$zone}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);
    if($num == 0) {
        echo "";
    } else {
        $row = mysqli_fetch_object($res);
        $members = $row->members;
        echo $members;
    }
}

else if($action == "get_machines_data") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $machines = $_POST['machines'];
    $data = get_autozone_machine_data($g_date, $g_shift, $machines);
    echo $data;
}

else if($action == 'get_fault_reason') {
    $zone = $_POST['zone'];
    $fault_type = $_POST['fault_type'];

    echo "<select class='form-control'  id='reason' name='reason'>";
    echo "<option disabled selected>[Select Reason]</option>";
    $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = '{$fault_type}' AND set_zone='{$zone}'";
    $option_result = $db->query($option_query);
    while ($reason = mysqli_fetch_array($option_result)) {
        echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
    }
    echo "</select>";
}

else if($action == "get_processes_html") {
    $member = $_POST['member'];

    $graph_date = $_POST['g_date'];
    $shift = $_POST['g_shift'];
    $zone = $_POST['mp_zone'];

    $select = "SELECT * FROM {$tblMemberProcesses} WHERE member = '{$member}' AND mp_zone='{$zone}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);
    if($num == 0) {
        echo "";
    } else {

        $manning_query = "SELECT * FROM {$tblManning} WHERE g_date='{$graph_date}' and shift='{$shift}' and member = '{$member}' limit 1";
        $manning_result = $db->query($manning_query);
        $manning_row = mysqli_fetch_object($manning_result);
        if ($manning_row)
            $manning = json_decode($manning_row->manning, true);
        else
            $manning = [];
        $row = mysqli_fetch_object($res);
        $processes = explode(",", $row->processes);
        $rowSpan = count($processes);

        for($i=0; $i<$rowSpan; $i++) {
            echo "<tr class='member-tr'>";
            if($i==0) {
                echo "<td rowspan='".$rowSpan."' style=\"vertical-align: middle\">Process</td>";
            }

            echo "<td>".$processes[$i]."</td>";
            if(count($manning) > 0) {
                echo "<td><input class='form-control' name='period1[]' value='".$manning['period1'][$processes[$i]]."'></td>";
                echo "<td><input class='form-control' name='period2[]' value='".$manning['period2'][$processes[$i]]."'></td>";
                echo "<td><input class='form-control' name='period3[]' value='".$manning['period3'][$processes[$i]]."'></td>";
                echo "<td><input class='form-control' name='period4[]' value='".$manning['period4'][$processes[$i]]."'></td>";
                echo "<td><input class='form-control' name='period5[]' value='".$manning['period5'][$processes[$i]]."'></td>";
            } else {
                echo "<td><input class='form-control' name='period1[]'></td>";
                echo "<td><input class='form-control' name='period2[]'></td>";
                echo "<td><input class='form-control' name='period3[]'></td>";
                echo "<td><input class='form-control' name='period4[]'></td>";
                echo "<td><input class='form-control' name='period5[]'></td>";
            }

            echo "</tr>";
        }

    }
}


else if($action == "sovant_target_save") {
    $shift1 = $_POST['shift1'];
    $shift2= $_POST['shift2'];
    $sovant_targets = ['shift1'=>$shift1, 'shift2'=>$shift2];
    $set_val = json_encode($sovant_targets, true);

    $sovant_target_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'sovant_target'";
    $sovant_target_res = $db->query($sovant_target_query);
    $sovant_target_obj = mysqli_fetch_object($sovant_target_res);

    if($sovant_target_obj) {
        $insert = "UPDATE {$tblSettings} SET set_value = '{$set_val}' WHERE set_type='sovant_target'";
        $result = $db->query($insert);
    } else {
        $insert = "INSERT INTO {$tblSettings} (set_value, set_type) VALUES ('{$set_val}','sovant_target')";
        $result = $db->query($insert);
    }

    if($result) {
        echo "ok";
    } else {
        echo "fail";
    }
}


else if($action == "sovant_update") {
    $g_shift = $_POST['g_shift'];
    $g_date = $_POST['g_date'];
    $actual = $_POST['actual'];


    $insert = "INSERT INTO {$tblSovant} (actual, timestamp, g_shift, g_date) VALUES ('{$actual}','{$current}', '{$g_shift}', '{$g_date}')";
    $result = $db->query($insert);

    if($result) {
        echo "ok";
    } else {
        echo "fail";
    }
}


else if($action == "opr_setting_save") {
    $shift = $_POST['shift'];
    $opr_zone= $_POST['opr_zone'];
    $opr_value= $_POST['opr_value'];

    $query = "SELECT * FROM {$tblOprSettings} WHERE shift = '{$shift}' AND opr_zone = '{$opr_zone}'";
    $res = $db->query($query);
    $obj = mysqli_fetch_object($res);

    if($obj) {
        $insert = "UPDATE {$tblOprSettings} SET opr_value = '{$opr_value}' WHERE id='{$obj->id}'";
        $result = $db->query($insert);
    } else {
        $insert = "INSERT INTO {$tblOprSettings} (opr_value, opr_zone, shift) VALUES ('{$opr_value}','{$opr_zone}', '{$shift}')";
        $result = $db->query($insert);
    }

    if($result) {
        echo "ok";
    } else {
        echo "fail";
    }
}

else if($action == "get_andon_graph_data") {

    $shift = $_POST['g_shift'];
    $graph_date= $_POST['g_date'];
    $graph_zone= $_POST['g_zone'];

    $g_data['g_data'] = json_decode(get_andon_data_red($graph_date, $shift, $graph_zone), true);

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

    $g_data['time_trend'] = $time_trend;
    $g_data['count_trend'] = $count_trend;

    echo json_encode($g_data, true);
}

else if($action == "get_change_point") {
    $id = $_POST['id'];
    $sql = "SELECT * FROM {$tblChangePoint} WHERE id = '{$id}'";
    $res = $db->query($sql);
    $row = mysqli_fetch_object($res);
    echo json_encode($row, true);
}

else if($action  == "del_cp_def") {
    $id = $_POST['id'];
    $kind = $_POST['kind'];

    if($kind == "cp") {
        $query = "DELETE FROM {$tblChangePoint} WHERE id= '{$id}'";
    } else {
        $query = "DELETE FROM {$tblDefects} WHERE id= '{$id}'";
    }

    $result = $db->query($query);
    if($result) {
        echo "ok";
    } else {
        echo "Failed";
    }
}

else if($action == "get_defect") {
    $id = $_POST['id'];
    $sql = "SELECT * FROM {$tblDefects} WHERE id = '{$id}'";
    $res = $db->query($sql);
    $row = mysqli_fetch_object($res);
    echo json_encode($row, true);
}

else if($action == "change_status_setting") {
    $id = $_POST['reason_id'];
    $sql = "SELECT * FROM {$tblSettings} WHERE id = '{$id}'";
    $res = $db->query($sql);
    $row = mysqli_fetch_object($res);

    if($row->activated) {
        $update = "UPDATE {$tblSettings} SET activated = 0 WHERE id='{$id}'";
    } else {
        $update = "UPDATE {$tblSettings} SET activated = 1 WHERE id='{$id}'";
    }

    $res = $db->query($update);

    if($res)
        echo "ok";
    else
        echo "fail";
}

else if($action == "get_unallocated_members") {

    $unallocated_members = array();

    if($_POST['members'] != "") {
        $unallocated_members = explode(",", $_POST['members']);
    }


    echo '<table class="table" >';

    if(count($unallocated_members) > 0 ){

        foreach ($unallocated_members as $member){
            $q = "SELECT * FROM {$tblSettings} WHERE id = '{$member}'";
            $r = $db->query($q);
            $m = mysqli_fetch_object($r);
            echo "<tr id='unmember_".$member."'>";
            echo "<td>".$m->set_value."</td>";
            echo "</tr>";

        }

    } else {
        echo "<tr><td><span>No unallocated members</span></td></tr>";
    }

    echo '</table>';
}

else if($action == "get_extra_processes_options") {
    $unallocated_members = array();

    if($_POST['members'] != "") {
        $unallocated_members = explode(",", $_POST['members']);
    }

    foreach ($unallocated_members as $member) {
        $q = "SELECT * FROM {$tblSettings} WHERE id = '{$member}'";
        $r = $db->query($q);
        $m = mysqli_fetch_object($r);

        echo "<option value='" . $member . "'>" . $m->set_value . "</option>";
    }
}

else if($action == "get_manning_members") {
    $member_kind = $_POST['member_kind'];
    $m_shift = $_POST['m_shift'];
    $m_date = $_POST['m_date'];
    $m_zone = $_POST['m_zone'];

    $data = array();
    $unallocated_members = get_manning_status($m_date, $m_shift, $m_zone, $member_kind);

    $members = array();
    foreach ($unallocated_members as $member) {
        $sql = "SELECT id, set_value as member FROM {$tblSettings} WHERE id={$member}";
        $res = $db->query($sql);
        $row = mysqli_fetch_object($res);
        if($row){
            array_push($members, $row);
        }
    }

    $data['unallocated_members'] = $members;

    $data['all_members'] = get_all_manning_members($m_zone, $member_kind);

    echo json_encode($data, true);

}

else if($action == "get_manning_process_options") {
    $member_kind = $_POST['member_kind'];
    $m_shift = $_POST['m_shift'];
    $m_date = $_POST['m_date'];
    $m_zone = $_POST['m_zone'];
    $process = $_POST['process'];

    $all_members = get_all_manning_members($m_zone, $member_kind);
    get_process_members($process, $m_zone, null, $all_members);

}

else if($action  == "check_admin_password") {
    $password = $_POST['password'];
    if($password == "rta1") {
        $_SESSION['setting_password'] = "checked";
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action=="get_monitor_red_time") {
    $filter = $_POST['filter'];
    $graph_date = $_POST['graph_date'];
    $graph_shift = $_POST['g_shift'];

    if($filter == "red_count") {
        $data = get_red_stopped_data($graph_date, $graph_shift);
    } else if($filter == "red_time") {
        $data = get_red_time_stopped_data($graph_date, $graph_shift);;
    } else{
        $data = get_red_yellow_stopped_data($graph_date, $graph_shift);;
    }

    echo $data;
}

else if($action == "nw_monitor_graph") {
    $graph_zone = $_POST['graph_zone'];
    $graph_date = convert_date_string($_POST['graph_date']);
    $graph_shift = $_POST['graph_shift'];
    $graph_kind = $_POST['kind'];
    $fault_type = $_POST['cat'];
    $shift_range = $_POST['shift_range'];

    $data = get_nw_graph_data($graph_date, $graph_shift, $graph_zone, $graph_kind, $fault_type, $shift_range);
    echo json_encode($data, true);
}

else if($action == "fw_monitor_graph") {
    $graph_zone = $_POST['graph_zone'];
    $graph_date = convert_date_string($_POST['graph_date']);
    $graph_shift = $_POST['graph_shift'];
    $graph_kind = $_POST['kind'];
    $fault_type = $_POST['cat'];
    $shift_range = $_POST['shift_range'];

    $data = get_fw_graph_data($graph_date, $graph_shift, $graph_zone, $graph_kind, $fault_type, $shift_range);
    echo json_encode($data, true);
}

else if($action == "machine_monitor_graph") {
    $graph_zone = $_POST['graph_zone'];
    $graph_date = convert_date_string($_POST['graph_date']);
    $graph_shift = $_POST['graph_shift'];
    $graph_kind = $_POST['kind'];
    $fault_type = $_POST['cat'];
    $shift_range = $_POST['shift_range'];

    $data = get_machine_fault_data($graph_date, $graph_shift, $graph_zone, $graph_kind, $fault_type,$shift_range);
    echo json_encode($data, true);
}

else if($action == "own_monitor_graph") {
    $graph_zone = $_POST['graph_zone'];
    $graph_date = convert_date_string($_POST['graph_date']);
    $graph_shift = $_POST['graph_shift'];
    $graph_kind = $_POST['kind'];
    $fault_type = $_POST['cat'];
    $shift_range = $_POST['shift_range'];

    $data = get_own_graph_data($graph_date, $graph_shift, $graph_zone, $graph_kind, $fault_type, $shift_range);
    echo json_encode($data, true);
}else if($action == "get_live_data") {
    $graph_zone = $_POST['graph_zone'];
    $graph_date = convert_date_string($_POST['graph_date']);
    $graph_shift = $_POST['graph_shift'];
    $graph_kind = $_POST['kind'];
    $fault_type = $_POST['cat'];
    $shift_range = $_POST['shift_range'];

    $graph_data = get_live_data($graph_date, $graph_shift, $graph_zone);
    echo json_encode($graph_data, true);
}else if($action == "get_history_data") {
    $graph_zone = $_POST['graph_zone'];
    $graph_date = convert_date_string($_POST['graph_date']);
    $graph_shift = $_POST['graph_shift'];
    $graph_kind = $_POST['kind'];
    $fault_type = $_POST['cat'];
    $shift_range = $_POST['shift_range'];

    $graph_data = get_history_data($graph_date, $graph_shift, $graph_zone, 'graph');
    echo json_encode($graph_data, true);
}