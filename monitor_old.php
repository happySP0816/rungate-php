<?php
require_once("./config/config.php");
require_once("functions.php");

// Get Live graph date and shift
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

$page_index = "live";

if(isset($_POST['stop_refresh_status']))
    $stop_refresh_status = $_POST['stop_refresh_status'];
else
    $stop_refresh_status = "refresh";

if($stop_refresh_status == "refresh")
    $refresh_button_text = "RESUME REFRESH";
else
    $refresh_button_text = "STOP REFRESH";

$page_name = "Monitor";
$shift_color = get_shift_color($live_date, $live_shift);
$time_set = get_start_end_time($live_date, $live_shift);
$overview_zones = array('A', 'B', 'C', 'D', 'Cold Test', 'Auto');
foreach ($overview_zones as $zone){
    $tag = get_setting('overview_tag', $zone);
    $key = str_replace(" ", "_", strtolower($zone)).'_value';
    $zone_data[$key] = get_live_amount($tag, $tblAndon, $time_set['start'], $time_set['end']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name; ?></title>

    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-datepicker3.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet"/>
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js')}}"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js')}}"></script>
    <![endif]-->
    <script src="js/jquery-3.2.1.min.js"></script>
    <script src="js/moment.min.js"></script>
    <script src="js/amcharts/amcharts.js"></script>
    <script src="js/amcharts/serial.js"></script>
    <script src="js/amcharts/themes/light.js"></script>
    <script src="js/amcharts/plugins/export/export.min.js"></script>
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all" />

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">

    <style type="text/css">

    </style>
</head>
<body onload="startTime()">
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
            <div class="row" style="padding:10px;" id="main_div">
                <form id="graph_form" action="" method="post">
                    <input type="hidden" name="stop_refresh_status" id="stop_refresh_status" value="<?php echo $stop_refresh_status; ?>">
                </form>
                <div class="col-md-6">
                    <div class="row monitor" id="hrd">
                        <div class="tops" id="tops">
                            <h3 data-target="#hrdModal" data-toggle="modal" style="cursor: pointer">HRD/SAFETY</h3>
                        </div>
                        <?php
                        include ("./display/hrd_safety.php");
                        ?>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="monitor" id="red_time_stopped" style="border: 5px solid #0065b8">
                        <div class="tops" id="tops">
                            <h3 data-target="#redTimeStopModal" data-toggle="modal" style="cursor: pointer">RED TIME STOPPED</h3>
                        </div>
                        <?php
                        include ("./display/red_time_stopped.php");
                        ?>
                    </div>
                </div>

                <div class="col-md-12" style="margin-top: 10px;">
                    <div class="monitor" id="new_section" style="border: 5px solid #0065b8; text-align: center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 600" style="width: 100%;">
                            <defs>
                                <style>
                                    .cls-1, .cls-2, .cls-3 {
                                        fill: #fff;
                                        stroke: #636363;
                                    }

                                    .cls-1 {
                                        stroke-width: 70px;
                                    }

                                    .cls-2 {
                                        stroke-width: 20px;
                                    }

                                    .cls-3 {
                                        stroke-width: 10px;
                                    }

                                    .cls-4 {
                                        font-size: 72px;
                                        text-align: center;
                                    }

                                    .cls-4, .cls-5 {
                                        text-align: center;
                                    }

                                    .cls-5 {
                                        font-size: 48px;
                                        fill: #4e4e4e;
                                    }
                                </style>
                            </defs>
                            <rect class="cls-1" x="73" y="183" width="1466" height="357"/>
                            <rect id="zone_c_rect" class="cls-2" x="214" y="51" width="259" height="146"/>
                            <rect id="zone_a_rect" class="cls-3" x="853" y="454" width="189" height="95"/>
                            <rect id="auto_zone_rect" class="cls-2" x="578" y="50" width="248" height="140"/>
                            <rect id="zone_d_rect" class="cls-3" x="980" y="93" width="179" height="98"/>
                            <rect id="cold_test_rct" class="cls-3" x="1275" y="93" width="169" height="98"/>
                            <rect id="zone_b_rect" class="cls-3" x="1160" y="451" width="184" height="100"/>
                            <text id="zone_c_value" data-name="106" class="cls-4" x="282.389" y="141"><?php echo $zone_data['c_value']; ?></text>
                            <text id="ZONE_C" data-name="ZONE C" class="cls-5" x="260.926" y="302">ZONE C</text>
                            <text id="AUTO_ZONE" data-name="AUTO ZONE" class="cls-5" x="572.926" y="304">AUTO ZONE</text>
                            <text id="ZONE_D" data-name="ZONE D" class="cls-5" x="994.926" y="301">ZONE D</text>
                            <text id="COLD_TEST" data-name="COLD TEST" class="cls-5" x="1235.926" y="297">COLD TEST</text>
                            <text id="ZONE_A" data-name="ZONE A" class="cls-5" x="870.926" y="439">ZONE A</text>
                            <text id="ZONE_B" data-name="ZONE B" class="cls-5" x="1173.926" y="438">ZONE B</text>
                            <text id="auto_zone_value" data-name="105" class="cls-4" x="642.389" y="141"><?php echo $zone_data['auto_value']; ?></text>
                            <text id="zone_d_value" data-name="104" class="cls-4" x="1011.389" y="166"><?php echo $zone_data['d_value']; ?></text>
                            <text id="cold_test_value" data-name="103" class="cls-4" x="1304.389" y="169"><?php echo $zone_data['cold_test_value']; ?></text>
                            <text id="zone_a_value" data-name="102" class="cls-4" x="888.389" y="526"><?php echo $zone_data['a_value']; ?></text>
                            <text id="zone_b_value" data-name="101" class="cls-4" x="1189.389" y="527"><?php echo $zone_data['b_value']; ?></text>
                        </svg>
                    </div>
                </div>

                <div class="col-md-12" style="height: 20px;"></div>
            </div>
        </div>
    </main>

    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>
<input type="hidden" name="live_date" id="live_date" value="<?php echo $live_date?>">
<input type="hidden" name="live_shift" id="live_shift" value="<?php echo $live_shift?>">

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function(){

        $(window).scroll(function() {
            var winScrollTop = $(window).scrollTop();
            var winHeight = $(window).height();
            var floaterHeight = $('#stop_refresh').outerHeight(true);
            var fromBottom = 20;
            var top = winScrollTop + winHeight - floaterHeight - fromBottom;
            $('#stop_refresh').css({'top': top + 'px'});
        });

        var page_index = '<?php echo $page_index; ?>';

        var t = window.setInterval(function() {

            var stop_refresh_status = $("#stop_refresh_status").val();
            console.log(stop_refresh_status);
            if (stop_refresh_status == "refresh") {
                $("#graph_form").attr('action', '');
                $("#graph_form").attr('target', '_self');
                $("#graph_form").submit();

            }
        }, 30000);

        $("#stop_refresh").on('click', function(e){
            e.preventDefault();
            var current_state = $(this).data('stop');
            if(current_state == "stop") {
                $(this).data('stop', 'resume');
                $(this).text('RESUME REFRESH');
                $("#stop_refresh_status").val("stop");
            } else{
                $(this).data('stop', 'stop');
                $(this).text('STOP REFRESH');
                $("#stop_refresh_status").val("refresh");
            }
        });
    });
</script>
</html>
