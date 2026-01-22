<?php
require_once("../config/config.php");
require_once("../functions.php");

$action = $_POST['action'];
if($action == "" || $action == NULL){
    echo "Action died";
    exit;
}

else if($action == "read_all_reports") {
    $report_type = $_POST['report_type'];
    $query = "SELECT * FROM {$tblNewReports} WHERE report_type = '{$report_type}'";
    $result = $db->query($query);
    echo "<table class='table table-responsive'>";
    while($row = mysqli_fetch_object($result)) {
        echo "<tr>";
        echo "<td style='border-top: 0px; text-align: left'>".$row->report_name."</td>";
        echo "<td style='border-top: 0px;'>";
        echo "<button class='btn btn-primary report-select' id='select_".$row->id."' 
                data-report='".$row->report_name."' 
                data-section2='".$row->section2."' 
                data-section3='".$row->section3."'
                data-section4='".$row->section4."'
                data-section5='".$row->section5."'
                data-section6='".$row->section6."'
                data-section7='".$row->section7."'
                data-section8='".$row->section8."'
                data-section9='".$row->section9."' 
                data-andons='".$row->andons_machines."'
                data-show_minor_fault='".$row->show_minor_fault."' 
                data-includezone='".$row->include_zone."'  
                data-includecombo='".$row->include_combo."'  
                data-zones='".$row->zones."' 
                data-nwauto='".$row->nw_auto."' 
                data-nwsps='".$row->nw_sps."' 
                data-nwtotal='".$row->nw_total."' 
                data-own='".$row->own_zones."' 
                data-zlistview='".$row->zone_list_view."' 
                data-zstime='".$row->zone_show_time."'  
                data-zsoccurrence='".$row->zone_show_occurrence."'  
                data-ztgraph='".$row->zone_time_graph_type."' 
                data-zograph='".$row->zone_occurrence_graph_type."'  
                data-cstime='".$row->combo_show_time."' 
                data-csoccurrence='".$row->combo_show_occurrence."'  
                data-ctgraph='".$row->combo_time_graph_type."' 
                data-cograph='".$row->combo_occurrence_graph_type."'  
                data-zone_graph_type='".$row->zone_graph_type."'  
                data-cmachines='".$row->combo_machines."' >SELECT</button>";
        echo "</td>";
        echo "<td style='border-top: 0px;'><button class='btn btn-danger report-delete' id='delete_".$row->id."'>DELETE</button></td>";
        echo "</tr>";

    }
    echo "</table>";
}

else if($action == "save_reporting"){
    $report_name = $_POST['report_name'];
    $report_type = $_POST['report_type'];

    if(isset($_POST['section2']))
        $section2 = $_POST['section2'];
    else
        $section2 = 0;

    if(isset($_POST['section3']))
        $section3 = $_POST['section3'];
    else
        $section3 = 0;

    if(isset($_POST['section4']))
        $section4 = $_POST['section4'];
    else
        $section4 = 0;

    if(isset($_POST['section5']))
        $section5 = $_POST['section5'];
    else
        $section5 = 0;

    if(isset($_POST['section6']))
        $section6 = $_POST['section6'];
    else
        $section6 = 0;

    if(isset($_POST['section7']))
        $section7 = $_POST['section7'];
    else
        $section7 = 0;

    if(isset($_POST['section8']))
        $section8 = $_POST['section8'];
    else
        $section8 = 0;

    if(isset($_POST['section9']))
        $section9 = $_POST['section9'];
    else
        $section9 = 0;

    if(isset($_POST['include_zone']))
        $include_zone = $_POST['include_zone'];
    else
        $include_zone = 0;

    if(isset($_POST['include_combo']))
        $include_combo = $_POST['include_combo'];
    else
        $include_combo = 0;

    if($report_type == "andons_machines") {
        $andons_machines = $_POST['andons_machines'];
        $zones = $_POST['zones'];
        $nw_auto = $_POST['nw_auto'];
        $nw_sps = $_POST['nw_sps'];
        $nw_total = $_POST['nw_total'];
        $own_zones = $_POST['own_zones'];
    } else {
        $andons_machines = "";
        $zones = "";
        $nw_auto = "";
        $nw_sps = "";
        $nw_total = "";
        $own_zones = "";
    }

    if(isset($_POST['show_minor_fault']))
        $show_minor_fault = $_POST['show_minor_fault'];
    else
        $show_minor_fault = 0;

    if(isset($_POST['zone_list_view']))
        $zone_list_view = $_POST['zone_list_view'];
    else
        $zone_list_view = 0;

    if(isset($_POST['zone_show_time']))
        $zone_show_time = $_POST['zone_show_time'];
    else
        $zone_show_time = 0;

    if(isset($_POST['zone_show_occurrence']))
        $zone_show_occurrence = $_POST['zone_show_occurrence'];
    else
        $zone_show_occurrence = 0;

    if(isset($_POST['zone_time_graph_type']))
        $zone_time_graph_type = $_POST['zone_time_graph_type'];
    else
        $zone_time_graph_type = 'pie';

    if(isset($_POST['zone_occurrence_graph_type']))
        $zone_occurrence_graph_type = $_POST['zone_occurrence_graph_type'];
    else
        $zone_occurrence_graph_type = 'pie';

    if(isset($_POST['zone_graph_type']))
        $zone_graph_type = $_POST['zone_graph_type'];
    else
        $zone_graph_type = 'pie';


    if(isset($_POST['combo_show_time']))
        $combo_show_time = $_POST['combo_show_time'];
    else
        $combo_show_time = 0;

    if(isset($_POST['combo_show_occurrence']))
        $combo_show_occurrence = $_POST['combo_show_occurrence'];
    else
        $combo_show_occurrence = 0;

    if(isset($_POST['combo_time_graph_type']))
        $combo_time_graph_type = $_POST['combo_time_graph_type'];
    else
        $combo_time_graph_type = 'pie';

    if(isset($_POST['combo_occurrence_graph_type']))
        $combo_occurrence_graph_type = $_POST['combo_occurrence_graph_type'];
    else
        $combo_occurrence_graph_type = 'pie';

    if(isset($_POST['combo_machines']))
        $combo_machines = implode(",", $_POST['combo_machines']);
    else
        $combo_machines = "";

    if($_POST['report_id']) {
        $report_id = $_POST['report_id'];
        $query = "UPDATE {$tblNewReports} SET report_name = '{$report_name}', section2 = '{$section2}', section3 = '{$section3}', section4 = '{$section4}', section5 = '{$section5}',
                  section6 = '{$section6}', section7 = '{$section7}', section8 = '{$section8}', section9 = '{$section9}', report_type = '{$report_type}', andons_machines = '{$andons_machines}', 
                  zones = '{$zones}', nw_auto = '{$nw_auto}', nw_sps = '{$nw_sps}', nw_total = '{$nw_total}', own_zones = '{$own_zones}', include_zone = {$include_zone}, include_combo = {$include_combo}, 
                   zone_list_view = '{$zone_list_view}', zone_show_time = '{$zone_show_time}', zone_show_occurrence = '{$zone_show_occurrence}', zone_time_graph_type = '{$zone_time_graph_type}', 
                   zone_occurrence_graph_type = '{$zone_occurrence_graph_type}', combo_show_time = '{$combo_show_time}', combo_show_occurrence = '{$combo_show_occurrence}', 
                   combo_time_graph_type = '{$combo_time_graph_type}', combo_occurrence_graph_type = '{$combo_occurrence_graph_type}', combo_machines = '{$combo_machines}', zone_graph_type = '{$zone_graph_type}', show_minor_fault = {$show_minor_fault}
                  WHERE id = {$report_id}";
    } else{
        $query = "INSERT INTO {$tblNewReports} (report_name, section2, section3, section4, section5, section6, section7, section8, section9, report_type, andons_machines, zones, nw_auto, nw_sps, nw_total, own_zones, include_zone, include_combo, 
                          zone_list_view, zone_show_time, zone_show_occurrence, zone_time_graph_type, zone_occurrence_graph_type, combo_show_time, combo_show_occurrence, combo_time_graph_type, combo_occurrence_graph_type, combo_machines, zone_graph_type, show_minor_fault) 
                          VALUES ('{$report_name}','{$section2}', '{$section3}', '{$section4}', '{$section5}','{$section6}', '{$section7}', '{$section8}', '{$section9}', 
                          '{$report_type}', '{$andons_machines}', '{$zones}', '{$nw_auto}', '{$nw_sps}', '{$nw_total}', '{$own_zones}', '{$include_zone}', '{$include_combo}', 
                          '{$zone_list_view}', '{$zone_show_time}', '{$zone_show_occurrence}', '{$zone_time_graph_type}', '{$zone_occurrence_graph_type}', '{$combo_show_time}', '{$combo_show_occurrence}', 
                          '{$combo_time_graph_type}', '{$combo_occurrence_graph_type}', '{$combo_machines}', '{$zone_graph_type}', {$show_minor_fault})";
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
        $query = "DELETE FROM {$tblNewReports} WHERE id = {$report_id}";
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

else if($action == "get_sps_auto") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];
    $page_index = $_POST['page_index'];

    if(isset($_POST['g_zone']))
        $zone = $_POST['g_zone'];
    else
        $zone = 'd';

    if($zone == 'd') {
        $sps_part_name = 'ZR_Assembly.Andon.zonednoworkspstime';
        $auto_part_name = 'ZR_Assembly.Andon.ZoneD_nowork';
    } elseif ($zone == 'c') {
        $sps_part_name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME';
        $auto_part_name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME';
    } else { //Short Block
        $sps_part_name = 'ZR_Assembly.Andon.Short Block.RED NW time';
        $auto_part_name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'; //Confirm Check again
    }


    //get fault amount from admin
    $f_query = "SELECT * FROM {$tblSettings} WHERE set_type='nw_fault_amount' AND set_zone='{$zone}'";
    $f_result = $db->query($f_query);
    $f_row = mysqli_fetch_object($f_result);
    if($f_row)
        $nw_fault_amount = (int)$f_row->set_value;
    else
        $nw_fault_amount = 10;

    $data = array();

    //GET SPS
    $query_sps = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='{$sps_part_name}' AND fault_type='nw_fault' AND zone='{$zone}'";
    $result = $db->query($query_sps);
    $count = mysqli_num_rows($result);
    $sps_total = 0;
    $sps_red_total = 0;
    while ($row = mysqli_fetch_object($result)) {
        if($row->stop_time >= $nw_fault_amount ) {
            $sps_red_total += $row->stop_time;
        }
        $sps_total += $row->stop_time;
    }

    $sps_total = $sps_total - $sps_red_total;
    if($zone == 'short_block')
        $data[0]['category'] = 'NW Block';
    else
        $data[0]['category'] = 'SPS';
    $data[0]['total'] = number_format($sps_total / 60, 2, '.', '');;
    $data[0]['faults'] = number_format($sps_red_total / 60, 2, '.', '');


    //GET NW(AUTO)
    $query_nw = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='{$auto_part_name}' AND fault_type='nw_fault' AND zone='{$zone}'";
    $result = $db->query($query_nw);
    $count = mysqli_num_rows($result);
    $nw_total = 0;
    $nw_red_total = 0;
    while ($row = mysqli_fetch_object($result)) {
        if($row->stop_time >= $nw_fault_amount ) {
            $nw_red_total += $row->stop_time;
        }
        $nw_total += $row->stop_time;
    }

    $nw_total = $nw_total - $nw_red_total;
    if($zone == 'short_block')
        $data[1]['category'] = 'NW Crank';
    else
        $data[1]['category'] = 'AUTO';
    $data[1]['total'] = number_format($nw_total / 60, 2, '.', '');;
    $data[1]['faults'] = number_format($nw_red_total / 60, 2, '.', '');


    echo json_encode($data, true);
}

else if($action == "get_top10_own_issues") {
    //AB
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];
    $g_data = array();
    $zones = array('a&b', 'c', 'd');
    foreach ($zones as $zone){
        $graph_data = get_andon_data_red($graph_date, $shift, $zone);
        $data = json_decode($graph_data, true);
        if($zone == 'a&b'){
            for($i=0; $i<17; $i++){
                $key = $i + 1;
                $g_data[$i]['andon'] = "A".$key;
                $g_data[$i]['count'] = $data['zdstopcount'.$key];
                $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
                $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
                $g_data[$i]['count_color'] = "#fff";
                $g_data[$i]['time_color'] = "#000";
            }
        } else if($zone == 'c') {
            for($i=17; $i<20; $i++){
                $key = $i + 1;
                $g_data[$i]['andon'] = "A".$key;
                $g_data[$i]['count'] = $data['zdstopcount'.$key];
                $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
                $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
                $g_data[$i]['count_color'] = "#fff";
                $g_data[$i]['time_color'] = "#000";
            }
        } else {
            for($i=20; $i<26; $i++){
                $key = $i + 1;
                $g_data[$i]['andon'] = "A".$key;
                $g_data[$i]['count'] = $data['zdstopcount'.$key];
                $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
                $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
                $g_data[$i]['count_color'] = "#fff";
                $g_data[$i]['time_color'] = "#000";
            }
        }
    }

    array_sort_by_column($g_data, 'time', SORT_DESC);

    $return = array_slice($g_data, 0, 10);
    echo json_encode($return, true);
}

else if($action == "get_own_issues") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];
    $page_index = $_POST['page_index'];

    if(isset($_POST['g_zone']))
        $zone = $_POST['g_zone'];
    else
        $zone = 'd';

    if($page_index == "live") {
        $graph_data = get_andon_data_red($graph_date, $shift, $zone);
        $data = json_decode($graph_data, true);
    } else {
        $graph_data = get_history_andon_data($graph_date, $shift, 'red', $zone);
        $data = json_decode($graph_data, true);
    }

    $g_data = array();

    if($zone == 'd') {
        for($i=0; $i<6; $i++){
            $key = $i + 21;
            $g_data[$i]['andon'] = "A".$key;
            $g_data[$i]['count'] = $data['zdstopcount'.$key];
            $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
            $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
            $g_data[$i]['count_color'] = "#fff";
            $g_data[$i]['time_color'] = "#000";
        }
    } else if($zone == "c") {
        for($i=0; $i<3; $i++){
            $key = $i + 18;
            $g_data[$i]['andon'] = "A".$key;
            $g_data[$i]['count'] = $data['zdstopcount'.$key];
            $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
            $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
            $g_data[$i]['count_color'] = "#fff";
            $g_data[$i]['time_color'] = "#000";
        }

        $g_data[3]['andon'] = "A20a";
        $g_data[3]['count'] = 0;
        $g_data[3]['time'] = 0;
        $g_data[3]['yellow'] = 0;
        $g_data[3]['count_color'] = "#fff";
        $g_data[3]['time_color'] = "#000";

        $g_data[4]['andon'] = "A20b";
        $g_data[4]['count'] = 0;
        $g_data[4]['time'] = 0;
        $g_data[4]['yellow'] = 0;
        $g_data[4]['count_color'] = "#fff";
        $g_data[4]['time_color'] = "#000";
    } else { //Short Block
        for($i=0; $i<8; $i++){
            $key = $i + 1;
            $g_data[$i]['andon'] = "A".$key;
            $g_data[$i]['count'] = $data['zdstopcount'.$key];
            $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
            $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
            $g_data[$i]['count_color'] = "#fff";
            $g_data[$i]['time_color'] = "#000";
        }
    }


    echo json_encode($g_data, true);
}

else if($action == "get_ab_own_issues") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];
    $page_index = $_POST['page_index'];

    if($page_index == "live") {
        $graph_data = get_andon_data_red($graph_date, $shift, 'a&b');
        $data = json_decode($graph_data, true);
    } else {
        $graph_data = get_history_andon_data($graph_date, $shift, 'red', 'a&b');
        $data = json_decode($graph_data, true);
    }

    $g_data = array();

    for($i=0; $i<17; $i++){
        $key = $i + 1;
        $g_data[$i]['andon'] = "A".$key;
        $g_data[$i]['count'] = $data['zdstopcount'.$key];
        $g_data[$i]['time'] = number_format($data['zdstoptime'.$key] / 60, 2, '.', '');
        $g_data[$i]['yellow'] = $data['zdstopyellowcount'.$key];
        $g_data[$i]['count_color'] = "#fff";
        $g_data[$i]['time_color'] = "#000";

    }

    echo json_encode($g_data, true);
}

else if($action == "get_ab_machine_issues") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];
    $page_index = $_POST['page_index'];

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $g_data = array();

    for($i=1; $i<18; $i++) {
        $select = "SELECT * FROM {$tblAndonMachines} WHERE andon = '{$i}' limit 1";
        $res = $db->query($select);
        $num = mysqli_num_rows($res);

        if($num == 0) {
            $g_data[$i-1]['andon'] = 'A'.$i;
        } else {
            $row = mysqli_fetch_object($res);
            $machines = $row->machines;
            $g_machines = explode(',', $machines);

            $g_data[$i-1]['andon'] = 'A'.$i;

            $m = 0;

            foreach($g_machines as $machine) {
                $c_string = "ZR_Assembly.Andon.A&B.MACHINE.".$machine.'-COUNT';

                $query = "SELECT MAX(value) as value FROM {$mainTable} WHERE name = '{$c_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}'";
                $result = $db->query($query);
                $num_rows = mysqli_num_rows($result);

                if($num_rows > 0 ) {
                    $row = mysqli_fetch_object($result);
                    $g_data[$i-1]['m_'.$m] = $machine;
                    if($row->value)
                        $g_data[$i-1]['m_val'.$m] = $row->value;
                    else
                        $g_data[$i-1]['m_val'.$m] = 0;
                }

                $m++;
            }

        }
    }

    echo json_encode($g_data, true);

}

else if($action == "get_section3_nw") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];
    $reasons = explode(",", $_POST['reasons']);

    $data = array();
    $open = 0;
    $trendLines = array();

    $index = 0;

    foreach ($reasons as $reason) {
        $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE reason ='{$reason}' AND zone = 'd' AND fault_type = 'nw_fault' AND graph_date = '{$graph_date}' AND shift = '{$shift}' AND zone != 'all'";
        $result = $db->query($query);
        $fault = mysqli_fetch_object($result);
        if($fault->total)
            $num = intval($fault->total);
        else
            $num = 0;

        $close = $open + $num;
        array_push($data, [
            "name" => $reason,
            "open" => number_format($open /60, 2, '.', ''),
            "close" => number_format($close /60, 2, '.', ''),
            "color" => "#5091cf",
            "balloonValue" => number_format($num /60, 2, '.', '')
        ]);


        if($index > 0) {
            array_push($trendLines, [
                "dashLength" => 3,
                "finalCategory" => $data[$index]['name'],
                "finalValue" => $data[$index]['open'],
                "initialCategory" => $data[$index-1]['name'],
                "initialValue" => $data[$index]['open'],
                "lineColor" => "#888888"
            ]);
        }

        $open = $close;
        $index ++;
    }

    $return_data['data'] = $data;
    $return_data['trend'] = $trendLines;

    echo json_encode($return_data, true);
}

else if($action == "get_section3_own_issues") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];

    $data = array();
    $open = 0;
    $trendLines = array();

    //GET Reasons

    $reason_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone ='d'";
    $reason_result = $db->query($reason_query);
    $index = 0;

    while($row = mysqli_fetch_object($reason_result)) {
        $reason = $row->set_value;

        $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE reason ='{$reason}' AND zone = 'd' AND fault_type = 'man_fault' AND graph_date = '{$graph_date}' AND shift = '{$shift}' AND zone != 'all'";
        $result = $db->query($query);
        $fault = mysqli_fetch_object($result);
        if($fault->total)
            $num = intval($fault->total);
        else
            $num = 0;

        $close = $open + $num;
        array_push($data, [
            "name" => $reason,
            "open" => number_format($open /60, 2, '.', ''),
            "close" => number_format($close /60, 2, '.', ''),
            "color" => "#ff0001",
            "balloonValue" => number_format($num /60, 2, '.', ''),
        ]);


        if($index > 0) {
            array_push($trendLines, [
                "dashLength" => 3,
                "finalCategory" => $data[$index]['name'],
                "finalValue" => $data[$index]['open'],
                "initialCategory" => $data[$index-1]['name'],
                "initialValue" => $data[$index]['open'],
                "lineColor" => "#888888"
            ]);
        }

        $open = $close;
        $index ++;
    }

    $return_data['data'] = $data;
    $return_data['trend'] = $trendLines;

    echo json_encode($return_data, true);
}

else if($action == "get_section8_machine_issues") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];

    $data = array();
    $open = 0;
    $trendLines = array();

    //GET Reasons
    $reason_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault' AND set_zone ='ab'";
    $reason_result = $db->query($reason_query);
    $index = 0;

    while($row = mysqli_fetch_object($reason_result)) {
        $reason = $row->set_value;

        $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE reason ='{$reason}' AND zone = 'a&b' AND fault_type = 'machine_fault' AND graph_date = '{$graph_date}' AND shift = '{$shift}'";
        $result = $db->query($query);
        $fault = mysqli_fetch_object($result);
        if($fault->total)
            $num = intval($fault->total);
        else
            $num = 0;

        $close = $open + $num;
        array_push($data, [
            "name" => $reason,
            "open" => number_format($open /60, 2, '.', ''),
            "close" => number_format($close /60, 2, '.', ''),
            "color" => "#ff0001",
            "balloonValue" => number_format($num /60, 2, '.', '')
        ]);


        if($index > 0) {
            array_push($trendLines, [
                "dashLength" => 3,
                "finalCategory" => $data[$index]['name'],
                "finalValue" => $data[$index]['open'],
                "initialCategory" => $data[$index-1]['name'],
                "initialValue" => $data[$index]['open'],
                "lineColor" => "#888888"
            ]);
        }

        $open = $close;
        $index ++;
    }

    $return_data['data'] = $data;
    $return_data['trend'] = $trendLines;

    echo json_encode($return_data, true);
}

else if($action == "get_section8_own_issues") {
    $graph_date = $_POST['graph_date'];
    $shift = $_POST['shift'];

    $data = array();
    $open = 0;
    $trendLines = array();

    //GET Reasons
    $reason_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone ='ab'";
    $reason_result = $db->query($reason_query);
    $index = 0;

    while($row = mysqli_fetch_object($reason_result)) {
        $reason = $row->set_value;

        $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE reason ='{$reason}' AND zone = 'a&b' AND fault_type = 'man_fault' AND graph_date = '{$graph_date}' AND shift = '{$shift}'";
        $result = $db->query($query);
        $fault = mysqli_fetch_object($result);
        if($fault->total)
            $num = intval($fault->total);
        else
            $num = 0;


        $close = $open + $num;
        array_push($data, [
            "name" => $reason,
            "open" => number_format($open /60, 2, '.', ''),
            "close" => number_format($close /60, 2, '.', ''),
            "color" => "#b7b7b7",
            "balloonValue" => number_format($num /60, 2, '.', '')
        ]);


        if($index > 0) {
            array_push($trendLines, [
                "dashLength" => 3,
                "finalCategory" => $data[$index]['name'],
                "finalValue" => $data[$index]['open'],
                "initialCategory" => $data[$index-1]['name'],
                "initialValue" => $data[$index]['open'],
                "lineColor" => "#888888"
            ]);
        }

        $open = $close;
        $index ++;
    }

    $return_data['data'] = $data;
    $return_data['trend'] = $trendLines;

    echo json_encode($return_data, true);
}

else if($action == "reports_options") {
    $report_type = $_POST['report_type'];
    $query = "SELECT * FROM {$tblNewReports} WHERE report_type = '{$report_type}' ORDER BY report_name ASC";
    $result = $db->query($query);
    echo '<option></option>';
    while ($row = mysqli_fetch_object($result)) {
        echo "<option value='" . $row->id . "'>" . $row->report_name . "</option>";
    }
}

else if($action == "get_machine_fault_graph") {
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];

    $machine_number = $_POST['machine_number'];

    if(isset($_POST['machine']) && $machine_number == "") {
        //get machine
        $machine_name = $_POST['machine'];
        $items = array_filter($global_machines, function($ar) use ($machine_name) {
            return ($ar['machine'] == $machine_name);
        });
    } else {
        //get machine
        $items = array_filter($g_andons_machines, function($ar) use ($machine_number) {
            return ($ar['id'] == $machine_number);
        });
    }

    $title = "";
    $tag_name = "";
    $machine = "";

    foreach($items as $item) {
        $title = $item['title'];
        $tag_name = $item['name'];
        $machine = $item['machine'];
    }

    $data = array();

    if($date_range == "current_shift") {
        $time_set = get_start_end_time($r_date, $shift);
        $startTime = $time_set['start'];
        $endTime = $time_set['end'];
        $from_datetime = $startTime;
        while (strtotime($from_datetime) < strtotime($endTime)) {
            $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));
            $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}'";
            $result = $db->query($query);
            $fault = mysqli_fetch_object($result);
            if($fault->total)
                $num = intval($fault->total);
            else
                $num = 0;

            //Get fault amount
            $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}'";
            $result = $db->query($query);
            $amount = mysqli_num_rows($result);

            array_push($data, [
                "time" => date("H:i", strtotime($to_datetime)),
                "category" => date("H:i", strtotime($to_datetime)),
                "stops" => $num,
                "faults" => $amount
            ]);

            $from_datetime = $to_datetime;
        }
    } else if($date_range == "day_report") {
        $time_set1 = get_start_end_time($r_date, "shift1");
        $time_set2 = get_start_end_time($r_date, "shift2");
        $startTime = $time_set1['start'];
        $endTime = $time_set2['end'];
        $from_datetime = $startTime;
        while (strtotime($from_datetime) < strtotime($endTime)) {
            $to_datetime = date("Y-m-d H:i:s", strtotime("+60 minutes", strtotime($from_datetime)));
            $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}'";
            $result = $db->query($query);
            $fault = mysqli_fetch_object($result);
            if($fault->total)
                $num = intval($fault->total);
            else
                $num = 0;

            //Get amount
            $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}'";
            $result = $db->query($query);
            $amount = mysqli_num_rows($result);
            
            array_push($data, [
                "time" => date("H:i", strtotime($to_datetime)),
                "category" => date("H:i", strtotime($to_datetime)),
                "stops" => $num,
                "faults" => $amount
            ]);

            $from_datetime = $to_datetime;
        }
    } else {
        $date_string = explode("to", $r_date);

        if($shift == "shift1" || $shift == "shift2") {
            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;
            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));
                $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                $result = $db->query($query);
                $fault = mysqli_fetch_object($result);
                if($fault->total)
                    $num = intval($fault->total);
                else
                    $num = 0;

                //Get amount
                $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                $result = $db->query($query);
                $amount = mysqli_num_rows($result);

                if($date_range == "month_report") {
                    array_push($data, [
                        "date" => date('d', strtotime($from_date)),
                        "category" => date('d', strtotime($from_date)),
                        "stops" => $num,
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "date" => $from_date,
                        "category" => $from_date,
                        "stops" => $num,
                        "faults" => $amount
                    ]);
                }



                $from_date = $to_date;
            }


        } else if($shift == "both_shift") {

            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;

            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                //Shift1
                $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift1'";
                $result = $db->query($query);
                $fault = mysqli_fetch_object($result);
                if($fault->total)
                    $num = intval($fault->total);
                else
                    $num = 0;

                //Get amount
                $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift1'";
                $result = $db->query($query);
                $amount = mysqli_num_rows($result);

                if($date_range == "month_report") {
                    array_push($data, [
                        "category" => date("d", strtotime($from_date))." shift1",
                        "date" => date('d', strtotime($from_date)),
                        "stops" => $num,
                        "name" => $title."-shift1",
                        "quarter" => "shift1",
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "category" => date("d-m-Y", strtotime($from_date))." shift1",
                        "date" => $from_date,
                        "stops" => $num,
                        "name" => $title."-shift1",
                        "quarter" => "shift1",
                        "faults" => $amount
                    ]);
                }


                //Shift 2
                $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift2'";
                $result = $db->query($query);
                $fault = mysqli_fetch_object($result);
                if($fault->total)
                    $num = intval($fault->total);
                else
                    $num = 0;

                //Get amount
                $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift2'";
                $result = $db->query($query);
                $amount = mysqli_num_rows($result);

                if($date_range == "month_report") {
                    array_push($data, [
                        "category" => date("d", strtotime($from_date))." shift2",
                        "date" => date('d', strtotime($from_date)),
                        "stops" => $num,
                        "name" => $title."-shift2",
                        "quarter" => "shift2",
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "category" => date("d-m-Y", strtotime($from_date))." shift2",
                        "date" => $from_date,
                        "stops" => $num,
                        "name" => $title."-shift2",
                        "quarter" => "shift2",
                        "faults" => $amount
                    ]);
                }


                $from_date = $to_date;
            }

        } else {
            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;
            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                //get shift
                $week_number = date("W", strtotime($from_date));
                $year = date("Y", strtotime($from_date));
                $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                $r = $db->query($q);
                $c = mysqli_fetch_object($r);
                if($c) {
                    if($c->shift1 == $shift) {
                        $shift = "shift1";
                    } else {
                        $shift = "shift2";
                    }
                }

                $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                $result = $db->query($query);
                $fault = mysqli_fetch_object($result);
                if($fault->total)
                    $num = intval($fault->total);
                else
                    $num = 0;

                //Get amount
                $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                $result = $db->query($query);
                $amount = mysqli_num_rows($result);

                if($date_range == "month_report") {
                    array_push($data, [
                        "date" => date('d', strtotime($from_date)),
                        "category" => date('d', strtotime($from_date)),
                        "stops" => $num,
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "date" => $from_date,
                        "category" => $from_date,
                        "stops" => $num,
                        "faults" => $amount
                    ]);
                }



                $from_date = $to_date;
            }

        }
    }

    //usort($data, 'compareByStop');

    echo json_encode($data, true);
}

else if($action == "get_andon_fault_graph") {
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $andon_number = $_POST['andon_number'];

    //get machine
    $items = array_filter($g_andons_machines, function($ar) use ($andon_number) {
        return ($ar['id'] == $andon_number);
    });

    $tag_name = "";
    $andon = "";

    foreach($items as $item) {
        $andon = $item['title'];
        $tag_name = $item['name'];
    }

    if($andon_number < 56) {
        $red_count_tag = str_replace("TIME", "COUNT", $tag_name);
        $yellow_count_tag = str_replace("RED", "YELLOW", $red_count_tag);
    } else {
        $red_count_tag = str_replace("time", "count", $tag_name);
        $yellow_count_tag = str_replace("ZR_Assembly.Andon.zdstoptime", "ZR_Assembly.Andon.ZDYCOUNT", $tag_name);
    }

    $data = array();

    if($date_range == "current_shift") {
        $time_set = get_start_end_time($r_date, $shift);
        $startTime = $time_set['start'];
        $endTime = $time_set['end'];

        $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
        if(strtotime($startTime) < strtotime($two_days_ago)) {
            $mainTable = $tblAndon;
        } else{
            $mainTable = $tblLive;
        }

        $from_datetime = $startTime;
        while (strtotime($from_datetime) < strtotime($endTime)) {
            $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));

            $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = '{$tag_name}' OR 
                name = '{$red_count_tag}' OR 
                name = '{$yellow_count_tag}' ) AND TIMESTAMP >= '{$from_datetime}' AND TIMESTAMP <= '{$to_datetime}' GROUP BY `name`";

            $red_time = 0;
            $red_count = 0;
            $yellow_count = 0;

            $result = $db->query($query);
            while ($row = mysqli_fetch_object($result)) {
                if ($row->name == $tag_name) {
                    $red_time += $row->value;
                }

                if ($row->name == $red_count_tag) {
                    $red_count += $row->value;
                }

                if ($row->name == $yellow_count_tag) {
                    $yellow_count += $row->value;
                }
            }

            array_push($data, [
                "time" => date("H:i", strtotime($to_datetime)),
                "red_time" => $red_time,
                "red_count" => $red_count,
                "yellow_count" => $yellow_count,
            ]);

            $from_datetime = $to_datetime;
        }
    } else if($date_range == "day_report") {
        $time_set1 = get_start_end_time($r_date, "shift1");
        $time_set2 = get_start_end_time($r_date, "shift2");
        $startTime = $time_set1['start'];
        $endTime = $time_set2['end'];

        $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
        if(strtotime($startTime) < strtotime($two_days_ago)) {
            $mainTable = $tblAndon;
        } else{
            $mainTable = $tblLive;
        }

        $from_datetime = $startTime;
        while (strtotime($from_datetime) < strtotime($endTime)) {
            $to_datetime = date("Y-m-d H:i:s", strtotime("+60 minutes", strtotime($from_datetime)));

            $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = '{$tag_name}' OR 
                name = '{$red_count_tag}' OR 
                name = '{$yellow_count_tag}' ) AND TIMESTAMP >= '{$from_datetime}' AND TIMESTAMP <= '{$to_datetime}' GROUP BY `name`";

            $red_time = 0;
            $red_count = 0;
            $yellow_count = 0;

            $result = $db->query($query);
            while ($row = mysqli_fetch_object($result)) {
                if ($row->name == $tag_name) {
                    $red_time += $row->value;
                }

                if ($row->name == $red_count_tag) {
                    $red_count += $row->value;
                }

                if ($row->name == $yellow_count_tag) {
                    $yellow_count += $row->value;
                }
            }

            array_push($data, [
                "time" => date("H:i", strtotime($to_datetime)),
                "red_time" => $red_time,
                "red_count" => $red_count,
                "yellow_count" => $yellow_count,
            ]);

            $from_datetime = $to_datetime;
        }
    } else {
        $date_string = explode("to", $r_date);

        if($shift == "shift1" || $shift == "shift2") {
            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;

            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                $time_set = get_start_end_time($from_date, $shift);
                $startTime = $time_set['start'];
                $endTime = $time_set['end'];

                $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
                if(strtotime($startTime) < strtotime($two_days_ago)) {
                    $mainTable = $tblAndon;
                } else{
                    $mainTable = $tblLive;
                }

                $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
                  ( name = '{$tag_name}' OR 
                    name = '{$red_count_tag}' OR 
                    name = '{$yellow_count_tag}' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

                $red_time = 0;
                $red_count = 0;
                $yellow_count = 0;

                $result = $db->query($query);
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->name == $tag_name) {
                        $red_time += $row->value;
                    }

                    if ($row->name == $red_count_tag) {
                        $red_count += $row->value;
                    }

                    if ($row->name == $yellow_count_tag) {
                        $yellow_count += $row->value;
                    }
                }

                if($date_range == "month_report") {
                    array_push($data, [
                        "time" => date('d', strtotime($from_date)),
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                    ]);
                } else {
                    array_push($data, [
                        "time" => date('d-m-Y', strtotime($from_date)),
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                    ]);
                }
                $from_date = $to_date;
            }
        } else if($shift == "both_shift") {

            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;

            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                //Shift1
                $time_set = get_start_end_time($from_date, "shift1");
                $startTime = $time_set['start'];
                $endTime = $time_set['end'];

                $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
                if(strtotime($startTime) < strtotime($two_days_ago)) {
                    $mainTable = $tblAndon;
                } else{
                    $mainTable = $tblLive;
                }

                $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
                  ( name = '{$tag_name}' OR 
                    name = '{$red_count_tag}' OR 
                    name = '{$yellow_count_tag}' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

                $red_time = 0;
                $red_count = 0;
                $yellow_count = 0;

                $result = $db->query($query);
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->name == $tag_name) {
                        $red_time += $row->value;
                    }

                    if ($row->name == $red_count_tag) {
                        $red_count += $row->value;
                    }

                    if ($row->name == $yellow_count_tag) {
                        $yellow_count += $row->value;
                    }
                }

                if($date_range == "month_report") {
                    array_push($data, [
                        "category" => date('d', strtotime($from_date))." shift1",
                        "date" => date('d', strtotime($from_date)),
                        "name" => $andon."-shift1",
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                        "quarter" => "shift1"
                    ]);
                } else {
                    array_push($data, [
                        "category" => date('d-m-Y', strtotime($from_date))." shift1",
                        "date" => $from_date,
                        "name" => $andon."-shift1",
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                        "quarter" => "shift1"
                    ]);
                }

                //Shift 2
                $time_set = get_start_end_time($from_date, "shift2");
                $startTime = $time_set['start'];
                $endTime = $time_set['end'];

                $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
                if(strtotime($startTime) < strtotime($two_days_ago)) {
                    $mainTable = $tblAndon;
                } else{
                    $mainTable = $tblLive;
                }

                $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
                  ( name = '{$tag_name}' OR 
                    name = '{$red_count_tag}' OR 
                    name = '{$yellow_count_tag}' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

                $red_time = 0;
                $red_count = 0;
                $yellow_count = 0;

                $result = $db->query($query);
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->name == $tag_name) {
                        $red_time += $row->value;
                    }

                    if ($row->name == $red_count_tag) {
                        $red_count += $row->value;
                    }

                    if ($row->name == $yellow_count_tag) {
                        $yellow_count += $row->value;
                    }
                }

                if($date_range == "month_report") {
                    array_push($data, [
                        "category" => date('d', strtotime($from_date))." shift2",
                        "date" => date('d', strtotime($from_date)),
                        "name" => $andon."-shift2",
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                        "quarter" => "shift1"
                    ]);
                } else{
                    array_push($data, [
                        "category" => date('d-m-Y', strtotime($from_date))." shift2",
                        "date" => $from_date,
                        "name" => $andon."-shift2",
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                        "quarter" => "shift1"
                    ]);
                }
                $from_date = $to_date;
            }
        } else {
            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;

            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                //get shift
                $week_number = date("W", strtotime($from_date));
                $year = date("Y", strtotime($from_date));
                $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                $r = $db->query($q);
                $c = mysqli_fetch_object($r);
                if($c) {
                    if($c->shift1 == $shift) {
                        $shift = "shift1";
                    } else {
                        $shift = "shift2";
                    }
                }


                $time_set = get_start_end_time($from_date, $shift);
                $startTime = $time_set['start'];
                $endTime = $time_set['end'];

                $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
                if(strtotime($startTime) < strtotime($two_days_ago)) {
                    $mainTable = $tblAndon;
                } else{
                    $mainTable = $tblLive;
                }

                $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
                  ( name = '{$tag_name}' OR 
                    name = '{$red_count_tag}' OR 
                    name = '{$yellow_count_tag}' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

                $red_time = 0;
                $red_count = 0;
                $yellow_count = 0;

                $result = $db->query($query);
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->name == $tag_name) {
                        $red_time += $row->value;
                    }

                    if ($row->name == $red_count_tag) {
                        $red_count += $row->value;
                    }

                    if ($row->name == $yellow_count_tag) {
                        $yellow_count += $row->value;
                    }
                }

                if($date_range == "month_report") {
                    array_push($data, [
                        "time" => date('d', strtotime($from_date)),
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                    ]);
                } else {
                    array_push($data, [
                        "time" => date('d-m-Y', strtotime($from_date)),
                        "red_time" => $red_time,
                        "red_count" => $red_count,
                        "yellow_count" => $yellow_count,
                    ]);
                }
                $from_date = $to_date;
            }


        }
    }
    echo json_encode($data, true);
}

else if($action =="get_stop_reason_graph") {
    $data = array();
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $id = $_POST['id'];
    $show_minor_fault = $_POST['show_minor_fault'];

    //get machine
    $items = array_filter($g_andons_machines, function($ar) use ($id) {
        return ($ar['id'] == $id);
    });

    $tag_name = "";
    $andon = "";
    $zone = "";

    foreach($items as $item) {
        $andon = $item['title'];
        $tag_name = $item['name'];
        $zone = $item['zone'];
    }

    if($zone == 'a&b')
        $zone = "ab";

    //GET fault amount setting
    $f_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'own_fault_amount' AND set_zone='{$zone}'";
    $f_result = $db->query($f_query);
    $f_obj = mysqli_fetch_object($f_result);
    if($f_obj) {
        $fault_amount = $f_obj->set_value;
    } else {
        $fault_amount = 10;
    }


    //GET STOP REASON
    $action_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone = '{$zone}'";
    $action_result = $db->query($action_query);
    while($act = mysqli_fetch_object($action_result)){

        if($date_range == "current_shift") {
            $time_set = get_start_end_time($r_date, $shift);
            $startTime = $time_set['start'];
            $endTime = $time_set['end'];
            $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
        } else if($date_range == "day_report") {
            $time_set1 = get_start_end_time($r_date, "shift1");
            $time_set2 = get_start_end_time($r_date, "shift2");
            $startTime = $time_set1['start'];
            $endTime = $time_set2['end'];
            $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
        } else {
            $date_string = explode("to", $r_date);
            $start_date = $date_string[0];
            $end_date = $date_string[1];

            if($shift == "shift1" || $shift == "shift2") {
                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";

            } else if($shift == "both_shift") {
                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
            } else {
                //get shift
                $week_number = date("W", strtotime($start_date));
                $year = date("Y", strtotime($start_date));
                $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                $r = $db->query($q);
                $c = mysqli_fetch_object($r);
                if($c) {
                    if($c->shift1 == $shift) {
                        $shift = "shift1";
                    } else {
                        $shift = "shift2";
                    }
                }
                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
            }
        }

        $num = 0;
        $res = $db->query($query);
        while($row = mysqli_fetch_object($res)) {
            if($row->reason != null && $row->reason == $act->set_value){
                if($show_minor_fault == 1) {
                    if($row->stop_time >= $fault_amount)
                        $num++;
                } else {
                    $num++;
                }

            }
        }

        array_push($data, [
            'reason' => $act->set_value,
            'counts' => $num
        ]);
    }

    if($show_minor_fault == 1) {
        if($date_range == "current_shift") {
            $time_set = get_start_end_time($r_date, $shift);
            $startTime = $time_set['start'];
            $endTime = $time_set['end'];
            $query = "SELECT * FROM {$tblFaults} WHERE stop_time < {$fault_amount} AND part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
        } else if($date_range == "day_report") {
            $time_set1 = get_start_end_time($r_date, "shift1");
            $time_set2 = get_start_end_time($r_date, "shift2");
            $startTime = $time_set1['start'];
            $endTime = $time_set2['end'];
            $query = "SELECT * FROM {$tblFaults} WHERE stop_time < {$fault_amount} AND part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
        } else {
            $date_string = explode("to", $r_date);
            $start_date = $date_string[0];
            $end_date = $date_string[1];

            if($shift == "shift1" || $shift == "shift2") {
                $query = "SELECT * FROM {$tblFaults} WHERE stop_time < {$fault_amount} AND part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";

            } else if($shift == "both_shift") {
                $query = "SELECT * FROM {$tblFaults} WHERE stop_time < {$fault_amount} AND part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
            } else {
                //get shift
                $week_number = date("W", strtotime($start_date));
                $year = date("Y", strtotime($start_date));
                $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                $r = $db->query($q);
                $c = mysqli_fetch_object($r);
                if($c) {
                    if($c->shift1 == $shift) {
                        $shift = "shift1";
                    } else {
                        $shift = "shift2";
                    }
                }
                $query = "SELECT * FROM {$tblFaults} WHERE stop_time < {$fault_amount} AND part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
            }
        }

        $res = $db->query($query);
        $num = mysqli_num_rows($res);
        array_push($data, [
            'reason' => "Minor Fault",
            'counts' => $num
        ]);
    }


    echo json_encode($data, true);
}

else if($action == "machine_fault_box_graph") {
    $data = array();
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $id = $_POST['id'];
    $graph_kind = $_POST['graph_kind'];
    $show_minor_fault = $_POST['show_minor_fault'];

    //get machine
    $items = array_filter($g_andons_machines, function($ar) use ($id) {
        return ($ar['id'] == $id);
    });

    $tag_name = "";
    $andon = "";
    $zone = "";

    foreach($items as $item) {
        $andon = $item['title'];
        $tag_name = $item['name'];
        $zone = $item['zone'];
    }

    if($zone == 'a&b')
        $zone = "ab";

    //GET fault amount setting
    $f_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault_amount' AND set_zone='{$zone}'";
    $f_result = $db->query($f_query);
    $f_obj = mysqli_fetch_object($f_result);
    if($f_obj) {
        $fault_amount = $f_obj->set_value;
    } else {
        $fault_amount = 10;
    }

    $action_query = "SELECT * FROM {$tblSettings} WHERE set_type = '{$graph_kind}' AND set_zone = '{$zone}'";
    $action_result = $db->query($action_query);

    switch ($graph_kind) {
        case 'fault_values': $key = 'description'; break;
        case 'axis_values': $key = 'axis'; break;
        case 'other_values': $key = 'other'; break;
        default: $key = 'description'; break;
    }

    while($act = mysqli_fetch_object($action_result)){
        if($date_range == "current_shift") {
            $time_set = get_start_end_time($r_date, $shift);
            $startTime = $time_set['start'];
            $endTime = $time_set['end'];
            $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
        } else if($date_range == "day_report") {
            $time_set1 = get_start_end_time($r_date, "shift1");
            $time_set2 = get_start_end_time($r_date, "shift2");
            $startTime = $time_set1['start'];
            $endTime = $time_set2['end'];
            $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
        } else {
            $date_string = explode("to", $r_date);

            if($shift == "shift1" || $shift == "shift2") {
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";

            } else if($shift == "both_shift") {
                $start_date = $date_string[0];
                $end_date = $date_string[1];

                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
            }
        }

        $num = 0;

        $res = $db->query($query);
        while($row = mysqli_fetch_object($res)) {
            if($row->description != "") {
                $description = json_decode($row->description, true);
                if(isset($description[$key]) && $description[$key] == $act->set_value) {
                    $num++;
                }
            }
        }

        array_push($data, [
            'reason' => $act->set_value,
            'counts' => $num
        ]);
    }

    echo json_encode($data, true);

}

else if($action == "get_combo_report") {

    $data = array();
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $nw_auto = explode(",", $_POST['nw_auto']);
    $nw_sps = explode(",", $_POST['nw_sps']);
    $nw_total = explode(",", $_POST['nw_total']);
    $own_zones = explode(",", $_POST['own_zones']);

    $zones = [
        [
            'zone' => 'ab',
            'auto' => 'ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME',
            'sps' => ''
        ],
        [
            'zone' => 'c',
            'auto' => 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME',
            'sps' => ''
        ],
        [
            'zone' => 'd',
            'auto' => 'ZR_Assembly.Andon.ZoneD_nowork_time',
            'sps' => 'ZR_Assembly.Andon.zonednoworkspstime'
        ]
    ];

    foreach ($zones as $key=>$zone) {

        if($zone['zone'] == 'ab')
            $zone_str = 'a&b';
        else
            $zone_str = $zone['zone'];

        if($date_range == "current_shift") {
            $time_set = get_start_end_time($r_date, $shift);
            $startTime = $time_set['start'];
            $endTime = $time_set['end'];
            //NW AUTO
            $query_auto = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
            $query_auto_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
            //NW SPS
            $query_sps = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
            $query_sps_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
            //NW TOTAL
            $query_total = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND fault_type = 'nw_fault' AND zone = '{$zone_str}'";
            $query_total_faults = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND fault_type = 'nw_fault' AND zone = '{$zone_str}'";
            //OWN
            $query_own = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND fault_type = 'man_fault' AND zone = '{$zone_str}'";
            $query_own_faults = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND fault_type = 'man_fault' AND zone = '{$zone_str}'";

        } else if($date_range == "day_report") {
            $time_set1 = get_start_end_time($r_date, "shift1");
            $time_set2 = get_start_end_time($r_date, "shift2");
            $startTime = $time_set1['start'];
            $endTime = $time_set2['end'];
            //NW AUTO
            $query_auto = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
            $query_auto_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
            //NW SPS
            $query_sps = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
            $query_sps_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
            //NW TOTAL
            $query_total = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND fault_type = 'nw_fault' AND zone = '{$zone_str}'";
            $query_total_faults = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND fault_type = 'nw_fault' AND zone = '{$zone_str}'";
            //OWN
            $query_own = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND fault_type = 'man_fault' AND zone = '{$zone_str}'";
            $query_own_faults = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND fault_type = 'man_fault' AND zone = '{$zone_str}'";
        } else {
            $date_string = explode("to", $r_date);

            if($shift == "shift1" || $shift == "shift2") {
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                //NW AUTO
                $query_auto = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                $query_auto_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                //NW SPS
                $query_sps = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                $query_sps_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                //NW TOTAL
                $query_total = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'nw_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
                $query_total_faults = "SELECT * FROM {$tblFaults} WHERE fault_type = 'nw_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
                //OWN
                $query_own = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
                $query_own_faults = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";

            } else if($shift == "both_shift") {
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                //NW AUTO
                $query_auto = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
                $query_auto_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
                //NW SPS
                $query_sps = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
                $query_sps_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
                //NW TOTAL
                $query_total = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'nw_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone = '{$zone_str}'";
                $query_total_faults = "SELECT * FROM {$tblFaults} WHERE fault_type = 'nw_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone = '{$zone_str}'";
                //OWN
                $query_own = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone = '{$zone_str}'";
                $query_own_faults = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone = '{$zone_str}'";
            } else {
                $start_date = $date_string[0];
                $end_date = $date_string[1];

                //get shift
                $week_number = date("W", strtotime($start_date));
                $year = date("Y", strtotime($start_date));
                $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                $r = $db->query($q);
                $c = mysqli_fetch_object($r);
                if($c) {
                    if($c->shift1 == $shift) {
                        $shift = "shift1";
                    } else {
                        $shift = "shift2";
                    }
                }

                //NW AUTO
                $query_auto = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                $query_auto_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['auto']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                //NW SPS
                $query_sps = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                $query_sps_faults = "SELECT * FROM {$tblFaults} WHERE part_name = '{$zone['sps']}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                //NW TOTAL
                $query_total = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'nw_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
                $query_total_faults = "SELECT * FROM {$tblFaults} WHERE fault_type = 'nw_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
                //OWN
                $query_own = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
                $query_own_faults = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone = '{$zone_str}'";
            }
        }

        //NW AUTO
        $nw_auto_res = $db->query($query_auto);
        $nw_auto_row = mysqli_fetch_object($nw_auto_res);
        if($nw_auto_row)
            $nw_auto_stop = $nw_auto_row->stop_sum;
        else
            $nw_auto_stop = 0;

        //nw auto faults
        $nw_auto_faults = $db->query($query_auto_faults);
        $nw_auto_faults_count = mysqli_num_rows($nw_auto_faults);

        //NW SPS
        $nw_sps_res = $db->query($query_sps);
        $nw_sps_row = mysqli_fetch_object($nw_sps_res);
        if($nw_sps_row)
            $nw_sps_stop = $nw_sps_row->stop_sum;
        else
            $nw_sps_stop = 0;

        //nw SPS faults
        $nw_sps_faults = $db->query($query_sps_faults);
        $nw_sps_faults_count = mysqli_num_rows($nw_sps_faults);

        //NW TOTAL
        $nw_res = $db->query($query_total);
        $nw_row = mysqli_fetch_object($nw_res);
        if($nw_row)
            $nw_total_stop = $nw_row->stop_sum;
        else
            $nw_total_stop = 0;

        //nw total faults
        $nw_total_faults = $db->query($query_total_faults);
        $nw_total_faults_count = mysqli_num_rows($nw_total_faults);


        //OWN
        $own_res = $db->query($query_own);
        $own_row = mysqli_fetch_object($own_res);
        if($own_row)
            $own_stop = $own_row->stop_sum;
        else
            $own_stop = 0;

        //nw total faults
        $own_faults = $db->query($query_own_faults);
        $own_faults_count = mysqli_num_rows($own_faults);


        if(in_array($zone['zone'],$nw_auto)) {
            array_push($data, [
                'category' => 'NW Auto Zone '.$zone_str,
                'stop_time' => $nw_auto_stop,
                'faults' => $nw_auto_faults_count
            ]);
        }

        if(in_array($zone['zone'],$nw_sps)) {
            array_push($data, [
                'category' => 'NW SPS Zone '.$zone_str,
                'stop_time' => $nw_sps_stop,
                'faults' => $nw_sps_faults_count
            ]);
        }

        if(in_array($zone['zone'],$nw_total)) {
            array_push($data, [
                'category' => 'NW Total Zone '.$zone_str,
                'stop_time' => $nw_total_stop,
                'faults' => $nw_total_faults_count
            ]);
        }

        if(in_array($zone['zone'],$own_zones)) {
            array_push($data, [
                'category' => 'OWN Zone '. strtoupper($zone_str),
                'stop_time' => $own_stop,
                'faults' => $own_faults_count
            ]);
        }

    }

    if(count($data) > 0)
        usort($data, 'compareByCategory');

    echo json_encode($data, true);
}

else if($action == "get_zone_fault_graph") {
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $zone = $_POST['zone'];
    $data = get_zone_fault_report($zone, $shift, $date_range, $r_date);
    echo json_encode($data, true);
}

else if($action == "get_zone_pie_graph") {
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $zone = $_POST['zone'];

    $data = array();

    foreach ($global_andons as $andon) {
        if($andon['zone'] == $zone) {
            $tag_name = $andon['red_tag'];
            if($date_range == "current_shift") {
                $time_set = get_start_end_time($r_date, $shift);
                $startTime = $time_set['start'];
                $endTime = $time_set['end'];
                $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone != 'all'";
            } else if($date_range == "day_report") {
                $time_set1 = get_start_end_time($r_date, "shift1");
                $time_set2 = get_start_end_time($r_date, "shift2");
                $startTime = $time_set1['start'];
                $endTime = $time_set2['end'];
                $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND zone != 'all'";
            } else {
                $date_string = explode("to", $r_date);
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                if($shift == "shift1" || $shift == "shift2") {
                    $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                } else if($shift == "both_shift") {
                    $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND zone != 'all'";
                } else {
                    //get shift
                    $week_number = date("W", strtotime($start_date));
                    $year = date("Y", strtotime($start_date));
                    $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                    $r = $db->query($q);
                    $c = mysqli_fetch_object($r);
                    if($c) {
                        if($c->shift1 == $shift) {
                            $shift = "shift1";
                        } else {
                            $shift = "shift2";
                        }
                    }
                    $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND shift = '{$shift}' AND zone != 'all'";
                }
            }

            $stop_time = 0;

            $res = $db->query($query);
            $row = mysqli_fetch_object($res);
            if($row && $row->stop_sum)
                $stop_time = $row->stop_sum;
            else
                $stop_time = 0;

            array_push($data, [
                'andon' => $andon['title'],
                'stop_time' => $stop_time
            ]);
        }
    }

    if(count($data) > 0)
        usort($data, 'compareByCategory');

    echo json_encode($data, true);
}

else if($action == "get_machine_overview_graph") {
    $date_range = $_POST['date_range'];
    $shift = $_POST['shift'];
    $r_date = $_POST['r_date'];
    $machines = explode(",", $_POST['machines']);

    $data = array();

    foreach ($machines as $machine) {

        $items = array_filter($global_machines, function($ar) use ($machine) {
            return ($ar['machine'] == $machine);
        });

        $title = "";
        $tag_name = "";

        foreach($items as $item) {
            $title = $item['title'];
            $tag_name = $item['name'];
        }

        if($date_range == "current_shift") {
            $time_set = get_start_end_time($r_date, $shift);
            $startTime = $time_set['start'];
            $endTime = $time_set['end'];

            $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $fault = mysqli_fetch_object($result);
            if($fault->total)
                $num = intval($fault->total);
            else
                $num = 0;

            //Get fault amount
            $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $amount = mysqli_num_rows($result);

            //Get links of andon
            $and_query = "SELECT * FROM {$tblAndonMachines} WHERE machines like '%{$machine}%'";
            $and_restult = $db->query($and_query);
            $and_row = mysqli_fetch_object($and_restult);
            if($and_row)
                $andon = $and_row->andon;

            /*array_push($data, [
                "category" => $machine,
                "stop_time" => $num,
                "faults" => $amount
            ]);*/

        } else if($date_range == "day_report") {
            $time_set1 = get_start_end_time($r_date, "shift1");
            $time_set2 = get_start_end_time($r_date, "shift2");
            $startTime = $time_set1['start'];
            $endTime = $time_set2['end'];

            $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $fault = mysqli_fetch_object($result);
            if($fault->total)
                $num = intval($fault->total);
            else
                $num = 0;

            //Get fault amount
            $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $amount = mysqli_num_rows($result);

        } else {
            $date_string = explode("to", $r_date);
            $num = 0;
            $amount = 0;

            if($shift == "shift1" || $shift == "shift2") {
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                $from_date = $start_date;

                while (strtotime($from_date) <= strtotime($end_date)) {
                    $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));
                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);
                    $from_date = $to_date;
                }

            } else if($shift == "both_shift") {

                $start_date = $date_string[0];
                $end_date = $date_string[1];
                $from_date = $start_date;

                while (strtotime($from_date) <= strtotime($end_date)) {
                    $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                    //Shift1
                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift1'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift1'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);

                    //Shift 2
                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift2'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift2'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);

                    $from_date = $to_date;
                }
            } else {
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                $from_date = $start_date;

                while (strtotime($from_date) <= strtotime($end_date)) {
                    $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                    //get shift
                    $week_number = date("W", strtotime($from_date));
                    $year = date("Y", strtotime($from_date));
                    $q = "SELECT * FROM {$tblShiftColors} WHERE g_year = '{$year}' AND week = '{$week_number}'";
                    $r = $db->query($q);
                    $c = mysqli_fetch_object($r);
                    if($c) {
                        if($c->shift1 == $shift) {
                            $shift = "shift1";
                        } else {
                            $shift = "shift2";
                        }
                    }

                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);
                    $from_date = $to_date;
                }
            }
        }

        array_push($data, [
            "category" => $machine,
            "stop_time" => $num,
            "faults" => $amount
        ]);
    }

    if(count($data) > 0)
        usort($data, 'compareByCategory');

    echo json_encode($data, true);

}