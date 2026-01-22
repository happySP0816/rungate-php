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
    <link href="css/bootstrap-datepicker3.min.css" rel="stylesheet">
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
                <h3 style="text-align: left; padding-left: 20px; color:#264e84">Rungate Reporting Select</h3>
                <form id="report_build_form" method="post" action="reporting_make.php">
                <div class="col-md-12">
                    <label>1. Select Report</label><br/>
                    <Select id="select_report" name="select_report" class="form-control" style="width: auto; min-width: 200px;" required>
                        <option></option>
                        <?php
                        $query = "SELECT * FROM {$tblReports}";
                        $result = $db->query($query);
                        while($row = mysqli_fetch_object($result)) {
                            echo "<option value='".$row->id."'>".$row->report_name."</option>";
                        }
                        ?>
                    </Select>
                </div>

                <div class="col-md-12" style="padding-top: 20px;">
                    <label>2. Select Date/Shift</label><br/>
                    <label><input type="radio" name="select_shift" value="current_shift" checked> Current Shift</label> / Or<br/>
                </div>
                <div class="col-md-12" style="padding-top: 10px;">
                    <input class="form-control datepicker" type="text" name="report_date" id="report_date" style="width: 185px;margin-top: 5px;" placeholder="Click Here To Select Date">
                </div>
                <div class="col-md-12" style="padding-top: 20px;">
                    <label><input type="radio" name="select_shift" id="select_shift1" value="shift1"> Shift1</label>
                    <label><input type="radio" name="select_shift" id="select_shift2" value="shift2"> Shift2</label>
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
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function(){
        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy'
        });

        $("#run_report").on('click',function () {
            var report_date = $("#report_date").val();
            if(($('#select_shift1').is(':checked') || $('#select_shift1').is(':checked')) && report_date == "") {
                $("#report_date").focus();
                return false;
            }
        });
    });
</script>
</html>

