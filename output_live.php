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

$output_value = -9;
$shift = $live_shift;
$graph_date = $live_date;
$page_name = "Output Live";
$page_index = "live";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="refresh" content="30">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name; ?></title>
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

    <style>
        .title-td {
            font-size: 30px;
        }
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

            <div class="row" style="padding-top: 50px;">
                <table class="table table-responsive table-bordered">
                    <tr>
                        <th colspan="6" class="title-td">Main Line</th>
                    </tr>
                    <tr>
                        <th colspan="2" class="title-td">Live Output</th>
                        <th class="title-td">+ - To D</th>
                        <th class="title-td">Zone Output CT</th>
                        <th class="title-td">Zone Output OPR</th>
                    </tr>
                    <?php
                    $zone_d = 0;
                    foreach ($output_zones as $zone) {
                        echo "<tr>";
                        echo "<td class='title-td'>".$zone."</td>";

                        $output_ct = get_setting('output_ct', $zone);
                        if($output_ct == "")
                            $output_ct = 0;
                        else
                            $output_ct = floatval($output_ct);

                        $output_tag = get_setting('output_actual_tag', $zone);
                        $actual_value = get_live_amount($output_tag, "live");
                        $color_value = get_setting('output_ct_color', $zone);
                        if($output_ct < $color_value)
                            $background_color = "#fc0d1b";
                        else
                            $background_color = "#1aaf54";
                        echo "<td class='title-td value-td' style='min-width: 150px;'>".$actual_value."</td>";
                        if($zone == "ZONE D") {
                            echo '<td style="background-color: #454545;min-width: 150px;"></td>';
                            $zone_d = $actual_value;
                        }
                        else{
                            $diff = $actual_value - $zone_d;
                            if($diff < $output_value)
                                echo '<td style="background-color: #fc0d1b; color: #fff; font-weight: bold; font-size: 30px;min-width: 150px;">'.$diff.'</td>';
                            else
                                echo '<td style="background-color: #1aaf54; color: #fff; font-weight: bold; font-size: 30px;min-width: 150px;">'.$diff.'</td>';
                        }

                        echo "<td class='title-td' style='background-color: ".$background_color."' data-color_value='".$color_value."'><span class='ct-value' style='cursor: pointer;'>".$output_ct."</span>";
                        echo "<input type='number' class='form-control ct-input' value='".$output_ct."' style='display:none; width:120px;' step='0.1'>";
                        echo "<input type='hidden' class='form-control output_tag' value='".$output_tag."' style='display:none;'>";
                        echo "<button type='button' style='display:none; margin-left:10px; margin-top:3px;' class='btn btn-success save-ct' value='".$zone."'>Save</button>";
                        echo "</td>";
                        if($actual_value == 0)
                            echo "<td class='title-td opr_value'>0</td>";
                        else {
                            if($output_ct == 0)
                                echo "<td class='title-td opr_value'>100</td>";
                            else{
                                $output_opr = get_live_opr($output_ct, $output_tag, $shift, $graph_date);
                                echo "<td class='title-td opr_value'>".$output_opr."</td>";
                            }
                        }
                        echo "</tr>";
                    }
                    ?>
                </table>
            </div>
        </div>
        <input type="hidden" id="graph_date" value="<?php echo $graph_date;?>">
        <input type="hidden" id="shift" value="<?php echo $shift;?>">
    </main>
</div>

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function(){

        $(".ct-value").on('click', function () {
            var td = $(this).closest('td');
            td.find('.save-ct').show();
            td.find('.ct-input').css('display','inline');
            td.find('.ct-input').show();
            td.find('.ct-input').focus();
            $(this).hide();
        });

        $(".save-ct").on('click', function () {
            var td = $(this).closest('td');
            var tr = $(this).closest('tr');
            var zone = $(this).val();
            var set_value = td.find('.ct-input').val();

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {zone:zone, set_value:set_value, set_type:'output_ct', action:'save_output_setting'},
            }).done(function (res) {
                if(res != "fail") {
                    var color_value = td.data('color_value');
                    if(set_value < color_value)
                        td.css('background-color', '#fc0d1b');
                    else
                        td.css('background-color', '#1aaf54');
                    td.find('.ct-value').text(set_value);
                    td.find('.ct-value').show();
                    td.find('.save-ct').hide();
                    td.find('.ct-input').hide();

                    //Calculation opr
                    var val = parseFloat(tr.find('.value-td').text());
                    var output_tag = tr.find('.output_tag').val();
                    var shift = $("#shift").val();
                    var g_date = $("#graph_date").val();
                    $.ajax({
                        url: "actions.php",
                        method: "post",
                        data: {opr_time:set_value, actual_value:val, output_tag:output_tag, shift:shift, graph_date:g_date, action:'get_output_opr'},
                    }).done(function (res) {
                        tr.find('.opr_value').text(parseFloat(res).toFixed(2));
                    });
                }
            });
        });
    });
</script>
</html>