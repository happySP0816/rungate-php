<?php
session_start();
/*
$DB_HOST        = "localhost";
$DB_USER        = "root";
$DB_PASSWORD    = "root";
$DB_NAME        = "test_report";
*/
$DB_HOST        = "10.113.205.73";
$DB_USER        = "rungate73";
$DB_PASSWORD    = "123123";
$DB_NAME        = "rungate";

//Table Name
$tblSettings        = "settings";
$tblAndon           = "andon";
$tblLive            = 'live';
$tblFaults          = "faults";
$tblManning         = "manning";
$tblDefects         = "defects";
$tblZoneC           = "zonec";
$tblFWFaults        = 'fw';
$tblNWSPSFaults     = 'nwsps';
$tblChangePoint     = 'change_points';
$tblStops           = 'andon_stops';
$tblAndonMachines   = 'andon_machines';
$tblMemberProcesses = 'member_processes';
$tblSovant          = 'sovant';
$tblOprSettings     = 'opr_settings';
$tblAndonFaults     = 'andon_faults';
$tblShiftColors     = 'shift_colors';

//Manning
$tblManningSetting   = 'manning_settings';
$tblManningInfo      = 'manning_info';
$tblManningReset     = 'manning_reset';

//History Table
$tblMainGraphHistory    = "main_graph_history";
$tblMainGraphBox        = "main_graph_box";
$tblAndonHistory        = "andon_history";


//AMS TABLE
$tblUsers               = "ams_users";
$tblLocations           = "ams_locations";
$tblZones               = "ams_zones";
$tblAndonTagAddresses   = "andon_tagaddresses";
$tblAMSLive             = "ams_live";

$tblReports             = "reporting";
$tblNewReports          = "new_reporting";
$tblReportingHistory    = "reporting_history";
$tblReportingProblems   = "reporting_problems";

$tblRedAndon            = "red_andon";

$tblAndonLog           = "andon_log";
$tblShortBlock         = "short_block";
//Check number and type table
$tblChecks = 'checks';

$db = new mysqli($DB_HOST, $DB_USER, $DB_PASSWORD, $DB_NAME);
// Check connection
if (mysqli_connect_errno()) {
    echo "Failed to connect to MySQL: " . mysqli_connect_error();
}

if(isset($_GET['g_zone'])) {
    $graph_zone = $_GET['g_zone'];
    if($_GET['g_zone'] == 'ab')
        $graph_zone = 'a&b';
} else {
    $graph_zone = "d";
}

if (isset($_POST['graph_zone'])) {
    $graph_zone = $_POST['graph_zone'];
}

$current = date('Y-m-d H:i:s');
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 days"));
$yesterday = date("Y-m-d", strtotime("-1 days"));
$todayWeek = date('N');

if($graph_zone == 'a&b')
    $setting_zone = 'ab';
else
    $setting_zone = $graph_zone;

$shift_query = "SELECT * FROM {$tblSettings} WHERE set_type='shift' AND set_zone='{$setting_zone}'";
$shift_result = $db->query($shift_query);
$shift_row = mysqli_fetch_object($shift_result);
if($shift_row)
    $shift_settings = json_decode($shift_row->set_value, true);
else{
    $string = file_get_contents("./config/shift.json");
    $shift_settings = json_decode($string, true);
}

$opr_query = "SELECT * FROM {$tblSettings} WHERE set_type='opr' AND set_zone='{$setting_zone}'";
$opr_result = $db->query($opr_query);
$opr_row = mysqli_fetch_object($opr_result);
if($opr_row)
    $opr_time = (int)$opr_row->set_value;
else
    $opr_time = 44;

//OWN Fault Amount
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type='own_fault_amount' AND set_zone='{$setting_zone}'";
$f_result = $db->query($f_query);
$f_row = mysqli_fetch_object($f_result);
if($f_row)
    $own_fault_amount = (int)$f_row->set_value;
else
    $own_fault_amount = 10;


//FW Fault Amount
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type='fw_fault_amount' AND set_zone='{$setting_zone}'";
$f_result = $db->query($f_query);
$f_row = mysqli_fetch_object($f_result);
if($f_row)
    $fw_fault_amount = (int)$f_row->set_value;
else
    $fw_fault_amount = 10;

//NW_SPS Fault Amount
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type='nw_fault_amount' AND set_zone='{$setting_zone}'";
$f_result = $db->query($f_query);
$f_row = mysqli_fetch_object($f_result);
if($f_row)
    $nw_fault_amount = (int)$f_row->set_value;
else
    $nw_fault_amount = 10;

//Machine Fault Amount
$f_query = "SELECT * FROM {$tblSettings} WHERE set_type='machine_fault_amount' AND set_zone='{$setting_zone}'";
$f_result = $db->query($f_query);
$f_row = mysqli_fetch_object($f_result);
if($f_row)
    $machine_fault_amount = (int)$f_row->set_value;
else
    $machine_fault_amount = 20;

//Delete old data from Live table
/*$d_n = check_andon_log('delete_old_data');
if($d_n == true) {
    $old_datetime = date("Y-m-d H:i:s", strtotime("-3 days", strtotime($current)));
    $delete_query = "DELETE FROM {$tblLive} WHERE `timestamp` < '{$old_datetime}'";
    $dn = $db->query($delete_query);
}*/

function check_andon_log($event_log)
{
    return;

    global $db, $tblAndonLog, $current;
    $query = "SELECT * FROM {$tblAndonLog} WHERE event_log = '{$event_log}' ORDER BY created_at DESC limit 1";
    $result = $db->query($query);
    $event = mysqli_fetch_object($result);
    if($event) {
        $event_time = $event->created_at;
        $dif = strtotime($current) - strtotime($event_time);
        if($event_log == "delete_old_data") {
            $check_time = 24*60*60;
        } else {
            $check_time = 60*60;
        }

        if($dif > $check_time)
            return true;
        else
            return false;
    } else {
        $d_i = "INSERT INTO {$tblAndonLog} (event_log, created_at) VALUES ('{$event_log}', '{$current}')";
        $db->query($d_i);
        return true;
    }
}

$output_zones = array('ZONE D', 'COLD TEST', 'ZONE AB', 'ZONE C', 'AUTO ZONE', 'SHORT BLOCK', 'HEAD SUB');

$global_andons = [
    [
        'title' => 'Andon1',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon2',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon3',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon4',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon5',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon6',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon7',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon8',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon9',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon10',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon11',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon12',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon13',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon14',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon15',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon16',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon17',
        'red_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME',
        'yellow_tag' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-TIME',
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon18',
        'red_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME',
        'yellow_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWTIME',
        'zone' => 'c'
    ],
    [
        'title' => 'Andon19',
        'red_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME',
        'yellow_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWTIME',
        'zone' => 'c'
    ],
    [
        'title' => 'Andon20',
        'red_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME',
        'yellow_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWTIME',
        'zone' => 'c'
    ],
    [
        'title' => 'Andon20a',
        'red_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20aREDTIME',
        'yellow_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20AYELLOWTIME',
        'zone' => 'c'
    ],
    [
        'title' => 'Andon20b',
        'red_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20bREDTIME',
        'yellow_tag' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20BYELLOWTIME',
        'zone' => 'c'
    ],
    [
        'title' => 'Andon21',
        'red_tag' => 'ZR_Assembly.Andon.zdstoptime21',
        'yellow_tag' => 'ZR_Assembly.Andon.ZDYSTOPTIME21',
        'zone' => 'd'
    ],
    [
        'title' => 'Andon22',
        'red_tag' => 'ZR_Assembly.Andon.zdstoptime22',
        'yellow_tag' => 'ZR_Assembly.Andon.ZDYSTOPTIME22',
        'zone' => 'd'
    ],
    [
        'title' => 'Andon23',
        'red_tag' => 'ZR_Assembly.Andon.zdstoptime23',
        'yellow_tag' => 'ZR_Assembly.Andon.ZDYSTOPTIME23',
        'zone' => 'd'
    ],
    [
        'title' => 'Andon24',
        'red_tag' => 'ZR_Assembly.Andon.zdstoptime24',
        'yellow_tag' => 'ZR_Assembly.Andon.ZDYSTOPTIME24',
        'zone' => 'd'
    ],
    [
        'title' => 'Andon25',
        'red_tag' => 'ZR_Assembly.Andon.zdstoptime25',
        'yellow_tag' => 'ZR_Assembly.Andon.ZDYSTOPTIME25',
        'zone' => 'd'
    ],
    [
        'title' => 'Andon26',
        'red_tag' => 'ZR_Assembly.Andon.zdstoptime26',
        'yellow_tag' => 'ZR_Assembly.Andon.ZDYSTOPTIME26',
        'zone' => 'd'
    ]
];

$global_machines = [
    [
        'title' => 'AM81',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0081'
    ],
    [
        'title' => 'ZY102',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0102-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0102'
    ],
    [
        'title' => 'AM78',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0078'
    ],
    [
        'title' => 'ZY194',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0194-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0194'
    ],
    [
        'title' => 'AM79',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0079'
    ],
    [
        'title' => 'ZK96',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZK0096'
    ],
    [
        'title' => 'TS69',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0069'
    ],
    [
        'title' => 'AM80',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0080'
    ],
    [
        'title' => 'ZY101',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0101-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0101'
    ],
    [
        'title' => 'AM86',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0086'
    ],
    [
        'title' => 'AM85',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0085'
    ],
    [
        'title' => 'AM82',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0082-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0082'
    ],
    [
        'title' => 'AM83',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0083'
    ],
    [
        'title' => 'TS97',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0097TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0097'
    ],
    [
        'title' => 'AM84',
        'name' => 'ZR_Assembly.Andon.machines.EMAM084TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0084'
    ],
    [
        'title' => 'TS70',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0070TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0070'
    ],
    [
        'title' => 'ZY103',
        'name' => 'ZR_Assembly.Andon.machines.EMZY0103TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0103'
    ],
    [
        'title' => 'TS67',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0067TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0067'
    ],
    [
        'title' => 'TS93',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0093TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0093'
    ],
    [
        'title' => 'AM36',
        'name' => '',
        'background' => '#d0d0d3',
        'machine' => ''
    ],
    [
        'title' => 'EMAM 9001',
        'name' => '',
        'background' => '#d0d0d3',
        'machine' => 'EMAM 9001'
    ],
    [
        'title' => 'EMTS0068',
        'name' => '',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0068'
    ],
    [
        'title' => 'EMAM0075',
        'name' => '',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0075'
    ]
];

$g_andons_machines = [
    [
        'title' => 'NW C/T',
        'name' => 'ZR_Assembly.Andon.machines.NW C/T TIME',
        'background' => '#f00',
        'machine' => 'NW C/T',
        'id' => 1,
        'zone' => ''
    ],
    [
        'title' => 'NW S/B',
        'name' => '',
        'background' => '#f00',
        'machine' => 'NW S/B',
        'id' => 2,
        'zone' => ''
    ],
    [
        'title' => 'Andon1',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 3,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon2',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 4,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon3',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 5,
        'zone' => 'a&b'
    ],
    [
        'title' => 'NW Pitch 1',
        'name' => 'ZR_Assembly.Andon.machines.NW PITCH 1 TIME',
        'background' => '#f00',
        'machine' => 'NW to A&B',
        'id' => 6,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon4',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 8,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM81',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0081',
        'id' => 9,
        'zone' => 'a&b'
    ],
    [
        'title' => 'ZY102',
        'name' => 'ZR_Assembly.Andon.machines.ZY102 TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0102',
        'id' => 10,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon5',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 11,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon6',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 12,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon7',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 13,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon8',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 14,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM78',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0078',
        'id' => 15,
        'zone' => 'a&b'
    ],
    [
        'title' => 'ZY194',
        'name' => 'ZR_Assembly.Andon.machines.ZY194 TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0194',
        'id' => 16,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon9',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 18,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM79',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0079',
        'id' => 19,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon10',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 20,
        'zone' => 'a&b'
    ],
    [
        'title' => 'ZK96',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZK0096',
        'id' => 21,
        'zone' => 'a&b'
    ],
    [
        'title' => 'TS69',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0069',
        'id' => 22,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon11',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 23,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon12',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 24,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon13',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 25,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM80',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0080',
        'id' => 26,
        'zone' => 'a&b'
    ],
    [
        'title' => 'ZY101',
        'name' => 'ZR_Assembly.Andon.machines.ZY101 TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY01013',
        'id' => 27,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon14',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 28,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM86',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0086',
        'id' => 29,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon15',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 30,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon16',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 31,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM85',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0085',
        'id' => 32,
        'zone' => 'a&b'
    ],
    [
        'title' => 'Andon17',
        'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 33,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM82',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0082-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0082',
        'id' => 34,
        'zone' => 'a&b'
    ],
    [
        'title' => 'AM83',
        'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0083',
        'id' => 35,
        'zone' => 'a&b'
    ],
    [
        'title' => 'FW C',
        'name' => 'ZR_Assembly.Andon.machines.FW C TIME',
        'background' => '#f00',
        'machine' => 'FW',
        'id' => 36,
        'zone' => 'c'
    ],
    [
        'title' => 'FW SPS',
        'name' => 'ZR_Assembly.Andon.machines.FW SPS TIME',
        'background' => '#f00',
        'machine' => 'FW SPS',
        'id' => 37,
        'zone' => 'c'
    ],
    [
        'title' => 'FW CK-2',
        'name' => 'ZR_Assembly.Andon.machines.FW CK-2 TIME',
        'background' => '#d0d0d3',
        'machine' => 'CK-2',
        'id' => 38,
        'zone' => 'c'
    ],
    [
        'title' => 'NW Zone C',
        'name' => 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME',
        'background' => '#f00',
        'machine' => 'NW Zone C',
        'id' => 41,
        'zone' => 'c'
    ],
    [
        'title' => 'Andon18',
        'name' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 42,
        'zone' => 'c'
    ],
    [
        'title' => 'Andon19',
        'name' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 43,
        'zone' => 'c'
    ],
    [
        'title' => 'Andon20',
        'name' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME',
        'background' => '#fff',
        'machine' => '',
        'id' => 44,
        'zone' => 'c'
    ],
    [
        'title' => 'FW Zone C',
        'name' => 'ZR_Assembly.Andon.ZONEC.ZONECFULLWORKTIME',
        'background' => '#f00',
        'machine' => 'FW',
        'id' => 47,
        'zone' => 'c'
    ],
    [
        'title' => 'TS97',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0097TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0097',
        'id' => 48,
        'zone' => 'c'
    ],
    [
        'title' => 'AM84',
        'name' => 'ZR_Assembly.Andon.machines.EMAM0084TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMAM0084',
        'id' => 49,
        'zone' => 'c'
    ],
    [
        'title' => 'TS70',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0070TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0070',
        'id' => 50,
        'zone' => 'c'
    ],
    [
        'title' => 'ZY103',
        'name' => 'ZR_Assembly.Andon.machines.EMZY0103TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMZY0103',
        'id' => 51,
        'zone' => 'c'
    ],
    [
        'title' => 'TS67',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0067TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0067',
        'id' => 52,
        'zone' => 'c'
    ], [
        'title' => 'TS93',
        'name' => 'ZR_Assembly.Andon.machines.EMTS0093TIME',
        'background' => '#d0d0d3',
        'machine' => 'EMTS0093',
        'id' => 53,
        'zone' => 'c'
    ],
    [
        'title' => 'NW Zone D',
        'name' => 'ZR_Assembly.Andon.ZoneD_nowork_time',
        'background' => '#f00',
        'machine' => 'NW Zone D',
        'id' => 54,
        'zone' => 'd'
    ],
    [
        'title' => 'NW Tower',
        'name' => 'ZR_Assembly.Andon.zonednoworkspstime',
        'background' => '#f00',
        'machine' => 'NW Tower',
        'id' => 55,
        'zone' => 'd'
    ],
    [
        'title' => 'Andon21',
        'name' => 'ZR_Assembly.Andon.zdstoptime21',
        'background' => '#fff',
        'machine' => '',
        'id' => 56,
        'zone' => 'd'
    ],
    [
        'title' => 'Andon22',
        'name' => 'ZR_Assembly.Andon.zdstoptime22',
        'background' => '#fff',
        'machine' => '',
        'id' => 57,
        'zone' => 'd'
    ],
    [
        'title' => 'Andon23',
        'name' => 'ZR_Assembly.Andon.zdstoptime23',
        'background' => '#fff',
        'machine' => '',
        'id' => 58,
        'zone' => 'd'
    ],
    [
        'title' => 'Andon24',
        'name' => 'ZR_Assembly.Andon.zdstoptime24',
        'background' => '#fff',
        'machine' => '',
        'id' => 59,
        'zone' => 'd'
    ],
    [
        'title' => 'Andon25',
        'name' => 'ZR_Assembly.Andon.zdstoptime25',
        'background' => '#fff',
        'machine' => '',
        'id' => 60,
        'zone' => 'd'
    ],
    [
        'title' => 'Andon26',
        'name' => 'ZR_Assembly.Andon.zdstoptime26',
        'background' => '#fff',
        'machine' => '',
        'id' => 61,
        'zone' => 'd'
    ],
    [
        'title' => 'FW Tower',
        'name' => '',
        'background' => '#f00',
        'machine' => 'FW Tower',
        'id' => 62,
        'zone' => 'd'
    ],
    [
        'title' => 'FW Zone D',
        'name' => 'ZR_Assembly.Andon.ZoneD_fullwork_time',
        'background' => '#f00',
        'machine' => 'FW',
        'id' => 63,
        'zone' => 'd'
    ],
    [
        'title' => 'Robot',
        'name' => 'Robert',
        'background' => '#d0d0d3',
        'machine' => 'Robot',
        'id' => 71,
        'zone' => 'd'
    ],
    [
        'title' => 'FW AGVs',
        'name' => 'TEST',
        'background' => '#f00',
        'machine' => 'FW AGVs',
        'id' => 72,
        'zone' => 'd'
    ]
];

//Define Machine Check number and tag
$g_check_numbers = [
    [
        'machine' => 'EMTS0097',
        'check_numbers' => [
            [
                'number' => '1',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK1'
            ],
            [
                'number' => '2',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK2'
            ],
            [
                'number' => '3',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK3'
            ],
            [
                'number' => '4',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK4'
            ],
            [
                'number' => '5',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK5'
            ],
            [
                'number' => '6',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK6'
            ],
            [
                'number' => '7',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK7'
            ],
            [
                'number' => '8',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK8'
            ],
            [
                'number' => '9',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK9'
            ],
            [
                'number' => '10',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK10'
            ],[
                'number' => '11',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK11'
            ],
            [
                'number' => '12',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK12'
            ],
            [
                'number' => '13',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK13'
            ],
            [
                'number' => '14',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK14'
            ],
            [
                'number' => '15',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK15'
            ],
            [
                'number' => '16',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK16'
            ],
            [
                'number' => '17',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK17'
            ],
            [
                'number' => '18',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK18'
            ],
            [
                'number' => '19',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK19'
            ],
            [
                'number' => '20',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK20'
            ],[
                'number' => '21',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK21'
            ],
            [
                'number' => '22',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK22'
            ],
            [
                'number' => '23',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK23'
            ],
            [
                'number' => '24',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK24'
            ],
            [
                'number' => '25',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK25'
            ],
            [
                'number' => '26',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK26'
            ],
            [
                'number' => '27',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK27'
            ],
            [
                'number' => '28',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK28'
            ],
            [
                'number' => '29',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK29'
            ],
            [
                'number' => '30',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK30'
            ],[
                'number' => '31',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK31'
            ],
            [
                'number' => '32',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK32'
            ],
            [
                'number' => '33',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK33'
            ],
            [
                'number' => '34',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK34'
            ],
            [
                'number' => '35',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK35'
            ],
            [
                'number' => '36',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK36'
            ],
            [
                'number' => '37',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK37'
            ],
            [
                'number' => '38',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK38'
            ],
            [
                'number' => '39',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK39'
            ],
            [
                'number' => '40',
                'tag_name' => 'ZR_Assembly.Andon.checktags.EMTS0097.CHECK40'
            ]
        ]
    ]
];

//Define Machine Check number and tag
$g_fault_types = [
    [
        'machine' => 'EMTS0097',
        'types' => [
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE013',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE014',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE016',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE017',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE025',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE026',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE081',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE091',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE092',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE093',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE191',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE192',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE291',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE292',
            'ZR_Assembly.Andon.checktags.EMTS0097.TYPE293'
        ]
    ]
];

$gTS70Tags = [
    'water_fail'        => 'ZR_Assembly.Andon.checktags.EMTS0070.Total Water Fails',
    'water_retests'     => 'ZR_Assembly.Andon.checktags.EMTS0070.Water Leak Retests',
    'oil_fail'          => 'ZR_Assembly.Andon.checktags.EMTS0070.Total Oil Fails',
    'oil_retests'       => 'ZR_Assembly.Andon.checktags.EMTS0070.Oil Leak Retests',
    'nvm_water_fail'    => 'ZR_Assembly.Andon.checktags.EMTS0070.NVM Water Fail',
    'vm_water_fail'     => 'ZR_Assembly.Andon.checktags.EMTS0070.VM Water Fail',
    '939_water_fail'    => 'ZR_Assembly.Andon.checktags.EMTS0070.939 Water Fail',
    'hv_water_fail'     => 'ZR_Assembly.Andon.checktags.EMTS0070.HV Water Fail',
    '900f_water_fail'   => 'ZR_Assembly.Andon.checktags.EMTS0070.900F Water Fail',
    'nvm_oil_fail'      => 'ZR_Assembly.Andon.checktags.EMTS0070.NVM Oil Fail',
    'vm_oil_fail'       => 'ZR_Assembly.Andon.checktags.EMTS0070.VM Oil Fail',
    '939_oil_fail'      => 'ZR_Assembly.Andon.checktags.EMTS0070.939 Oil Fail',
    'hv_oil_fail'       => 'ZR_Assembly.Andon.checktags.EMTS0070.HV Oil Fail',
    '900f_oil_fail'     => 'ZR_Assembly.Andon.checktags.EMTS0070.900F Oil Fail',
];
