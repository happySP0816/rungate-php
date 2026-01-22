<?php
require_once("./config/config.php");
require_once("functions.php");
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
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-timepicker.min.css" rel="stylesheet">
    <link href="css/select2.min.css" rel="stylesheet">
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
                        <label for="report_name">Report Name</label>
                        <input type="text" class="form-control" id="report_name" name="report_name" placeholder="Report Name">
                    </div>
                    <div class="form-group">
                        <div class="col-md-3">
                            <label>Select Type</label><br/>
                            <label><input type="radio" name="select_type" id="data_group" checked value="data_graph">&nbsp;Data & Graph</label>
                            <br/>
                            <label><input type="radio" name="select_type" id="just_data" value="just_data">&nbsp;Just Data</label>
                            <br/>
                            <label><input type="radio" name="select_type" id="just_graph" value="just_graph">&nbsp;Just Graph</label>
                        </div>
                        <div class="col-md-3">
                            <label>Select Zone</label><br/>
                            <label><input type="checkbox" name="all_zones" id="all_zones" checked value="1">&nbsp;All Zones</label>
                            <br/>
                            <label><input type="checkbox" class="select-zone" name="zone_d" id="zone_d" checked value="1">&nbsp;Zone D</label>
                            <br/>
                            <label><input type="checkbox" class="select-zone" name="zone_c" id="zone_c" checked value="1">&nbsp;Zone C</label>
                            <br/>
                            <label><input type="checkbox" class="select-zone" name="zone_ab" id="zone_ab" checked value="1">&nbsp;Zone A&B</label>
                            <br/>
                            <label><input type="checkbox" class="select-zone" name="auto_zone" id="auto_zone" checked value="1">&nbsp;Auto Zone</label>
                            <div id="filter_auto_machines">
                                <?php
                                $auto_machines = ['EMTS0097','EMAM0084','EMTS0070','EMZY0103','EMTS0067','EMTS0093', 'EMZY0102', 'EMAM0081', 'EMZK0096', 'EMTS0069',
                                    'EMZY0054', 'EMAM0078', 'EMZY0194', 'EMAM0079', 'EMZK0098', 'EMZY0101', 'EMAM0080', 'EMAM0086', 'EMAM0085', 'EMAM0082', 'EMAM0083', 'CUMZY28569'];
                                foreach ($auto_machines as $machine){
                                    echo '<label style="margin-left: 20px; font-weight: normal" class="machines"><input type="checkbox" class="machines" name="auto_machines[]" value="'.$machine.'" checked>&nbsp;'.$machine.'</label>';
                                }
                                ?>

                            </div>

                        </div>
                        <div class="col-md-6" style="padding-left: 30px;">
                            <label>Fault Filter</label><br/>
                            <div class="col-md-3">
                                <label><input type="checkbox" name="show_all" id="show_all" checked value="1">&nbsp;Show All</label>
                                <br/>
                                <label><input type="checkbox" class="fault-filter" name="nw" id="nw" checked value="1">&nbsp;NW</label>
                                <br/>
                                <label><input type="checkbox" class="fault-filter" name="fw" id="fw" checked value="1">&nbsp;FW</label>
                                <br/>
                                <label><input type="checkbox" class="fault-filter" name="own" id="own" checked value="1">&nbsp;OWN</label>
                                <br/>
                                <label><input type="checkbox" class="fault-filter" name="other" id="other" checked value="1">&nbsp;Other</label>
                                <br/>
                            </div>
                            <div class="col-md-9">
                                <label><input type="checkbox" class="fault-filter" name="defects" id="defects" value="1" checked>&nbsp;Defects</label>
                                <br/>
                                <label><input type="checkbox" class="fault-filter" name="change_point" id="change_point" value="1" checked>&nbsp;Change Point</label>
                                <br/>
                                <label><input type="checkbox" class="fault-filter" name="inc_pie_chart" id="inc_pie_chart" value="1" checked>&nbsp;Inc Pie Chart</label>
                                <div  id="pie_filter">
                                    <label style="margin-left: 20px; font-weight: normal"><input type="checkbox" class="pie-chart" name="pie_time" id="pie_time" value="1" checked>&nbsp;TIME</label>
                                    <label style="margin-left: 20px; font-weight: normal"><input type="checkbox" class="pie-chart" name="pie_count" id="pie_count" value="1" checked>&nbsp;COUNT</label>
                                </div>

                                <label><input type="checkbox" class="fault-filter" name="inc_bar_chart" id="inc_bar_chart" value="1" checked>&nbsp;Inc Bar Chart</label>
                                <div id="bar_filter">
                                    <label style="margin-left: 20px; font-weight: normal"><input type="checkbox" class="bar-chart" name="bar_time" id="bar_time" value="1" checked>&nbsp;TIME</label>
                                    <label style="margin-left: 20px; font-weight: normal"><input type="checkbox" class="bar-chart" name="bar_count" id="bar_count" value="1" checked>&nbsp;COUNT</label>
                                </div>

                                <label><input type="checkbox" class="fault-filter" name="inc_andons" id="inc_andons" value="1" checked>&nbsp;Inc Andons</label>
                                <div id="filter_andons">
                                    <?php
                                    for($i=1; $i<27; $i++){
                                        echo '<label style="margin-left: 20px; font-weight: normal"><input type="checkbox" class="andons" name="andons[]" id="andons'.$i.'" value="'.$i.'" checked>&nbsp;Andon'.$i.'</label>';
                                    }
                                    ?>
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
                <div class="col-md-4" id="reports_list">

                </div>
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

<div id="password_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Password</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" id="password_alert" style="display: none">
                    <strong>Warning!</strong> Password is incorrect.
                </div>
                <input class="form-control" name="unlock_password" id="unlock_password" placeholder="Enter Password">
            </div>
            <div class="modal-footer">

                <button type="button" class="btn btn-primary" id="check_password">Confirm</button>
            </div>
        </div>
    </div>
</div>
<?php
/*if(isset($_SESSION['setting_password'])){
    echo '<input type="hidden" id="setting_password" name="setting_password" value="'.$_SESSION['setting_password'].'">';
} else{
    echo '<input type="hidden" id="setting_password" name="setting_password" value="">';
}*/
?>

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-timepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function(){
        read_reports();

        $("#save_reporting").on('click', function () {
            var form = $("#reporting_form");
            var report_name = $("#report_name").val();
            if(report_name == "") {
                $("#report_name").focus();
                return false;
            }

            $.ajax({
                url: "reporting_actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                console.log(res);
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
                    $('input:radio[name=select_type]').attr('checked',false);
                    read_reports();
                }
            });
        });

        $("#all_zones").on('click', function () {
            if($(this).is(':checked')){
                $(".select-zone").prop('checked', 'checked');
                $(".machines").prop("disabled", false);
            }
        });

        $("#show_all").on('click', function () {
            if($(this).is(':checked')){
                $(".fault-filter").prop('checked', 'checked');
                $(".pie-chart").prop("disabled", false);
                $(".bar-chart").prop("disabled", false);
                $(".andons").prop("disabled", false);
            }
        });

        $(".select-zone").on('click', function () {
            if(!$(this).is(':checked')){
                $("#all_zones").prop('checked', false);
            } else{
                if($("input[class=select-zone]:checked").length == 4){
                    $("#all_zones").prop('checked', true);
                }
            }
        });


        $(".fault-filter").on('click', function () {
            if(!$(this).is(':checked')){
                $("#show_all").prop('checked', false);
            } else{
                if($("input[class=fault-filter]:checked").length == 9){
                    $("#show_all").prop('checked', true);
                }
            }
        });

        $('#auto_zone').on('change', function () {
            if(this.checked){
                $(".machines").prop("disabled", false);
            } else {
                $(".machines").prop("disabled", true);
            }
        });

        $('#inc_pie_chart').on('change', function () {
            if(this.checked){
                $(".pie-chart").prop("disabled", false);
            } else {
                $(".pie-chart").prop("disabled", true);
            }
        });

        $('#inc_bar_chart').on('change', function () {
            if(this.checked){
                $(".bar-chart").prop("disabled", false);
            } else {
                $(".bar-chart").prop("disabled", true);
            }
        });

        $('#inc_andons').on('change', function () {
            if(this.checked){
                $(".andons").prop("disabled", false);
            } else {
                $(".andons").prop("disabled", true);
            }
        });

        $(document).on('click', '.report-select', function(){
            var report_name = $(this).data('report');
            var select_type = $(this).data('type');
            var all_zones = $(this).data('allzone');
            var zone_d = $(this).data('zoned');
            var zone_c = $(this).data('zonec');
            var zone_ab = $(this).data('zoneab');
            var auto_zone = $(this).data('autozone');
            var nw = $(this).data('nw');
            var fw = $(this).data('fw');
            var own = $(this).data('own');
            var other = $(this).data('other');
            var defects = $(this).data('defects');
            var change_point = $(this).data('change');
            var inc_pie_chart = $(this).data('incpie');
            var inc_bar_chart = $(this).data('incbar');
            var inc_andons = $(this).data('incandons');


            var report_id = $(this).attr('id').replace("select_", "");

            $("#report_id").val(report_id);
            $("#report_name").val(report_name);

            $('input:radio[name=select_type]').attr('checked',false);
            $('input:radio[value='+select_type+']').attr('checked', true);

            if(all_zones == 1) {
                $("#all_zones").prop('checked', true);
            } else{
                $("#all_zones").prop('checked', false);
            }

            if(zone_d == 1) {
                $("#zone_d").prop('checked', true);
            } else{
                $("#zone_d").prop('checked', false);
            }

            if(zone_c == 1) {
                $("#zone_c").prop('checked', true);
            } else{
                $("#zone_c").prop('checked', false);
            }

            if(zone_ab == 1) {
                $("#zone_ab").prop('checked', true);
            } else{
                $("#zone_ab").prop('checked', false);
            }

            if(auto_zone == 1) {
                $("#auto_zone").prop('checked', true);
            } else{
                $("#auto_zone").prop('checked', false);
            }

            if(nw == 1) {
                $("#nw").prop('checked', true);
            } else{
                $("#nw").prop('checked', false);
            }

            if(fw == 1) {
                $("#fw").prop('checked', true);
            } else{
                $("#fw").prop('checked', false);
            }

            if(own == 1) {
                $("#own").prop('checked', true);
            } else{
                $("#own").prop('checked', false);
            }

            if(other == 1) {
                $("#other").prop('checked', true);
            } else{
                $("#other").prop('checked', false);
            }

            if(defects == 1) {
                $("#defects").prop('checked', true);
            } else{
                $("#defects").prop('checked', false);
            }

            if(change_point == 1) {
                $("#change_point").prop('checked', true);
            } else{
                $("#change_point").prop('checked', false);
            }

            if(inc_pie_chart == 1) {
                $("#inc_pie_chart").prop('checked', true);
            } else{
                $("#inc_pie_chart").prop('checked', false);
            }

            if(inc_bar_chart == 1) {
                $("#inc_bar_chart").prop('checked', true);
            } else{
                $("#inc_bar_chart").prop('checked', false);
            }

            if(inc_andons == 1) {
                $("#inc_andons").prop('checked', true);
            } else{
                $("#inc_andons").prop('checked', false);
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
    });

    function read_reports()
    {
        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {action:'read_all_reports'},
            dataType:"HTML"
        }).done(function (html) {
            $("#reports_list").html(html)
        });
    }
</script>
</html>

