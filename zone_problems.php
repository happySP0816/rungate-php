<?php
require_once("../config/config.php");
require_once("../functions.php");

$input = filter_input_array(INPUT_POST);

if ($input['action'] == 'edit') {
    $id = $input['id'];
    $query = "SELECT * FROM {$tblReportingProblems} WHERE id = {$id}";
    $result = $db->query($query);
    $num = mysqli_num_rows($result);
    if($num == 0) {
        $sql = "INSERT INTO {$tblReportingProblems} (cat, line_stop, problems, activity, eval, g_zone, graph_date, shift) VALUES ('{$input['cat']}', '{$input['line_stop']}', '{$input['problems']}', '{$input['activity']}', '{$input['eval']}', '{$input['g_zone']}', '{$input['graph_date']}', '{$input['shift']}')";
    } else {
        $sql = "UPDATE {$tblReportingProblems} SET cat = '{$input['cat']}', line_stop = '{$input['line_stop']}', problems = '{$input['problems']}', activity = '{$input['activity']}', eval = '{$input['eval']}' WHERE id = $id";
    }

    $db->query($sql);

} else if ($input['action'] == 'delete') {
    $query = "DELETE FROM {$tblReportingProblems} WHERE id='{$input['id']}'";
    $db->query($query);
}

echo json_encode($input);