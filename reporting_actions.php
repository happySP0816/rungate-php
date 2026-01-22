<?php
require_once("./config/config.php");
require_once("./functions.php");

$action = $_POST['action'];
if($action == "" || $action == NULL){
    echo "Action died";
    exit;
}

else if($action == "read_all_reports") {
    $query = "SELECT * FROM {$tblReports}";
    $result = $db->query($query);
    echo "<table class='table table-responsive'>";
    while($row = mysqli_fetch_object($result)) {
        echo "<tr>";
        echo "<td style='border-top: 0px; text-align: left'>".$row->report_name."</td>";
        echo "<td style='border-top: 0px;'>";
        echo "<button class='btn btn-primary report-select' id='select_".$row->id."' 
                data-report='".$row->report_name."' 
                data-type='".$row->select_type."'
                data-allzone='".$row->all_zone."'
                data-zoned='".$row->zone_d."'
                data-zonec='".$row->zone_c."'
                data-zoneab='".$row->zone_ab."'
                data-autozone='".$row->auto_zone."'
                data-nw='".$row->nw."'
                data-fw='".$row->fw."'
                data-own='".$row->own."'
                data-other='".$row->other."'
                data-defects='".$row->defects."'
                data-changepoint='".$row->change_point."'
                data-incpie='".$row->inc_pie_chart."'
                data-incbar='".$row->inc_bar_chart."'
                data-incandons='".$row->inc_andons."'>SELECT</button>";
        echo "</td>";
        echo "<td style='border-top: 0px;'><button class='btn btn-danger report-delete' id='delete_".$row->id."'>DELETE</button></td>";
        echo "</tr>";

    }
    echo "</table>";
}

else if($action == "save_reporting"){
    $report_name = $_POST['report_name'];

    if(isset($_POST['select_type']))
        $select_type = $_POST['select_type'];
    else
        $select_type = "data_graph";

    if(isset($_POST['all_zones'])){
        $all_zone = $_POST['all_zones'];
    } else{
        $all_zone = 0;
    }

    if(isset($_POST['zone_d']))
        $zone_d = $_POST['zone_d'];
    else
        $zone_d = 0;

    if(isset($_POST['zone_c']))
        $zone_c = $_POST['zone_c'];
    else
        $zone_c = 0;

    if(isset($_POST['zone_ab']))
        $zone_ab = $_POST['zone_ab'];
    else
        $zone_ab = 0;

    if(isset($_POST['auto_zone']))
        $auto_zone = $_POST['auto_zone'];
    else
        $auto_zone = 0;

    if(isset($_POST['nw']))
        $nw = $_POST['nw'];
    else
        $nw = 0;

    if(isset($_POST['fw']))
        $fw = $_POST['fw'];
    else
        $fw = 0;

    if(isset($_POST['own']))
        $own= $_POST['own'];
    else
        $own = 0;

    if(isset($_POST['other']))
        $other = $_POST['other'];
    else
        $other = 0;

    if(isset($_POST['defects']))
        $defects = $_POST['defects'];
    else
        $defects = 0;

    if(isset($_POST['change_point']))
        $change_point = $_POST['change_point'];
    else
        $change_point = 0;

    if(isset($_POST['inc_pie_chart']))
        $inc_pie_chart = $_POST['inc_pie_chart'];
    else
        $inc_pie_chart = 0;

    if(isset($_POST['inc_bar_chart']))
        $inc_bar_chart = $_POST['inc_bar_chart'];
    else
        $inc_bar_chart = 0;

    if(isset($_POST['inc_andons']))
        $inc_andons = $_POST['inc_andons'];
    else
        $inc_andons = 0;

    if(isset($_POST['auto_machines']))
        $auto_machines = implode(",", $_POST['auto_machines']);
    else
        $auto_machines = "";

    if(isset($_POST['andons']))
        $andons = implode(",", $_POST['andons']);
    else
        $andons = "";

    if(isset($_POST['pie_count']))
        $pie_count = $_POST['pie_count'];
    else
        $pie_count = 0;

    if(isset($_POST['pie_time']))
        $pie_time = $_POST['pie_time'];
    else
        $pie_time = 0;

    if(isset($_POST['bar_count']))
        $bar_count = $_POST['bar_count'];
    else
        $bar_count = 0;

    if(isset($_POST['bar_time']))
        $bar_time = $_POST['bar_time'];
    else
        $bar_time = 0;


    if($_POST['report_id']) {
        $report_id = $_POST['report_id'];
        $query = "UPDATE {$tblReports} SET report_name = '{$report_name}', select_type = '{$select_type}', all_zone = '{$all_zone}', zone_d = '{$zone_d}', 
                      zone_c = '{$zone_c}', zone_ab = '{$zone_ab}', auto_zone = '{$auto_zone}', nw = '{$nw}', fw = '{$fw}',
                      own = '{$own}', other='{$other}', defects = '{$defects}', change_point = '{$change_point}', 
                      inc_pie_chart = '{$inc_pie_chart}', inc_bar_chart = '{$inc_bar_chart}', inc_andons = '{$inc_andons}', 
                      andons ='{$andons}', machines = '{$auto_machines}', pie_count = '{$pie_count}', pie_time = '{$pie_time}', bar_count = '{$bar_count}', bar_time = '{$bar_time}' WHERE id = {$report_id}";
    } else{
        $query = "INSERT INTO {$tblReports} (report_name, select_type, all_zone, zone_d, zone_c, zone_ab, auto_zone, nw, fw, own, other, defects, change_point, inc_pie_chart, inc_bar_chart, inc_andons, andons, machines, pie_count, pie_time, bar_count, bar_time, reg_date) 
                          VALUES ('{$report_name}','{$select_type}', '{$all_zone}', '{$zone_d}', '{$zone_c}','{$zone_ab}', '{$auto_zone}', '{$nw}','{$fw}', '{$own}', '{$other}','{$defects}', '{$change_point}', '{$inc_pie_chart}', '{$inc_bar_chart}', '{$inc_andons}', '{$andons}', '{$auto_machines}', '{$pie_count}', '{$pie_time}', '{$bar_count}', '{$bar_time}', '$current')";
    }

    $result = $db->query($query);

    if($result) {
        echo "ok";
    } else{
        echo "fail";
    }

}

else if($action == "delete_report") {
    if($_POST['report_id']) {
        $report_id = $_POST['report_id'];
        $query = "DELETE FROM {$tblReports} WHERE id = {$report_id}";
        $result = $db->query($query);
        if($result) {
            echo "ok";
        } else{
            echo $query;
        }
    } else{
        echo "fail";
    }
}
