<?php
require_once("../config/config.php");
require_once("../functions.php");
$page_name = "Reporting Admin";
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
    <link href="../css/bootstrap-timepicker.min.css" rel="stylesheet">
    <link href="../css/select2.min.css" rel="stylesheet">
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
    <script src="../js/amcharts/plugins/export/export.min.js"></script>
    <script src="../js/select2.min.js"></script>
    <link rel="stylesheet" href="../js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="../css/font-awesome.css">
    <link rel="stylesheet" href="../assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="../assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="../assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>
<style>
    h4{
        font-weight: bold;
    }

    input[type=checkbox] {
        width: 15px;
        height: 15px;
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
                <h3 style="text-align: left; padding-left: 20px; color:#264e84">Custom Report Builder</h3>
            </div>
            <div class="row">
                <form id="reporting_form">
                    <div class="form-group">
                        <div class="col-md-6">
                            <label for="report_name">Report Name</label>
                            <input type="text" class="form-control" id="report_name" name="report_name" placeholder="Report Name">
                        </div>
                        <div class="col-md-6">
                            <label for="report_name">Report Type</label><br/>
                            <label id="section_report"><input  id="radio_section_report" type="radio" name="report_type" value="sections" checked>Section Report</label>&nbsp;&nbsp;&nbsp;
                            <label id="andon_machine_report"><input id="radio_andon_machine_report" type="radio" name="report_type" value="andons_machines">Andon / Machine Report</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-md-12" style="padding-top: 20px;" id="sections_div">
                            <label style="font-size: 20px; color: #0e83cd;">Select Sections</label><br/>
                            <label><input type="checkbox" name="section1" id="section1" checked value="1" disabled>Section 1 (Header)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section2" id="section2" checked value="1">Section 2 (Line Stops 7 Reasons)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section3" id="section3" checked value="1">Section 3 (Mins & Occurrences)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section4" id="section4" checked value="1">Section 4 (Auto & CT Output pitch to D)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section5" id="section5" checked value="1">Section 5 (Zone A/B & C output pitch to D)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section6" id="section6" checked value="1">Section 6 (Zone A&B Line stops)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section7" id="section7" checked value="1">Section 7 (Zone A&B Own issues)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section8" id="section8" checked value="1">Section 8 (Zone A&B Machine issues by Occurrences)</label>
                            <br/>
                            <label><input type="checkbox" class="select-section" name="section9" id="section9" checked value="1">Section 9 (Andon Fault Grid)</label>
                            <br/>
                        </div>
                    </div>

                    <div class="form-group" style="display: none;" id="andon_machines_div">
                        <div class="col-md-12" style="padding-top: 20px; ">
                            <div class="col-md-6">
                                <label style="font-size: 20px; color: #0e83cd;">Andon / Machine Report Select</label><br/>
                                <?php
                                $andon_machine_count = count($g_andons_machines);
                                $rows_count = floor($andon_machine_count / 2);
                                echo '<div style="width: 280px; float: left;">';
                                echo '<table class="table table-bordered table-striped" style="width: 260px;">';
                                for($i=0;$i<$rows_count;$i++){
                                    echo "<tr>";
                                    echo "<td style='width: 50px;'><input type='checkbox' class='andons-machines' value='".$g_andons_machines[$i]['title']."'></td>";
                                    echo "<td style='width: 200px;'>".$g_andons_machines[$i]['title']."</td>";
                                    echo "</tr>";
                                }
                                echo '</table>';
                                echo '</div>';
                                echo '<div style="width: 280px; float: left;">';
                                echo '<table class="table table-bordered table-striped" style="width: 260px;">';
                                for($i=$rows_count;$i<$andon_machine_count;$i++){
                                    echo "<tr>";
                                    echo "<td style='width: 50px;'><input type='checkbox' class='andons-machines' value='".$g_andons_machines[$i]['title']."'></td>";
                                    echo "<td style='width: 200px;'>".$g_andons_machines[$i]['title']."</td>";
                                    echo "</tr>";
                                }
                                echo '</table>';
                                echo '</div>';
                                echo '<div style="width: 280px; float: left;">';
                                echo '<label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="show_minor_fault" id="show_minor_fault" value="1" style="width: 20px; height: 20px;"> Show Minor Fault</label>';
                                echo '</div>';
                                ?>
                            </div>
                            <div class="col-md-3">
                                <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="include_zone" id="include_zone" value="1" style="width: 20px; height: 20px;"> Zone Select</label><br/>
                                <label><input type="checkbox" name="all_zones" id="all_zones" checked value="1"> All Zones</label>
                                <br/>
                                <label><input type="checkbox" class="select-zone" name="zone_ab" id="zone_ab" checked value="ab"> Zone A&B</label>
                                <br/>
                                <label><input type="checkbox" class="select-zone" name="zone_c" id="zone_c" checked value="c"> Zone C</label>
                                <br/>
                                <label><input type="checkbox" class="select-zone" name="zone_d" id="zone_d" checked value="d"> Zone D</label>

                                <div class="col-md-12" style="padding-top: 30px">
                                    <h4 style="text-align: left;">Options</h4>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="zone_list_view" id="zone_list_view" value="1" style="width: 20px; height: 20px;"> Hide List View</label><br/>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="zone_show_time" id="zone_show_time" checked value="1" style="width: 20px; height: 20px;"> Show % Time</label><br/>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="zone_show_occurrence" id="zone_show_occurrence" checked value="1" style="width: 20px; height: 20px;"> Show % Occurrence</label><br/>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="radio" name="zone_graph_type" value="pie"> Pie</label>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="radio" name="zone_graph_type" checked value="graph"> Graph</label>
                                </div>

                                <div class="col-md-12" style="padding-top: 30px;">
                                    <div class="row">
                                        <div class="col-md-4" style="font-size: 16px; color: #0e83cd;"> % Time </div>
                                        <div class="col-md-8">
                                            <label><input type="radio" name="zone_time_graph_type" value="pie"> Pie</label>
                                            <label><input type="radio" name="zone_time_graph_type" checked value="bar"> Graph</label>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4" style="font-size: 16px; color: #0e83cd;"> % Occurrence </div>
                                        <div class="col-md-8">
                                            <label><input type="radio" name="zone_occurrence_graph_type" value="pie"> Pie</label>
                                            <label><input type="radio" name="zone_occurrence_graph_type" checked value="bar"> Graph</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="include_combo" id="include_combo" value="1" style="width: 20px; height: 20px;"> Combo Select</label>
                                <br/>
                                <label><input type="checkbox" name="all_combo" id="all_combo" checked value="1"> All Combo</label>
                                <br/>
                                <br/>
                                <label><input type="checkbox" class="combo nw_auto" name="nw_auto_ab" id="nw_auto_ab" checked value="ab"> NW AUTO For Zone A&B</label>
                                <br/>
                                <label><input type="checkbox" class="combo nw_auto" name="nw_auto_c" id="nw_auto_c" checked value="c">  NW AUTO For Zone C</label>
                                <br/>
                                <label><input type="checkbox" class="combo nw_auto" name="nw_auto_d" id="nw_auto_d" checked value="d">  NW AUTO For Zone D</label>
                                <br/><br/>
                                <label><input type="checkbox" class="combo nw_sps" name="nw_sps_ab" id="nw_sps_ab" checked value="ab"> NW SPS For Zone A&B</label>
                                <br/>
                                <label><input type="checkbox" class="combo nw_sps" name="nw_sps_c" id="nw_sps_ab" checked value="c">  NW SPS For Zone C</label>
                                <br/>
                                <label><input type="checkbox" class="combo nw_sps" name="nw_sps_d" id="nw_sps_ab" checked value="d">  NW SPS For Zone D</label>
                                <br/><br/>
                                <label><input type="checkbox" class="combo nw_total" name="nw_total_ab" id="nw_total_ab" checked value="ab"> NW Total For Zone A&B</label>
                                <br/>
                                <label><input type="checkbox" class="combo nw_total" name="nw_total_c" id="nw_total_c" checked value="c">  NW Total For Zone C</label>
                                <br/>
                                <label><input type="checkbox" class="combo nw_total" name="nw_total_d" id="nw_total_d" checked value="d">  NW Total For Zone D</label>
                                <br/><br/>
                                <label><input type="checkbox" class="combo own" name="own_ab" id="own_ab" checked value="ab"> OWN Zone A&B</label>
                                <br/>
                                <label><input type="checkbox" class="combo own" name="own_c" id="own_c" checked value="c">  OWN Zone C</label>
                                <br/>
                                <label><input type="checkbox" class="combo own" name="own_d" id="own_d" checked value="d">  OWN Zone D</label>
                                <br/>

                                <div class="col-md-12" style="padding-top: 30px">
                                    <h4 style="text-align: left;">Options</h4>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="combo_show_time" id="combo_show_time" checked value="1" style="width: 20px; height: 20px;"> Show % Time</label><br/>
                                    <label style="font-size: 20px; color: #0e83cd;"><input type="checkbox" name="combo_show_occurrence" id="combo_show_occurrence" checked value="1" style="width: 20px; height: 20px;"> Show % Occurrence</label><br/>

                                </div>

                                <div class="col-md-12" style="padding-top: 30px;">
                                    <div class="row">
                                        <div class="col-md-4" style="font-size: 16px; color: #0e83cd;"> % Time </div>
                                        <div class="col-md-8">
                                            <label><input type="radio" name="combo_time_graph_type" value="pie"> Pie</label>
                                            <label><input type="radio" name="combo_time_graph_type" checked value="bar"> Graph</label>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4" style="font-size: 16px; color: #0e83cd;"> % Occurrence </div>
                                        <div class="col-md-8">
                                            <label><input type="radio" name="combo_occurrence_graph_type" value="pie"> Pie</label>
                                            <label><input type="radio" name="combo_occurrence_graph_type" checked value="bar"> Graph</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-12" style="padding-top: 30px;">
                                    <label>Machines</label>
                                    <select id="combo_machines" name="combo_machines[]" class="form-control select2" multiple style="width: 100%;">
                                        <option></option>
                                        <?php
                                        foreach ($global_machines as $machine){
                                            echo '<option value="'.$machine['machine'].'">'.$machine['machine'].'</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="action" id="action" value="save_reporting">
                    <input type="hidden" name="report_id" id="report_id" value="0">

                </form>
            </div>
            <button type="button" id="save_reporting" class="btn btn-primary" style="margin-top: 20px;">Save Report</button>
            <div class="row" style="height: 20px; border-bottom: 1px solid #e2e2e2"></div>
            <div class="row">
                <h3 style="text-align: left; padding-left: 20px; color:#264e84">Current Reports</h3>
                <div class="col-md-4" id="reports_list"></div>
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
<script src="../js/bootstrap-timepicker.min.js"></script>
<script src="../js/custom.js"></script>
<script src="../assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="../assets/js/custom.js"></script>
<script>
    $(document).ready(function(){
        read_reports();

        $("#combo_machines").select2();

        if($("#include_zone").is(':checked')) {
            var div = $("#include_zone").closest('div');
            div.find("input").attr('disabled', false);
        } else {
            var div = $("#include_zone").closest('div');
            div.find("input").attr('disabled', true);
            $("#include_zone").attr('disabled', false);
        }

        $("#include_zone").on('click', function () {
            if($("#include_zone").is(':checked')) {
                var div = $("#include_zone").closest('div');
                div.find("input").attr('disabled', false);
            } else {
                var div = $("#include_zone").closest('div');
                div.find("input").attr('disabled', true);
                $("#include_zone").attr('disabled', false);
            }
        });

        if($("#include_combo").is(':checked')) {
            var div = $("#include_combo").closest('div');
            div.find("input").attr('disabled', false);
            $("#combo_machines").removeAttr('disabled');
        } else {
            var div = $("#include_combo").closest('div');
            div.find("input").attr('disabled', true);
            $("#combo_machines").attr('disabled', true);
            $("#include_combo").attr('disabled', false);
        }

        $("#include_combo").on('click', function () {
            if($("#include_combo").is(':checked')) {
                var div = $("#include_combo").closest('div');
                div.find("input").attr('disabled', false);
                $("#combo_machines").removeAttr('disabled');
            } else {
                var div = $("#include_combo").closest('div');
                div.find("input").attr('disabled', true);
                $("#include_combo").attr('disabled', false);
                $("#combo_machines").attr('disabled', true);
            }
        });

        $("#save_reporting").on('click', function () {
            var form = $("#reporting_form");
            var report_name = $("#report_name").val();
            if(report_name == "") {
                $("#report_name").focus();
                return false;
            }

            var report_type = "sections";

            if ($('input[id=radio_section_report]:checked').length > 0) {
                report_type = "sections";
            } else {
                report_type = "andons_machines";
            }

            var andons_machines = [];
            var zones = [];
            var nw_auto = [];
            var nw_sps = [];
            var nw_total = [];
            var own_zones = [];

            if(report_type == "andons_machines") {
                $(".andons-machines").each(function () {
                    if($(this). prop("checked") == true) {
                        var item = $(this).val();
                        andons_machines.push(item);
                    }
                });

                $(".select-zone").each(function () {
                    if($(this).prop("checked") == true) {
                        var zone = $(this).val();
                        zones.push(zone);
                    }
                });

                $(".nw_auto").each(function () {
                    if($(this).prop("checked") == true) {
                        var auto = $(this).val();
                        nw_auto.push(auto);
                    }
                });

                $(".nw_sps").each(function () {
                    if($(this).prop("checked") == true) {
                        var sps = $(this).val();
                        nw_sps.push(sps);
                    }
                });

                $(".nw_total").each(function () {
                    if($(this).prop("checked") == true) {
                        var total = $(this).val();
                        nw_total.push(total);
                    }
                });

                $(".own").each(function () {
                    if($(this).prop("checked") == true) {
                        var own = $(this).val();
                        own_zones.push(own);
                    }
                });
            }

            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: form.serialize() + '&andons_machines=' + andons_machines + '&zones=' + zones + '&nw_auto=' + nw_auto + '&nw_sps=' + nw_sps + '&nw_total=' + nw_total + '&own_zones=' + own_zones,
            }).done(function (res) {
                if(res != "ok") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault_message").text(res);
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });

                    $("#report_name").val('');
                    $('.select-section').attr('checked',true);
                    $(".andons-machines").prop('checked', false);
                    $("#all_zones").prop('checked', true);
                    $(".select-zone").prop('checked', true);
                    $(".nw_auto").prop('checked', true);
                    $(".nw_sps").prop('checked', true);
                    $(".nw_total").prop('checked', true);
                    $(".own").prop('checked', true);
                    read_reports();
                }
            });
        });


        $(document).on('click', '.report-select', function(){
            var report_name = $(this).data('report');
            var section2 = $(this).data('section2');
            var section3 = $(this).data('section3');
            var section4 = $(this).data('section4');
            var section5 = $(this).data('section5');
            var section6 = $(this).data('section6');
            var section7 = $(this).data('section7');
            var section8 = $(this).data('section8');
            var section9 = $(this).data('section9');
            var andons = $(this).data('andons');
            var zones = $(this).data('zones');
            var nw_auto = $(this).data('nwauto');
            var nw_sps = $(this).data('nwsps');
            var nw_total = $(this).data('nwtotal');
            var own_zones = $(this).data('own');
            var include_zone = $(this).data('includezone');
            var include_combo = $(this).data('includecombo');

            var zone_list_view = $(this).data('zlistview');
            var zone_show_time = $(this).data('zstime');
            var zone_show_occurrence = $(this).data('zsoccurrence');
            var zone_time_graph_type = $(this).data('ztgraph');
            var zone_occurrence_graph_type = $(this).data('zograph');
            var zone_graph_type = $(this).data('zone_graph_type');

            var combo_show_time = $(this).data('cstime');
            var combo_show_occurrence = $(this).data('csoccurrence');
            var combo_time_graph_type = $(this).data('ctgraph');
            var combo_occurrence_graph_type = $(this).data('cograph');
            var combo_machines = $(this).data('cmachines');
            var show_minor_fault = $(this).data('show_minor_fault');


            var report_id = $(this).attr('id').replace("select_", "");

            $("#report_id").val(report_id);
            $("#report_name").val(report_name);

            if(section2 == 1) {
                $("#section2").prop('checked', true);
            } else{
                $("#section2").prop('checked', false);
            }

            if(section3 == 1) {
                $("#section3").prop('checked', true);
            } else{
                $("#section3").prop('checked', false);
            }

            if(section4 == 1) {
                $("#section4").prop('checked', true);
            } else{
                $("#section4").prop('checked', false);
            }

            if(section5 == 1) {
                $("#section5").prop('checked', true);
            } else{
                $("#section5").prop('checked', false);
            }

            if(section6 == 1) {
                $("#section6").prop('checked', true);
            } else{
                $("#section6").prop('checked', false);
            }

            if(section7 == 1) {
                $("#section7").prop('checked', true);
            } else{
                $("#section7").prop('checked', false);
            }

            if(section8 == 1) {
                $("#section8").prop('checked', true);
            } else{
                $("#section8").prop('checked', false);
            }

            if(section9 == 1) {
                $("#section9").prop('checked', true);
            } else{
                $("#section9").prop('checked', false);
            }

            if(include_zone == 1) {
                $("#include_zone").prop('checked', true);
                var div = $("#include_zone").closest('div');
                div.find("input").attr('disabled', false);
            } else{
                $("#include_zone").prop('checked', false);
                var div = $("#include_zone").closest('div');
                div.find("input").attr('disabled', true);
                $("#combo_machines").attr('disabled', true);
                $("#include_combo").attr('disabled', false);
            }

            if(include_combo == 1) {
                $("#include_combo").prop('checked', true);
                var div = $("#include_combo").closest('div');
                div.find("input").attr('disabled', false);
                $("#combo_machines").attr('disabled', false);
            } else{
                $("#include_combo").prop('checked', false);
                var div = $("#include_combo").closest('div');
                div.find("input").attr('disabled', true);
                $("#combo_machines").attr('disabled', true);
                $("#include_combo").attr('disabled', false);
            }

            if(andons != "") {
                var andon_array = andons.split(",");
                for(var key in andon_array) {
                    $(".andons-machines[value='"+andon_array[key]+"'").prop('checked', true);
                }
            }

            $("#all_zones").prop('checked', false);
            $(".select-zone").prop('checked', false);
            if(zones != "") {
                var zones_array = zones.split(",");
                for(var key in zones_array) {
                    $(".select-zone[value='"+zones_array[key]+"'").prop('checked', true);
                }
            }

            $(".nw_auto").prop('checked', false);
            if(nw_auto != "") {
                var nw_auto_array = nw_auto.split(",");
                for(var key in nw_auto_array) {
                    $(".nw_auto[value='"+nw_auto_array[key]+"'").prop('checked', true);
                }
            }

            $(".nw_sps").prop('checked', false);
            if(nw_sps != "") {
                var nw_sps_array = nw_sps.split(",");
                for(var key in nw_sps_array) {
                    $(".nw_sps[value='"+nw_sps_array[key]+"'").prop('checked', true);
                }
            }

            $(".nw_total").prop('checked', false);
            if(nw_total != "") {
                var nw_total_array = nw_total.split(",");
                for(var key in nw_total_array) {
                    $(".nw_total[value='"+nw_total_array[key]+"'").prop('checked', true);
                }
            }


            $(".own").prop('checked', false);
            if(own_zones != "") {
                var own_zones_array = own_zones.split(",");
                for(var key in own_zones_array) {
                    $(".own[value='"+own_zones_array[key]+"'").prop('checked', true);
                }
            }

            if(zone_list_view == 1) {
                $("#zone_list_view").prop('checked', true);
            } else {
                $("#zone_list_view").prop('checked', false);
            }

            if(show_minor_fault == 1) {
                $("#show_minor_fault").prop('checked', true);
            } else {
                $("#show_minor_fault").prop('checked', false);
            }

            if(zone_show_time == 1) {
                $("#zone_show_time").prop('checked', true);
            } else {
                $("#zone_show_time").prop('checked', false);
            }

            if(zone_show_occurrence == 1) {
                $("#zone_show_occurrence").prop('checked', true);
            } else {
                $("#zone_show_occurrence").prop('checked', false);
            }

            if(combo_show_time == 1) {
                $("#combo_show_time").prop('checked', true);
            } else {
                $("#combo_show_time").prop('checked', false);
            }

            if(combo_show_occurrence == 1) {
                $("#combo_show_occurrence").prop('checked', true);
            } else {
                $("#combo_show_occurrence").prop('checked', false);
            }

            $("input[name=zone_time_graph_type][value=" + zone_time_graph_type + "]").attr('checked', 'checked');
            $("input[name=zone_occurrence_graph_type][value=" + zone_occurrence_graph_type + "]").attr('checked', 'checked');
            $("input[name=zone_graph_type][value=" + zone_graph_type + "]").attr('checked', 'checked');

            $("input[name=combo_time_graph_type][value=" + combo_time_graph_type + "]").attr('checked', 'checked');
            $("input[name=combo_occurrence_graph_type][value=" + combo_occurrence_graph_type + "]").attr('checked', 'checked');

            if(combo_machines != "") {
                var c_machines = combo_machines.split(",");
                $("#combo_machines").val(c_machines);
                $("#combo_machines").select2();
            }


        });

        $(document).on('click', '.report-delete', function(){
            var report_id = $(this).attr('id').replace("delete_", "");

            if(confirm("Are you sure?")) {
                $.ajax({
                    url: "reporting_actions.php",
                    method: "post",
                    data: {report_id:report_id, action:"delete_report"}
                }).done(function (res) {
                    if(res == "fail") {
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                            $("#fault-alert").slideUp(500);
                        });
                    } else {
                        $("#report_name").val('');
                        $('input:radio[name=select_type]').attr('checked',false);
                        read_reports();
                    }
                });
            }
        });

        $("#section_report").on('click', function () {
            $("#sections_div").show();
            $("#andon_machines_div").hide();
            read_reports();
        });

        $("#andon_machine_report").on('click', function () {
            $("#sections_div").hide();
            $("#andon_machines_div").show();
            read_reports();
        });

        $("#all_zones").on('click', function () {
            if($(this).is(':checked')){
                $(".select-zone").prop('checked', 'checked');
            } else {
                $(".select-zone").prop('checked', false);
            }
        });


        $(".select-zone").on('click', function () {
            if(!$(this).is(':checked')){
                $("#all_zones").prop('checked', false);
            } else{
                if($("input[class=select-zone]:checked").length == 3){
                    $("#all_zones").prop('checked', true);
                }
            }
        });

        $("#all_combo").on('click', function () {
            if($(this).is(':checked')){
                $(".combo").prop('checked', 'checked');
            } else {
                $(".combo").prop('checked', false);
            }
        });

        $(".combo").on('click', function () {
            if(!$(this).is(':checked')){
                $("#all_combo").prop('checked', false);
            } else{
                if($(".combo:checked").length == 12){
                    $("#all_combo").prop('checked', true);
                }
            }
        });


    });

    function read_reports()
    {
        var report_type = "sections";

        if ($('input[id=radio_section_report]:checked').length > 0) {
            report_type = "sections";
        } else {
            report_type = "andons_machines";
        }

        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {action:'read_all_reports', report_type:report_type},
            dataType:"HTML"
        }).done(function (html) {
            $("#reports_list").html(html)
        });
    }
</script>
</html>

