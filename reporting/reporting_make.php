<?php
require_once("../config/config.php");
require_once("../functions.php");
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
$query = "SELECT * FROM {$tblNewReports} WHERE id=$select_report";
$result = $db->query($query);
$report = mysqli_fetch_object($result);

$section2 = $report->section2;
$section3 = $report->section3;
$section4 = $report->section4;
$section5 = $report->section5;
$section6 = $report->section6;
$section7 = $report->section7;
$section8 = $report->section8;
$section9 = $report->section9;

$select_shift = $_POST['select_date'];

if($select_shift == "current_shift") {
    $shift = $live_shift;
    $graph_date = $live_date;
} else{
    $shift = $_POST['select_shift'];
    $graph_date = convert_date_string($_POST['report_date']);
}

$page_index = "live";

if ($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
    $page_name = "Andon Reporting";
} else {
    $page_index = "history";
    $page_name = "Andon Reporting";
}

if ($page_index == "live") {
    $zone_opr_data = json_decode(get_live_data($graph_date, $shift, 'd'), true);
} else {
    $zone_opr_data = json_decode(get_history_data($graph_date, $shift, 'd', 'graph'), true);
}

$zone_data = get_zone_faults($graph_date, $shift, 'd');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name;?></title>
    <!-- Fonts -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet"/>
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js')}}"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js')}}"></script>
    <![endif]-->
    <script src="../js/jquery-3.2.1.min.js"></script>
    <script src="../js/moment.min.js"></script>
    <script src="../js/select2.min.js"></script>

    <script src="../js/amcharts/amcharts.js"></script>
    <script src="../js/amcharts/serial.js"></script>
    <script src="../js/amcharts/themes/light.js"></script>

    <link rel="stylesheet" href="../css/font-awesome.css">
    <link rel="stylesheet" href="../assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="../assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="../assets/img/favicon.png" />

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
                <div class="col-md-12" style="text-align: right;padding-top: 10px; display: ">
                    <button class="btn btn-primary" id="export_pdf">Print PDF</button>
                </div>
            </div>
            <div class="row" id="export_section">
                <div class="col-md-12" id="section1" style="padding-top: 10px;">
                    <table border="0" cellpadding="0" cellspacing="0" style="border-collapse: separate">
                        <tr>
                            <td colspan="6" class="header-td" style="font-size: 20px; font-weight: bold;">Zone D Live Report</td>
                            <td colspan="7"></td>
                        </tr>
                        <tr>
                            <td colspan="13" style="height: 10px;"></td>
                        </tr>
                        <tr style="height: 45px;">
                            <td class="header-td" style="width: 160px;">Date:<?php echo date('d.m.y', strtotime($graph_date)); ?></td>
                            <td style="width: 60px;"></td>
                            <td class="header-td" style="width: 160px;">OPR Result</td>
                            <td class="header-td" style="width: 80px; border-left: 0px;"><?php echo $zone_opr_data['daily_opr']; ?>%</td>
                            <td style="width: 50px;"></td>
                            <td style="" colspan="3"></td>
                            <td class="header-td" style="width: 180px;">Line Stop</td>
                            <td class="header-td" style="width: 80px; border-left: 0px;"><?php echo number_format($zone_data['total_time'] / 60, 2, '.', ''); ?></td>
                            <td style="width: 50px;"></td>
                            <td class="header-td" style="width: 160px;">Build</td>
                            <td class="header-td" style="width: 80px; border-left: 0px;"><?php echo $zone_opr_data['build_amount']; ?></td>
                        </tr>
                        <tr>
                            <td class="header-td" rowspan="2" style="border-top:0px;width: 160px; font-size: 16px;text-transform: uppercase"><?php echo $select_shift; ?></td>
                            <td colspan="12" style="height: 10px;"></td>
                        </tr>
                        <tr>

                            <td colspan="4"></td>
                            <td class="header-td" style="width: 160px;background-color: #3365a2; color:#fff">No Work</td>
                            <td class="header-td" style="width: 80px; border-left: 0px;"><?php echo number_format($zone_data['nw_faults_time'] / 60, 2, '.', ''); ?></td>
                            <td style="width: 50px;"></td>
                            <td class="header-td" style="width: 160px; background-color: #e48f3a; color:#fff;">Own</td>
                            <td class="header-td" style="width: 80px; border-left: 0px;"><?php echo number_format($zone_data['own_faults_time'] / 60, 2, '.', ''); ?></td>
                            <td style="width: 50px;"></td>
                            <td class="header-td" style="width: 160px; background-color: #757a7b; color: #fff; padding: 1px;">Cold Test<br/>Full work</td>
                            <td class="header-td" style="width: 80px; border-left: 0px;""><?php echo number_format($zone_data['fw_faults_time'] / 60, 2, '.', ''); ?></td>
                        </tr>
                    </table>
                </div>
                <input type="hidden" id="graph_date" name="graph_date" value="<?php echo $graph_date; ?>">
                <input type="hidden" id="shift" name="shift" value="<?php echo $shift; ?>">
                <input type="hidden" id="page_index" name="page_index" value="<?php echo $page_index; ?>">

                <?php
                $section2_data = "";
                if($section2 == 1) {
                    if($page_index == "live") {
                        $section2_graph_data = get_line_stop_reasons($graph_date, $shift);
                    } else {
                        $section2_graph_data = get_line_stop_reasons($graph_date, $shift, 'history');
                    }

                    $section2_data = json_encode($section2_graph_data, true);
                    echo '<div class="col-md-12" style="padding-top: 10px;">';
                    echo '<table class="table1" style="border: 0px; width:100%">';
                    echo '<tr>';
                    echo '<td class="header-td opr" style="width: 100px;border-right: 0px;">D OPR</td>';
                    echo '<td>';
                    echo '<table width="100%" style="border: 1px solid #e2e2e2;">';
                    echo '<tr>';
                    for($i=0; $i<count($section2_graph_data); $i++) {
                        $width = 100 / count($section2_graph_data);

                        if($section2_graph_data[$i]['opr'] < 97)
                            echo '<td class="header-td" style="color: red; width:'.$width.'%;">'.$section2_graph_data[$i]['opr'].'%</td>';
                        else
                            echo '<td class="header-td" style="width:'.$width.'%;">'.$section2_graph_data[$i]['opr'].'%</td>';
                    }
                    echo '</tr>';
                    echo '</table>';
                    echo '</td>';
                    echo '<td style="width: 80px; border: 1px solid #fff;"></td>';
                    echo '</tr>';
                    echo '</table>';
                    echo '<table style="width: 100%;" id="section2_graph_table"><tr><td>';
                    echo '<div id="section2_graph" class="graph" style="height: 480px;"></div>';
                    echo '</td></tr></table>';
                    echo '<table class="" style="border: 0px; width:100%;">';
                    for($f=0; $f<5; $f++) {
                        switch ($f) {
                            case 0: $index = 'date_time'; $title ='Time'; $style="background-color:#fff;color:#000;";break;
                            case 1: $index = 'fw_faults'; $title ='Cold Test FW'; $style="background-color:#757a7b;color:#fff;padding-left:0px;"; break;
                            case 2: $index = 'own_faults'; $title ='Own'; $style="background-color:#e48f3a;color:#fff;";break;
                            case 3: $index = 'nw_faults'; $title ='NW'; $style="background-color:#3365a2;color:#fff;"; break;
                            case 4: $index = 'total_faults'; $title ='Total'; $style="background-color:#fff;color:#000;font-weight:bold;";break;
                            default: $index = 'date_time'; $title = ''; $style = ''; break;
                        }
                        echo '<tr>';
                        echo '<td class="header-td" style="width:90px;text-align: right; font-size: 12px;padding-right: 5px; '.$style.'; border-right:0px;">'.$title.'</td>';
                        echo '<td>';
                        echo '<table width="100%" style="border: 0px;">';
                        echo '<tr>';
                        for ($i = 0; $i<count($section2_graph_data); $i++) {
                            $width = 100 / count($section2_graph_data);
                            if($f > 0) {
                                if($f == 4){
                                    if($section2_graph_data[$i][$index] > 3600)
                                        echo '<td class="header-td" style="width:'.$width.'%; font-size: 12px;font-weight: bold;padding-left:0px; padding-right:0px;">'.gmdate("H:i:s", $section2_graph_data[$i][$index]).'</td>';
                                    else
                                        echo '<td class="header-td" style="width:'.$width.'%; font-size: 12px;font-weight: bold;padding-left:0px; padding-right:0px;">'.gmdate("i:s", $section2_graph_data[$i][$index]).'</td>';
                                }
                                else
                                    echo '<td class="header-td" style="width:'.$width.'%; font-size: 12px;border-bottom:0px">'.gmdate("i:s", $section2_graph_data[$i][$index]).'</td>';
                            }
                            else
                                echo '<td class="header-td" style="width:'.$width.'%; font-size: 12px;border-bottom:0px;">'.$section2_graph_data[$i][$index].'</td>';

                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                        echo '<td style="width: 70px; border: 1px solid #fff;"></td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                if($section3 == 1) {
                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="height: 480px;width: 35%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section3_graph_1" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '<div style="height: 480px;width: 65%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section3_graph_2" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '</div>';

                    echo '<div class="page-break"></div>';

                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="height: 480px;width: 27%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section3_nw_tower" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '<div style="height: 480px;width: 27%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section3_nw_auto" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '<div style="height: 480px;width: 46%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section3_own" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '</div>';

                    echo '<div class="page-break"></div>';

                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="width: 100%;border: 1px solid #2e2e2e">';

                    $problems_query = "SELECT * FROM {$tblReportingProblems} WHERE graph_date = '{$graph_date}' AND shift ='{$shift}' AND g_zone = 'd'";
                    $problems_result = $db->query($problems_query);
                    $index = 1;
                    echo '<table id="d_problems" width="100%" class="table table-striped table-bordered problem-table" data-zone="d">';
                    echo '<thead>';
                    echo '<tr>';
                    echo '<th style="display: none;">id</th>';
                    echo '<th># <a class="btn btn-xs btn-danger add_new_row">+</a></th>';
                    echo '<th>Cat</th>';
                    echo '<th>Line Stop</th>';
                    echo '<th>Zone D Problems</th>';
                    echo '<th>Activity</th>';
                    echo '<th>Eval</th>';
                    echo '<th style="display: none;">g_zone</th>';
                    echo '<th style="display: none;">graph_date</th>';
                    echo '<th style="display: none;">shift</th>';
                    echo '</thead>';
                    echo '</tr>';

                    while($problem = mysqli_fetch_object($problems_result)) {
                        echo '<tr>';
                        echo '<td class="header-td" style="display: none;">'.$problem->id.'</td>';
                        echo '<td class="header-td">'.$index.'</td>';
                        echo '<td class="header-td">'.$problem->cat.'</td>';
                        echo '<td class="header-td">'.$problem->line_stop.'</td>';
                        echo '<td class="header-td">'.$problem->problems.'</td>';
                        echo '<td class="header-td">'.$problem->activity.'</td>';
                        echo '<td class="header-td">'.$problem->eval.'</td>';
                        echo '<td class="header-td" style="display: none;">d</td>';
                        echo '<td class="header-td" style="display: none;">'.$graph_date.'</td>';
                        echo '<td class="header-td" style="display: none;">'.$shift.'</td>';
                        echo '</tr>';
                        $index ++;
                    }

                    if($index < 6) {
                        for($i=$index; $i<6; $i++) {
                            echo '<tr>';
                            echo '<td class="header-td" style="display: none;"></td>';
                            echo '<td class="header-td">'.$i.'</td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td" style="display: none;">d</td>';
                            echo '<td class="header-td" style="display: none;">'.$graph_date.'</td>';
                            echo '<td class="header-td" style="display: none;">'.$shift.'</td>';
                            echo '</tr>';
                        }
                    }


                    echo '</table>';

                    echo '</div>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                $section4_data = "";
                if($section4 == 1) {
                    if($page_index == "live") {
                        $section4_data = get_auto_ct($graph_date, $shift);
                    } else {
                        $section4_data = get_auto_ct($graph_date, $shift, 'history');
                    }

                    $table_data = json_decode($section4_data, true);
                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="margin-top: 10px; border: 1px solid #2e2e2e">';
                    echo '<div style="width: 100%; height: 480px;" id="section4_graph"></div>';
                    echo '<table class="table" style="border: 1px solid #2e2e2e">';

                    for($f=0; $f<3; $f++) {
                        switch ($f) {
                            case 0: $index = 'date'; $title ='Time'; $style="color:#000;";break;
                            case 1: $index = 'cold'; $title ='Cold Test'; $style="color:#616161;"; break;
                            case 2: $index = 'auto'; $title ='Auto Zone'; $style="color:#2684b5;";break;
                            default: $index = 'date'; $title = ''; $style = ''; break;
                        }
                        echo '<tr>';
                        echo '<td class="header-td" style="width:150px;text-align: right; font-size: 12px;padding-right: 5px; '.$style.';font-weight: bold;">'.$title.'</td>';
                        for ($i = 0; $i<count($table_data); $i++) {
                            if($f > 0) {
                                echo '<td class="header-td" style="width: 95px;">'.$table_data[$i][$index].'</td>';
                            }
                            else
                                echo '<td class="header-td" style="width: 90px;">'.date("H:i", strtotime($table_data[$i][$index])).'</td>';

                        }

                        echo '</tr>';
                    }
                    echo '</table>';
                    echo '</div>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                $section5_data ="";
                if($section5 == 1) {
                    if($page_index == "live") {
                        $section5_data = get_ab_c_output($graph_date, $shift);
                    } else {
                        $section5_data = get_ab_c_output($graph_date, $shift, 'history');
                    }

                    $table_data = json_decode($section5_data, true);
                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="margin-top: 10px; border: 1px solid #2e2e2e">';
                    echo '<div style="width: 100%; height: 480px;" id="section5_graph"></div>';
                    echo '<table class="table" style="border: 1px solid #2e2e2e">';

                    for($f=0; $f<3; $f++) {
                        switch ($f) {
                            case 0: $index = 'date'; $title ='Time'; $style="color:#000;";break;
                            case 1: $index = 'ab'; $title ='A&B'; $style="color:#323232;"; break;
                            case 2: $index = 'cy'; $title ='Zone C'; $style="color:#ce8637;";break;
                            default: $index = 'date'; $title = ''; $style = ''; break;
                        }
                        echo '<tr>';
                        echo '<td class="header-td" style="width:150px;text-align: right; font-size: 12px;padding-right: 5px; '.$style.';font-weight: bold;">'.$title.'</td>';
                        for ($i = 0; $i<count($table_data); $i++) {
                            if($f > 0) {
                                echo '<td class="header-td" style="width: 95px;">'.$table_data[$i][$index].'</td>';
                            }
                            else
                                echo '<td class="header-td" style="width: 90px;">'.date("H:i", strtotime($table_data[$i][$index])).'</td>';
                        }
                        echo '</tr>';
                    }
                    echo '</table>';
                    echo '</div>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                $section6_data = "";
                if($section6 == 1) {
                    if($page_index == "live") {
                        $section6_graph_data = get_ab_line_stop($graph_date, $shift);
                    } else {
                        $section6_graph_data = get_ab_line_stop($graph_date, $shift, 'history');
                    }

                    $section6_data = json_encode($section6_graph_data, true);
                    echo '<div class="col-md-12" style="padding-top: 10px;">';
                    echo '<div style="margin-top: 10px; border: 1px solid #2e2e2e">';
                    echo '<table class="" style="width: 100%">';
                    echo '<tr>';
                    echo '<td class="header-td" style="width: 90px;border-right: 0px;">A&B OPR</td>';
                    echo '<td>';
                    echo '<table width="100%" style="border: 0px;">';
                    echo '<tr>';
                    for($i=0; $i<count($section6_graph_data); $i++) {
                        $width = 100 / count($section6_graph_data);
                        if($section6_graph_data[$i]['opr'] < 97)
                            echo '<td class="header-td" style="width:'.$width.'%; color: red;">'.$section6_graph_data[$i]['opr'].'%</td>';
                        else
                            echo '<td class="header-td" style="width:'.$width.'%;">'.$section6_graph_data[$i]['opr'].'%</td>';
                    }
                    echo '</tr>';
                    echo '</table>';
                    echo '</td>';
                    echo '<td style="width:70px; border: 1px solid #fff;"></td>';
                    echo '</tr>';
                    echo '</table>';

                    echo '<div id="section6_graph" style="height: 480px;"></div>';

                    echo '<table class="" style="width: 100%">';
                    echo '<tr>';
                    echo '<td class="header-td" style="width: 90px;border-right: 0px;">';
                    echo 'Time';
                    echo '</td>';
                    echo '<td>';
                    echo '<table width="100%" style="border: 0px;">';
                    echo '<tr>';
                    for($i=0; $i<count($section6_graph_data); $i++) {
                        $width = 100 / count($section6_graph_data);
                        echo '<td class="header-td" style="width:'.$width.'%;border-bottom:0px">'.$section6_graph_data[$i]['date_time'].'</td>';
                    }
                    echo '</tr>';
                    echo '</table>';
                    echo '</td>';
                    echo '<td style="width:70px; border: 1px solid #fff;"></td>';
                    echo '</tr>';

                    echo '<tr>';
                    echo '<td class="header-td" style="width: 90px;border-right: 0px;border-bottom:0px">';
                    echo 'Stop Time';
                    echo '</td>';
                    echo '<td>';
                    echo '<table width="100%" style="border: 0px;">';
                    echo '<tr>';
                    for($i=0; $i<count($section6_graph_data); $i++) {
                        $width = 100 / count($section6_graph_data);
                        echo '<td class="header-td" style="width:'.$width.'%;border-bottom:0px;font-size: 12px;font-weight: bold;padding-left:0px; padding-right:0px;">'.gmdate("i:s", $section6_graph_data[$i]['faults']).'</td>';
                    }
                    echo '</tr>';
                    echo '</table>';
                    echo '</td>';
                    echo '<td style="width:70px; border: 1px solid #fff;"></td>';
                    echo '</tr>';
                    echo '</table>';
                    echo '</div>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                if($section7 == 1) {
                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="margin-top: 10px; border: 1px solid #2e2e2e">';
                    echo '<div id="section7_graph" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                if($section8 == 1) {
                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="margin-top: 10px; border: 1px solid #2e2e2e">';
                    echo '<div id="section8_graph" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '</div>';

                    echo '<div class="page-break"></div>';

                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="height: 480px;width: 50%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section8_machine" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '<div style="height: 480px;width: 50%;float: left; border: 1px solid #2e2e2e">';
                    echo '<div id="section8_own" style="width: 100%; height: 460px;"></div>';
                    echo '</div>';
                    echo '</div>';

                    echo '<div class="page-break"></div>';

                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="width: 100%;border: 1px solid #2e2e2e">';

                    $problems_query = "SELECT * FROM {$tblReportingProblems} WHERE graph_date = '{$graph_date}' AND shift ='{$shift}' AND g_zone = 'ab'";
                    $problems_result = $db->query($problems_query);
                    $index = 1;
                    echo '<table id="ab_problems" width="100%" class="table table-striped table-bordered problem-table" data-zone="ab">';
                    echo '<thead>';
                    echo '<tr>';
                    echo '<th style="display: none;">id</th>';
                    echo '<th># <a class="btn btn-xs btn-danger add_new_row">+</a></th>';
                    echo '<th>Cat</th>';
                    echo '<th>Line Stop</th>';
                    echo '<th>Zone A&B Problems</th>';
                    echo '<th>Activity</th>';
                    echo '<th>Eval</th>';
                    echo '<th style="display: none;">g_zone</th>';
                    echo '<th style="display: none;">graph_date</th>';
                    echo '<th style="display: none;">shift</th>';
                    echo '</thead>';
                    echo '</tr>';

                    while($problem = mysqli_fetch_object($problems_result)) {
                        echo '<tr>';
                        echo '<td class="header-td" style="display: none;">'.$problem->id.'</td>';
                        echo '<td class="header-td">'.$index.'</td>';
                        echo '<td class="header-td">'.$problem->cat.'</td>';
                        echo '<td class="header-td">'.$problem->line_stop.'</td>';
                        echo '<td class="header-td">'.$problem->problems.'</td>';
                        echo '<td class="header-td">'.$problem->activity.'</td>';
                        echo '<td class="header-td">'.$problem->eval.'</td>';
                        echo '<td class="header-td" style="display: none;">ab</td>';
                        echo '<td class="header-td" style="display: none;">'.$graph_date.'</td>';
                        echo '<td class="header-td" style="display: none;">'.$shift.'</td>';
                        echo '</tr>';
                        $index ++;
                    }

                    if($index < 6) {
                        for($i=$index; $i<6; $i++) {
                            echo '<tr>';
                            echo '<td class="header-td" style="display: none;"></td>';
                            echo '<td class="header-td">'.$i.'</td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td"></td>';
                            echo '<td class="header-td" style="display: none;">ab</td>';
                            echo '<td class="header-td" style="display: none;">'.$graph_date.'</td>';
                            echo '<td class="header-td" style="display: none;">'.$shift.'</td>';
                            echo '</tr>';
                        }
                    }


                    echo '</table>';

                    echo '</div>';
                    echo '</div>';
                }

                echo '<div class="page-break"></div>';

                if($section9 == 1) {
                    if($page_index == "live") {
                        $section9_data = get_section9_all($graph_date, $shift);
                    } else {
                        $section9_data = get_section9_all($graph_date, $shift, 'history');
                    }

                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                    echo '<div style="margin-top: 10px; min-height:500px; border: 1px solid #2e2e2e">';

                    $andons = $section9_data['andons'];
                    $t_data = $section9_data['faults'];
                    $links = $section9_data['links'];

                    $actionDate = get_start_end_time($graph_date, $shift);
                    $startTime = $actionDate['start'];
                    $endTime = $actionDate['end'];
                    $from_datetime = $startTime;

                    echo '<table class="" style="border: 1px solid #2e2e2e; width: 100%;">';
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
                    echo "<td class='header-td' style='text-align: center;font-weight: bold;'>Total</td>";
                    echo "</tr>";

                    $t_total = array();

                    foreach($andons as $key=>$andon) {
                        echo "<tr>";
                        if($andon['background'] == "#f00")
                            echo "<td style='background-color: ".$andon['background']."; width:135px; font-weight:bold; color:#fff' class='header-td'>";
                        else
                            echo "<td style='background-color: ".$andon['background']."; width:135px; font-weight:bold; color:#000' class='header-td'>";
                        echo $andon['title'];
                        $total_fault_time = 0;
                        foreach ($times as $index=>$time) {

                            echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
                            $end_div_time = $time['start'];
                            $t_total[$key][$index] = 0;

                            foreach ($t_data as $datum) {

                                if($datum['title'] == $andon['title'] && strtotime($datum['datetime']) >= strtotime($time['start']) && strtotime($datum['datetime']) <= strtotime($time['end'])) {
                                    $color = $datum['color'];
                                    $img = $datum['img'];
                                    $total_fault_time += $datum['stop_time'];
                                    $t_total[$key][$index] += $datum['stop_time'];


                                    $time_def0 = strtotime($datum['datetime']) - strtotime($end_div_time);
                                    $width_0 = floor($time_def0 / 1800 * 100);

                                    if($width_0 > 50)
                                        $width_0 = $width_0 - 10;

                                    if($width_0 > 0)
                                        echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                                    $width = floor($datum['stop_time'] / 1800 * 100) + 1;

                                    if($width < 3)
                                        $width = 3;

                                    echo "<div class='fault-div2' style='width:".$width."%; height: 100%; float: left'><img src='/andon/images/".$img."' style='width: 100%;height: 20px;'></div>";


                                    $end_div_time = date("Y-m-d H:i:s", strtotime("+".$datum['stop_time']." seconds", strtotime($datum['datetime'])));
                                }
                            }

                            echo '</td>';
                        }

                        if($total_fault_time > 3600)
                            echo "<td class='header-td'>".gmdate("H:i:s", $total_fault_time)."</td>";
                        else
                            echo "<td class='header-td'>".gmdate("i:s",$total_fault_time)."</td>";
                        echo "</td>";

                        echo "</tr>";
                    }

                    echo "<tr>";
                    echo "<td class='header-td' style='background-color: #0e83cd;  color:#fff'>TOTAL</td>";
                    $tt = 0;
                    foreach($t_total[0] as $k=>$item) {
                        $t = 0;
                        foreach($t_total as $value){
                            $t += $value[$k];

                        }

                        if($t > 3600)
                            echo "<td class='header-td'>".gmdate("H:i:s", $t)."</td>";
                        else
                            echo "<td class='header-td'>".gmdate("i:s",$t)."</td>";


                        $tt += $t;

                    }

                    if($tt > 3600)
                        echo "<td class='header-td'>".gmdate("H:i:s", $tt)."</td>";
                    else
                        echo "<td class='header-td'>".gmdate("i:s",$tt)."</td>";


                    echo "</tr>";
                    echo '</table>';
                    echo '<div>';

                    echo '<div class="page-break"></div>';

                    echo '<div style="margin-top: 10px;">';
                    echo "<h4>Fault links</h4>";
                    echo '<table style="width: 100%;">';
                    echo '<tr>';
                    $i = 0;
                    foreach ($links as $link) {
                        if($i % 5 == 0)
                            echo '<tr>';
                        echo '<td class="header-td" style="padding: 20px; font-weight: bold">';
                        echo '<table style="width: 100%;">';
                        foreach ($link as $item) {
                            echo '<tr>';
                            echo '<td style="text-align: right;">'.$item['title'].'</td>';
                            echo '<td>'.$item['datetime'].'</td>';
                            echo '<td style="width: 30px;">';
                            echo '<div style="width: 100%; background-color: '.$item['color'].'; height: 100%; float: left">';
                            echo "<img src='/andon/images/".$item['img']."' style='width: 100%;height: 20px;'>";
                            echo '</div></td>';
                            echo '</tr>';
                        }
                        echo '</table>';
                        echo '</td>';

                        if($i % 5 == 4)
                            echo '</tr>';
                        $i++;
                    }
                    echo '</tr>';
                    echo '</table>';
                    echo '</div>';
                    echo '</div>';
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
<script src="../js/bootstrap.min.js"></script>
<script src="../js/bootstrap-datepicker.min.js"></script>
<script src="../js/custom.js"></script>
<script src="../assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="../assets/js/custom.js"></script>
<script src="../js/printThis.js"></script>
<script src="../js/jquery.tabledit.min.js"></script>

<script>
    $(document).ready(function(){

        if($("#section2_graph").length > 0) {
            var section2_data = '<?php echo $section2_data; ?>';
            var g_data2 = JSON.parse(section2_data);

            AmCharts.makeChart("section2_graph", {
                "type": "serial",
                "theme": "light",
                "valueAxes": [{
                    "id": "v1",
                    "title": "Line Stop & Reasons",
                    "titleFontSize": 20,
                    "position": "left",
                    "stackType": "regular",
                    "autoGridCount": false,
                    "labelFunction": function(value) {
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        return [hours,minutes,seconds].map(v => v < 10 ? "0" + v : v).filter((v,i) => v !== "00" || i > 0).join(":");
                    }
                }, {
                    "id": "v2",
                    "title": "OPR",
                    "gridAlpha": 0,
                    "position": "right",
                    "autoGridCount": false
                }],
                "graphs": [{
                    "id": "g3",
                    "valueAxis": "v1",
                    "lineColor": "#757a7b",
                    "fillColors": "#757a7b",
                    "fillAlphas": 1,
                    "type": "column",
                    "title": "FW Fault Time",
                    "valueField": "fw_faults",
                    "clustered": false,
                    "columnWidth": 0.3,
                    "balloonFunction": function(graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        return 'FW Fault Time<br /><b style="font-size: 130%">' + [hours,minutes,seconds].map(v => v < 10 ? "0" + v : v).filter((v,i) => v !== "00" || i > 0).join(":") + "</b>";
                    }
                }, {
                    "id": "g4",
                    "valueAxis": "v1",
                    "lineColor": "#e48f3a",
                    "fillColors": "#e48f3a",
                    "fillAlphas": 1,
                    "type": "column",
                    "title": "Own Fault Time",
                    "valueField": "own_faults",
                    "clustered": false,
                    "columnWidth": 0.3,
                    "balloonFunction": function(graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        return 'Own Fault Time<br /><b style="font-size: 130%">' + [hours,minutes,seconds].map(v => v < 10 ? "0" + v : v).filter((v,i) => v !== "00" || i > 0).join(":") + "</b>";
                    }
                }, {
                    "id": "g5",
                    "valueAxis": "v1",
                    "lineColor": "#3365a2",
                    "fillColors": "#3365a2",
                    "fillAlphas": 1,
                    "type": "column",
                    "title": "NW Fault Time",
                    "valueField": "nw_faults",
                    "clustered": false,
                    "columnWidth": 0.3,
                    "balloonFunction": function(graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        return 'NW Fault Time<br /><b style="font-size: 130%">' + [hours,minutes,seconds].map(v => v < 10 ? "0" + v : v).filter((v,i) => v !== "00" || i > 0).join(":") + "</b>";
                    }
                }, {
                    "id": "g1",
                    "valueAxis": "v2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#cc2513",
                    "type": "smoothedLine",
                    "title": "OPR",
                    "useLineColorForBulletBorder": true,
                    "valueField": "opr",
                    "balloonText": "[[title]]<br /><b style='font-size: 130%'>[[value]]</b>"
                },{
                    "valueAxis": "v2",
                    "title": "Target",
                    "balloonText": "[[title]]<br>97",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletBorderColor": "#FFFFFF",
                    "hideBulletsCount": 50,
                    "lineThickness": 1,
                    "lineColor": "#313131",
                    "valueField": "target"
                }],
                "chartCursor": {
                    "pan": true,
                    "cursorAlpha": 0,
                    "valueLineAlpha": 0.2
                },
                "categoryField": "date_time",
                "categoryAxis": {
                    "gridPosition": "start",
                    "dashLength": 1,
                    "gridAlpha": 0.4
                },
                "legend": {
                    "useGraphSettings": true,
                    "position": "top"
                },
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "export": {
                    "enabled": false
                },
                "dataProvider": g_data2
            });
        }

        var graph_date = $("#graph_date").val();
        var shift = $("#shift").val();
        var page_index = $("#page_index").val();

        if($("#section3_graph_1").length > 0) {
            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_sps_auto",
                    graph_date:graph_date,
                    page_index:page_index,
                    shift:shift
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                AmCharts.makeChart("section3_graph_1", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [
                        {
                            "text": "NW Issues",
                            "size": 15,
                            "color": "#47679b"
                        }
                    ],
                    "dataProvider": g_data,
                    "valueAxes": [{
                        "stackType": "regular",
                        "axisAlpha": 0.3,
                        "gridAlpha": 0,
                        "dashLength": 5
                    }],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "fillAlphas": 0.8,
                        "lineColor":'#989898',
                        "color": "#fff",
                        "lineAlpha": 0.3,
                        "type": "column",
                        "valueField": "total"
                    }, {
                        "fillAlphas": 0.8,
                        "lineColor":'#435b8d',
                        "lineAlpha": 0.3,
                        "type": "column",
                        "color": "#fff",
                        "valueField": "faults"
                    }],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "category",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": false
                    }

                });

            });


        }

        if($("#section3_graph_2").length > 0) {
            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_own_issues",
                    graph_date:graph_date,
                    page_index:page_index,
                    shift:shift
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                g_data[0].time = parseFloat(g_data[0].time);
                g_data[1].time = parseFloat(g_data[1].time);
                AmCharts.makeChart("section3_graph_2", {
                    "theme": "light",
                    "type": "serial",
                    "dataProvider": g_data,
                    "sortColumns": true,
                    "titles": [
                        {
                            "text": "Own Issues",
                            "size": 14,
                            "color":"#a36821"
                        }
                    ],
                    "valueAxes": [{
                        "id":"v1",
                        "position": "left",
                        "title": "Mins & Occurrences",
                        "stackType": "regular",
                    }, {
                        "id": "v2",
                        "gridAlpha": 0,
                        "position": "right",
                        "autoGridCount": false
                    }],
                    "startDuration": 1,
                    "graphs": [{
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.9,
                        "type": "column",
                        "clustered":false,
                        "columnWidth":0.7,
                        "valueField": "time",
                        "valueAxis": "v1",
                        "lineColor": "red",
                        "lineThickness": 2,
                        "fillColors":"grey",
                        "labelText": "[[value]]",
                        "labelPosition": "top",
                        "labelColorField":"time_color"
                    },{
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "clustered":true,
                        "columnWidth":0.5,
                        "valueField": "count",
                        "valueAxis": "v2",
                        "lineColor": "red",
                        "labelText": "[[value]]",
                        "labelPosition": "inside",
                        "labelColorField":"count_color"
                    },{
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "clustered":true,
                        "columnWidth":0.5,
                        "valueField": "yellow",
                        "valueAxis": "v2",
                        "labelText": "[[value]]",
                        "labelPosition": "inside",
                        "lineColor": "yellow"
                    }],
                    "plotAreaFillAlphas": 0.1,
                    "categoryField": "andon",
                    "categoryAxis": {
                        "gridPosition": "start"
                    },
                    "export": {
                        "enabled": false
                    }

                });

            });

            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_section3_nw",
                    graph_date:graph_date,
                    shift:shift,
                    reasons:"AGV,SPS"
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                var data = g_data.data;
                var trendLine = g_data.trend;
                AmCharts.makeChart( "section3_nw_tower", {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": data,
                    "titles": [
                        {
                            "text": "NW Issues Tower",
                            "size": 14,
                            "color":"#004ca3"
                        }
                    ],
                    "valueAxes": [ {
                        "axisAlpha": 0,
                        "gridAlpha": 0.1,
                        "position": "left"
                    } ],
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "<span style='color:[[color]]'>[[category]]</span><br><b>[[balloonValue]]</b>",
                        "colorField": "color",
                        "fillAlphas": 0.8,
                        "labelText": "[[balloonValue]]",
                        "lineColor": "#BBBBBB",
                        "openField": "open",
                        "type": "column",
                        "valueField": "close"
                    } ],
                    "trendLines": trendLine,
                    "columnWidth": 0.6,
                    "categoryField": "name",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "axisAlpha": 0,
                        "gridAlpha": 0.1
                    },
                    "export": {
                        "enabled": false
                    }
                } );

            });


            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_section3_nw",
                    graph_date:graph_date,
                    shift:shift,
                    reasons:"Machines,NW into Auto Zone"
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                var data = g_data.data;
                var trendLine = g_data.trend;
                AmCharts.makeChart( "section3_nw_auto", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [
                        {
                            "text": "NW Issues Auto",
                            "size": 14,
                            "color":"#004ca3"
                        }
                    ],
                    "dataProvider": data,
                    "valueAxes": [ {
                        "axisAlpha": 0,
                        "gridAlpha": 0.1,
                        "position": "left"
                    } ],
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "<span style='color:[[color]]'>[[category]]</span><br><b>[[balloonValue]]</b>",
                        "colorField": "color",
                        "fillAlphas": 0.8,
                        "labelText": "[[balloonValue]]",
                        "lineColor": "#BBBBBB",
                        "openField": "open",
                        "type": "column",
                        "valueField": "close"
                    } ],
                    "trendLines": trendLine,
                    "columnWidth": 0.6,
                    "categoryField": "name",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "axisAlpha": 0,
                        "gridAlpha": 0.1
                    },
                    "export": {
                        "enabled": false
                    }
                } );

            });

            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_section3_own_issues",
                    graph_date:graph_date,
                    shift:shift
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                var data = g_data.data;
                var trendLine = g_data.trend;
                AmCharts.makeChart( "section3_own", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [
                        {
                            "text": "OWN Issues Reasons",
                            "size": 14,
                            "color":"#ff0001"
                        }
                    ],
                    "dataProvider": data,
                    "valueAxes": [ {
                        "axisAlpha": 0,
                        "gridAlpha": 0.1,
                        "position": "left"
                    } ],
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "<span style='color:[[color]]'>[[category]]</span><br><b>[[balloonValue]]</b>",
                        "colorField": "color",
                        "fillAlphas": 0.8,
                        "labelText": "[[balloonValue]]",
                        "lineColor": "#BBBBBB",
                        "openField": "open",
                        "type": "column",
                        "valueField": "close"
                    } ],
                    "trendLines": trendLine,
                    "columnWidth": 0.6,
                    "categoryField": "name",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "axisAlpha": 0,
                        "gridAlpha": 0.1
                    },
                    "export": {
                        "enabled": false
                    }
                } );

            });

            $('.problem-table').Tabledit({
                url: 'zone_problems.php',
                columns: {
                    identifier: [0, 'id'],
                    editable: [[2, 'cat'], [3, 'line_stop'], [4, 'problems'], [5, 'activity'], [6, 'eval'], [7, 'g_zone'], [8, 'graph_date'], [9, 'shift']]
                },
                editmethod: 'post',
                restoreButton:false,
                onSuccess: function(data, textStatus, jqXHR) {
                    if(data.action == 'delete')
                    {
                        $('#'+data.id).remove();
                    }
                }

            });

            $(".add_new_row").on('click', function () {
                var table = $(this).closest('table');
                var table_id = table.attr('id');
                var zone = table.data('zone');
                $('#' + table_id + ' td:last').remove();
                $('#' + table_id + ' tr').each(function () {
                    $(this).find('td:last').remove();
                });

                var tr = '';
                tr += '<tr>';
                tr += '<td class="header-td" style="display: none;"></td>';
                tr += '<td class="header-td"></td>';
                tr += '<td class="header-td"></td>';
                tr += '<td class="header-td"></td>';
                tr += '<td class="header-td"></td>';
                tr += '<td class="header-td"></td>';
                tr += '<td class="header-td"></td>';
                tr += '<td class="header-td" style="display: none;">' + zone + '</td>';
                tr += '<td class="header-td" style="display: none;">' + graph_date + '</td>';
                tr += '<td class="header-td" style="display: none;">' + shift + '</td>';
                tr += '</tr>';

                $('#' + table_id + ' tbody').append(tr);

                $('#'+ table_id).Tabledit({
                    url: 'zone_problems.php',
                    columns: {
                        identifier: [0, 'id'],
                        editable: [[2, 'cat'], [3, 'line_stop'], [4, 'problems'], [5, 'activity'], [6, 'eval'], [7, 'g_zone'], [8, 'graph_date'], [9, 'shift']]
                    },
                    editmethod: 'post',
                    restoreButton:false,
                    onSuccess: function(data, textStatus, jqXHR) {
                        if(data.action == 'delete')
                        {
                            $('#'+data.id).remove();
                        }
                    }

                });
            });
        }

        if($("#section4_graph").length > 0) {
            var section4_data = '<?php echo $section4_data; ?>';
            var g_data = JSON.parse(section4_data);
            for(var i=0; i<g_data.length; i++) {
                if(i==0 || i==g_data.length-1){
                    g_data[i].ay = 0;
                }
                g_data[i].date = new Date(g_data[i].date);
            }

            AmCharts.makeChart("section4_graph", {
                "type": "serial",
                "theme": "light",
                "autoMarginOffset": 20,
                "dataDateFormat": "JJ:NN",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "graphs": [{
                    "id": "auto",
                    "lineColor": "#2684b5",
                    "bullet": "round",

                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "title": "Auto Zone",
                    "useLineColorForBulletBorder": true,
                    "valueField": "auto",
                    "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                },{
                    "id": "cold",
                    "lineColor": "#616161",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "title": "Cold Test",
                    "useLineColorForBulletBorder": true,
                    "valueField": "cold",
                    "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                },{
                    "id": "g2",
                    "lineColor": "#000",
                    "lineThickness": 2,
                    "title": "Zone D",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay"
                }],
                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0,
                    "title": "Auto & CT Output Pitch to D",
                    "position": "left",
                    "titleFontSize": 20

                }],
                "categoryField": "date",
                "categoryAxis": {
                    "minPeriod": "mm",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"
                },
                "dataProvider": g_data
            });


        }

        if($("#section5_graph").length > 0) {
            var section4_data = '<?php echo $section5_data; ?>';
            var g_data = JSON.parse(section4_data);
            for(var i=0; i<g_data.length; i++) {
                if(i==0 || i==g_data.length-1){
                    g_data[i].ay = 0;
                }
                g_data[i].date = new Date(g_data[i].date);
            }

            AmCharts.makeChart("section5_graph", {
                "type": "serial",
                "theme": "light",
                "autoMarginOffset": 20,
                "dataDateFormat": "JJ:NN",
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "graphs": [{
                    "id": "auto",
                    "lineColor": "#ce8637",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "title": "Zone C",
                    "useLineColorForBulletBorder": true,
                    "valueField": "cy",
                    "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                },{
                    "id": "cold",
                    "lineColor": "#323232",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "title": "ZoneA/B",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ab",
                    "balloonText": "<span style='font-size:18px;'>[[value]]</span>"
                },{
                    "id": "g2",
                    "lineColor": "#000",
                    "lineThickness": 2,
                    "title": "Zone D",
                    "useLineColorForBulletBorder": true,
                    "valueField": "ay"
                }],
                "valueAxes": [{
                    "id": "ValueAxis-1",
                    "axisAlpha": 0,
                    "title": "A&B and C Output Pitch to D",
                    "position": "left",
                    "titleFontSize": 20

                }],
                "categoryField": "date",
                "categoryAxis": {
                    "minPeriod": "mm",
                    "parseDates": true,
                    "dashLength": 1,
                    "minorGridEnabled": true,
                    "position": "bottom"
                },
                "dataProvider": g_data
            });


        }

        if($("#section6_graph").length > 0) {
            var section6_data = '<?php echo $section6_data; ?>';
            var g_data6 = JSON.parse(section6_data);

            AmCharts.makeChart("section6_graph", {
                "type": "serial",
                "theme": "light",
                "valueAxes": [{
                    "id": "v1",
                    "title": "A&B Line Stop",
                    "titleFontSize": 20,
                    "position": "left",
                    "stackType": "regular",
                    "autoGridCount": false,
                    "labelFunction": function(value) {
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        return [hours,minutes,seconds].map(v => v < 10 ? "0" + v : v).filter((v,i) => v !== "00" || i > 0).join(":");
                    }
                }, {
                    "id": "v2",
                    "title": "OPR",
                    "gridAlpha": 0,
                    "position": "right",
                    "autoGridCount": false
                }],
                "graphs": [{
                    "id": "g3",
                    "valueAxis": "v1",
                    "lineColor": "#314f83",
                    "fillColors": "#314f83",
                    "fillAlphas": 1,
                    "type": "column",
                    "title": "Fault Time",
                    "valueField": "faults",
                    "clustered": false,
                    "columnWidth": 0.6,
                    "balloonFunction": function(graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        return 'Fault Time<br /><b style="font-size: 130%">' + [hours,minutes,seconds].map(v => v < 10 ? "0" + v : v).filter((v,i) => v !== "00" || i > 0).join(":") + "</b>";
                    },
                    "labelText": "1",
                    "labelFunction" : function(graphDataItem, graph) {
                        var value = graphDataItem.values.value;
                        var hours = Math.floor(value / 3600);
                        value = value % 3600;
                        var minutes = Math.floor(value / 60);
                        var seconds = value % 60;
                        if(value > 3600)
                            return hours + ':'+minutes + ':' + seconds;
                        else
                            return minutes + ":" + seconds;
                    },
                    "labelPosition": "inside",
                    "color": "white"
                },{
                    "id": "g1",
                    "valueAxis": "v2",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletColor": "#FFFFFF",
                    "bulletSize": 5,
                    "hideBulletsCount": 50,
                    "lineThickness": 2,
                    "lineColor": "#cc2513",
                    "type": "smoothedLine",
                    "title": "OPR",
                    "useLineColorForBulletBorder": true,
                    "valueField": "opr",
                    "balloonText": "[[title]]<br /><b style='font-size: 130%'>[[value]]</b>"
                },{
                    "valueAxis": "v2",
                    "title": "Target",
                    "balloonText": "[[title]]<br>97",
                    "bullet": "round",
                    "bulletBorderAlpha": 1,
                    "bulletBorderColor": "#FFFFFF",
                    "hideBulletsCount": 50,
                    "lineThickness": 1,
                    "lineColor": "#313131",
                    "valueField": "target"
                }],
                "chartCursor": {
                    "pan": true,
                    "cursorAlpha": 0,
                    "valueLineAlpha": 0.2
                },
                "categoryField": "date_time",
                "categoryAxis": {
                    "gridPosition": "start",
                    "dashLength": 1,
                    "gridAlpha": 0.4
                },
                "legend": {
                    "useGraphSettings": true,
                    "position": "bottom"
                },
                "balloon": {
                    "borderThickness": 1,
                    "shadowAlpha": 0
                },
                "export": {
                    "enabled": false
                },
                "dataProvider": g_data6
            });
        }

        if($("#section7_graph").length > 0) {
            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_ab_own_issues",
                    graph_date:graph_date,
                    page_index:page_index,
                    shift:shift
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                g_data[0].time = parseFloat(g_data[0].time);
                g_data[1].time = parseFloat(g_data[1].time);

                AmCharts.makeChart("section7_graph", {
                    "theme": "light",
                    "type": "serial",
                    "dataProvider": g_data,
                    "sortColumns": true,
                    "titles": [
                        {
                            "text": "A&B Own Issues by Andon",
                            "size": 14,
                            "color":"#1f1f1f"
                        }
                    ],
                    "valueAxes": [{
                        "id":"v1",
                        "position": "left",
                        "title": "Mins & Occurrences",
                        "stackType": "regular",
                    }, {
                        "id": "v2",
                        "gridAlpha": 0,
                        "position": "right",
                        "autoGridCount": false
                    }],
                    "startDuration": 1,
                    "graphs": [{
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.9,
                        "type": "column",
                        "clustered":false,
                        "columnWidth":0.7,
                        "valueField": "time",
                        "valueAxis": "v1",
                        "lineColor": "red",
                        "lineThickness": 2,
                        "fillColors":"grey",
                        "labelText": "[[value]]",
                        "labelPosition": "top",
                        "labelColorField":"time_color"
                    },{
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "clustered":true,
                        "columnWidth":0.6,
                        "valueField": "count",
                        "valueAxis": "v2",
                        "lineColor": "red",
                        "labelText": "[[value]]",
                        "labelPosition": "inside",
                        "labelColorField":"count_color"
                    },{
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "clustered":true,
                        "columnWidth":0.6,
                        "valueField": "yellow",
                        "valueAxis": "v2",
                        "labelText": "[[value]]",
                        "labelPosition": "inside",
                        "lineColor": "yellow"
                    }],
                    "plotAreaFillAlphas": 0.1,
                    "categoryField": "andon",
                    "categoryAxis": {
                        "gridPosition": "start"
                    },
                    "export": {
                        "enabled": false
                    }

                });
            });
        }

        if($("#section8_graph").length > 0) {
            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_ab_machine_issues",
                    graph_date:graph_date,
                    page_index:page_index,
                    shift:shift
                }
            }).done(function (res) {
                var g_data = JSON.parse(res);
                AmCharts.makeChart("section8_graph", {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": g_data,
                    "valueAxes": [{
                        "stackType": "regular",
                        "axisAlpha": 0.3,
                        "gridAlpha": 0,
                        "dashLength": 5
                    }],
                    "graphs": [{
                        "balloonText": "<b>[[category]]</b><br><span style='font-size:14px'>[[description]]: <b>[[value]]</b></span>",
                        "fillAlphas": 0.8,
                        "lineColor":'#f00',
                        "labelText": "[[description]]\n[[value]]",
                        "color": "#fff",
                        "lineAlpha": 0.3,
                        "descriptionField": "m_0",
                        "type": "column",
                        "valueField": "m_val0"
                    }, {
                        "balloonText": "<b>[[category]]</b><br><span style='font-size:14px'>[[description]]: <b>[[value]]</b></span>",
                        "fillAlphas": 0.8,
                        "lineColor":'#435b8d',
                        "labelText": "[[description]]\n[[value]]",
                        "lineAlpha": 0.3,
                        "descriptionField": "m_1",
                        "type": "column",
                        "color": "#fff",
                        "valueField": "m_val1"
                    }, {
                        "balloonText": "<b>[[category]]</b><br><span style='font-size:14px'>[[description]]: <b>[[value]]</b></span>",
                        "fillAlphas": 0.8,
                        "lineColor":'#a29f00',
                        "labelText": "[[description]]\n[[value]]",
                        "lineAlpha": 0.3,
                        "descriptionField": "m_2",
                        "type": "column",
                        "color": "#fff",
                        "valueField": "m_val2"
                    }],
                    "categoryField": "andon",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "axisAlpha": 0,
                        "gridAlpha": 0,
                        "position": "left"
                    },
                    "export": {
                        "enabled": false
                    }

                });
            });


            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_section8_machine_issues",
                    graph_date:graph_date,
                    shift:shift
                }
            }).done(function (res) {
                //console.log(res);
                var g_data = JSON.parse(res);
                var data = g_data.data;
                var trendLine = g_data.trend;
                AmCharts.makeChart( "section8_machine", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [
                        {
                            "text": "Machine Issues Reason",
                            "size": 14,
                            "color":"#ff0001"
                        }
                    ],
                    "dataProvider": data,
                    "valueAxes": [ {
                        "axisAlpha": 0,
                        "gridAlpha": 0.1,
                        "position": "left"
                    } ],
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "<span style='color:[[color]]'>[[category]]</span><br><b>[[balloonValue]]</b>",
                        "colorField": "color",
                        "fillAlphas": 0.8,
                        "labelText": "[[balloonValue]]",
                        "lineColor": "#BBBBBB",
                        "openField": "open",
                        "type": "column",
                        "valueField": "close"
                    } ],
                    "trendLines": trendLine,
                    "columnWidth": 0.6,
                    "categoryField": "name",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "axisAlpha": 0,
                        "gridAlpha": 0.1
                    },
                    "export": {
                        "enabled": false
                    }
                } );

            });


            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: {
                    action:"get_section8_own_issues",
                    graph_date:graph_date,
                    shift:shift
                }
            }).done(function (res) {

                var g_data = JSON.parse(res);
                var data = g_data.data;
                var trendLine = g_data.trend;
                AmCharts.makeChart( "section8_own", {
                    "type": "serial",
                    "theme": "light",
                    "titles": [
                        {
                            "text": "Own Issues Reason",
                            "size": 14,
                            "color":"#ff6400"
                        }
                    ],
                    "dataProvider": data,
                    "valueAxes": [ {
                        "axisAlpha": 0,
                        "gridAlpha": 0.1,
                        "position": "left"
                    } ],
                    "startDuration": 1,
                    "graphs": [ {
                        "balloonText": "<span style='color:[[color]]'>[[category]]</span><br><b>[[balloonValue]]</b>",
                        "colorField": "color",
                        "fillAlphas": 0.8,
                        "labelText": "[[balloonValue]]",
                        "lineColor": "#bb1100",
                        "openField": "open",
                        "type": "column",
                        "valueField": "close"
                    } ],
                    "trendLines": trendLine,
                    "columnWidth": 0.6,
                    "categoryField": "name",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "axisAlpha": 0,
                        "gridAlpha": 0.1
                    },
                    "export": {
                        "enabled": false
                    }
                } );

            });
        }

        $("#export_pdf").on('click', function () {
            $("#export_section").printThis({
                importCSS: false,
                loadCSS: "andon/css/report_pdf.css",
                printContainer: false,
            });
        });


    });
</script>
</html>

