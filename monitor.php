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
$shift = $live_shift;
$graph_date = $live_date;

if(isset($_POST['stop_refresh_status']))
    $stop_refresh_status = $_POST['stop_refresh_status'];
else
    $stop_refresh_status = "refresh";

if($stop_refresh_status == "refresh")
    $refresh_button_text = "RESUME REFRESH";
else
    $refresh_button_text = "STOP REFRESH";

$page_name = "Overview";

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
            <form id="graph_form" action="" method="post">
                <input type="hidden" name="stop_refresh_status" id="stop_refresh_status" value="<?php echo $stop_refresh_status; ?>">
            </form>
            <div class="row">
                <div class="col-md-7" style="border: 1px solid #2d2d2d; height: 460px;">
                    <h3>Top 10 Issues</h3>
                    <div id="own_issues_bar" style="width: 100%; height: 400px;"></div>
                </div>
                <div class="col-md-5" style="border: 1px solid #2d2d2d; height: 460px; padding: 10px;">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Area</th>
                            <th>Plan</th>
                            <th>Target</th>
                            <th>Actual</th>
                            <th>OPR</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $areas = array(
                            'ZONE D', 'COLD TEST', 'ZONE AB', 'ZONE C', 'AUTO ZONE', 'SPS', 'SHORT BLOCK', 'HEAD SUB'
                        );

                        foreach ($areas as $area) {
                            echo '<tr>';
                            echo '<td style="height: 50px; vertical-align: middle">'.$area.'</td>';
                            $plan = get_setting('overview_plan', $area);
                            if(empty($plan))
                                $plan = 0;

                            $actual_tag = get_setting('overview_tag', $area);

                            if($area == 'SPS')
                                $output_ct = get_setting('output_ct', 'ZONE D');
                            else
                                $output_ct = get_setting('output_ct', $area);

                            if($output_ct == "") {
                                $output_ct = 0;
                                $target = 0;
                                $opr = 0;
                            }
                            else {
                                $output_ct = floatval($output_ct);
                                $result = get_target_from_output_ct($output_ct, $actual_tag, $live_shift, $live_date);
                                $target = $result['target'];
                                $opr = $result['opr'];
                            }

                            $time = get_start_end_time($live_date, $live_shift);
                            $actual = get_live_amount($actual_tag, $tblLive, $time['start'], $time['end']);

                            $color_value = get_setting('overview_color_value', $area);

                            echo '<td style="height: 50px; vertical-align: middle"><span class="ct-value" data-set_type="overview_plan" data-area="'.$area.'" style="cursor: pointer;">'.$plan.'</span>';
                            echo "<input type='number' class='form-control ct-input' value='".$plan."' style='display:none; width:120px;' step='0.1'>";
                            echo "<button type='button' style='display:none; margin-left:10px; margin-top:3px;' class='btn btn-success save-ct' data-set_type='overview_plan' value='".$area."'>Save</button>";
                            echo '</td>';

                            echo '<td style="height: 50px; vertical-align: middle"><span class="target_value">'.$target.'</span></td>';

                            echo '<td style="height: 50px; vertical-align: middle" class="value-td">'.$actual.'</td>';
                            if($opr >= $color_value)
                                echo '<td style="height: 50px; vertical-align: middle; background-color: #92D04F"><span class="opr_value">'.$opr.'</span>%</td>';
                            else
                                echo '<td style="height: 50px; vertical-align: middle; background-color: #F92403; color: #fff"><span class="opr_value">'.$opr.'</span>%</td>';
                            echo '</tr>';
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12" style="border: 1px solid #2d2d2d; margin-bottom: 20px;">
                    <?php
                    $areas = array(
                        'Zone C',
                        'Auto Zone',
                        'Zone A',
                        'Cam Housing',
                        'Head Sub',
                        'Short Block',
                    );
                    $data = array();
                    foreach ($areas as $area) {
                        $actual_tag = get_setting('overview_buffer_tag', $area);
                        $actual = get_live_amount($actual_tag, $tblLive);
                        if($opr >= $color_value)
                            $bg_color = '#70AD46';
                        else
                            $bg_color = '#F92403';
                        $data[$area]['value'] = $actual;
                        $data[$area]['bgColor'] = $bg_color;
                    }
                    ?>
                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 1000 260" style="enable-background:new 0 0 1000 260;" xml:space="preserve">
                        <g>
                            <rect fill="#499bed" x="5.49737" y="42.99579" width="137" height="31" id="svg_1" stroke="#499bed"/>
                            <rect fill="#499bed" x="5.49737" y="112.99579" width="137" height="31" id="svg_3" stroke="#499bed"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="56.49737" y="134.99579" id="svg_4" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">SPS A&amp;B</text>
                            <rect fill="#499bed" x="192.57461" y="43.99579" width="712.99998" height="31" id="svg_5" stroke="#499bed"/>
                            <rect stroke="#499bed" fill="#499bed" x="190.93432" y="113.3555" width="715.07915" height="31" id="svg_6"/>
                            <rect transform="rotate(90 178.997 94.4956)" fill="#499bed" x="128.49737" y="78.99579" width="101" height="31" id="svg_7" stroke="#499bed"/>
                            <rect transform="rotate(90 921.002 94.456)" fill="#499bed" x="870.74443" y="78.95619" width="100.51797" height="31" id="svg_9" stroke="#499bed"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="81.49737" y="64.99579" id="svg_2" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">SPS D</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="203.49737" y="64.99579" id="svg_8" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">ZONE C</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="399.56017" y="64.99579" id="svg_10" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">AUTO ZONE</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="610.51" y="64.99579" id="svg_11" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">ZONE D</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="728.46344" y="63.99579" id="svg_14" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">COLD TEST</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="322.76277" y="135.71" id="svg_16" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">ZONE B</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="573.80625" y="136.71" id="svg_17" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">ZONE A</text>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="848.85507" y="135.71" id="svg_18" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">CONV</text>
                            <rect stroke="#499bed" fill="#499bed" x="170.48348" y="194.02354" width="166" height="31" id="svg_19"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="176.48348" y="216.02354" id="svg_20" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">CAM HOUSING</text>
                            <rect stroke="#499bed" fill="#499bed" x="429.48975" y="194.02354" width="246.00001" height="31" id="svg_21"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="567.49644" y="216.02354" id="svg_22" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">HEAD SUB</text>
                            <rect stroke="#499bed" fill="#499bed" x="729.66941" y="194.02354" width="207" height="31" id="svg_23"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="801.67608" y="216.02354" id="svg_24" font-size="18" font-family="sans-serif" text-anchor="start" xml:space="preserve">SHORT BLOCK</text>
                            <rect stroke="#499bed" id="svg_25" height="61" width="54" y="26.49579" x="326.99737" stroke-dasharray="null" stroke-width="0" fill="<?php echo $data['Zone C']['bgColor'];?>"/>
                            <rect stroke="#ffffff" id="svg_26" height="34" width="45" y="46.49579" x="331.99737" stroke-dasharray="null" stroke-width="0" fill="#ffffff"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="335.49737" y="38.99579" id="svg_27" font-size="9" font-family="sans-serif" text-anchor="start" xml:space="preserve">BUFFER</text>
                            <rect stroke="#499bed" id="svg_28" height="61" width="54" y="26.49579" x="545.00654" stroke-dasharray="null" stroke-width="0" fill="<?php echo $data['Auto Zone']['bgColor'];?>"/>
                            <rect stroke="#ffffff" id="svg_29" height="34" width="45" y="46.49579" x="550.00654" stroke-dasharray="null" stroke-width="0" fill="#ffffff"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="553.50654" y="38.99579" id="svg_30" font-size="9" font-family="sans-serif" text-anchor="start" xml:space="preserve">BUFFER</text>
                            <rect stroke="#499bed" id="svg_31" height="61" width="54" y="170.49579" x="332.99737" stroke-dasharray="null" stroke-width="0" fill="<?php echo $data['Cam Housing']['bgColor'];?>"/>
                            <rect stroke="#ffffff" id="svg_32" height="34" width="45" y="190.49579" x="337.99737" stroke-dasharray="null" stroke-width="0" fill="#ffffff"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="341.49737" y="182.99579" id="svg_33" font-size="9" font-family="sans-serif" text-anchor="start" xml:space="preserve">BUFFER</text>
                            <rect stroke="#499bed" id="svg_35" height="61" width="54" y="169.49579" x="418.99737" stroke-dasharray="null" stroke-width="0" fill="<?php echo $data['Head Sub']['bgColor'];?>"/>
                            <rect stroke="#ffffff" id="svg_36" height="34" width="45" y="189.49579" x="423.99737" stroke-dasharray="null" stroke-width="0" fill="#ffffff"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="427.49737" y="181.99579" id="svg_37" font-size="9" font-family="sans-serif" text-anchor="start" xml:space="preserve">BUFFER</text>
                            <rect stroke="#499bed" id="svg_41" height="61" width="54" y="169.49579" x="698.04989" stroke-dasharray="null" stroke-width="0" fill="<?php echo $data['Short Block']['bgColor'];?>"/>
                            <rect stroke="#ffffff" id="svg_42" height="34" width="45" y="189.49579" x="703.04989" stroke-dasharray="null" stroke-width="0" fill="#ffffff"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="706.54989" y="181.99579" id="svg_43" font-size="9" font-family="sans-serif" text-anchor="start" xml:space="preserve">BUFFER</text>
                            <rect stroke="#499bed" id="svg_44" height="61" width="54" y="93.49579" x="660.04989" stroke-dasharray="null" stroke-width="0" fill="<?php echo $data['Zone A']['bgColor'];?>"/>
                            <rect stroke="#ffffff" id="svg_45" height="34" width="45" y="113.49579" x="665.04989" stroke-dasharray="null" stroke-width="0" fill="#ffffff"/>
                            <text font-weight="bold" fill="#ffffff" stroke="#0f87ff" stroke-width="0" stroke-dasharray="null" stroke-opacity="null" x="668.54989" y="105.99579" id="svg_46" font-size="9" font-family="sans-serif" text-anchor="start" xml:space="preserve">BUFFER</text>
                            <path id="svg_47" d="m292.13041,64.60698l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54333,0l3.54331,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24545l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path id="svg_48" d="m524.34583,64.60698l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path id="svg_49" d="m695.34876,64.60698l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path id="svg_50" d="m849.35201,64.60698l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path transform="rotate(-180 824.36 128.381)" id="svg_51" d="m823.1795,133.63596l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path transform="rotate(-180 552.344 128.382)" id="svg_52" d="m551.16297,133.63596l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path transform="rotate(-180 302.225 128.382)" id="svg_53" d="m301.0427,133.63596l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path transform="rotate(-180 544.223 208.382)" id="svg_54" d="m543.0427,213.63596l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <path transform="rotate(-180 782.433 209.382)" id="svg_55" d="m781.25269,214.63596l4.12226,-3.24545l-7.97018,0l-7.97017,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72507,-1.58491 -3.83349,-3.24545l-3.8335,-3.01917l3.54332,0l3.54332,0l5.41144,4.25407l5.41144,4.25407l-5.42182,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="0" stroke="#0f87ff" fill="#ffffff"/>
                            <line id="svg_56" y2="144.49579" x2="193.99737" y1="43.49579" x1="194.99737" fill-opacity="null" stroke-dasharray="null" stroke-width="null" stroke="#000000" fill="none"/>
                            <line stroke="#000000" id="svg_59" y2="144.82913" x2="400.99737" y1="113.16245" x1="400.99737" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="null" fill="none"/>
                            <line stroke="#000000" id="svg_61" y2="75.16248" x2="719.99737" y1="43.82912" x1="719.99737" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="null" fill="none"/>
                            <line stroke="#000000" id="svg_62" y2="144.16211" x2="905.3307" y1="43.49579" x1="905.3307" fill-opacity="null" stroke-opacity="null" stroke-dasharray="null" stroke-width="null" fill="none"/>
                            <text xml:space="preserve" text-anchor="start" font-family="sans-serif" font-size="28" id="svg_63" y="75.49274" x="338" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#000000"><?php echo $data['Zone C']['value']; ?></text>
                            <text xml:space="preserve" text-anchor="start" font-family="sans-serif" font-size="28" id="svg_64" y="75.49274" x="560" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#000000"><?php echo $data['Auto Zone']['value']; ?></text>
                            <text xml:space="preserve" text-anchor="start" font-family="sans-serif" font-size="28" id="svg_65" y="139.49555" x="673" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#000000"><?php echo $data['Zone A']['value']; ?></text>
                            <text xml:space="preserve" text-anchor="start" font-family="sans-serif" font-size="28" id="svg_66" y="216.49893" x="712" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#000000"><?php echo $data['Short Block']['value']; ?></text>
                            <text xml:space="preserve" text-anchor="start" font-family="sans-serif" font-size="28" id="svg_67" y="218.49902" x="431" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#000000"><?php echo $data['Head Sub']['value']; ?></text>
                            <text xml:space="preserve" text-anchor="start" font-family="sans-serif" font-size="28" id="svg_68" y="217.49897" x="345" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#000000"><?php echo $data['Cam Housing']['value']; ?></text>
                            <path id="svg_69" d="m125.12309,29.60544l4.12226,-3.24545l-7.97019,0l-7.97016,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72508,-1.58491 -3.83349,-3.24546l-3.8335,-3.01916l3.54332,0l3.54332,0l5.41144,4.25407l5.41143,4.25407l-5.42181,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#0f87ff"/>
                            <path id="svg_70" d="m125.12309,168.73649l4.12226,-3.24545l-7.97019,0l-7.97016,0l0,-2.00909l0,-2.00909l7.87873,0c4.3333,0 7.87873,-0.10183 7.87873,-0.22629c0,-0.12446 -1.72508,-1.58491 -3.83349,-3.24546l-3.8335,-3.01916l3.54332,0l3.54332,0l5.41144,4.25407l5.41143,4.25407l-5.42181,4.24593l-5.42182,4.24593l-3.73026,0l-3.73027,0l4.12227,-3.24546l0,0z" stroke-dasharray="null" stroke-width="0" stroke="#ffffff" fill="#0f87ff"/>
                        </g>

                    </svg>

                </div>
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
        own_issues_bar();
        $(".ct-value").on('click', function () {
            var td = $(this).closest('td');
            td.find('.save-ct').show();
            td.find('.ct-input').css('display','inline');
            td.find('.ct-input').show();
            $(this).hide();
        });

        $(".save-ct").on('click', function () {
            var td = $(this).closest('td');
            var tr = $(this).closest('tr');
            var zone = $(this).val();
            var set_value = td.find('.ct-input').val();
            var set_type = $(this).data('set_type');

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {zone:zone, set_value:set_value, set_type:set_type, action:'save_output_setting'},
            }).done(function (res) {
                if(res != "fail") {
                    td.find('.ct-value').text(set_value);
                    td.find('.ct-value').show();
                    td.find('.save-ct').hide();
                    td.find('.ct-input').hide();
                }
            });
        });

        //Refresh page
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

    })


    function own_issues_bar()
    {
        var graph_date = $("#live_date").val();
        var shift = $("#live_shift").val();
        //var g_zone = $("#graph_zone").val();
        $.ajax({
            url: "./reporting/reporting_actions.php",
            method: "post",
            data: {
                action:"get_top10_own_issues",
                graph_date:graph_date,
                shift:shift
            }
        }).done(function (res) {
            var g_data = JSON.parse(res);
            console.log(g_data);
            g_data[0].time = parseFloat(g_data[0].time);
            g_data[1].time = parseFloat(g_data[1].time);

            AmCharts.makeChart("own_issues_bar", {
                "theme": "light",
                "type": "serial",
                "dataProvider": g_data,
                "sortColumns": true,
                "valueAxes": [{
                    "id": "v1",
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
                    "clustered": false,
                    "columnWidth": 0.7,
                    "valueField": "time",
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
                    "valueField": "count",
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
                    "columnWidth": 0.5,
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
</script>
</html>
