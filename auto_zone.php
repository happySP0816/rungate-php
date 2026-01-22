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
//Get shift
if (isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    $shift = $live_shift;
}

if (isset($_POST['graph_date'])) {
    $graph_date = convert_date_string($_POST['graph_date']);
} else {
    $graph_date = $live_date;
}

$page_index = "live";

if ($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
} else {
    $page_index = "history";
}


//Get Trend Value of time and count
$time_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'az_time_trend' AND set_zone='{$graph_zone}'";
$time_trend_res = $db->query($time_trend_query);
$time_trend_obj = mysqli_fetch_object($time_trend_res);

if ($time_trend_obj) {
    $time_trend = $time_trend_obj->set_value;
} else {
    $time_trend = 40;
}

$count_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'az_count_trend' AND set_zone='{$graph_zone}'";
$count_trend_res = $db->query($count_trend_query);
$count_trend_obj = mysqli_fetch_object($count_trend_res);

if ($count_trend_obj) {
    $count_trend = $count_trend_obj->set_value;
} else {
    $count_trend = 15;
}

if (isset($_POST['graph_zone'])) {
    $graph_zone = $_POST['graph_zone'];
} else {
    $graph_zone = "d";
}

/////////////////////////////////////////////

if ($shift == "shift1&2") {
    if ($graph_date == $live_date) {
        $g_data = array();
        if ($live_shift == "shift1") {
            $g_data[0] = json_decode(get_autozone_data($graph_date, "shift1", $graph_zone), true);
            $g_data[1] = json_decode(get_autozone_data($graph_date, "shift2", $graph_zone), true);
        } else {
            $g_data[0] = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'auto_zone'), true);
            $g_data[1] = json_decode(get_autozone_data($graph_date, "shift2", $graph_zone, 'auto_zone'), true);
        }

    } else {
        $g_data[0] = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'auto_zone'), true);
        $g_data[1] = json_decode(get_history_data($graph_date, "shift2", $graph_zone, 'auto_zone'), true);
    }

    $data = array();

    array_walk_recursive($g_data, function ($item, $key) use (&$data) {
        $data[$key] = isset($data[$key]) ? $item + $data[$key] : $item;
    });

    $graph_data = json_encode($data, true);
    $view_data = json_decode($graph_data);

} else {
    if ($page_index == "live") {
        $graph_data = get_autozone_data($graph_date, $shift, $graph_zone);
        $view_data = json_decode($graph_data);
    } else {
        $graph_data = get_history_data($graph_date, $shift, $graph_zone, 'auto_zone');
        $view_data = json_decode($graph_data);
    }
}


$page_name = "Auto Zone";

$shift_color = get_shift_color($graph_date, $shift);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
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
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>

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
            <div class="row" style="min-height: 40px; background-color: #373950; color: #fff; padding: 10px; margin-top: 10px;">
                <form method="post" action="" id="graph_form" name="graph_form">
                    <div class="col-md-4">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date"
                               id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker"
                               data-date-end-date="0d">
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="graph_zone" id="graph_zone" value="<?php echo $graph_zone; ?>">
                        <input type="hidden" name="machine" id="machine">
                        <button type="submit" class="btn btn-primary">Load Date</button>
                    </div>
                </form>
                <div class="col-md-4">
                    <strong>SELECT ZONE:</strong>&nbsp;&nbsp;
                    <div id='select_zone' data-zone='d' class="btn-group zone-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_zone' style="text-transform: uppercase">Zone <?php echo $graph_zone; ?></span>&nbsp;&nbsp;<span
                                    class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-zone="a&b"><a href="#">ZONE A&B</a></li>
                            <li data-zone="c"><a href="#">ZONE C</a></li>
                            <li data-zone="d"><a href="#">ZONE D</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <!--<input type="text" style="width: 150px; display: inline-block" class="form-control" value="ZONE D">-->
                    <div id='select_shift' data-zone='d' class="btn-group shift-select" style='width: 120px;'>
                        <?php
                        if($shift_color != "") {
                            ?>
                            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                    aria-haspopup="true" aria-expanded="false"
                                    style='width: 120px; background-color: <?php echo $shift_color; ?>; color: #fff;'>
                                <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift; ?></span>&nbsp;&nbsp;<span
                                        class="caret"></span>
                            </button>
                            <?php
                        } else {
                            ?>
                            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                    aria-haspopup="true" aria-expanded="false"
                                    style='width: 120px;'>
                                <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift; ?></span>&nbsp;&nbsp;<span
                                        class="caret"></span>
                            </button>
                            <?php
                        }
                        ?>
                        <ul class="dropdown-menu">
                            <li data-zone="a&b"><a href="#">Zone A&B</a></li>
                            <li data-zone="c"><a href="#">Zone C</a></li>
                            <li data-zone="d"><a href="#">Zone D</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="row" style="display: block;" id="loading">
                <div class="col-md-12" style="text-align: center">
                    <img src="images/loader.png">
                </div>
                <div class="col-md-12" style="text-align: center">
                    <h3>Loading</h3>
                </div>
            </div>

            <div class="row" style="padding: 10px 0px; display: none;" id="main_div">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div id="chartdiv" style="height: 540px;"></div>

                    <?php
                    if($graph_zone == 'c' || $graph_zone == 'd') {
                        ?>

                        <div style="text-align: center; width: 100%;padding: 20px;">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0097"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0097 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMTS0097TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0084"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0084 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0084TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0070"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0070 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMTS0070TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0103"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0103 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZY0103TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0067"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0067 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMTS0067TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0093"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0093 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMTS0093TIME); ?></span>
                            </button>
                        </div>
                        <div style="text-align: center; width: 100%;padding: 20px;">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0097"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0097 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMTS0097COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0084"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0084 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0084COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0070"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0070 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMTS0070COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0103"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0103 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZY0103COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0067"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0067 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMTS0067COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0093"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0093 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMTS0093COUNT; ?></span>
                            </button>
                        </div>

                        <?php
                    } else {
                        ?>
                        <div style="text-align: center; width: 100%;padding: 10px;">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0102"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0102 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZY0102TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0081"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0081 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0081TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZK0096"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZK0096 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZK0096TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0069"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0069 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMTS0069TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0054"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0054 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZY0054TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0078"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0078 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0078TIME); ?></span>
                            </button>
                        </div>
                        <div style="text-align: center; width: 100%;padding: 10px;">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0102"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0102 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZY0102COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0081"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0081 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0081COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZK0096"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZK0096 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZK0096COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMTS0069"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMTS0069 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMTS0069COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0054"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0054 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZY0054COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0078"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0078 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0078COUNT; ?></span>
                            </button>
                        </div>


                        <div style="text-align: center; width: 100%;padding: 10px;margin-top: 30px">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0194"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0194 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZY0194TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0079"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0079 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0079TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZK0098"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZK0098 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZK0098TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0101"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0101 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMZY0101TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0080"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0080 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0080TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0086"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0086 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0086TIME); ?></span>
                            </button>
                        </div>
                        <div style="text-align: center; width: 100%;padding: 10px;">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0194"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0194 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZY0194COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0079"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0079 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0079COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZK0098"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZK0098 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZK0098COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMZY0101"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMZY0101 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMZY0101COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0080"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0080 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0080COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0086"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0086 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0086COUNT; ?></span>
                            </button>
                        </div>


                        <div style="text-align: center; width: 100%;padding: 10px; margin-top: 30px">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0085"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0085 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0085TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0082"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0082 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0082TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0083"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0083 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->EMAM0083TIME); ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="CUMZY28569"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">CUMZY28569 Time:</span><span
                                        style="font-size: 22px;float: right;"><?php echo gmdate("i:s", $view_data->CUMZY28569TIME); ?></span>
                            </button>

                        </div>
                        <div style="text-align: center; width: 100%;padding: 10px;">
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0085"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0085 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0085COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0082"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0082 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0082COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="EMAM0083"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">EMAM0083 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->EMAM0083COUNT; ?></span>
                            </button>
                            <button type="button" class="btn btn-primary machine-button" data-machine="CUMZY28569"
                                    style="width: 260px;font-size: 20px;margin-right: 20px;">
                                <span style="font-size: 18px; padding-top:4px;float: left">CUMZY28569 Count:</span><span
                                        style="font-size: 22px;float: right;"><?php echo $view_data->CUMZY28569COUNT; ?></span>
                            </button>

                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>
        </div>
    </main>

    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>
</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function () {
        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy',
        });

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
            console.log("test");
            var stop_refresh_status = $("#stop_refresh_status").val();
            if (page_index == "live" && stop_refresh_status == "refresh") {

                if($("#f_description").is(":focus") || $("#action_taken").is(":focus")) {

                } else {
                    $("#graph_form").attr('action', '');
                    $("#graph_form").attr('target', '_self');
                    $("#graph_form").submit();
                }

            }
        }, 60000);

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

        $('.zone-select').find('li').click(function () {
            $('#selected_zone').html($(this).html());
            var zone = $(this).data('zone');
            $('#select_zone').attr('data-zone', zone);
            $("#graph_zone").val(zone);
            $("#graph_form").submit();
        });

        $('.shift-select').find('li').click(function () {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").submit();
        });

        $(".machine-button").on('click', function () {
            var machine = $(this).data('machine');
            $("#machine").val(machine);

            var url = 'failure_by_check_number.php';

            if(machine == "EMTS0070") {
                url = 'failure_total.php';
            }

            $("#graph_form").attr('action', url);
            //location.href = url;
            $("#graph_form").submit();
        });


        var data = JSON.parse('<?php echo $graph_data; ?>');
        var time_trend = '<?php echo $time_trend; ?>';
        var count_trend = '<?php echo $count_trend; ?>';
        var graphDate = '<?php echo $graph_date; ?>';
        var zone = '<?php echo $graph_zone; ?>';
        var colour1 = "#fd3e00", colour2 = "#fd2000";


        var dateString = graphDate.split('-');
        graphDate = dateString[2] + '-' + dateString[1] + '-' + dateString[0];


        if(zone == 'c' || zone == 'd') {
            var chart = AmCharts.makeChart("chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Auto Zone Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": colour1
                    }
                ],

                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10
                },

                "dataProvider": [{
                    "category": "EMTS0097-time",
                    "quarter": "Time",
                    "value": data.EMTS0097TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMTS0097-count",
                    "quarter": "Count",
                    "value": data.EMTS0097COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM084-time",
                    "quarter": "Time",
                    "value": data.EMAM0084TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0084-count",
                    "quarter": "Count",
                    "value": data.EMAM0084COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMTS0070-time",
                    "quarter": "Time",
                    "value": data.EMTS0070TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMTS0070-count",
                    "quarter": "Count",
                    "value": data.EMTS0070COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMZY0103-time",
                    "quarter": "Time",
                    "value": data.EMZY0103TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZY0103-count",
                    "quarter": "Count",
                    "value": data.EMZY0103COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMTS0067-time",
                    "quarter": "Time",
                    "value": data.EMTS0067TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMTS0067-count",
                    "quarter": "Count",
                    "value": data.EMTS0067COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMTS0093-time",
                    "quarter": "Time",
                    "value": data.EMTS0093TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMTS0093-count",
                    "quarter": "Count",
                    "value": data.EMTS0093COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }],
                "valueAxes": [{
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                }],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [{
                    "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value",
                    "dateField": "date",
                    "lineColor": colour1,
                    "title": "Machine Value"
                }, {
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "dashLengthField": "dashLengthLine",
                    "title": "Count Trend Line"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "dashLengthField": "dashLengthLine",
                    "title": "Time Trend Line"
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
                    "guides": [{
                        "category": "EMTS0097-time",
                        "toCategory": "EMTS0097-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMTS0097"
                    }, {
                        "category": "EMAM084-time",
                        "toCategory": "EMAM0084-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0084"
                    }, {
                        "category": "EMTS0070-time",
                        "toCategory": "EMTS0070-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMTS0070"
                    }, {
                        "category": "EMZY0103-time",
                        "toCategory": "EMZY0103-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZY0103"
                    }, {
                        "category": "EMTS0067-time",
                        "toCategory": "EMTS0067-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMTS0067"
                    }, {
                        "category": "EMTS0093-time",
                        "toCategory": "EMTS0093-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMTS0093"
                    }],
                    "labelFunction": function (label, item) {
                        return item.dataContext.quarter;
                    }
                },
                "export": {
                    "enabled": true
                }

            });
        } else {
            var chart = AmCharts.makeChart("chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Auto Zone Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": colour1
                    }
                ],
                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10
                },

                "dataProvider": [{
                    "category": "EMZY0102-time",
                    "quarter": "Time",
                    "value": data.EMZY0102TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZY0102-count",
                    "quarter": "Count",
                    "value": data.EMZY0102COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0081-time",
                    "quarter": "Time",
                    "value": data.EMAM0081TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0081-count",
                    "quarter": "Count",
                    "value": data.EMAM0081COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMZK0096-time",
                    "quarter": "Time",
                    "value": data.EMZK0096TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZK0096-count",
                    "quarter": "Count",
                    "value": data.EMZK0096COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMTS0069-time",
                    "quarter": "Time",
                    "value": data.EMTS0069TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMTS0069-count",
                    "quarter": "Count",
                    "value": data.EMTS0069COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMZY0054-time",
                    "quarter": "Time",
                    "value": data.EMZY0054TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZY0054-count",
                    "quarter": "Count",
                    "value": data.EMZY0054COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0078-time",
                    "quarter": "Time",
                    "value": data.EMAM0078TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0078-count",
                    "quarter": "Count",
                    "value": data.EMAM0078COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMZY0194-time",
                    "quarter": "Time",
                    "value": data.EMZY0194TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZY0194-count",
                    "quarter": "Count",
                    "value": data.EMZY0194COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0079-time",
                    "quarter": "Time",
                    "value": data.EMAM0079TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0079-count",
                    "quarter": "Count",
                    "value": data.EMAM0079COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMZK0098-time",
                    "quarter": "Time",
                    "value": data.EMZK0098TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZK0098-count",
                    "quarter": "Count",
                    "value": data.EMZK0098COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMZY0101-time",
                    "quarter": "Time",
                    "value": data.EMZY0101TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMZY0101-count",
                    "quarter": "Count",
                    "value": data.EMZY0101COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0080-time",
                    "quarter": "Time",
                    "value": data.EMAM0080TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0080-count",
                    "quarter": "Count",
                    "value": data.EMAM0080COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0086-time",
                    "quarter": "Time",
                    "value": data.EMAM0086TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0086-count",
                    "quarter": "Count",
                    "value": data.EMAM0086COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0085-time",
                    "quarter": "Time",
                    "value": data.EMAM0085TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0085-count",
                    "quarter": "Count",
                    "value": data.EMAM0085COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0082-time",
                    "quarter": "Time",
                    "value": data.EMAM0082TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0082-count",
                    "quarter": "Count",
                    "value": data.EMAM0082COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }, {
                    "category": "EMAM0083-time",
                    "quarter": "Time",
                    "value": data.EMAM0083TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "EMAM0083-count",
                    "quarter": "Count",
                    "value": data.EMAM0083COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                },{
                    "category": "CUMZY28569-time",
                    "quarter": "Time",
                    "value": data.CUMZY28569TIME,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour1
                }, {
                    "category": "CUMZY28569-count",
                    "quarter": "Count",
                    "value": data.CUMZY28569COUNT,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color": colour2
                }],
                "valueAxes": [{
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                }],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [{
                    "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value",
                    "dateField": "date",
                    "lineColor": colour1,
                    "title": "Machine Value"
                }, {
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "dashLengthField": "dashLengthLine",
                    "title": "Count Trend Line"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "dashLengthField": "dashLengthLine",
                    "title": "Time Trend Line"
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
                    "guides": [{
                        "category": "EMZY0102-time",
                        "toCategory": "EMZY0102-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZY0102"
                    }, {
                        "category": "EMAM0081-time",
                        "toCategory": "EMAM0081-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0081"
                    }, {
                        "category": "EMZK0096-time",
                        "toCategory": "EMZK0096-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZK0096"
                    }, {
                        "category": "EMTS0069-time",
                        "toCategory": "EMTS0069-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMTS0069"
                    }, {
                        "category": "EMZY0054-time",
                        "toCategory": "EMZY0054-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZY0054"
                    }, {
                        "category": "EMAM0078-time",
                        "toCategory": "EMAM0078-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0078"
                    }, {
                        "category": "EMZY0194-time",
                        "toCategory": "EMZY0194-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZY0194"
                    }, {
                        "category": "EMAM0079-time",
                        "toCategory": "EMAM0079-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0079"
                    }, {
                        "category": "EMZK0098-time",
                        "toCategory": "EMZK0098-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZK0098"
                    }, {
                        "category": "EMZY0101-time",
                        "toCategory": "EMZY0101-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMZY0101"
                    }, {
                        "category": "EMAM0080-time",
                        "toCategory": "EMAM0080-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0080"
                    }, {
                        "category": "EMAM0086-time",
                        "toCategory": "EMAM0086-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0086"
                    }, {
                        "category": "EMAM0085-time",
                        "toCategory": "EMAM0085-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0085"
                    }, {
                        "category": "EMAM0082-time",
                        "toCategory": "EMAM0082-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0082"
                    }, {
                        "category": "EMAM0083-time",
                        "toCategory": "EMAM0083-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "EMAM0083"
                    }, {
                        "category": "CUMZY28569-time",
                        "toCategory": "CUMZY28569-count",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "CUMZY28569"
                    }],
                    "labelFunction": function (label, item) {
                        return item.dataContext.quarter;
                    }
                },
                "export": {
                    "enabled": true
                }

            });
        }


        $("#loading").fadeOut();
        $("#main_div").fadeIn();


    });
</script>
</html>