<?php
require_once("../config/config.php");
require_once("../functions.php");
$page_name = "Reporting";
if ($todayWeek == 5) {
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

if (!isset($_POST['select_report'])) {
    echo '<h2>Did not select report!</h2>';
    exit;
}

//GET Andons and Machines
$report = $_POST['select_report'];
$query = "SELECT * FROM {$tblNewReports} WHERE id = {$report}";
$result = $db->query($query);
$row = mysqli_fetch_object($result);
$a_machines = explode(",", $row->andons_machines);
$report_name = $row->report_name;

$show_minor_fault = $row->show_minor_fault;

//Get Date Range
$date_range = 'current_shift';
if ($_POST['select_date'])
    $date_range = $_POST['select_date'];

switch ($date_range) {
    case "current_shift":
        $shift = $live_shift;
        $r_date = $live_date;
        break;
    case "day_report":
        $shift = "both_shift";
        $r_date = convert_date_string($_POST['report_date']);
        break;
    case "week_report":
        $shift = $_POST['select_shift'];
        $date_strings = explode(" to ", $_POST['week_report_picker']);
        $r_date = convert_date_string($date_strings[0]) . "to" . convert_date_string($date_strings[1]);
        break;
    case "month_report":
        $shift = $_POST['select_shift'];
        $date_strings = explode("-", $_POST['month_report_picker']);
        $last_date = date("Y-m-t", strtotime($date_strings[1] . "-" . $date_strings[0] . "-01"));
        $r_date = $date_strings[1] . "-" . $date_strings[0] . "-01to" . $last_date;
        break;
    case "custom_report":
        $shift = $_POST['select_shift'];
        $r_date = convert_date_string($_POST['report_start_date']) . "to" . convert_date_string($_POST['report_end_date']);
        break;
    default:
        $shift = $live_shift;
        $r_date = $live_date;
        break;
}

//Include zone and combo
$include_zone = $row->include_zone;
$include_combo = $row->include_combo;

//Get Combo options
$nw_auto = $row->nw_auto;
$nw_sps = $row->nw_sps;
$nw_total = $row->nw_total;
$own_zones = $row->own_zones;

$combo_show_time = $row->combo_show_time;
$combo_show_occurrence = $row->combo_show_occurrence;
$combo_time_graph_type = $row->combo_time_graph_type;
$combo_occurrence_graph_type = $row->combo_occurrence_graph_type;
if ($row->combo_machines != "" && $row->combo_machines != null)
    $combo_machines = explode(",", $row->combo_machines);
else
    $combo_machines = array();


//Get Zones options
$report_zones = explode(",", $row->zones);

$zone_list_view = $row->zone_list_view;
$zone_show_time = $row->zone_show_time;
$zone_show_occurrence = $row->zone_show_occurrence;
$zone_time_graph_type = $row->zone_time_graph_type;
$zone_occurrence_graph_type = $row->zone_occurrence_graph_type;
$zone_graph_type = $row->zone_graph_type;


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name; ?></title>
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
    <script src="../js/amcharts/pie.js"></script>
    <script src="../js/amcharts/serial.js"></script>
    <script src="../js/amcharts/themes/light.js"></script>

    <link rel="stylesheet" href="../css/font-awesome.css">
    <link rel="stylesheet" href="../assets/css/jquery.mCustomScrollbar.min.css"/>
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="../assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="../assets/img/favicon.png"/>

</head>

<body>
<div class="page-wrapper chiller-theme">
    <?php
    include('menu.php');
    ?>
    <!-- sidebar-wrapper  -->
    <main class="page-content">
        <div class="container-fluid">
            <div class="row">
                <?php
                require_once('header.php');
                ?>
            </div>

            <div class="row">
                <div class="col-md-offset-2 col-md-8">
                    <h2 style="text-align: center;text-transform: uppercase">
                        <?php
                        echo $report_name;
                        echo ',&nbsp;&nbsp;&nbsp;';
                        echo str_replace("_", " ", $date_range) . ", ";
                        $d_strings = explode("to", $r_date);
                        if (isset($d_strings[0]))
                            echo convert_date_string($d_strings[0]);
                        if (isset($d_strings[1])) {
                            echo " ~ ";
                            echo convert_date_string($d_strings[1]);
                        }

                        echo ", ";

                        echo str_replace("_", " ", $shift);
                        ?>
                    </h2>
                </div>
                <div class="col-md-2" style="text-align: right;padding-top: 10px; display: ">
                    <button class="btn btn-primary" id="export_pdf">Print PDF</button>
                </div>
            </div>
            <?php
            echo '<form method="post" id="graph_form">';
            echo '<input type="hidden" id="shift" name="shift" value="' . $shift . '">';
            echo '<input type="hidden" id="date_range" name="date_range" value="' . $date_range . '">';
            echo '<input type="hidden" id="r_date" name="r_date" value="' . $r_date . '">';
            echo '<input type="hidden" id="zones" name="zones" value="' . implode(",", $report_zones) . '">';
            echo '<input type="hidden" id="nw_auto" name="nw_auto" value="' . $nw_auto . '">';
            echo '<input type="hidden" id="nw_sps" name="nw_sps" value="' . $nw_sps . '">';
            echo '<input type="hidden" id="nw_total" name="nw_total" value="' . $nw_total . '">';
            echo '<input type="hidden" id="own_zones" name="own_zones" value="' . $own_zones . '">';

            echo '<input type="hidden" id="show_minor_fault" name="show_minor_fault" value="' . $show_minor_fault . '">';

            echo '<input type="hidden" id="zone_show_time" name="zone_show_time" value="' . $zone_show_time . '">';
            echo '<input type="hidden" id="zone_show_occurrence" name="zone_show_occurrence" value="' . $zone_show_occurrence . '">';
            echo '<input type="hidden" id="zone_time_graph_type" name="zone_time_graph_type" value="' . $zone_time_graph_type . '">';
            echo '<input type="hidden" id="zone_occurrence_graph_type" name="zone_occurrence_graph_type" value="' . $zone_occurrence_graph_type . '">';
            echo '<input type="hidden" id="zone_graph_type" name="zone_graph_type" value="' . $zone_graph_type . '">';

            echo '<input type="hidden" id="combo_show_time" name="combo_show_time" value="' . $combo_show_time . '">';
            echo '<input type="hidden" id="combo_show_occurrence" name="combo_show_occurrence" value="' . $combo_show_occurrence . '">';
            echo '<input type="hidden" id="combo_time_graph_type" name="combo_time_graph_type" value="' . $combo_time_graph_type . '">';
            echo '<input type="hidden" id="combo_occurrence_graph_type" name="combo_occurrence_graph_type" value="' . $combo_occurrence_graph_type . '">';

            echo '<input type="hidden" id="combo_machines" name="combo_machines" value="' . implode(",", $combo_machines) . '">';

            echo '<input type="hidden" id="action" name="action" value="">';
            echo "</form>";
            ?>
            <div class="row" id="export_section" style="margin-bottom: 20px;">
                <?php
                //================Combo Section
                if ($include_combo == 1) {

                    if ($nw_auto != "" || $nw_sps != "" || $nw_total != "" || $own_zones != "") {
                        echo "<div class='col-md-12'>";
                        echo "<h3 style='text-align: center;'>Combo Report</h3>";
                        echo "<div class='' style='width: 100%; height: 480px;' id='combo_graph'></div>";
                        echo "</div>";

                        if ($combo_show_time == 1) {
                            echo '<div class="col-md-6">';
                            echo '<h4>Fault time percentage by date</h4>';
                            echo '<div id="combo_show_time_graph" style="width: 100%; height: 400px;"></div>';
                            echo '</div>';
                        }

                        if ($combo_show_occurrence == 1) {
                            echo '<div class="col-md-6">';
                            echo '<h4>Fault occurrence percentage by date</h4>';
                            echo '<div id="combo_show_occurrence_graph" style="width: 100%; height: 400px;"></div>';
                            echo '</div>';
                        }
                        echo '<div class="col-md-12 page-break"></div>';
                    }

                    if (count($combo_machines) > 0) {
                        echo "<div class='col-md-12' style='padding-top: 20px;'>";
                        echo "<h3 style='text-align: center;'>Machine Report</h3>";

                        if (count($combo_machines) > 1) {
                            echo "<div class='col-md-12'>";
                            echo "<h4>Machines Overview</h4>";
                            echo "<div style='height: 480px;' class='graph' id='machine_overview_graph' data-machines='" . implode(",", $combo_machines) . "'></div>";
                            echo "</div>";
                            if ($combo_show_time == 1) {
                                echo '<div class="col-md-6">';
                                echo '<h4>Fault time percentage by date</h4>';
                                echo '<div id="machines_time_overview_graph" style="width: 100%; height: 400px;"></div>';
                                echo '</div>';
                            }

                            if ($combo_show_occurrence == 1) {
                                echo '<div class="col-md-6">';
                                echo '<h4>Fault occurrence percentage by date</h4>';
                                echo '<div id="machines_occurrence_overview_graph" style="width: 100%; height: 400px;"></div>';
                                echo '</div>';
                            }

                            $combo_machines = sort_combo_machines($combo_machines, $date_range, $shift, $r_date);
                        }

                        echo '<div class="page-break"></div>';

                        foreach ($combo_machines as $machine) {
                            echo "<div class='col-md-12'>";
                            echo "<h4>" . $machine . "</h4>";
                            echo "<div class='combo-machine-graph graph' style='height: 480px;' id='" . $machine . "_graph' data-machine='" . $machine . "'></div>";
                            echo "</div>";

                            if ($combo_show_time == 1) {
                                echo '<div class="col-md-6">';
                                echo '<h4>Fault time percentage by date</h4>';
                                echo '<div id="' . $machine . '_time_graph" style="width: 100%; height: 400px;"></div>';
                                echo '</div>';
                            }

                            if ($combo_show_occurrence == 1) {
                                echo '<div class="col-md-6">';
                                echo '<h4>Fault occurrence percentage by date</h4>';
                                echo '<div id="' . $machine . '_occurrence_graph" style="width: 100%; height: 400px;"></div>';
                                echo '</div>';
                            }
                            echo '<div class="page-break"></div>';
                        }
                        echo "</div>";
                    }

                }

                if ($include_zone == 1) {
                    //================Zones Sections
                    foreach ($report_zones as $zone) {
                        if ($zone == 'ab')
                            $zone_str = 'a&b';
                        else
                            $zone_str = $zone;


                        echo "<div class='col-md-12'>";
                        echo "<h3 style='text-align: center;'>Zone " . strtoupper($zone_str) . " Report</h3>";
                        echo "<div class='zone-report graph' style='height: 480px;' data-zone='" . $zone_str . "' id='zone_" . $zone . "_graph'></div>";

                        if ($zone_show_time == 1) {
                            echo '<div class="col-md-6">';
                            echo '<h4>Fault Time Percentage</h4>';
                            echo '<div class="zone-show-time" id="zone_' . $zone . '_time_graph" style="width: 100%; height: 400px;"></div>';
                            echo '</div>';
                        }

                        if ($zone_show_occurrence == 1) {
                            echo '<div class="col-md-6">';
                            echo '<h4>Fault Amount Percentage</h4>';
                            echo '<div class="zone-show-occurrence" id="zone_' . $zone . '_occurrence_graph" style="width: 100%; height: 400px;"></div>';
                            echo '</div>';
                        }

                        echo '<div class="page-break"></div>';

                        if ($zone_list_view == 0) {
                            echo "<div class='col-md-6'>";
                            echo "<div class='zone-pie-report' style='width: 100%; height: 480px;' data-zone='" . $zone_str . "' id='zone_" . $zone . "_pie'></div>";
                            echo "</div>";
                            echo "<div class='col-md-6'>";
                            get_zone_fault_list($zone, $shift, $date_range, $r_date);
                            echo "</div>";
                        } else {
                            echo "<div class='col-md-12'>";
                            echo "<div class='zone-pie-report' style='width: 100%; height: 480px;' data-zone='" . $zone_str . "' id='zone_" . $zone . "_pie'></div>";
                            echo "</div>";
                        }

                        echo "</div>";

                        echo '<div class="col-md-12 page-break"></div>';
                    }
                }

                //================Andon/Machines Section
                if (count($a_machines) > 0) {

                    foreach ($a_machines as $a_machine) {
                        $items = array_filter($g_andons_machines, function ($ar) use ($a_machine) {
                            return ($ar['title'] == $a_machine);
                        });

                        foreach ($items as $item) {

                            echo '<div class="col-md-12" style="margin-top: 20px;"><h3 style="font-weight: bold;text-align: center;font-style: italic;">' . $item['title'] . '</h3></div>';
                            if ($item['machine'] == "") { //Andon
                                //Bar Chart
                                echo '<div class="col-md-12" style="padding: 10px; border: 1px solid #535353;">';
                                echo '<div style="height: 450px;" class="andon-graph graph" id="andon_graph_' . $item['id'] . '"></div>';
                                echo '</div>';

                                echo '<div class="col-md-12 page-break"></div>';

                                //Pie Chart
                                echo '<div class="col-md-6">';

                                echo '<div class="col-md-12" style=" margin-top:10px;padding: 10px; border: 1px solid #535353;">';
                                echo '<h4 style="text-align: center; font-weight: bold;font-style: italic;">Reason for Line Stop</h4>';
                                echo '<div style="width:100%; height: 360px;" class="stop-reason" id="stop_reason_' . $item['id'] . '"></div>';
                                echo '</div>';
                                echo '<div class="col-md-12" style="text-align: center; font-weight: bold;font-size: 22px;">PDCA</div>';
                                echo "</div>";

                            } else { //Machine
                                //Bar Chart
                                echo '<div class="col-md-12" style="padding: 10px; border: 1px solid #535353;">';
                                echo '<div style="height: 450px;" class="machine-graph graph" id="machine_graph_' . $item['id'] . '"></div>';
                                echo '</div>';

                                //Pie Chart for Reasons for Machine Fails
                                echo '<div class="col-md-4" style=" margin-top:10px;padding: 10px; border: 1px solid #535353;">';
                                echo '<h4 style="text-align: center; font-weight: bold;font-style: italic;">Reasons for Machine Fails</h4>';
                                echo '<div style="width:100%; min-height: 300px;" class="machine-stop-graph" id="machine_stop_graph_' . $item['id'] . '" data-machine="' . $item['id'] . '"></div>';
                                echo '</div>';

                                //Bar Chart for Tightening Fails by Type
                                echo '<div class="col-md-4" style=" margin-top:10px;padding: 10px; border: 1px solid #535353;">';
                                echo '<h4 style="text-align: center; font-weight: bold;font-style: italic;">Tightening Fails by Type</h4>';
                                echo '<div style="width:100%; min-height: 300px;" class="fault_bar_graph" id="machine_fault_values_graph_' . $item['id'] . '" data-machine="' . $item['id'] . '"></div>';
                                echo '</div>';

                                //Bar Chart for Tightening Fails by Axis
                                echo '<div class="col-md-4" style=" margin-top:10px;padding: 10px; border: 1px solid #535353;">';
                                echo '<h4 style="text-align: center; font-weight: bold;font-style: italic;">Tightening Fails by Axis</h4>';
                                echo '<div style="width:100%; min-height: 300px;" class="fault_bar_graph" id="axis_values_graph_' . $item['id'] . '" data-machine="' . $item['id'] . '"></div>';
                                echo '</div>';

                                echo '<div class="col-md-12 page-break"></div>';
                                //Pie Chart for Pakayoke Fails
                                echo '<div class="col-md-6">';
                                echo '<div class="col-md-12" style=" margin-top:10px;padding: 10px; border: 1px solid #535353;">';
                                echo '<h4 style="text-align: center; font-weight: bold;font-style: italic;">Pakayoke Fails by Type</h4>';
                                echo '<div style="min-height: 300px;" class="fault_bar_graph graph" id="other_values_graph_' . $item['id'] . '" data-machine="' . $item['id'] . '"></div>';
                                echo "</div>";
                                echo '<div class="col-md-12" style="text-align: center; font-weight: bold;font-size: 22px;">PDCA</div>';
                                echo '</div>';
                            }

                            //Action Taken
                            echo '<div class="col-md-6">';
                            echo '<h4 style="text-align: center; font-weight: bold;font-style: italic;">Action Taken</h4>';
                            $actions_take = get_actions_take($date_range, $shift, $r_date, $item['name'], $show_minor_fault, $item['zone']);

                            echo "<table class='table table-bordered table-striped'>";
                            echo "<thead>";
                            echo "<tr>";
                            echo "<th>When</th>";
                            echo "<th>Reason</th>";
                            echo "<th>Time</th>";
                            echo "<th>Description</th>";
                            echo "<th>Action Taken</th>";
                            echo "</tr>";
                            echo "</thead>";
                            echo "<tbody>";
                            if (count($actions_take) > 0) {
                                foreach ($actions_take as $fault) {
                                    echo "<tr>";
                                    echo "<td>" . $fault['when'] . "</td>";
                                    echo "<td>" . $fault['reason'] . "</td>";
                                    echo "<td>" . $fault['time'] . "</td>";
                                    echo "<td>" . $fault['description'] . "</td>";
                                    echo "<td>" . $fault['action_take'] . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No Action Taken</td></tr>";
                            }
                            echo "</tbody>";
                            echo "</table>";
                            echo '</div>';
                            echo '<div class="col-md-12 page-break"></div>';
                        }
                    }
                } else {
                    echo '<h1 style="text-align: center">No selected Andon and Machine.</h1>';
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
    $(document).ready(function () {

        $("#export_pdf").on('click', function () {
            $("#export_section").printThis({
                importCSS: false,
                loadCSS: "andon/css/report_pdf.css",
                printContainer: true
            });
        });

        draw_combo_graph();

        $(".zone-report").each(function () {
            var zone = $(this).data('zone');
            draw_zone_fault_graph(zone);
        });

        $(".combo-machine-graph").each(function () {
            var machine = $(this).data('machine');
            draw_own_machine_graph(machine);
        });

        if ($("#machine_overview_graph").length > 0) {
            draw_machine_overview_graph();
        }

        $(".zone-pie-report").each(function () {
            var zone = $(this).data('zone');
            draw_zone_pie_graph(zone);
        });

        $(".andon-graph").each(function () {
            var andon_number = $(this).attr('id').replace("andon_graph_", "");
            draw_andon_graph(andon_number);

        });

        $(".stop-reason").each(function () {
            var andon_number = $(this).attr('id').replace("stop_reason_", "");
            draw_stop_reason_graph(andon_number, 'andon');

        });

        $(".machine-graph").each(function () {
            var machine_number = $(this).attr('id').replace("machine_graph_", "");
            draw_machine_graph(machine_number)

        });

        $(".machine-stop-graph").each(function () {
            var machine_number = $(this).attr('id').replace("machine_stop_graph_", "");
            draw_stop_reason_graph(machine_number, 'machine');
        });

        $(".fault_bar_graph").each(function () {
            var id = $(this).data('machine');
            var graph_kind = $(this).attr('id').replace("_graph_" + id, "");
            draw_machine_fault_graph(id, graph_kind);
        });


    });

    function draw_andon_graph(andon_number) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {
                action: 'get_andon_fault_graph',
                date_range: date_range,
                shift: shift,
                r_date: r_date,
                andon_number: andon_number
            }
        }).done(function (data) {
            var graph_data = JSON.parse(data);
            if (date_range == "current_shift" || date_range == "day_report") {
                AmCharts.makeChart("andon_graph_" + andon_number, {
                    "theme": "light",
                    "type": "serial",
                    "dataProvider": graph_data,
                    "sortColumns": true,
                    "valueAxes": [{
                        "id": "v1",
                        "position": "left",
                        "stackType": "regular"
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
                        "clustered": false,
                        "columnWidth": 0.7,
                        "valueField": "red_time",
                        "valueAxis": "v1",
                        "lineColor": "red",
                        "lineThickness": 2,
                        "fillColors": "grey",
                        "labelText": "[[value]]",
                        "labelPosition": "top",
                        "labelColorField": "time_color"
                    }, {
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "clustered": true,
                        "columnWidth": 0.6,
                        "valueField": "red_count",
                        "valueAxis": "v2",
                        "lineColor": "red",
                        "labelText": "[[value]]",
                        "labelPosition": "inside",
                        "labelColorField": "count_color"
                    }, {
                        "fillAlphas": 0.9,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "clustered": true,
                        "columnWidth": 0.6,
                        "valueField": "yellow_count",
                        "valueAxis": "v2",
                        "labelText": "[[value]]",
                        "labelPosition": "inside",
                        "lineColor": "yellow"
                    }],
                    "plotAreaFillAlphas": 0.1,
                    "categoryField": "time",
                    "categoryAxis": {
                        "gridPosition": "start"
                    },
                    "export": {
                        "enabled": true
                    }

                });

            } else {
                if (shift != "both_shift") {

                    AmCharts.makeChart("andon_graph_" + andon_number, {
                        "theme": "light",
                        "type": "serial",
                        "dataProvider": graph_data,
                        "sortColumns": true,
                        "valueAxes": [{
                            "id": "v1",
                            "position": "left",
                            "stackType": "regular"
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
                            "clustered": false,
                            "columnWidth": 0.7,
                            "valueField": "red_time",
                            "valueAxis": "v1",
                            "lineColor": "red",
                            "lineThickness": 2,
                            "fillColors": "grey",
                            "labelText": "[[value]]",
                            "labelPosition": "top",
                            "labelColorField": "time_color"
                        }, {
                            "fillAlphas": 0.9,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "clustered": true,
                            "columnWidth": 0.6,
                            "valueField": "red_count",
                            "valueAxis": "v2",
                            "lineColor": "red",
                            "labelText": "[[value]]",
                            "labelPosition": "inside",
                            "labelColorField": "count_color"
                        }, {
                            "fillAlphas": 0.9,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "clustered": true,
                            "columnWidth": 0.6,
                            "valueField": "yellow_count",
                            "valueAxis": "v2",
                            "labelText": "[[value]]",
                            "labelPosition": "inside",
                            "lineColor": "yellow"
                        }],
                        "plotAreaFillAlphas": 0.1,
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start"
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
                else {
                    var guides = [];
                    var label = "";
                    for (var i = 0; i < graph_data.length; i++) {
                        var next = i + 1;
                        if (graph_data[i].date.includes("-")) {
                            var date_string = graph_data[i].date.split("-");
                            label = date_string[2] + "-" + date_string[1] + "-" + date_string[0];
                        } else {
                            label = graph_data[i].date;
                        }

                        if (graph_data[i].name.includes('shift1')) {
                            guides.push({
                                "category": graph_data[i].category,
                                "toCategory": graph_data[next].category,
                                "lineAlpha": 0.5,
                                "tickLength": 30,
                                "expand": true,
                                "label": label
                            });
                        }
                    }

                    AmCharts.makeChart("andon_graph_" + andon_number, {
                        "theme": "light",
                        "type": "serial",
                        "dataProvider": graph_data,
                        "sortColumns": true,
                        "valueAxes": [{
                            "id": "v1",
                            "position": "left",
                            "stackType": "regular"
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
                            "clustered": false,
                            "columnWidth": 0.7,
                            "valueField": "red_time",
                            "valueAxis": "v1",
                            "lineColor": "red",
                            "lineThickness": 2,
                            "fillColors": "grey",
                            "labelText": "[[value]]",
                            "labelPosition": "top",
                            "labelColorField": "time_color"
                        }, {
                            "fillAlphas": 0.9,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "clustered": true,
                            "columnWidth": 0.6,
                            "valueField": "red_count",
                            "valueAxis": "v2",
                            "lineColor": "red",
                            "labelText": "[[value]]",
                            "labelPosition": "inside",
                            "labelColorField": "count_color"
                        }, {
                            "fillAlphas": 0.9,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "clustered": true,
                            "columnWidth": 0.6,
                            "valueField": "yellow_count",
                            "valueAxis": "v2",
                            "labelText": "[[value]]",
                            "labelPosition": "inside",
                            "lineColor": "yellow"
                        }],
                        "plotAreaFillAlphas": 0.1,
                        "categoryField": "category",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "guides": guides,
                            "labelFunction": function (label, item) {
                                return item.dataContext.quarter;
                            }
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
            }
        });
    }

    function draw_stop_reason_graph(id, kind) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();
        var graph_div = "stop_reason_" + id;
        var show_minor_fault = $("#show_minor_fault").val();

        if (kind == "machine") {
            graph_div = "machine_stop_graph_" + id
        }

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {
                action: 'get_stop_reason_graph',
                date_range: date_range,
                shift: shift,
                r_date: r_date,
                id: id,
                show_minor_fault: show_minor_fault
            }
        }).done(function (data) {
            var graph_data = JSON.parse(data);
            AmCharts.makeChart(graph_div, {
                "type": "pie",
                "theme": "none",
                "dataProvider": graph_data,
                "valueField": "counts",
                "titleField": "reason",
                "balloon": {
                    "fixedPosition": true
                },
                "export": {
                    "enabled": true
                }
            });
        });
    }

    function draw_machine_graph(machine_number) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {
                action: 'get_machine_fault_graph',
                date_range: date_range,
                shift: shift,
                r_date: r_date,
                machine_number: machine_number
            }
        }).done(function (data) {
            graph_data = JSON.parse(data);

            if (date_range == "current_shift" || date_range == "day_report") {
                AmCharts.makeChart("machine_graph_" + machine_number, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": graph_data,
                    "valueAxes": [{
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    }],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "stops",
                        "lineColor": "red"
                    }],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": true
                    }

                });
            } else {
                if (shift != "both_shift") {
                    AmCharts.makeChart("machine_graph_" + machine_number, {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "stops",
                            "lineColor": "red"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "date",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
                else {
                    var guides = [];
                    var label = "";
                    for (var i = 0; i < graph_data.length; i++) {
                        var next = i + 1;
                        if (graph_data[i].date.includes("-")) {
                            var date_string = graph_data[i].date.split("-");
                            label = date_string[2] + "-" + date_string[1] + "-" + date_string[0];
                        } else {
                            label = graph_data[i].date;
                        }

                        if (graph_data[i].name.includes('shift1')) {
                            guides.push({
                                "category": graph_data[i].category,
                                "toCategory": graph_data[next].category,
                                "lineAlpha": 0.5,
                                "tickLength": 30,
                                "expand": true,
                                "label": label
                            });
                        }
                    }

                    AmCharts.makeChart("machine_graph_" + machine_number, {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": graph_data,
                        "valueAxes": [{
                            "stackType": "3d",
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "fillColorsField": "color",
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "stops",
                            "lineColor": "#fa0136"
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
                            "tickLength": 20,
                            "guides": guides,
                            "labelFunction": function (label, item) {
                                return item.dataContext.quarter;
                            }
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
            }


        });
    }

    function draw_machine_fault_graph(id, graph_kind) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();
        var show_minor_fault = $("#show_minor_fault").val();
        var g_div = graph_kind + "_graph_" + id;
        var labelRotation = 0;
        if(graph_kind == "machine_fault_values")
            labelRotation = 45;

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {
                action: 'machine_fault_box_graph',
                date_range: date_range,
                shift: shift,
                r_date: r_date,
                graph_kind: graph_kind,
                id: id,
                show_minor_fault: show_minor_fault
            }
        }).done(function (data) {
            //console.log(data)
            var graph_data = JSON.parse(data);
            AmCharts.makeChart(g_div, {
                "type": "serial",
                "theme": "light",
                "dataProvider": graph_data,
                "valueAxes": [{
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                }],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [{
                    "balloonText": "[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "counts",
                    "lineColor": "#007ee9"
                }],
                "chartCursor": {
                    "categoryBalloonEnabled": false,
                    "cursorAlpha": 0,
                    "zoomable": false
                },
                "categoryField": "reason",
                "categoryAxis": {
                    "gridPosition": "start",
                    "gridAlpha": 0,
                    "tickPosition": "start",
                    "tickLength": 20,
                    "labelRotation": labelRotation
                },
                "export": {
                    "enabled": true
                }
            });
        });
    }

    function draw_combo_graph() {
        var form = $("#graph_form");
        $("#action").val("get_combo_report");
        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: form.serialize()
        }).done(function (data) {
            var graph_data = JSON.parse(data);

            AmCharts.makeChart("combo_graph", {
                "theme": "light",
                "type": "serial",
                "dataProvider": graph_data,
                "sortColumns": true,

                "valueAxes": [{
                    "id": "v1",
                    "position": "left",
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
                    "clustered": false,
                    "columnWidth": 0.7,
                    "valueField": "stop_time",
                    "valueAxis": "v1",
                    "lineColor": "red",
                    "lineThickness": 2,
                    "fillColors": "grey",
                    "labelText": "[[value]]",
                    "labelPosition": "top",
                    "labelColorField": "time_color"
                }, {
                    "fillAlphas": 0.9,
                    "lineAlpha": 0.2,
                    "type": "column",
                    "clustered": true,
                    "columnWidth": 0.5,
                    "valueField": "faults",
                    "valueAxis": "v2",
                    "lineColor": "red",
                    "labelText": "[[value]]",
                    "labelPosition": "inside",
                    "labelColorField": "count_color"
                }],
                "plotAreaFillAlphas": 0.1,
                "categoryField": "category",
                "categoryAxis": {
                    "gridPosition": "start"
                },
                "export": {
                    "enabled": true
                }

            });

            //Combo Time %
            var combo_show_time = $("#combo_show_time").val();
            var combo_show_occurrence = $("#combo_show_occurrence").val();
            if (combo_show_time == 1) {
                var total_stop = 0;
                for (var key in graph_data) {
                    if (graph_data[key].stop_time != null)
                        total_stop += parseInt(graph_data[key].stop_time);
                }

                var time_graph_data = [];
                var stop_percent;
                for (var key in graph_data) {
                    if (graph_data[key].stop_time != null)
                        stop_percent = (parseInt(graph_data[key].stop_time) / total_stop) * 100;
                    else
                        stop_percent = 0;
                    time_graph_data.push({
                        "category": graph_data[key].category.toUpperCase(),
                        "percent": stop_percent.toFixed(2)
                    })
                }

                var combo_time_graph_type = $("#combo_time_graph_type").val();
                if (combo_time_graph_type == "bar") {
                    AmCharts.makeChart("combo_show_time_graph", {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": time_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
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
                            "tickLength": 20,
                            "labelRotation": 45
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart("combo_show_time_graph", {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "stop_time",
                        "titleField": "category",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }

            //Combo Occurrence %
            if (combo_show_occurrence == 1) {
                var total_occurrence = 0;
                for (var key in graph_data) {
                    total_occurrence += parseInt(graph_data[key].faults);
                }

                var occurrence_graph_data = [];
                var occurrence_percent;
                for (var key in graph_data) {
                    occurrence_percent = (parseInt(graph_data[key].faults) / total_occurrence) * 100;
                    occurrence_graph_data.push({
                        "category": graph_data[key].category.toUpperCase(),
                        "percent": occurrence_percent.toFixed(2)
                    })
                }

                //sort
                occurrence_graph_data.sort(function (a, b) {
                    return b.percent - a.percent;
                });

                var combo_occurrence_graph_type = $("#combo_occurrence_graph_type").val();
                if (combo_occurrence_graph_type == "bar") {
                    AmCharts.makeChart("combo_show_occurrence_graph", {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": occurrence_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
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
                            "tickLength": 20,
                            "labelRotation": 45
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart("combo_show_occurrence_graph", {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "faults",
                        "titleField": "category",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }
        });
    }

    function draw_own_machine_graph(machine) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();

        var g_div = machine + '_graph';
        var g_time_div = machine + '_time_graph';
        var g_occurrence_div = machine + '_occurrence_graph';

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {
                action: 'get_machine_fault_graph',
                date_range: date_range,
                shift: shift,
                r_date: r_date,
                machine_number: "",
                machine: machine
            }
        }).done(function (data) {
            var graph_data = JSON.parse(data);

            if (date_range == "current_shift" || date_range == "day_report") {
                AmCharts.makeChart(g_div, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": graph_data,
                    "valueAxes": [{
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    }],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "stops",
                        "lineColor": "red"
                    }],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": true
                    }

                });
            } else {
                if (shift != "both_shift") {
                    AmCharts.makeChart(g_div, {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "stops",
                            "lineColor": "red"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "date",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
                else {
                    var guides = [];
                    var label = "";
                    for (var i = 0; i < graph_data.length; i++) {
                        var next = i + 1;
                        if (graph_data[i].date.includes("-")) {
                            var date_string = graph_data[i].date.split("-");
                            label = date_string[2] + "-" + date_string[1] + "-" + date_string[0];
                        } else {
                            label = graph_data[i].date;
                        }

                        if (graph_data[i].name.includes('shift1')) {
                            guides.push({
                                "category": graph_data[i].category,
                                "toCategory": graph_data[next].category,
                                "lineAlpha": 0.5,
                                "tickLength": 30,
                                "expand": true,
                                "label": label
                            });
                        }
                    }

                    AmCharts.makeChart(g_div, {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": graph_data,
                        "valueAxes": [{
                            "stackType": "3d",
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "fillColorsField": "color",
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "stops",
                            "lineColor": "#fa0136"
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
                            "tickLength": 20,
                            "guides": guides,
                            "labelFunction": function (label, item) {
                                return item.dataContext.quarter;
                            }
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
            }

            //Show time & Occurrence %
            //Time %
            var combo_show_time = $("#combo_show_time").val();
            var combo_show_occurrence = $("#combo_show_occurrence").val();
            if (combo_show_time == 1) {
                var total_stop = 0;
                for (var key in graph_data) {
                    if (graph_data[key].stops != null)
                        total_stop += parseInt(graph_data[key].stops);
                }

                var time_graph_data = [];
                var stop_percent;
                for (var key in graph_data) {
                    if (graph_data[key].stops != null && total_stop != 0)
                        stop_percent = (parseInt(graph_data[key].stops) / total_stop) * 100;
                    else
                        stop_percent = 0;
                    time_graph_data.push({
                        "time": graph_data[key].category,
                        "percent": stop_percent.toFixed(2)
                    })
                }

                var combo_time_graph_type = $("#combo_time_graph_type").val();
                if (combo_time_graph_type == "bar") {
                    AmCharts.makeChart(g_time_div, {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": time_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "labelRotation": 45
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart(g_time_div, {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "stops",
                        "titleField": "category",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }

            //Combo Occurrence %
            if (combo_show_occurrence == 1) {
                var total_occurrence = 0;
                for (var key in graph_data) {
                    total_occurrence += parseInt(graph_data[key].faults);
                }

                var occurrence_graph_data = [];
                var occurrence_percent;
                for (var key in graph_data) {
                    if (total_occurrence != 0)
                        occurrence_percent = (parseInt(graph_data[key].faults) / total_occurrence) * 100;
                    else
                        occurrence_percent = 0;
                    occurrence_graph_data.push({
                        "time": graph_data[key].category,
                        "percent": occurrence_percent.toFixed(2)
                    })
                }

                //sort
                /*occurrence_graph_data.sort(function(a, b) {
                 return b.percent - a.percent;
                 });*/

                var combo_occurrence_graph_type = $("#combo_occurrence_graph_type").val();
                if (combo_occurrence_graph_type == "bar") {
                    AmCharts.makeChart(g_occurrence_div, {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": occurrence_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "labelRotation": 45
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart(g_occurrence_div, {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "faults",
                        "titleField": "category",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }


        });
    }

    function draw_zone_fault_graph(zone) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();
        var zone_name = '';
        if (zone == 'a&b')
            zone_name = 'ab';
        else
            zone_name = zone;

        var g_div = 'zone_' + zone_name + '_graph';
        var g_time_div = 'zone_' + zone_name + '_time_graph';
        var g_occurrence_div = 'zone_' + zone_name + '_occurrence_graph';

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {action: 'get_zone_fault_graph', date_range: date_range, shift: shift, r_date: r_date, zone: zone}
        }).done(function (data) {
            var graph_data = JSON.parse(data);
            if (date_range == "current_shift" || date_range == "day_report") {
                AmCharts.makeChart(g_div, {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": graph_data,
                    "valueAxes": [{
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    }],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "stop_time",
                        "lineColor": "#ff0000"
                    }],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "time",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": true
                    }

                });
            } else {
                if (shift != "both_shift") {
                    AmCharts.makeChart(g_div, {
                        "type": "serial",
                        "theme": "light",
                        "dataProvider": graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "stop_time",
                            "lineColor": "#ff0000"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    var guides = [];
                    for (var i = 0; i < graph_data.length; i++) {
                        var next = i + 1;
                        if (graph_data[i].name.includes('shift1')) {
                            guides.push({
                                "category": graph_data[i].time,
                                "toCategory": graph_data[next].time,
                                "lineAlpha": 0.5,
                                "tickLength": 30,
                                "expand": true,
                                "label": graph_data[i].date
                            });
                        }
                    }

                    AmCharts.makeChart(g_div, {
                        "theme": "light",
                        "type": "serial",
                        "dataProvider": graph_data,
                        "sortColumns": true,
                        "valueAxes": [{
                            "id": "v1",
                            "position": "left",
                            "stackType": "regular"
                        }],
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "stop_time",
                            "lineColor": "#ff0000"
                        }],
                        "plotAreaFillAlphas": 0.1,
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "guides": guides,
                            "labelFunction": function (label, item) {
                                return item.dataContext.quarter;
                            }
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                }
            }


            //Show time & Occurrence %
            //Time %
            var zone_show_time = $("#zone_show_time").val();
            var zone_show_occurrence = $("#zone_show_occurrence").val();
            if (zone_show_time == 1) {
                var total_stop = 0;
                for (var key in graph_data) {
                    if (graph_data[key].stop_time != null)
                        total_stop += parseInt(graph_data[key].stop_time);
                }

                var time_graph_data = [];
                var stop_percent;
                for (var key in graph_data) {
                    if (graph_data[key].stop_time != null)
                        stop_percent = (parseInt(graph_data[key].stop_time) / total_stop) * 100;
                    else
                        stop_percent = 0;
                    time_graph_data.push({
                        "time": graph_data[key].time,
                        "percent": stop_percent.toFixed(2)
                    })
                }

                var zone_time_graph_type = $("#zone_time_graph_type").val();
                if (zone_time_graph_type == "bar") {
                    AmCharts.makeChart(g_time_div, {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": time_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "labelRotation": 45
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart(g_time_div, {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "stop_time",
                        "titleField": "time",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }

            //Combo Occurrence %
            if (zone_show_occurrence == 1) {
                var total_occurrence = 0;
                for (var key in graph_data) {
                    total_occurrence += parseInt(graph_data[key].faults);
                }

                var occurrence_graph_data = [];
                var occurrence_percent;
                for (var key in graph_data) {
                    occurrence_percent = (parseInt(graph_data[key].faults) / total_occurrence) * 100;
                    occurrence_graph_data.push({
                        "time": graph_data[key].time,
                        "percent": occurrence_percent.toFixed(2)
                    })
                }

                //sort
                occurrence_graph_data.sort(function (a, b) {
                    return b.percent - a.percent;
                });

                var zone_occurrence_graph_type = $("#zone_occurrence_graph_type").val();
                if (zone_occurrence_graph_type == "bar") {
                    AmCharts.makeChart(g_occurrence_div, {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": occurrence_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
                        }],
                        "chartCursor": {
                            "categoryBalloonEnabled": false,
                            "cursorAlpha": 0,
                            "zoomable": false
                        },
                        "categoryField": "time",
                        "categoryAxis": {
                            "gridPosition": "start",
                            "gridAlpha": 0,
                            "tickPosition": "start",
                            "tickLength": 20,
                            "labelRotation": 45
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart(g_occurrence_div, {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "faults",
                        "titleField": "time",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }

        });
    }

    function draw_zone_pie_graph(zone) {
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();
        var zone_graph_type = $("#zone_graph_type").val();
        var zone_name = '';
        if (zone == 'a&b')
            zone_name = 'ab';
        else
            zone_name = zone;

        var g_div = 'zone_' + zone_name + '_pie';

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {action: 'get_zone_pie_graph', date_range: date_range, shift: shift, r_date: r_date, zone: zone}
        }).done(function (data) {
            //console.log(data);
            var graph_data = JSON.parse(data);
            if (zone_graph_type == "pie") {
                AmCharts.makeChart(g_div, {
                    "type": "pie",
                    "startDuration": 0,
                    "theme": "none",
                    "addClassNames": true,
                    "legend": {
                        "generateFromData": true
                    },
                    "innerRadius": "30%",
                    "defs": {
                        "filter": [{
                            "id": "shadow",
                            "width": "200%",
                            "height": "200%",
                            "feOffset": {
                                "result": "offOut",
                                "in": "SourceAlpha",
                                "dx": 0,
                                "dy": 0
                            },
                            "feGaussianBlur": {
                                "result": "blurOut",
                                "in": "offOut",
                                "stdDeviation": 5
                            },
                            "feBlend": {
                                "in": "SourceGraphic",
                                "in2": "blurOut",
                                "mode": "normal"
                            }
                        }]
                    },
                    "dataProvider": graph_data,
                    "valueField": "stop_time",
                    "titleField": "andon",
                    "export": {
                        "enabled": true
                    }
                });
            } else {
                AmCharts.makeChart(g_div, {
                    "type": "serial",
                    "theme": "none",
                    "dataProvider": graph_data,
                    "valueAxes": [{
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    }],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "stop_time"
                    }],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "andon",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20,
                    },
                    "export": {
                        "enabled": true
                    }

                });
            }

        });

    }

    function draw_machine_overview_graph() {
        var machines = $("#machine_overview_graph").data('machines');
        var shift = $("#shift").val();
        var r_date = $("#r_date").val();
        var date_range = $("#date_range").val();

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {
                action: 'get_machine_overview_graph',
                date_range: date_range,
                shift: shift,
                r_date: r_date,
                machines: machines
            }
        }).done(function (data) {
            var graph_data = JSON.parse(data);
            //console.log(graph_data);
            AmCharts.makeChart("machine_overview_graph", {
                "theme": "light",
                "type": "serial",
                "dataProvider": graph_data,
                "sortColumns": true,

                "valueAxes": [{
                    "id": "v1",
                    "position": "left",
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
                    "clustered": false,
                    "columnWidth": 0.7,
                    "valueField": "stop_time",
                    "valueAxis": "v1",
                    "lineColor": "red",
                    "lineThickness": 2,
                    "fillColors": "grey",
                    "labelText": "[[value]]",
                    "labelPosition": "top",
                    "labelColorField": "time_color"
                }, {
                    "fillAlphas": 0.9,
                    "lineAlpha": 0.2,
                    "type": "column",
                    "clustered": true,
                    "columnWidth": 0.5,
                    "valueField": "faults",
                    "valueAxis": "v2",
                    "lineColor": "red",
                    "labelText": "[[value]]",
                    "labelPosition": "inside",
                    "labelColorField": "count_color"
                }],
                "plotAreaFillAlphas": 0.1,
                "categoryField": "category",
                "categoryAxis": {
                    "gridPosition": "start"
                },
                "export": {
                    "enabled": true
                }

            });

            //Combo Time %
            var combo_show_time = $("#combo_show_time").val();
            var combo_show_occurrence = $("#combo_show_occurrence").val();
            if (combo_show_time == 1) {
                var total_stop = 0;
                for (var key in graph_data) {
                    if (graph_data[key].stop_time != null)
                        total_stop += parseInt(graph_data[key].stop_time);
                }

                var time_graph_data = [];
                var stop_percent;

                for (var key in graph_data) {
                    if (graph_data[key].stop_time != null)
                        stop_percent = (parseInt(graph_data[key].stop_time) / total_stop) * 100;
                    else
                        stop_percent = 0;
                    time_graph_data.push({
                        "category": graph_data[key].category.toUpperCase(),
                        "percent": stop_percent.toFixed(2)
                    })
                }

                var combo_time_graph_type = $("#combo_time_graph_type").val();

                if (combo_time_graph_type == "bar") {
                    AmCharts.makeChart("machines_time_overview_graph", {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": time_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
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
                            "tickLength": 20,
                            "labelRotation": 90

                        },
                        "export": {
                            "enabled": true
                        }
                    });
                } else {
                    AmCharts.makeChart("machines_time_overview_graph", {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "stop_time",
                        "titleField": "category",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }

            //Combo Occurrence %
            if (combo_show_occurrence == 1) {
                var total_occurrence = 0;
                for (var key in graph_data) {
                    total_occurrence += parseInt(graph_data[key].faults);
                }

                var occurrence_graph_data = [];
                var occurrence_percent;
                for (var key in graph_data) {
                    occurrence_percent = (parseInt(graph_data[key].faults) / total_occurrence) * 100;
                    occurrence_graph_data.push({
                        "category": graph_data[key].category.toUpperCase(),
                        "percent": occurrence_percent.toFixed(2)
                    })
                }

                //sort
                occurrence_graph_data.sort(function (a, b) {
                    return b.percent - a.percent;
                });

                var combo_occurrence_graph_type = $("#combo_occurrence_graph_type").val();

                if (combo_occurrence_graph_type == "bar") {
                    AmCharts.makeChart("machines_occurrence_overview_graph", {
                        "type": "serial",
                        "theme": "none",
                        "dataProvider": occurrence_graph_data,
                        "valueAxes": [{
                            "gridColor": "#FFFFFF",
                            "gridAlpha": 0.2,
                            "dashLength": 0
                        }],
                        "gridAboveGraphs": true,
                        "startDuration": 1,
                        "graphs": [{
                            "balloonText": "[[category]]: <b>[[value]]%</b>",
                            "fillAlphas": 0.8,
                            "lineAlpha": 0.2,
                            "type": "column",
                            "valueField": "percent"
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
                            "tickLength": 20,
                            "labelRotation": 90
                        },
                        "export": {
                            "enabled": true
                        }

                    });
                } else {
                    AmCharts.makeChart("machines_occurrence_overview_graph", {
                        "type": "pie",
                        "startDuration": 0,
                        "theme": "none",
                        "addClassNames": true,
                        "legend": {
                            "generateFromData": true
                        },
                        "innerRadius": "30%",
                        "defs": {
                            "filter": [{
                                "id": "shadow",
                                "width": "200%",
                                "height": "200%",
                                "feOffset": {
                                    "result": "offOut",
                                    "in": "SourceAlpha",
                                    "dx": 0,
                                    "dy": 0
                                },
                                "feGaussianBlur": {
                                    "result": "blurOut",
                                    "in": "offOut",
                                    "stdDeviation": 5
                                },
                                "feBlend": {
                                    "in": "SourceGraphic",
                                    "in2": "blurOut",
                                    "mode": "normal"
                                }
                            }]
                        },
                        "dataProvider": graph_data,
                        "valueField": "faults",
                        "titleField": "category",
                        "export": {
                            "enabled": true
                        }
                    });
                }
            }
        });
    }

</script>
<script src="../js/amcharts/plugins/export/export.min.js"></script>
<link rel="stylesheet" href="../js/amcharts/plugins/export/export.css" type="text/css" media="all"/>
</html>