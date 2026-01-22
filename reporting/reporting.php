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

if(!isset($_POST['']))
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
    <link href="../css/bootstrap-datepicker3.min.css" rel="stylesheet">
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
    <link rel="stylesheet" href="../assets/css/jquery.mCustomScrollbar.min.css"/>
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="../assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="../assets/img/favicon.png"/>

</head>
<style>
    h4 {
        font-weight: bold;
    }

    #week-picker-wrapper .datepicker .datepicker-days tr td.active ~ td, #week-picker-wrapper .datepicker .datepicker-days tr td.active {
        color: #fff;
        background-color: #04c;
        border-radius: 0;
    }

    #week-picker-wrapper .datepicker .datepicker-days tr:hover td, #week-picker-wrapper .datepicker table tr td.day:hover, #week-picker-wrapper .datepicker table tr td.focused {
        color: #000 !important;
        background: #e5e2e3 !important;
        border-radius: 0 !important;
    }
</style>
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

            <div class="row" style=" height: 680px;">
                <h3 style="text-align: center; padding: 20px; color:#264e84">Rungate Reporting</h3>
                <form id="report_build_form" method="post" action="reporting_make.php" target="_blank">
                    <div class="col-md-12">
                        <label style="font-size: 20px; color: #0e83cd">1, Select Report Type</label><br/>
                        <label id="section_report"><input  id="radio_section_report" type="radio" name="report_type" value="sections" checked>Section Report</label>&nbsp;&nbsp;&nbsp;
                        <label id="andon_machine_report"><input id="radio_andon_machine_report" type="radio" name="report_type" value="andons_machines">Andon / Machine Report</label>
                    </div>

                    <div class="col-md-12" style="margin-top: 20px;">
                        <label style="font-size: 20px; color: #0e83cd">2, Select Report</label><br/>
                        <select id="select_report" name="select_report" class="form-control" style="width: auto; min-width: 350px;" required>
                            <option></option>
                            <?php
                            $query = "SELECT * FROM {$tblNewReports} WHERE report_type = 'sections' ORDER BY report_name ASC";
                            $result = $db->query($query);
                            while ($row = mysqli_fetch_object($result)) {
                                echo "<option value='" . $row->id . "'>" . $row->report_name . "</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-12" style="margin-top: 20px;">
                        <label style="font-size: 20px; color: #0e83cd">3, Select Date Range</label><br/>
                        <label style="margin-right: 20px;" id="current_shift"><input type="radio" id="radio_current_shift" name="select_date" value="current_shift" checked> Current Shift</label>
                        <label style="margin-right: 20px;" id="day_report"><input type="radio" id="radio_day_report" name="select_date" value="day_report"> Day</label>
                        <label class="other-report" style="margin-right: 20px; display: none;" id="week_report"><input type="radio" id="radio_week_report" name="select_date" value="week_report"> Week</label>
                        <label class="other-report" style="margin-right: 20px; display: none;" id="month_report"><input type="radio" id="radio_month_report" name="select_date" value="month_report"> Month</label>
                        <label class="other-report" style="display: none;" id="custom_report"><input type="radio" id="radio_custom_report" name="select_date" value="custom_report"> Custom</label>
                    </div>
                    <div class="col-md-12" style="padding-top: 10px;">
                        <input class="form-control datepicker" type="text" name="report_date" id="report_date" style="width: 220px;margin-top: 5px; display: none;" placeholder="Click Here To Select Date" autocomplete="off">
                        <div id="week-picker-wrapper" style="width: 285px; display: none">
                            <div class="input-group">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-rm week-prev">&laquo;</button>
                                </span>
                                <input class="form-control week-picker" name="week_report_picker" id="week_report_picker" value="" data-provide="datepicker" data-date-end-date="0d" style="width: 220px;" placeholder="Click Here To Select Week" autocomplete="off">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-rm week-next">&raquo;</button>
                                </span>
                            </div>
                        </div>

                        <input class="form-control monthpicker" name="month_report_picker" id="month_report_picker" value="" data-provide="datepicker" data-date-end-date="0d" style="width: 220px; display:none" placeholder="Click Here To Select Month" autocomplete="off">

                        <input class="form-control datepicker" type="text" name="report_start_date" id="report_start_date" style="width: 220px;margin-top: 5px; display: none;" placeholder="Click Here To Select Start Date" autocomplete="off">
                        <input class="form-control datepicker" type="text" name="report_end_date" id="report_end_date" style="width: 220px;margin-top: 5px; display: none;" placeholder="Click Here To Select End Date" autocomplete="off">
                    </div>
                    <div class="col-md-12" style="padding-top: 20px; display: none;" id="shift_select">
                        <label style="font-size: 20px; color: #0e83cd">4, Select Shift</label><br/>
                        <label style="margin-right: 20px;display: none;" id="both_shift"><input type="radio" name="select_shift" id="select_both_shift" value="both_shift"> Both Shifts</label>
                        <label style="margin-right: 20px;" id="shift1"><input type="radio" name="select_shift" id="select_shift1" value="shift1" checked> Shift1</label>
                        <label style="margin-right: 20px;" id="shift2"><input type="radio" name="select_shift" id="select_shift2" value="shift2"> Shift2</label>
                        <label style="margin-right: 20px;display: none;" id="blue_shift"><input type="radio" name="select_shift" id="select_blue_shift" value="blue"> Blue</label>
                        <label style="display: none;" id="red_shift"><input type="radio" name="select_shift" id="select_red_shift" value="red"> Red</label>
                    </div>
                    <div class="col-md-12" style="padding-top: 20px;">
                        <button type="submit" class="btn btn-primary" id="run_report">Run Report</button>
                    </div>
                </form>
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
<script>

    var weekpicker, start_date, end_date;

    function set_week_picker(date) {
        start_date = new Date(date.getFullYear(), date.getMonth(), date.getDate() - date.getDay() + 1);
        $("#start_date").val(start_date);

        end_date = new Date(date.getFullYear(), date.getMonth(), date.getDate() - date.getDay() + 7);
        weekpicker.datepicker('update', start_date);
        weekpicker.val(start_date.getDate() + '-' + (start_date.getMonth() + 1) + '-' + start_date.getFullYear() + ' to ' + end_date.getDate() + '-' + (end_date.getMonth() + 1) + '-' + end_date.getFullYear());
    }

    $(document).ready(function () {
        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy'
        });

        if($("#radio_section_report").is(':checked') == true) {
            var report_type = 'sections';
            reports_options(report_type);
            $("#week_report").hide();
            $("#month_report").hide();
            $("#custom_report").hide();

            if($("#radio_day_report").is(':checked') == true) {
                $("#shift_select").show();
                $("#report_date").show();
            }

            $("#both_shift").hide();
            $("#shift1").show();
            $("#shift2").show();
            $("#blue_shift").hide();
            $("#red_shift").hide();
        }

        if($("#radio_andon_machine_report").is(':checked') == true) {
            var report_type = 'andons_machines';
            reports_options(report_type);
            $("#week_report").show();
            $("#month_report").show();
            $("#custom_report").show();

            $("#both_shift").show();
            $("#blue_shift").show();
            $("#red_shift").show();
        }


        $("#section_report").on('click', function () {
            var report_type = 'sections';
            reports_options(report_type);
            $("#week_report").hide();
            $("#month_report").hide();
            $("#custom_report").hide();


            if($("#radio_day_report").is(':checked') == true) {
                $("#shift_select").show();
            }

            if($("#radio_day_report").is(':checked') != true && $("#radio_current_shift").is(':checked') != true) {
                $("#current_shift").click();
            }

            $("#both_shift").hide();
            $("#shift1").show();
            $("#shift2").show();
            $("#blue_shift").hide();
            $("#red_shift").hide();

            $("#report_build_form").attr('action', 'reporting_make.php');
        });


        $("#andon_machine_report").on('click', function () {
            var report_type = 'andons_machines';
            reports_options(report_type);
            $("#week_report").show();
            $("#month_report").show();
            $("#custom_report").show();

            if($("#radio_day_report").is(':checked') == true || $("#radio_current_shift").is(':checked') == true) {
                $("#shift_select").hide();
            } else {
                $("#shift_select").show();
                $("#both_shift").show();
                $("#blue_shift").show();
                $("#red_shift").show();
            }

            $("#report_build_form").attr('action', 'andon_machine_report.php');

        });

        $("#day_report").on('click', function () {
            $("#report_date").show();

            if($("#radio_section_report").is(':checked') == true) {
                $("#shift_select").show();
            } else {
                $("#shift_select").hide();
            }

            $("#month_report_picker").hide();
            $("#week-picker-wrapper").hide();

            $("#report_start_date").hide();
            $("#report_end_date").hide();

        });

        $("#current_shift").on('click', function () {
            $("#report_date").hide();
            $("#week-picker-wrapper").hide();
            $("#month_report_picker").hide();
            $("#report_start_date").hide();
            $("#report_end_date").hide();
            $("#shift_select").hide();
        });

        $(".other-report").on('click', function () {
            $("#shift_select").show();
            $("#both_shift").show();
            $("#blue_shift").show();
            $("#red_shift").show();
        });


        $('#month_report_picker').datepicker({
            autoclose: true,
            forceParse: false,
            minViewMode: 1,
            format: 'mm-yyyy'
        });

        weekpicker = $('.week-picker');

        //console.log(weekpicker);
        weekpicker.datepicker({
            autoclose: true,
            forceParse: false,
            format: 'dd-mm-yyyy',
            weekStart: 1,
            container: '#week-picker-wrapper',
        }).on("changeDate", function (e) {
            set_week_picker(e.date);
        });

        $('.week-prev').on('click', function () {
            var prev = new Date(start_date.getTime());
            prev.setDate(prev.getDate() - 2);
            set_week_picker(prev);
        });
        $('.week-next').on('click', function () {
            var next = new Date(end_date.getTime());
            next.setDate(next.getDate() + 1);
            set_week_picker(next);
        });

        set_week_picker(new Date('<?php echo $live_date;?>'));

        $("#week_report").on('click', function () {
            $("#report_date").hide();
            $("#month_report_picker").hide();
            $("#week-picker-wrapper").show();

            $("#report_start_date").hide();
            $("#report_end_date").hide();
        });

        $("#month_report").on('click', function () {
            $("#report_date").hide();
            $("#month_report_picker").show();
            $("#week-picker-wrapper").hide();

            $("#report_start_date").hide();
            $("#report_end_date").hide();
        });

        $("#custom_report").on('click', function () {
            $("#report_date").hide();
            $("#month_report_picker").hide();
            $("#week-picker-wrapper").hide();

            $("#report_start_date").show();
            $("#report_end_date").show();

        });
    });

    function reports_options(report_type)
    {
        $.ajax({
            url: "reporting_actions.php",
            method: "post",
            data: {action:'reports_options', report_type:report_type},
            dataType:"HTML"
        }).done(function (html) {
            $("#select_report").html(html)
        });
    }
</script>
</html>

