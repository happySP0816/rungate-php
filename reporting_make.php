<?php
require_once("./config/config.php");
require_once("functions.php");
$page_name = "Reporting";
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


$select_report = $_POST['select_report'];
//Get Report Setting
$query = "SELECT * FROM {$tblReports} WHERE id=$select_report";
$result = $db->query($query);
$report = mysqli_fetch_object($result);

$select_type = $report->select_type;
$all_zone = $report->all_zone;
$zone_d = $report->zone_d;
$zone_c = $report->zone_c;
$zone_ab = $report->zone_ab;
$auto_zone = $report->auto_zone;
$nw = $report->nw;
$fw = $report->fw;
$own = $report->own;
$other = $report->other;
$defects = $report->defects;
$change_point = $report->change_point;
$inc_pie_chart = $report->inc_pie_chart;
$inc_bar_chart = $report->inc_bar_chart;
$inc_andons = $report->inc_andons;
$andons = $report->andons;
$machines = $report->machines;
$pie_count = $report->pie_count;
$pie_time = $report->pie_time;
$bar_count = $report->bar_count;
$bar_time = $report->bar_time;

$select_shift = $_POST['select_shift'];

if($select_shift == "current_shift") {
    $shift = $live_shift;
    $graph_date = $today;
    $graph_data = get_live_all_zone_report($graph_date, $shift);
} else{
    $shift = $_POST['select_shift'];
    $graph_date = convert_date_string($_POST['report_date']);
    $graph_data = get_history_data($graph_date, $shift, "", 'report_graph');
}

$graph_data = json_decode($graph_data, true);

$zone_d_graph = array();
$zone_c_graph = array();
$zone_ab_graph = array();
$auto_zone_graph = array();

if($zone_d == 1) {
    foreach($graph_data['chartData'] as $index=>$data){
        unset($data['cy']);
        unset($data['aby']);
        unset($data['auto']);
        $zone_d_graph[$index] = $data;
    }
}

if($zone_c == 1) {
    foreach($graph_data['chartData'] as $index=>$data){
        unset($data['dy']);
        unset($data['aby']);
        unset($data['auto']);
        $zone_c_graph[$index] = $data;
    }
}

if($zone_ab == 1) {
    foreach($graph_data['chartData'] as $index=>$data){
        unset($data['cy']);
        unset($data['dy']);
        unset($data['auto']);
        $zone_ab_graph[$index] = $data;
    }
}

if($auto_zone == 1) {
    foreach($graph_data['chartData'] as $index=>$data){
        unset($data['cy']);
        unset($data['aby']);
        unset($data['dy']);
        $auto_zone_graph[$index] = $data;
    }
}

$graph_data = json_encode($graph_data, true);
$zone_d_graph = json_encode($zone_d_graph, true);
$zone_c_graph = json_encode($zone_c_graph, true);
$zone_ab_graph = json_encode($zone_ab_graph, true);
$auto_zone_graph = json_encode($auto_zone_graph, true);

$zones = array();
if($zone_d == 1) {
    array_push($zones, 'd');
}
if($zone_ab == 1) {
    array_push($zones, 'a&b');
}
if($zone_c == 1) {
    array_push($zones, 'c');
}
if($auto_zone == 1) {
    array_push($zones, 'auto');
}

$faults = array();
if($nw == 1) {
    array_push($faults, 'nw');
}

if($fw == 1) {
    array_push($faults, 'fw');
}

if($own == 1) {
    array_push($faults, 'own');
}

if($other == 1) {
    array_push($faults, 'other');
}

$page_index = "live";

if ($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
    $page_name = "Andon Live";
} else {
    $page_index = "history";
    $page_name = "Andon History";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name;?></title>
    <!-- Fonts -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet"/>
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js')}}"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js')}}"></script>
    <![endif]-->
    <script src="js/jquery-3.2.1.min.js"></script>
    <script src="js/moment.min.js"></script>
    <script src="js/select2.min.js"></script>

    <script src="js/amcharts/amcharts.js"></script>
    <script src="js/amcharts/serial.js"></script>
    <script src="js/amcharts/pie.js"></script>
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
    }

    .table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th{
        border-top: 0px;
    }

    .page-break {
        page-break-after: always;
    }

    .td-label {
        background-color: #3f415a; color: #fff;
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
                <div class="col-md-12" style="text-align: center;padding-top: 10px;">
                    <button class="btn btn-primary" id="export_pdf">Export PDF</button>
                    &nbsp;
                    <button class="btn btn-primary" id="export_csv">Export CSV</button>
                </div>

            </div>
            <div class="row" id="export_section">
            <?php
            if($all_zone == 1) {
                $zone_data = get_zone_faults($graph_date, $shift, "", "all");
            ?>
                <div class="col-md-12" style="text-align: left;padding-top: 10px;">
                    <img src="/andon/images/rungatelogo.png" width="214" height="48">
                </div>
                <div class="col-md-3" style="padding-top: 10px;">
                    <h4>All Zone Report</h4>
                </div>
                <div class="col-md-3" style="padding-top: 10px;">
                    <h4>Date : <?php echo convert_date_string($graph_date); ?></h4>
                </div>

                <div class="col-md-12" style="height: 20px; border-bottom: 1px solid #016294"></div>
                <div class="col-md-12" style="padding: 10px 50px;">
                    <table class="table fault-table">
                        <tr>
                            <td style="padding: 5px; width: 20%;">
                                <table class="table">
                                    <tr><td class="td-label">TOTAL TIME</td></tr>
                                    <tr><td style="background-color: #3a85bf; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['total_time']);?></td></tr>
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">NW TIME</td></tr>
                                    <tr><td style="background: #3a85bf; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['nw_faults_time']);?></td></tr>
                                    <input type="hidden" id="nw_all" value="<?php echo $zone_data['nw_faults_time'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">FW TIME</td></tr>
                                    <tr><td style="background: #0b98fb; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['fw_faults_time']);?></td></tr>
                                    <input type="hidden" id="fw_all" value="<?php echo $zone_data['fw_faults_time'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">OWN TIME</td></tr>
                                    <tr><td style="background: #5fd7fa; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['own_faults_time']);?></td></tr>
                                    <input type="hidden" id="own_all" value="<?php echo $zone_data['own_faults_time'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">OTHER TIME</td></tr>
                                    <tr><td style="background: #53a8e2; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['other_faults_time']);?></td></tr>
                                    <input type="hidden" id="other_all" value="<?php echo $zone_data['other_faults_time'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">MACHINE TIME</td></tr>
                                    <tr><td style="background: #90bfff; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['machine_faults_time']);?></td></tr>
                                    <input type="hidden" id="machine_all" value="<?php echo $zone_data['machine_faults_time'];?>">
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 5px; width: 20%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">TOTAL FAULTS</td></tr>
                                    <tr><td style="background: #3a85bf; color: #fff;"><?php echo $zone_data['total_count'];?></td></tr>
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">NW FAULTS</td></tr>
                                    <tr><td style="background: #3a85bf; color: #fff;"><?php echo $zone_data['nw_faults'];?></td></tr>
                                    <input type="hidden" id="nw_all_count" value="<?php echo $zone_data['nw_faults'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">FW FAULTS</td></tr>
                                    <tr><td style="background: #0b98fb; color: #fff;"><?php echo $zone_data['fw_faults'];?></td></tr>
                                    <input type="hidden" id="fw_all_count" value="<?php echo $zone_data['fw_faults'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">OWN FAULTS</td></tr>
                                    <tr><td style="background: #5fd7fa; color: #fff;"><?php echo $zone_data['own_faults'];?></td></tr>
                                    <input type="hidden" id="own_all_count" value="<?php echo $zone_data['own_faults'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">OTHER FAULTS</td></tr>
                                    <tr><td style="background: #53a8e2; color: #fff;"><?php echo $zone_data['other_faults'];?></td></tr>
                                    <input type="hidden" id="other_all_count" value="<?php echo $zone_data['other_faults'];?>">
                                </table>
                            </td>
                            <td style="padding: 5px; width: 16%;">
                                <table class="table">
                                    <tr><td style="background: #3f415a; color: #fff;">MACHINE FAULTS</td></tr>
                                    <tr><td style="background: #90bfff; color: #fff;"><?php echo $zone_data['machine_faults'];?></td></tr>
                                    <input type="hidden" id="machine_all_count" value="<?php echo $zone_data['machine_faults'];?>">
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="col-md-12" style="height: 5px; border-bottom: 1px solid #016294"></div>

                <?php
                if($inc_andons == 1) {
                    get_report_andon($graph_date, $shift, "", $andons);
                }

                if($inc_pie_chart == 1) {
                    if($pie_time == 1) {
                        echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                        echo '<div id="pie_chart_all" style="width: 100%; height: 360px;"></div>';
                        echo '</div>';
                    }

                    if($pie_count == 1) {
                        echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                        echo '<div id="pie_chart_count_all" style="width: 100%; height: 360px;"></div>';
                        echo '</div>';
                    }
                }

                if($inc_bar_chart == 1) {
                    if($bar_time == 1) {
                        echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                        echo '<div id="bar_chart_all" style="width: 100%; height: 320px;"></div>';
                        echo '</div>';
                    }

                    if($bar_count == 1) {
                        echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                        echo '<div id="bar_chart_count_all" style="width: 100%; height: 320px;"></div>';
                        echo '</div>';
                    }
                }
                ?>

                <div class="page-break"></div>

                <div class="col-md-12" style="height: 5px; border-bottom: 1px solid #016294"></div>

                <div class="col-md-12" style="padding: 10px;">
                    <?php
                    if($select_type == "data_graph" || $select_type == "just_graph"){
                        echo "<div>";
                        echo "<select id='show_graph' class='form-control graph-option' data-graph='graph_div_all'>";
                        echo "<option value='show'>SHOW GRAPH</option>";
                        echo "<option value='hide'>HIDE SHOW GRAPH</option>";
                        echo "</select>";
                        echo "</div>";

                        echo "<div style='width: 100%; height: 480px;' id='graph_div_all' class='graph'></div>";
                    }
                    ?>
                    <div class="page-break"></div>
                    <div class="row">
                        <?php
                        if($select_type == "data_graph" || $select_type == "just_data") {
                            if ($defects == 1) {
                                show_defects_list_report($graph_date, $shift, '', 'all_zone');
                            }

                            if ($change_point == 1) {
                                show_chang_points_report($graph_date, $shift);
                            }

                            get_all_error_list_report($graph_date, $shift, $faults, '', 'all_zone');
                        }
                        ?>
                    </div>
                </div>
                <div class="col-md-12" id="export_table_div" style="display: none;">
                    <?php
                    $g_data = json_decode($graph_data, true);
                    $table_data = $g_data['chartData'];
                    make_export_table_for_report($graph_date, $shift, $table_data);
                    ?>
                </div>
            <?php
            } else{
                foreach ($zones as $zone) {


                    if ($zone == 'a&b')
                        $zone_name = 'ab';
                    else
                        $zone_name = $zone;

                    if ($zone == "auto") {

                    } else {

                        if ($page_index == "live") {
                            $zone_opr_data = json_decode(get_live_data($graph_date, $shift, $zone), true);
                        } else {
                            $zone_opr_data = json_decode(get_history_data($graph_date, $shift, $zone, 'graph'), true);
                        }

                        $zone_data = get_zone_faults($graph_date, $shift, $zone);
                        ?>
                        <div class="page-break"></div>
                        <div class="col-md-6" style="text-align: left;padding-top: 10px;">
                            <img src="/andon/images/rungatelogo.png" width="214" height="48">
                        </div>
                        <div class="col-md-3" style="padding-top: 10px;">
                            <h4>Zone <?php echo $zone; ?> Report</h4>
                        </div>
                        <div class="col-md-3" style="padding-top: 10px;">
                            <h4>Date : <?php echo convert_date_string($graph_date); ?></h4>
                        </div>

                        <div class="col-md-12" style="height: 20px; border-bottom: 1px solid #016294"></div>
                        <div class="col-md-12" style="padding: 10px 50px;">
                            <table class="table fault-table">
                                <tr>
                                    <td style="padding: 5px; width: 20%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background-color: #3f415a; color: #fff;border: 1px solid #797979;">
                                                    Area
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="background-color: #fff; color: #1f1f1f; border: 1px solid #797979;">
                                                    ZONE <?php echo $zone; ?></td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">TOTAL TIME</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #3a85bf; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['total_time']); ?></td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">NW TIME</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #3a85bf; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['nw_faults_time']); ?></td>
                                            </tr>
                                        </table>
                                        <input type="hidden" id="nw_<?php echo $zone_name; ?>"
                                               value="<?php echo $zone_data['nw_faults_time']; ?>">
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">FW TIME</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #0b98fb; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['fw_faults_time']); ?></td>
                                            </tr>
                                        </table>
                                        <input type="hidden" id="fw_<?php echo $zone_name; ?>"
                                               value="<?php echo $zone_data['fw_faults_time']; ?>">
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">OWN TIME</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #5fd7fa; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['own_faults_time']); ?></td>
                                            </tr>
                                        </table>
                                        <input type="hidden" id="own_<?php echo $zone_name; ?>"
                                               value="<?php echo $zone_data['own_faults_time']; ?>">
                                    </td>
                                    <?php
                                    if ($zone == "a&b") {
                                        ?>
                                        <td style="padding: 5px; width: 16%;">
                                            <table class="table">
                                                <tr>
                                                    <td style="background: #3f415a; color: #fff;">MACHINE TIME</td>
                                                </tr>
                                                <tr>
                                                    <td style="background: #53a8e2; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['machine_faults_time']); ?></td>
                                                </tr>
                                            </table>
                                            <input type="hidden" id="machine_<?php echo $zone_name; ?>"
                                                   value="<?php echo $zone_data['machine_faults_time']; ?>">
                                        </td>
                                        <?php
                                    } else {
                                        ?>
                                        <td style="padding: 5px; width: 16%;">
                                            <table class="table">
                                                <tr>
                                                    <td style="background: #3f415a; color: #fff;">OTHER TIME</td>
                                                </tr>
                                                <tr>
                                                    <td style="background: #53a8e2; color: #fff;"><?php echo gmdate("H:i:s", $zone_data['other_faults_time']); ?></td>
                                                </tr>
                                            </table>
                                            <input type="hidden" id="other_<?php echo $zone_name; ?>"
                                                   value="<?php echo $zone_data['other_faults_time']; ?>">
                                        </td>
                                        <?php
                                    }
                                    ?>
                                </tr>
                                <tr>
                                    <td style="padding: 5px; width: 20%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">OPR</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #98b755; color: #ffffff;"><?php echo $zone_opr_data['daily_opr']; ?>
                                                    %
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">TOTAL FAULTS</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #3a85bf; color: #fff;"><?php echo $zone_data['total_count']; ?></td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">NW FAULTS</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #3a85bf; color: #fff;"
                                                    id="nw_count"><?php echo $zone_data['nw_faults']; ?></td>
                                            </tr>
                                            <input type="hidden" id="nw_<?php echo $zone_name; ?>_count"
                                                   value="<?php echo $zone_data['nw_faults']; ?>">
                                        </table>
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">FW FAULTS</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #0b98fb; color: #fff;"><?php echo $zone_data['fw_faults']; ?></td>
                                            </tr>
                                            <input type="hidden" id="fw_<?php echo $zone_name; ?>_count"
                                                   value="<?php echo $zone_data['fw_faults']; ?>">
                                        </table>
                                    </td>
                                    <td style="padding: 5px; width: 16%;">
                                        <table class="table">
                                            <tr>
                                                <td style="background: #3f415a; color: #fff;">OWN FAULTS</td>
                                            </tr>
                                            <tr>
                                                <td style="background: #5fd7fa; color: #fff;"><?php echo $zone_data['own_faults']; ?></td>
                                            </tr>
                                            <input type="hidden" id="own_<?php echo $zone_name; ?>_count"
                                                   value="<?php echo $zone_data['own_faults']; ?>">
                                        </table>
                                    </td>
                                    <?php
                                    if ($zone == "a&b") {
                                        ?>
                                        <td style="padding: 5px; width: 16%;">
                                            <table class="table">
                                                <tr>
                                                    <td style="background: #3f415a; color: #fff;">MACHINE FAULTS</td>
                                                </tr>
                                                <tr>
                                                    <td style="background: #53a8e2; color: #fff;"><?php echo $zone_data['machine_faults']; ?></td>
                                                    <input type="hidden" id="machine_<?php echo $zone_name; ?>_count"
                                                           value="<?php echo $zone_data['machine_faults']; ?>">
                                                </tr>
                                            </table>
                                        </td>
                                        <?php
                                    } else {
                                        ?>
                                        <td style="padding: 5px; width: 16%;">
                                            <table class="table">
                                                <tr>
                                                    <td style="background: #3f415a; color: #fff;">OTHER FAULTS</td>
                                                </tr>
                                                <tr>
                                                    <td style="background: #53a8e2; color: #fff;"><?php echo $zone_data['other_faults']; ?></td>
                                                    <input type="hidden" id="other_<?php echo $zone_name; ?>_count"
                                                           value="<?php echo $zone_data['other_faults']; ?>">
                                                </tr>
                                            </table>
                                        </td>
                                        <?php
                                    }
                                    ?>
                                </tr>
                            </table>
                        </div>

                        <div class="col-md-12" style="height: 5px; border-bottom: 1px solid #016294"></div>

                        <?php
                        if ($inc_andons == 1) {
                            get_report_andon($graph_date, $shift, $zone);
                        }

                        if ($inc_pie_chart == 1) {
                            if ($pie_time == 1) {
                                echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                                echo '<div id="pie_chart_' . $zone_name . '" style="width: 100%; height: 360px;"></div>';
                                echo '</div>';
                            }

                            if ($pie_count == 1) {
                                echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                                echo '<div id="pie_chart_count_' . $zone_name . '" style="width: 100%; height: 360px;"></div>';
                                echo '</div>';
                            }
                        }

                        if ($inc_bar_chart == 1) {
                            if ($bar_time == 1) {
                                echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                                echo '<div id="bar_chart_' . $zone_name . '" style="width: 100%; height: 320px;"></div>';
                                echo '</div>';
                            }

                            if ($bar_count == 1) {
                                echo '<div class="col-md-6" style="width:50%;padding: 10px;">';
                                echo '<div id="bar_chart_count_' . $zone_name . '" style="width: 100%; height: 320px;"></div>';
                                echo '</div>';
                            }
                        }
                        ?>

                        <div class="page-break"></div>
                        <div class="col-md-12" style="height: 5px; border-bottom: 1px solid #016294"></div>

                        <?php
                        echo '<div class="col-md-12" style="padding: 10px;">';

                        if ($select_type == "data_graph" || $select_type == "just_graph") {
                            echo "<div>";
                            echo "<select class='form-control graph-option' data-graph='graph_div_" . $zone_name . "'>";
                            echo "<option value='show'>SHOW GRAPH</option>";
                            echo "<option value='hide'>HIDE SHOW GRAPH</option>";
                            echo "</select>";
                            echo "</div>";

                            echo "<div style='width: 100%; height: 480px;' id='graph_div_" . $zone_name . "'></div>";
                        }

                        echo '<div class="page-break"></div>';

                        echo '<div class="row">';
                        if ($select_type == "data_graph" || $select_type == "just_data") {
                            if ($defects == 1) {
                                show_defects_list_report($graph_date, $shift, $zone);
                            }

                            if ($change_point == 1) {
                                show_chang_points_report($graph_date, $shift, $zone);
                            }

                            get_all_error_list_report($graph_date, $shift, $faults, $zone);
                        }
                        echo '</div>';
                        echo '</div>';


                    }

                    echo '<div class="col-md-12" style="display: none;">';

                    $g_data = json_decode($graph_data, true);
                    $table_data = $g_data['chartData'];

                    make_export_table_for_report($graph_date, $shift, $table_data, $zones);

                    echo '</div>';
                }
            }
            ?>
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
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script src="js/printThis.js"></script>

<script>
    $(document).ready(function(){

        if($("#nw_all").length > 0) {
            var nw = parseInt($("#nw_all").val());
            var fw = parseInt($("#fw_all").val());
            var own = parseInt($("#own_all").val());
            var other = parseInt($("#other_all").val());
            var machine = parseInt($("#machine_all").val());

            if(nw + fw + own + other + machine > 0) {
                //Pie Chart
                var all_pie_chart = AmCharts.makeChart( "pie_chart_all", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine,
                        "color": "#90bfff"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var chart = AmCharts.makeChart( "bar_chart_all", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine,
                        "color": "#90bfff"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );

            } else {
                $("#pie_chart_all").css("padding-top", "30px");
                $("#pie_chart_all").css("font-weight", "bold");
                $("#pie_chart_all").css("text-align", "center");
                $("#pie_chart_all").text("NO FAULTS DATA");

                $("#bar_chart_all").css("padding-top", "30px");
                $("#bar_chart_all").css("font-weight", "bold");
                $("#bar_chart_all").css("text-align", "center");
                $("#bar_chart_all").text("NO FAULTS DATA");

            }
        }

        if($("#nw_all_count").length > 0) {
            var nw_count = parseInt($("#nw_all_count").val());
            var fw_count = parseInt($("#fw_all_count").val());
            var own_count = parseInt($("#own_all_count").val());
            var other_count = parseInt($("#other_all_count").val());
            var machine_count = parseInt($("#machine_all_count").val());

            if(nw_count + fw_count + own_count + other_count + machine_count > 0) {
                var all_pie_count_chart = AmCharts.makeChart( "pie_chart_count_all", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_count,
                        "color": "#90bfff"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var chart = AmCharts.makeChart( "bar_chart_count_all", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_count,
                        "color": "#90bfff"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_count_all").css("padding-top", "30px");
                $("#pie_chart_count_all").css("font-weight", "bold");
                $("#pie_chart_count_all").css("text-align", "center");
                $("#pie_chart_count_all").text("NO FAULTS DATA");

                $("#bar_chart_count_all").css("padding-top", "30px");
                $("#bar_chart_count_all").css("font-weight", "bold");
                $("#bar_chart_count_all").css("text-align", "center");
                $("#bar_chart_count_all").text("NO FAULTS DATA");

            }
        }


        if($("#nw_d").length > 0) {
            var nw_d = parseInt($("#nw_d").val());
            var fw_d = parseInt($("#fw_d").val());
            var own_d = parseInt($("#own_d").val());

            if($("#other_d").length > 0) {
                var other_d = parseInt($("#other_d").val());
            } else{
                var other_d = 0;
            }

            if($("#machine_d").length > 0) {
                var machine_d = parseInt($("#machine_d").val());
            } else{
                var machine_d = 0;
            }


            if(nw_d + fw_d + own_d + other_d + machine_d > 0) {
                var pie_chart_d = AmCharts.makeChart( "pie_chart_d", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_d,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_d,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_d,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_d,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_d,
                        "color": "#90bfff"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );


                //Bar Chart
                var bar_chart_d = AmCharts.makeChart( "bar_chart_d", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_d,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_d,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_d,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_d,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_d,
                        "color": "#90bfff"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_d").css("padding-top", "30px");
                $("#pie_chart_d").css("font-weight", "bold");
                $("#pie_chart_d").css("text-align", "center");
                $("#pie_chart_d").text("NO FAULTS DATA");

                $("#bar_chart_d").css("padding-top", "30px");
                $("#bar_chart_d").css("font-weight", "bold");
                $("#bar_chart_d").css("text-align", "center");
                $("#bar_chart_d").text("NO FAULTS DATA");
            }

        }

        if($("#nw_d_count").length > 0) {
            var nw_d_count = parseInt($("#nw_d_count").val());
            var fw_d_count = parseInt($("#fw_d_count").val());
            var own_d_count = parseInt($("#own_d_count").val());

            if($("#other_d_count").length > 0)
                var other_d_count = parseInt($("#other_d_count").val());
            else
                var other_d_count = 0;

            if($("#machine_d_count").length > 0)
                var machine_d_count = parseInt($("#machine_d_count").val());
            else
                var machine_d_count = 0;

            if(nw_d_count + fw_d_count + own_d_count + other_d_count + machine_d_count > 0) {
                var pie_chart_count_d = AmCharts.makeChart( "pie_chart_count_d", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_d_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_d_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_d_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_d_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_d_count,
                        "color": "#53a8e2"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var bar_chart_count_d = AmCharts.makeChart( "bar_chart_count_d", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_d_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_d_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_d_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_d_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_d_count,
                        "color": "#53a8e2"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_count_d").css("padding-top", "30px");
                $("#pie_chart_count_d").css("font-weight", "bold");
                $("#pie_chart_count_d").css("text-align", "center");
                $("#pie_chart_count_d").text("NO FAULTS DATA");

                $("#bar_chart_count_d").css("padding-top", "30px");
                $("#bar_chart_count_d").css("font-weight", "bold");
                $("#bar_chart_count_d").css("text-align", "center");
                $("#bar_chart_count_d").text("NO FAULTS DATA");
            }

        }


        if($("#nw_c").length > 0) {
            var nw_c = parseInt($("#nw_c").val());
            var fw_c = parseInt($("#fw_c").val());
            var own_c = parseInt($("#own_c").val());

            if($("#other_c").length > 0) {
                var other_c = parseInt($("#other_c").val());
            } else{
                var other_c = 0;
            }

            if($("#machine_c").length > 0) {
                var machine_c = parseInt($("#machine_c").val());
            } else{
                var machine_c = 0;
            }


            if(nw_c + fw_c + own_c + other_c + machine_c > 0) {
                var pie_chart_c = AmCharts.makeChart( "pie_chart_c", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_c,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_c,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_c,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_c,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_c,
                        "color": "#90bfff"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );


                //Bar Chart
                var bar_chart_c = AmCharts.makeChart( "bar_chart_c", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_c,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_c,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_c,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_c,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_c,
                        "color": "#90bfff"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_c").css("padding-top", "30px");
                $("#pie_chart_c").css("font-weight", "bold");
                $("#pie_chart_c").css("text-align", "center");
                $("#pie_chart_c").text("NO FAULTS DATA");

                $("#bar_chart_c").css("padding-top", "30px");
                $("#bar_chart_c").css("font-weight", "bold");
                $("#bar_chart_c").css("text-align", "center");
                $("#bar_chart_c").text("NO FAULTS DATA");
            }

        }

        if($("#nw_c_count").length > 0) {
            var nw_c_count = parseInt($("#nw_c_count").val());
            var fw_c_count = parseInt($("#fw_c_count").val());
            var own_c_count = parseInt($("#own_c_count").val());

            if($("#other_c_count").length > 0)
                var other_c_count = parseInt($("#other_c_count").val());
            else
                var other_c_count = 0;

            if($("#machine_c_count").length > 0)
                var machine_c_count = parseInt($("#machine_c_count").val());
            else
                var machine_c_count = 0;

            if(nw_c_count + fw_c_count + own_c_count + other_c_count + machine_c_count > 0) {
                var pie_chart_count_c = AmCharts.makeChart( "pie_chart_count_c", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_c_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_c_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_c_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_c_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_c_count,
                        "color": "#53a8e2"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var bar_chart_count_d = AmCharts.makeChart( "bar_chart_count_d", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_c_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_c_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_c_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_c_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_c_count,
                        "color": "#53a8e2"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_count_c").css("padding-top", "30px");
                $("#pie_chart_count_c").css("font-weight", "bold");
                $("#pie_chart_count_c").css("text-align", "center");
                $("#pie_chart_count_c").text("NO FAULTS DATA");

                $("#bar_chart_count_d").css("padding-top", "30px");
                $("#bar_chart_count_d").css("font-weight", "bold");
                $("#bar_chart_count_d").css("text-align", "center");
                $("#bar_chart_count_d").text("NO FAULTS DATA");
            }

        }


        if($("#nw_ab").length > 0) {
            var nw_ab = parseInt($("#nw_ab").val());
            var fw_ab = parseInt($("#fw_ab").val());
            var own_ab = parseInt($("#own_ab").val());

            if($("#other_ab").length > 0) {
                var other_ab = parseInt($("#other_ab").val());
            } else{
                var other_ab = 0;
            }

            if($("#machine_ab").length > 0) {
                var machine_ab = parseInt($("#machine_ab").val());
            } else{
                var machine_ab = 0;
            }


            if(nw_ab + fw_ab + own_ab + other_ab + machine_ab > 0) {
                var pie_chart_ab = AmCharts.makeChart( "pie_chart_ab", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_ab,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_ab,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_ab,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_ab,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_ab,
                        "color": "#90bfff"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var bar_chart_ab = AmCharts.makeChart( "bar_chart_ab", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_ab,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_ab,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_ab,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_ab,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_ab,
                        "color": "#90bfff"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_ab").css("padding-top", "30px");
                $("#pie_chart_ab").css("font-weight", "bold");
                $("#pie_chart_ab").css("text-align", "center");
                $("#pie_chart_ab").text("NO FAULTS DATA");

                $("#bar_chart_ab").css("padding-top", "30px");
                $("#bar_chart_ab").css("font-weight", "bold");
                $("#bar_chart_ab").css("text-align", "center");
                $("#bar_chart_ab").text("NO FAULTS DATA");
            }

        }

        if($("#nw_ab_count").length > 0) {
            var nw_ab_count = parseInt($("#nw_ab_count").val());
            var fw_ab_count = parseInt($("#fw_ab_count").val());
            var own_ab_count = parseInt($("#own_ab_count").val());

            if($("#other_ab_count").length > 0)
                var other_ab_count = parseInt($("#other_ab_count").val());
            else
                var other_ab_count = 0;

            if($("#machine_ab_count").length > 0)
                var machine_ab_count = parseInt($("#machine_ab_count").val());
            else
                var machine_ab_count = 0;

            if(nw_ab_count + fw_ab_count + own_ab_count + other_ab_count + machine_ab_count > 0) {
                var pie_chart_count_ab = AmCharts.makeChart( "pie_chart_count_ab", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_ab_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_ab_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_ab_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_ab_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_ab_count,
                        "color": "#53a8e2"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var bar_chart_count_ab = AmCharts.makeChart( "bar_chart_count_ab", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_ab_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_ab_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_ab_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_ab_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_ab_count,
                        "color": "#53a8e2"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_count_ab").css("padding-top", "30px");
                $("#pie_chart_count_ab").css("font-weight", "bold");
                $("#pie_chart_count_ab").css("text-align", "center");
                $("#pie_chart_count_ab").text("NO FAULTS DATA");

                $("#bar_chart_count_ab").css("padding-top", "30px");
                $("#bar_chart_count_ab").css("font-weight", "bold");
                $("#bar_chart_count_ab").css("text-align", "center");
                $("#bar_chart_count_ab").text("NO FAULTS DATA");
            }

        }



        if($("#nw_auto").length > 0) {
            var nw_auto = parseInt($("#nw_auto").val());
            var fw_auto = parseInt($("#fw_auto").val());
            var own_auto = parseInt($("#own_auto").val());

            if($("#other_auto").length > 0) {
                var other_auto = parseInt($("#other_auto").val());
            } else{
                var other_auto = 0;
            }

            if($("#machine_auto").length > 0) {
                var machine_auto = parseInt($("#machine_auto").val());
            } else{
                var machine_auto = 0;
            }


            if(nw_auto + fw_auto + own_auto + other_auto + machine_auto > 0) {
                var pie_chart_auto = AmCharts.makeChart( "pie_chart_auto", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_auto,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_auto,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_auto,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_auto,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_auto,
                        "color": "#90bfff"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );


                //Bar Chart
                var bar_chart_auto = AmCharts.makeChart( "bar_chart_auto", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Time",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_auto,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_auto,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_auto,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_auto,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_auto,
                        "color": "#90bfff"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_auto").css("padding-top", "30px");
                $("#pie_chart_auto").css("font-weight", "bold");
                $("#pie_chart_auto").css("text-align", "center");
                $("#pie_chart_auto").text("NO FAULTS DATA");

                $("#bar_chart_auto").css("padding-top", "30px");
                $("#bar_chart_auto").css("font-weight", "bold");
                $("#bar_chart_auto").css("text-align", "center");
                $("#bar_chart_auto").text("NO FAULTS DATA");
            }

        }

        if($("#nw_auto_count").length > 0) {
            var nw_auto_count = parseInt($("#nw_auto_count").val());
            var fw_auto_count = parseInt($("#fw_auto_count").val());
            var own_auto_count = parseInt($("#own_auto_count").val());

            if($("#other_auto_count").length > 0)
                var other_auto_count = parseInt($("#other_auto_count").val());
            else
                var other_auto_count = 0;

            if($("#machine_auto_count").length > 0)
                var machine_auto_count = parseInt($("#machine_auto_count").val());
            else
                var machine_auto_count = 0;

            if(nw_auto_count + fw_auto_count + own_auto_count + other_auto_count + machine_auto_count > 0) {
                var pie_chart_count_auto = AmCharts.makeChart( "pie_chart_count_auto", {
                    "type": "pie",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_auto_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_auto_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_auto_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_auto_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_auto_count,
                        "color": "#53a8e2"
                    }],
                    "valueField": "value",
                    "titleField": "faults",
                    "colorField": "color",
                    "balloon":{
                        "fixedPosition":true
                    },
                    "export": {
                        "enabled": false
                    }
                } );

                //Bar Chart
                var bar_chart_count_auto = AmCharts.makeChart( "bar_chart_count_auto", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [{
                        "text": "Fault Count",
                        "size": 15,
                        "color":"#000"
                    }],
                    "dataProvider": [ {
                        "faults": "NW",
                        "value": nw_auto_count,
                        "color": "#2c82be"
                    }, {
                        "faults": "FW",
                        "value": fw_auto_count,
                        "color": "#0b98fb"
                    }, {
                        "faults": "OWN",
                        "value": own_auto_count,
                        "color": "#76ddfb"
                    }, {
                        "faults": "OTHER",
                        "value": other_auto_count,
                        "color": "#53a8e2"
                    }, {
                        "faults": "MACHINE",
                        "value": machine_auto_count,
                        "color": "#53a8e2"
                    }],
                    "valueAxes": [ {
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    } ],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "value"
                    } ],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "faults",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                } );
            } else {
                $("#pie_chart_count_auto").css("padding-top", "30px");
                $("#pie_chart_count_auto").css("font-weight", "bold");
                $("#pie_chart_count_auto").css("text-align", "center");
                $("#pie_chart_count_auto").text("NO FAULTS DATA");

                $("#bar_chart_count_auto").css("padding-top", "30px");
                $("#bar_chart_count_auto").css("font-weight", "bold");
                $("#bar_chart_count_auto").css("text-align", "center");
                $("#bar_chart_count_auto").text("NO FAULTS DATA");
            }

        }


        if($("#graph_div_all").length > 0) {
            var graphData = JSON.parse('<?php echo $graph_data; ?>');

            var chartData = graphData.chartData;

            /*for (var i = 0; i < chartData.length; i++) {
                chartData[i].date = new Date(chartData[i].date);
            }*/

            var graph_chart = AmCharts.makeChart("graph_div_all", {
                "type": "serial",
                "theme": "light",
                "marginRight": 60,
                "autoMarginOffset": 20,
                "mouseWheelZoomEnabled": false,
                "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "legend": {
                    "equalWidths": false,
                    "position": "right",
                    "valueAlign": "left",
                    "valueWidth": 30,

                },

                "graphs": [{
                    "id": "g1",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#92b24f",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay",
                    "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
                    "title":"OPR 100%"
                }, {
                    "id": "g2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#5071b8",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "by",
                    "balloonFunction": function (graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                    },
                    "title":"OPR 96%"
                }, {
                    "id": "g3",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#f00",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "dy",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone D"
                }, {
                    "id": "g4",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#8c8109",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "aby",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone A&B"
                }, {
                    "id": "g5",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#5f1070",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "cy",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone C"
                },{
                    "id": "g6",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#00abb1",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "auto",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Auto Zone"
                }],


                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0
                }],
                "categoryField": "date",

                "export": {
                    "enabled": false
                },

                "chartCursor": {
                    "pan": true,
                    "valueLineEnabled": true,
                    "valueLineBalloonEnabled": true,
                    "cursorAlpha": 1,
                    "cursorColor": "#258cbb",
                    "limitToGraph": "g1",
                    "valueLineAlpha": 0.2,
                    "valueZoomable": true,
                    "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
                },
                "categoryAxis": {
                    "minPeriod": "ss",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"

                },
                "dataProvider": chartData,
            });
        }


        if($("#graph_div_d").length > 0) {
            var chartData_d = JSON.parse('<?php echo $zone_d_graph; ?>');

            /*for (var i = 0; i < chartData_d.length; i++) {
                chartData_d[i].date = new Date(chartData_d[i].date);
            }*/

            var graph_chart_d = AmCharts.makeChart("graph_div_d", {
                "type": "serial",
                "theme": "light",
                "marginRight": 60,
                "autoMarginOffset": 20,
                "mouseWheelZoomEnabled": false,
                "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "graphs": [{
                    "id": "g1",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#92b24f",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay",
                    "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
                    "title":"OPR 100%"
                }, {
                    "id": "g2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#5071b8",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "by",
                    "balloonFunction": function (graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                    },
                    "title":"OPR 96%"
                }, {
                    "id": "g3",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#f00",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "dy",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone D"
                }],
                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0
                }],
                "categoryField": "date",

                "export": {
                    "enabled": false
                },

                "chartCursor": {
                    "pan": true,
                    "valueLineEnabled": true,
                    "valueLineBalloonEnabled": true,
                    "cursorAlpha": 1,
                    "cursorColor": "#258cbb",
                    "limitToGraph": "g1",
                    "valueLineAlpha": 0.2,
                    "valueZoomable": true,
                    "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
                },
                "categoryAxis": {
                    "minPeriod": "ss",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"

                },
                "dataProvider": chartData_d
            });
        }


        if($("#graph_div_c").length > 0) {
            var chartData_c = JSON.parse('<?php echo $zone_c_graph; ?>');

            /*for (var i = 0; i < chartData_c.length; i++) {
                chartData_c[i].date = new Date(chartData_c[i].date);
            }*/

            var graph_chart_c = AmCharts.makeChart("graph_div_c", {
                "type": "serial",
                "theme": "light",
                "marginRight": 60,
                "autoMarginOffset": 20,
                "mouseWheelZoomEnabled": false,
                "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "graphs": [{
                    "id": "g1",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#92b24f",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay",
                    "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
                    "title":"OPR 100%"
                }, {
                    "id": "g2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#5071b8",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "by",
                    "balloonFunction": function (graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                    },
                    "title":"OPR 96%"
                }, {
                    "id": "g3",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#f00",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "cy",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone D"
                }],
                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0
                }],
                "categoryField": "date",

                "export": {
                    "enabled": false
                },

                "chartCursor": {
                    "pan": true,
                    "valueLineEnabled": true,
                    "valueLineBalloonEnabled": true,
                    "cursorAlpha": 1,
                    "cursorColor": "#258cbb",
                    "limitToGraph": "g1",
                    "valueLineAlpha": 0.2,
                    "valueZoomable": true,
                    "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
                },
                "categoryAxis": {
                    "minPeriod": "ss",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"

                },
                "dataProvider": chartData_c
            });
        }


        if($("#graph_div_ab").length > 0) {
            var chartData_ab = JSON.parse('<?php echo $zone_ab_graph; ?>');

            /*for (var i = 0; i < chartData_ab.length; i++) {
                chartData_ab[i].date = new Date(chartData_ab[i].date);
            }*/

            var graph_chart_ab = AmCharts.makeChart("graph_div_ab", {
                "type": "serial",
                "theme": "light",
                "marginRight": 60,
                "autoMarginOffset": 20,
                "mouseWheelZoomEnabled": false,
                "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "graphs": [{
                    "id": "g1",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#92b24f",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay",
                    "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
                    "title":"OPR 100%"
                }, {
                    "id": "g2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#5071b8",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "by",
                    "balloonFunction": function (graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                    },
                    "title":"OPR 96%"
                }, {
                    "id": "g3",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#f00",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "aby",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone D"
                }],
                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0
                }],
                "categoryField": "date",

                "export": {
                    "enabled": false
                },

                "chartCursor": {
                    "pan": true,
                    "valueLineEnabled": true,
                    "valueLineBalloonEnabled": true,
                    "cursorAlpha": 1,
                    "cursorColor": "#258cbb",
                    "limitToGraph": "g1",
                    "valueLineAlpha": 0.2,
                    "valueZoomable": true,
                    "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
                },
                "categoryAxis": {
                    "minPeriod": "ss",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"

                },
                "dataProvider": chartData_ab
            });
        }


        if($("#graph_div_auto").length > 0) {
            var chartData_auto = JSON.parse('<?php echo $auto_zone_graph; ?>');

            /*for (var i = 0; i < chartData_auto.length; i++) {
                chartData_auto[i].date = new Date(chartData_auto[i].date);
            }*/

            var graph_chart_auto = AmCharts.makeChart("graph_div_auto", {
                "type": "serial",
                "theme": "light",
                "marginRight": 60,
                "autoMarginOffset": 20,
                "mouseWheelZoomEnabled": false,
                "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "graphs": [{
                    "id": "g1",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#92b24f",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay",
                    "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
                    "title":"OPR 100%"
                }, {
                    "id": "g2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#5071b8",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "by",
                    "balloonFunction": function (graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                    },
                    "title":"OPR 96%"
                }, {
                    "id": "g3",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineColor": "#f00",
                    "lineThickness": 2,
                    "useLineColorForBulletBorder": true,
                    "valueField": "auto",
                    "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                    "eField": "error",
                    "title":"Zone D"
                }],
                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0
                }],
                "categoryField": "date",

                "export": {
                    "enabled": false
                },

                "chartCursor": {
                    "pan": true,
                    "valueLineEnabled": true,
                    "valueLineBalloonEnabled": true,
                    "cursorAlpha": 1,
                    "cursorColor": "#258cbb",
                    "limitToGraph": "g1",
                    "valueLineAlpha": 0.2,
                    "valueZoomable": true,
                    "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
                },
                "categoryAxis": {
                    "minPeriod": "ss",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"

                },
                "dataProvider": chartData_auto
            });
        }

        $("#export_pdf").on('click', function () {
            $("#export_section").printThis({
                importCSS: false,
                loadCSS: "andon/css/export_pdf.css",
                printContainer: true,
            });
        });


        $("#export_csv").on('click', function () {

             if($("#export_table").length > 0 ) {
                tableToExcel('export_table', 'All Zone Report');
            }

            else if ($("#export_table_zone").length > 0 ) {
                tableToExcel('export_table_zone', 'Zone Report');
            }

        });

        $(".graph-option").on('change', function () {
            var g_div = $(this).data('graph');
            var option = $(this).val();
            if(option  == "show") {
                $("#"+g_div).show();
            } else {
                $("#"+g_div).hide();
            }
        });


    });

    function export_xls() {

    }

    function convert_to_minutes(seconds) {
        var min = Math.floor(seconds / 60);
        var sec = seconds - min * 60;
        var min_str = (min > 9 ? min : "0" + min) + ':' + (sec > 9 ? sec : "0" + sec);
        return min_str;
    }

    var tableToExcel = (function () {
        var uri = 'data:application/vnd.ms-excel;base64,'
            , template = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>{worksheet}</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body><table>{table}</table></body></html>'
            , base64 = function (s) { return window.btoa(unescape(encodeURIComponent(s))) }
            , format = function (s, c) { return s.replace(/{(\w+)}/g, function (m, p) { return c[p]; }) }
        return function (table, name) {
            if (!table.nodeType) table = document.getElementById(table)
            var ctx = { worksheet: name || 'Worksheet', table: table.innerHTML }
            var blob = new Blob([format(template, ctx)]);
            var blobURL = window.URL.createObjectURL(blob);

            if (ifIE()) {
                csvData = table.innerHTML;
                if (window.navigator.msSaveBlob) {
                    var blob = new Blob([format(template, ctx)], {
                        type: "text/html"
                    });
                    navigator.msSaveBlob(blob, '' + name + '.xls');
                }
            }
            else
                window.location.href = uri + base64(format(template, ctx))
        }
    })();

    function ifIE() {
        var isIE11 = navigator.userAgent.indexOf(".NET CLR") > -1;
        var isIE11orLess = isIE11 || navigator.appVersion.indexOf("MSIE") != -1;
        return isIE11orLess;
    }

</script>
</html>

