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
    //$action_taken = $_POST['action_taken'];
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

else if($action == "save_reason_tag") {
    $reason_id = $_POST['reason_id'];
    $set_shift = $_POST['set_shift'];
    $other = '';
    if(isset($_POST['other']))
        $other = $_POST['other'];
    $update = "UPDATE {$tblSettings} SET set_shift = '{$set_shift}', other = '{$other}' WHERE id = {$reason_id}";
    $result = $db->query($update);
    if(!$result) {
        echo "fail";
    } else {
        echo "ok";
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

    $chk_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='{$set_zone}' AND set_date = '{$today}'";
    $r = $db->query($chk_query);
    $n = mysqli_num_rows($r);
    if($n > 0 ) {
        $sql = "UPDATE {$tblSettings} SET set_value = '{$shift_setting}' WHERE set_type = 'dummy' AND set_zone='{$set_zone}' AND set_date = '{$today}'";
        $res = $db->query($sql);
    } else {
        $sql = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, set_shift, set_date) VALUES ('{$shift_setting}', 'dummy', '{$set_zone}', '', '{$today}')";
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
    echo "<option disabled selected>[SELECT REASON]</option>";
    if($zone == 'a&b') {
        $zone = 'ab';
    }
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
}

else if($action == "get_andon_fault_line") {
    $andon_number = $_POST['andon_number'];
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];

    $query = "SELECT * FROM {$tblAndonFaults} WHERE andon_number = '{$andon_number}' AND g_date = '{$graph_date}' AND g_shift = '{$shift}'";
    $result = $db->query($query);
    $faults = array();

    while($row=mysqli_fetch_object($result)){
        array_push($faults, $row);
    }

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];
    $from_datetime = $startTime;

    echo "<div class='col-md-12' style='padding-bottom: 10px;'><button class='btn btn-sm btn-danger pull-right print-andon-faults' data-andon='".$andon_number."'>Print</button></div>";

    echo '<table style="width: 100%;">';
    echo "<tr>";
    echo "<td class='header-td'>&nbsp;</td>";

    $times = array();
    while (strtotime($from_datetime) < strtotime($endTime)) {
        $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));
        if(strtotime($to_datetime) > strtotime($endTime))
            $to_datetime = $endTime;
        echo "<td class='header-td'>";
        echo date('H:i', strtotime($to_datetime));
        echo "</td>";
        array_push($times, [
            'start' => $from_datetime,
            'end' => $to_datetime
        ]);
        $from_datetime = $to_datetime;
    }

    echo "</tr>";

    for($i = 0; $i<2; $i++) {
        if($i == 0) {
            $color = "yellow";
            $font_color = "#000";
            $andon_bg = "bg-andon1";
        } else {
            $color = "red";
            $font_color = "#fff";
            $andon_bg = "bg-andon2";
        }

        echo "<tr>";
        echo "<td style='background-color: ".$color."; color:".$font_color."' class='header-td ".$andon_bg."'>Andon".$andon_number."</td>";
        foreach ($times as $index=>$time) {
            echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
            $end_div_time = $time['start'];

            foreach ($faults as $fault) {
                if(strtotime($fault->fault_datetime) >= strtotime($time['start']) && strtotime($fault->fault_datetime) <= strtotime($time['end']) && $fault->machine == "" && $fault->fault_type == $color) {

                    $time_def0 = strtotime($fault->fault_datetime) - strtotime($end_div_time);
                    $width_0 = floor($time_def0 / 1800 * 100);

                    if($width_0 > 30 && $width_0 < 70)
                        $width_0 = $width_0 - 10;
                    else if($width_0 >= 70)
                        $width_0 = $width_0 - 30;
                    else if($width_0 < 2)
                        $width_0 = 5;

                    if($width_0 > 0)
                        echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                    $width = floor($fault->stop_time / 1800 * 100);
                    if($width < 5)
                        $width += 5;

                    echo "<div class='fault-box' id='fault_".$fault->id."' style='width:".$width."%; background-color: ".$color."; height: 100%; float: left; border: 1px solid #4d4c4c;cursor: pointer;'>&nbsp;</div>";

                    $end_div_time = date("Y-m-d H:i:s", strtotime("+".$fault->stop_time." seconds", strtotime($fault->fault_datetime)));
                }
            }

            echo '</td>';
        }
        echo "</tr>";
    }

    //GET Machines
    $query = "SELECT * FROM  {$tblAndonMachines} WHERE andon = '{$andon_number}' limit 1";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if($row && $row->machines != "") {
        $machines = explode(",", $row->machines);
    }

    if(isset($machines) && count($machines) > 0) {
        foreach ($machines as $machine) {
            echo "<tr>";
            $key = array_search($machine, array_column($global_machines, 'machine'));
            $machine_name = $global_machines[$key]['title'];
            echo "<td style='background-color: red; color:#fff' class='header-td back-andon1'>$machine_name</td>";
            foreach ($times as $index=>$time) {
                echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
                $end_div_time = $time['start'];

                foreach ($faults as $fault) {
                    if(strtotime($fault->fault_datetime) >= strtotime($time['start']) && strtotime($fault->fault_datetime) <= strtotime($time['end']) && $fault->machine == $machine_name) {

                        $time_def0 = strtotime($fault->fault_datetime) - strtotime($end_div_time);
                        $width_0 = floor($time_def0 / 1800 * 100);

                        if($width_0 > 30 && $width_0 < 70)
                            $width_0 = $width_0 - 10;
                        else if($width_0 >= 70)
                            $width_0 = $width_0 - 30;
                        else if($width_0 < 2)
                            $width_0 = 5;

                        if($width_0 > 0)
                            echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                        $width = floor($fault->stop_time / 1800 * 100);
                        if($width < 5)
                            $width += 5;

                        echo "<div class='fault-box' id='fault_".$fault->id."' style='width:".$width."%; background-color: ".$color."; height: 100%; float: left; border: 1px solid #4d4c4c;cursor: pointer;'>&nbsp;</div>";

                        $end_div_time = date("Y-m-d H:i:s", strtotime("+".$fault->stop_time." seconds", strtotime($fault->fault_datetime)));
                    }
                }

                echo '</td>';
            }
            echo "</tr>";
        }
    }

    echo "</table>";
}

else if($action == "get_andon_fault_box") {
    $fault_id = $_POST['fault_id'];
    $query = "SELECT * FROM {$tblAndonFaults} WHERE id = {$fault_id}";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    echo "<div style='width:100%;padding-top: 5px;' id='fault_box_div".$fault_id."'>";
    echo "<form id='fault_box_form'>";
    echo '<table style="width: 100%;">';
    echo "<tr>";
    echo "<td style='font-weight: bold;width: 300px;' class='header-td'>Status</td>";
    echo "<td style='font-weight: bold;' class='header-td'>Fault</td>";
    echo "<td style='font-weight: bold;' class='header-td'>Time</td>";
    echo "<td style='font-weight: bold;' class='header-td'>Raised By</td>";
    echo "<td style='font-weight: bold; width: 40%;' class='header-td'>Comment / Fix</td>";
    echo "<td style='font-weight: bold;' class='header-td'>Closed By</td>";
    echo "<td style='font-weight: bold;' class='header-td'>Closed At</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td class='header-td'>";
    echo "<div style='background-color: ".$row->status."; float: left; width: 30px;' class='fault-status'>&nbsp;</div>";
    echo "<select class='form-control edit-fault-box' name='fault_status' style='width: 150px; display: inline-block'>";
    if($row->status == "red") {
        echo "<option value='red' selected>RED</option>";
        echo "<option value='green'>GREEN</option>";
    } else {
        echo "<option value='red'>RED</option>";
        echo "<option value='green' selected>GREEN</option>";
    }
    echo "</select>";
    echo "</td>";

    if($row->machine != "")
        echo "<td class='header-td'>".$row->machine."</td>";
    else
        echo "<td class='header-td'>Andon".$row->andon_number."</td>";

    echo "<td class='header-td'>".date("H:i", strtotime($row->fault_datetime))."</td>";
    echo "<td class='header-td'>";
    echo "<select class='form-control edit-fault-box' name='raised_by'>";
    echo "<option selected disabled>[SELECT MEMBER]</option>";
    $u_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'raised_by'";
    $u_result = $db->query($u_query);
    while($user=mysqli_fetch_object($u_result)){
        if($row->raised_by == $user->id)
            echo "<option selected value='".$user->id."'>".$user->set_value."</option>";
        else
            echo "<option value='".$user->id."'>".$user->set_value."</option>";
    }
    echo "</select>";
    echo "</td>";
    echo "<td class='header-td'><input class='form-control edit-fault-box' name='comment_fix' value='".$row->comment."' autocomplete='off'></td>";
    echo "<td class='header-td'>";
    echo "<select class='form-control edit-fault-box' name='closed_by'>";
    echo "<option selected disabled>[SELECT MEMBER]</option>";
    $u_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'closed_by'";
    $u_result = $db->query($u_query);
    while($user=mysqli_fetch_object($u_result)){
        if($row->closed_by == $user->id)
            echo "<option selected value='".$user->id."'>".$user->set_value."</option>";
        else
            echo "<option value='".$user->id."'>".$user->set_value."</option>";
    }
    echo "</select>";
    echo "</td>";
    if($row->closed_by != 0) {
        echo "<td class='header-td'>".date("d-m-Y H:i:s", strtotime($row->closed_at))."</td>";
    } else{
        echo "<td class='header-td'>&nbsp;</td>";
    }
    echo "</tr>";
    echo "</table>";
    echo "<input type='hidden' name='fault_id' value='".$fault_id."'>";
    echo "<input type='hidden' name='action' value='fault_box_save'>";
    echo "</form>";
    echo "</div>";
}

else if($action == "get_raised_andon_fault_box") {
    $andon_number = $_POST['andon_number'];
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];

    $query = "SELECT * FROM {$tblAndonFaults} WHERE andon_number = '{$andon_number}' AND g_date = '{$graph_date}' AND g_shift = '{$shift}' AND raised_by > 0 ORDER BY fault_datetime";
    $result = $db->query($query);

    while($row=mysqli_fetch_object($result)) {
        echo "<div style='width:100%;padding-top: 5px;' id='fault_box_div".$row->id."'>";
        echo "<form id='fault_box_form'>";
        echo '<table class="" style="border: 1px solid #2e2e2e; width: 100%;">';
        echo "<tr>";
        echo "<td style='font-weight: bold;width: 300px;' class='header-td'>Status</td>";
        echo "<td style='font-weight: bold;' class='header-td'>Fault</td>";
        echo "<td style='font-weight: bold;' class='header-td'>Time</td>";
        echo "<td style='font-weight: bold;' class='header-td'>Raised By</td>";
        echo "<td style='font-weight: bold; width: 40%;' class='header-td'>Comment / Fix</td>";
        echo "<td style='font-weight: bold;' class='header-td'>Closed By</td>";
        echo "<td style='font-weight: bold;' class='header-td'>Closed At</td>";
        echo "</tr>";
        echo "<tr>";
        echo "<td class='header-td'>";
        echo "<div style='background-color: ".$row->status."; float: left; width: 30px;' class='fault-status'>&nbsp;</div>";
        echo "</td>";

        if($row->machine != "")
            echo "<td class='header-td'>".$row->machine."</td>";
        else
            echo "<td class='header-td'>Andon".$row->andon_number."</td>";

        echo "<td class='header-td'>".date("H:i", strtotime($row->fault_datetime))."</td>";
        echo "<td class='header-td'>";
        echo "<select class='form-control edit-fault-box' name='raised_by'>";
        echo "<option selected disabled>[SELECT MEMBER]</option>";
        $u_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'raised_by'";
        $u_result = $db->query($u_query);
        while($user=mysqli_fetch_object($u_result)){
            if($row->raised_by == $user->id)
                echo "<option selected value='".$user->id."'>".$user->set_value."</option>";
            else
                echo "<option value='".$user->id."'>".$user->set_value."</option>";
        }
        echo "</select>";
        echo "</td>";
        echo "<td class='header-td'><input class='form-control edit-fault-box' name='comment_fix' value='".$row->comment."' autocomplete='off'></td>";
        echo "<td class='header-td'>";
        echo "<select class='form-control edit-fault-box' name='closed_by'>";
        echo "<option selected disabled>[SELECT MEMBER]</option>";
        $u_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'closed_by'";
        $u_result = $db->query($u_query);
        while($user=mysqli_fetch_object($u_result)){
            if($row->closed_by == $user->id)
                echo "<option selected value='".$user->id."'>".$user->set_value."</option>";
            else
                echo "<option value='".$user->id."'>".$user->set_value."</option>";
        }
        echo "</select>";
        echo "</td>";
        if($row->closed_by != 0) {
            echo "<td class='header-td'>".date("d-m-Y H:i", strtotime($row->closed_at))."</td>";
        } else{
            echo "<td class='header-td'>&nbsp;</td>";
        }
        echo "</tr>";
        echo "</table>";
        echo "<input type='hidden' name='fault_id' value='".$row->id."'>";
        echo "<input type='hidden' name='action' value='fault_box_save'>";
        echo "</form>";
        echo "</div>";
    }
}


else if($action == "fault_box_save") {

    if(isset($_POST['fault_status']))
        $fault_status = $_POST['fault_status'];

    if(isset($_POST['raised_by']))
        $raised_by = $_POST['raised_by'];
    else
        $raised_by = 0;

    if(isset($_POST['closed_by']))
        $closed_by = $_POST['closed_by'];
    else
        $closed_by = 0;

    $fault_id = $_POST['fault_id'];
    $comment = $_POST['comment_fix'];

    if(isset($fault_status)) {
        $query = "UPDATE {$tblAndonFaults} SET status = '{$fault_status}', raised_by = '{$raised_by}', closed_by ='{$closed_by}', comment ='{$comment}', closed_at = '{$current}' WHERE id ='{$fault_id}'";
    } else {
        $query = "UPDATE {$tblAndonFaults} SET raised_by = '{$raised_by}', closed_by ='{$closed_by}', comment ='{$comment}', closed_at = '{$current}' WHERE id ='{$fault_id}'";
    }

    $result = $db->query($query);

    $fault_query = "SELECT * FROM {$tblAndonFaults} WHERE id = {$fault_id}";
    $r = $db->query($fault_query);
    $fault = mysqli_fetch_object($r);

    if($raised_by > 0) {
        $query = "SELECT * FROM {$tblAndonFaults} WHERE g_date = '{$fault->g_date}' AND g_shift ='{$fault->g_shift}' AND g_zone = '{$fault->g_zone}' AND raised_by > 0 AND closed_by = 0";
        $result = $db->query($query);
        $num = mysqli_num_rows($result);
        if($num > 0) {
            echo '<div class="marquee col-md-12">';
            while($marquee = mysqli_fetch_object($result)) {
                echo '<span style="font-weight: bold; color: #cfad0d; text-transform: uppercase;">';
                if($marquee->machine != "")
                    echo $marquee->machine;
                else
                    echo 'Andon' . $marquee->andon_number;

                echo '</span>';
                echo '<span style="color: #e5e5e5; text-transform: uppercase; margin-right: 30px;">';
                echo " : ". $marquee->fault_type. ' Fault, ';
                echo date("H:i:s", strtotime($marquee->fault_datetime));
                echo "&nbsp;&nbsp; <span style='text-transform: lowercase'>raised by</span> ";
                $s = "SELECT * FROM {$tblSettings} WHERE id = {$marquee->raised_by}";
                $r = $db->query($s);
                $raised = mysqli_fetch_object($r);
                echo $raised->set_value;
                echo '</span>';
            }
            echo '</div>';
        }
    }


    /*
    if($result)
        echo "ok";
    else
        echo "fail";*/
}

else if($action == "auto_zone_machines_graph" || $action == "cold_test_machines_graph" || $action == "ck_machines_graph" || $action == "c_auto_zone_machines_graph") {

    $graph_date = $_POST['graph_date'];
    $shift = $_POST['graph_shift'];

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    switch ($action) {
        case "auto_zone_machines_graph" :
            $machines = ['TS97', 'AM84', 'TS70', 'ZY103', 'TS67', 'TS93'];
            break;
        case "cold_test_machines_graph" :
            $machines = ['TS18', 'AM36', 'CK15', 'CK4', 'FW'];
            break;
        case "ck_machines_graph" :
            $machines = ['CK2', 'Loader', 'D Bkt', 'NW'];
            break;
        case "c_auto_zone_machines_graph" :
            $machines = ['TS97', 'AM84', 'TS70', 'ZY103', 'TS67', 'TS93'];
            break;
        default:
            $machines = [];
            break;
    }

    $i = 0;
    $data2 = array();

    foreach($machines as $machine) {

        $data2[$i]['name'] =  $machine.'-TIME';
        $data2[$i]['value'] =  0;

        $i++;

        $data2[$i]['name'] =  $machine.'-COUNT';
        $data2[$i]['value'] =  0;

        foreach ($global_machines as $global_machine) {
            if($machine == $global_machine['title']) {
                $t_string = $global_machine['name'];
                $c_string = str_replace("TIME", "COUNT", $global_machine['name']);

                $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE name = '{$t_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";
                $result = $db->query($query);
                $num_rows = mysqli_num_rows($result);
                //$i = 0;
                if($num_rows > 0 ) {
                    while ($row = mysqli_fetch_object($result)) {
                        $name = $machine.'-TIME';
                        $data2[$i-1]['name'] =  $name;
                        $data2[$i-1]['value'] =  $row->value;

                    }
                } else {
                    $data2[$i-1]['name'] =  $machine.'-TIME';
                    $data2[$i-1]['value'] =  0;

                }

                $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE name = '{$c_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";
                $result = $db->query($query);
                $num_rows = mysqli_num_rows($result);

                if($num_rows > 0 ) {
                    while ($row = mysqli_fetch_object($result)) {
                        $data2[$i]['name'] =  $machine.'-COUNT';
                        $data2[$i]['value'] =  $row->value;

                    }
                } else {
                    $data2[$i]['name'] =  $machine.'-COUNT';
                    $data2[$i]['value'] =  0;

                }
            }
        }
        $i++;
    }

    echo json_encode($data2, true);
}

else if($action == "shift_color_setting") {
    $color = $_POST['color'];
    $shift = $_POST['shift'];
    $week = $_POST['week'];
    $year = $_POST['year'];

    $query = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week}'";
    $res = $db->query($query);
    $obj = mysqli_fetch_object($res);

    if($obj) {
        if($shift == "shift1")
            $insert = "UPDATE {$tblShiftColors} SET shift1 = '{$color}' WHERE id='{$obj->id}'";
        else
            $insert = "UPDATE {$tblShiftColors} SET shift2 = '{$color}' WHERE id='{$obj->id}'";
    } else {
        if($shift == "shift1")
            $insert = "INSERT INTO {$tblShiftColors} (week, shift1, shift2, g_year) VALUES ('{$week}','{$color}', '', '{$year}')";
        else
            $insert = "INSERT INTO {$tblShiftColors} (week, shift1, shift2, g_year) VALUES ('{$week}', '', '{$color}', '{$year}')";
    }

    $result = $db->query($insert);

    if($result) {
        echo "ok";
    } else {
        echo "fail";
    }

}

else if($action == "get_shift_colors_full_year_weeks") {
    $year = $_POST['year'];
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
}

else if($action == "output_live_setting") {
    $output_value = $_POST['output_value'];

    $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'output_live'";
    $result = $db->query($query);
    $obj = mysqli_fetch_object($result);

    if($obj) {
        $insert = "UPDATE {$tblSettings} SET set_value='{$output_value}' WHERE set_type = 'output_live'";
        $result = $db->query($insert);
    } else {
        $insert = "INSERT INTO {$tblSettings} (set_value, set_type) VALUES ('{$output_value}','output_live')";
        $result = $db->query($insert);
    }

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }
}

else if($action == "get_total_process_red_andons"){
    $months = explode("-", $_POST['month']);
    $month = $months[1]."-".$months[0];
    $start_date = $month."-01";
    $end_date = date('Y-m-t', strtotime($start_date));
    $data = array();
    $i = 1;
    while($start_date <= $end_date){
        $data[$i]['red'] = array();
        $data[$i]['blue'] = array();

        //Shift 1
        $shift1_color = get_shift_color($start_date, "shift1");
        if($shift1_color == "red") {
            array_push($data[$i]['red'], json_decode(get_red_stopped_data($start_date, "shift1"), true));
        } else{
            array_push($data[$i]['blue'], json_decode(get_red_stopped_data($start_date, "shift1"), true));
        }

        //Shift 2
        $shift2_color = get_shift_color($start_date, "shift2");
        if($shift2_color == "red") {
            array_push($data[$i]['red'], json_decode(get_red_stopped_data($start_date, "shift2"), true));
        } else{
            array_push($data[$i]['blue'], json_decode(get_red_stopped_data($start_date, "shift2"), true));
        }

        $i++;
        $start_date = date('Y-m-d', strtotime("+1 days", strtotime($start_date)));
    }

    echo json_encode($data, true);
}



else if($action == "get_total_machine_red_andons"){
    $months = explode("-", $_POST['month']);
    $month = $months[1]."-".$months[0];
    $start_date = $month."-01";
    $end_date = date('Y-m-t', strtotime($start_date));
    $data = array();
    $i = 1;
    while($start_date <= $end_date){
        $data[$i]['red'] = array();
        $data[$i]['blue'] = array();

        //Shift 1
        $shift1_color = get_shift_color($start_date, "shift1");
        if($shift1_color == "red") {
            array_push($data[$i]['red'], get_red_machine_data($start_date, "shift1"));
        } else{
            array_push($data[$i]['blue'], get_red_machine_data($start_date, "shift1"));
        }

        //Shift 2
        $shift2_color = get_shift_color($start_date, "shift2");
        if($shift2_color == "red") {
            array_push($data[$i]['red'], get_red_machine_data($start_date, "shift2"));
        } else{
            array_push($data[$i]['blue'], get_red_machine_data($start_date, "shift2"));
        }

        $i++;
        $start_date = date('Y-m-d', strtotime("+1 days", strtotime($start_date)));
    }

    echo json_encode($data, true);
}

else if($action == "get_opr_history_data") {
    $date_from = convert_date_string($_POST['date_from']);
    $date_to = convert_date_string($_POST['date_to']);
    $shift = $_POST['shift'];
    $data = array();
    if($date_from < $date_to) {
        $index = 0;
        while($date_from <= $date_to){
            if($shift == "both_shift") {
                $shifts = ['shift1', 'shift2'];
                foreach ($shifts as $g_shift) {
                    $data[$index]['g_date'] = date('d/m/Y', strtotime($date_from));
                    $data[$index]['quarter'] = $g_shift;
                    $data[$index]['category'] = date('d/m', strtotime($date_from))."-".$g_shift;
                    if($date_from == $today) {
                        $zone_ab_data = json_decode(get_live_data($date_from, $g_shift, 'a&b'), true);
                        $zone_c_data = json_decode(get_live_data($date_from, $g_shift, 'c'), true);
                        $zone_d_data = json_decode(get_live_data($date_from, $g_shift, 'd'), true);
                        $short_block_data = json_decode(get_live_data($date_from, $g_shift, 'short_block'), true);
                    } else {
                        $zone_ab_data = json_decode(get_history_data($date_from, $g_shift, 'a&b', 'graph'), true);
                        $zone_c_data = json_decode(get_history_data($date_from, $g_shift, 'c', 'graph'), true);
                        $zone_d_data = json_decode(get_history_data($date_from, $g_shift, 'd', 'graph'), true);
                        $short_block_data = json_decode(get_history_data($date_from, $g_shift, 'short_block', 'graph'), true);
                    }

                    $data[$index]['zone_ab'] = $zone_ab_data['daily_opr'];
                    $data[$index]['zone_c'] = $zone_c_data['daily_opr'];
                    $data[$index]['zone_d'] = $zone_d_data['daily_opr'];
                    $data[$index]['short_block'] = $short_block_data['daily_opr'];
                    $index++;
                }

                $date_from = date('Y-m-d', strtotime("+1 day", strtotime($date_from)));
            } else {
                $data[$index]['g_date'] = $date_from;
                if($shift == "shift1" || $shift == "shift2") {
                    $data[$index]['shift'] = $shift;
                } else {
                    //Shift 1
                    $shift1_color = get_shift_color($date_from, "shift1");
                    //Shift 2
                    $shift2_color = get_shift_color($date_from, "shift1");
                    if($shift1_color == $shift) {
                        $data[$index]['shift'] = "shift1";
                    } else {
                        $data[$index]['shift'] = "shift2";
                    }
                }

                if($date_from == $today) {
                    $zone_ab_data = json_decode(get_live_data($date_from, $shift, 'a&b'), true);
                    $zone_c_data = json_decode(get_live_data($date_from, $shift, 'c'), true);
                    $zone_d_data = json_decode(get_live_data($date_from, $shift, 'd'), true);
                    $short_block_data = json_decode(get_live_data($date_from, $shift, 'short_block'), true);
                } else {
                    $zone_ab_data = json_decode(get_history_data($date_from, $shift, 'a&b', 'graph'), true);
                    $zone_c_data = json_decode(get_history_data($date_from, $shift, 'c', 'graph'), true);
                    $zone_d_data = json_decode(get_history_data($date_from, $shift, 'd', 'graph'), true);
                    $short_block_data = json_decode(get_history_data($date_from, $shift, 'short_block', 'graph'), true);
                }

                $data[$index]['zone_ab'] = $zone_ab_data['daily_opr'];
                $data[$index]['zone_c'] = $zone_c_data['daily_opr'];
                $data[$index]['zone_d'] = $zone_d_data['daily_opr'];
                $data[$index]['short_block'] = $short_block_data['daily_opr'];

                $date_from = date('Y-m-d', strtotime("+1 day", strtotime($date_from)));
                $index++;
            }
        }
    } else if ($date_from == $date_to) {
        $index = 0;
        if($shift == "both_shift") {
            $time = get_start_end_time($date_from, 'shift1');
            $time2 = get_start_end_time($date_from, 'shift2');
            $startTime = $time['start'];
            $endTime = $time2['end'];
        } else {
            if($shift == "shift1" || $shift == "shift2") {
                $time = get_start_end_time($date_from, $shift);
            } else {
                //Shift 1
                $shift1_color = get_shift_color($date_from, "shift1");
                //Shift 2
                $shift2_color = get_shift_color($date_from, "shift1");
                if($shift1_color == $shift) {
                    $time = get_start_end_time($date_from, 'shift1');
                } else {
                    $time = get_start_end_time($date_from, 'shift2');
                }
            }
            $startTime = $time['start'];
            $endTime = $time['end'];
        }
        $start = $startTime;
        while($start <= $endTime){
            $end = date('Y-m-d H:i:s', strtotime("+1 hour", strtotime($start)));
            $data[$index]['g_date'] = $end;
            $data[$index]['zone_ab'] = get_opr_data_with_time('ab', $date_from, $start, $end);
            $data[$index]['zone_c'] = get_opr_data_with_time('c', $date_from, $start, $end);
            $data[$index]['zone_d'] = get_opr_data_with_time('d', $date_from, $start, $end);
            $data[$index]['short_block'] = get_opr_data_with_time('short_block', $date_from, $start, $end);
            $start = $end;
            $index++;
        }
    }
    echo json_encode($data, true);
}

else if($action == "get_custom_opr_history_data") {

    $date_type = $_POST['date_type'];
    if($date_type == "day") {
        $date_from = $date_to = convert_date_string($_POST['day_picker']);
    } else if($date_type == "week") {
        $date_range = $_POST['week_picker'];
        $week = explode(" - ", $date_range);
        $date_from = convert_date_string($week[0]);
        $date_to = convert_date_string($week[1]);
    } else if($date_type == "month") {
        $date_range = $_POST['month_picker'];
        $year_month = explode("-", $date_range);
        $year = $year_month[1];
        $month = $year_month[0];
        $date_from = $year."-".$month."-01";
        $date_to = date('Y-m-t', strtotime($date_from));
    } else {
        $date_from = convert_date_string($_POST['from_date']);
        $date_to = convert_date_string($_POST['to_date']);
    }

    $data = array();
    $index = 0;
    while($date_from <= $date_to){
        $shifts = ['shift1', 'shift2'];
        foreach ($shifts as $g_shift) {
            $data[$index]['g_date'] = date('d/m/Y', strtotime($date_from));
            $data[$index]['quarter'] = $g_shift;
            $data[$index]['category'] = date('d/m', strtotime($date_from))."-".$g_shift;

            $query = "SELECT * FROM {$tblSettings} WHERE set_zone = 'custom_opr_tag'";
            $result = $db->query($query);
            $time_set = get_start_end_time($date_from, $g_shift);
            while($row = mysqli_fetch_object($result)){
                $key = str_replace(" ", "_", $row->set_type);
                $data[$index][$key] = get_live_amount($row->set_value, $tblAndon, $time_set['start'], $time_set['end']);
            }
            $index++;
        }

        $date_from = date('Y-m-d', strtotime("+1 day", strtotime($date_from)));
    }

    echo json_encode($data, true);
}

else if($action == "save_output_setting") {
    $zone = $_POST['zone'];
    $set_value = $_POST['set_value'];
    $set_type = $_POST['set_type'];
    $result = save_setting($set_value, $set_type, $zone);
    if($result)
        echo 'ok';
    else
        echo 'fail';
}

else if($action == "delete_setting") {
    $id = $_POST['id'];
    if($result)
        echo 'ok';
    else
        echo 'fail';
}

else if($action == "save_custom_opr_tag") {
    $set_zone = "custom_opr_tag";
    $set_value = $_POST['custom_opr_tag'];
    $set_type = $_POST['custom_opr_name'];
    $set_id = $_POST['set_id'];
    $result = save_setting($set_value, $set_type, $set_zone);
    if($result)
        echo 'ok';
    else
        echo 'fail';
}

else if($action  == "read_custom_opr_tags") {
    echo '<table class="table table-bordered">
            <thead>
            <tr><th>Custom OPR Name</th><th>Tag Name</th><th></th></tr>
            </thead>';
    $query = "SELECT * FROM {$tblSettings} WHERE set_zone = 'custom_opr_tag'";
    $result = $db->query($query);
    $c = mysqli_num_rows($result);
    if($c == 0) {
        echo '<tr><td colspan="3">No Result Found</td></tr>';
    } else {
        while($row = mysqli_fetch_object($result)){
            echo '<tr>';
            echo '<td>'.$row->set_type.'</td>';
            echo '<td>'.$row->set_value.'</td>';
            echo '<td><button class="btn btn-primary btn-xs edit-custom-tag" data-set_type="'.$row->set_type.'" value="'.$row->set_value.'">Edit</button>&nbsp;&nbsp;<button class="btn btn-danger btn-xs delete-custom-tag" value="'.$row->id.'">Delete</button></td>';
            echo '</tr>';
        }
    }
    echo '</table>';
}

else if($action == "delete_custom_opr_tags") {
    $set_id = $_POST['set_id'];
    $query = "DELETE FROM {$tblSettings} WHERE id = {$set_id}";
    $result = $db->query($query);
    if($result)
        echo 'ok';
    else
        echo 'fail';
}

else if($action == "get_output_opr") {
    $output_ct = $_POST['opr_time'];
    $actual_value = $_POST['actual_value'];
    $output_tag = $_POST['output_tag'];
    $shift = $_POST['shift'];
    $graph_date = $_POST['graph_date'];
    $opr = get_live_opr($output_ct, $output_tag, $shift, $graph_date);
    echo $opr;
}

else if($action == "get_short_block_graph") {
    $date_from = convert_date_string($_POST['date_from']);
    $date_to = convert_date_string($_POST['date_to']);
    $category = $_POST['category'];
    $shift = $_POST['shift'];
    $g_data = array();

    if($category == 'All')
        $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block'";
    else
        $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block' AND set_shift LIKE '%{$category}%'";

    $result = $db->query($query);
    $i = 0;

    while($zone = mysqli_fetch_object($result)) {
        $tag_str = $zone->set_value;
        $g_data[$i]['andon'] = $zone->set_zone;
        $red_value = 0;
        $yellow_value = 0;
        $fault_time = 0;
        if(!empty($tag_str)) {
            $tags = json_decode($tag_str, true);
            $red_tag = $tags['red_tag'];
            $time_tag = $tags['time_tag'];
            $yellow_tag = $tags['yellow_tag'];
            $start_date = $date_from;
            while($start_date <= $date_to){
                $time = get_start_end_time($start_date, $shift);
                $start = $time['start'];
                $end = $time['end'];
                if(!empty($red_tag))
                    $red_value += get_live_amount($red_tag, $tblShortBlock, $start, $end);
                if(!empty($time_tag))
                    $fault_time += get_live_amount($time_tag, $tblShortBlock, $start, $end);
                if(!empty($yellow_tag))
                    $yellow_value += get_live_amount($yellow_tag, $tblShortBlock, $start, $end);
                $start_date = date('Y-m-d', strtotime('+1 day', strtotime($start_date)));
            }
        }

        $g_data[$i]['count'] = $red_value;
        //$g_data[$i]['time'] = number_format($fault_time / 600, 2, '.', '');
        $g_data[$i]['time'] = $fault_time;
        $g_data[$i]['yellow'] = $yellow_value;
        $g_data[$i]['count_color'] = "#fff";
        $g_data[$i]['time_color'] = "#000";
        $i ++;
    }

    echo json_encode($g_data, true);
}

else if($action == "save_short_block_category") {
    $set_value = $set_zone = $_POST['set_value'];
    if(isset($_POST['set_id']))
        $set_id = $_POST['set_id'];
    else
        $set_id = 0;
    $set_type = 'short_block_category';

    //Check exist same category
    $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block_category' AND set_value='{$set_value}' AND id != {$set_id}";
    $res = $db->query($query);
    if(mysqli_num_rows($res) > 0){
        echo 'Already same category is in table';
        exit;
    }

    if($set_id == 0)
        $result = save_setting($set_value, $set_type, $set_zone);
    else {
        $query = "UPDATE {$tblSettings} SET set_value = '{$set_value}' WHERE id = '{$set_id}'";
        $result = $db->query($query);
    }

    if($result)
        echo 'ok';
    else
        echo 'Save failed';
}

else if($action == "save_short_block") {
    $zone = $_POST['set_zone'];
    $set_type = 'short_block';
    $set_value['red_tag'] = $_POST['red_tag'];
    $set_value['yellow_tag'] = $_POST['yellow_tag'];
    $set_value['time_tag'] = $_POST['time_tag'];
    $set_value_str = json_encode($set_value, true);

    if(isset($_POST['set_shift']) && !empty($_POST['set_shift']))
        $set_shift = implode(",", $_POST['set_shift']);
    else
        $set_shift = '';

    if(isset($_POST['set_id']))
        $set_id = $_POST['set_id'];
    else
        $set_id = 0;

    //Check exist same category
    $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block' AND set_zone='{$zone}' AND id != {$set_id}";
    $res = $db->query($query);
    if(mysqli_num_rows($res) > 0){
        echo 'Already same machine is in table';
        exit;
    }

    if($set_id == 0)
        $result = save_setting($set_value_str, $set_type, $zone, 1, $set_shift);
    else {
        $query = "UPDATE {$tblSettings} SET set_value = '{$set_value_str}', set_zone='{$zone}', set_shift = '{$set_shift}' WHERE id = '{$set_id}'";
        $result = $db->query($query);
    }

    if($result)
        echo 'ok';
    else
        echo 'fail';
}