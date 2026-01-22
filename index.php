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

$page_name = "Andon Live";
$page_index = "live";

if ($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
    $page_name = "Andon Live";
} else {
    $page_index = "history";
    $page_name = "Andon History";
}

$graph_fault = "red";

if ($shift == "shift1&2") {
    if ($graph_date == $live_date) {
        $box_array = array();

        if ($live_shift == "shift1") {
            $graph_data1 = json_decode(get_live_data($graph_date, "shift1", $graph_zone), true);
            $graph_data2 = json_decode(get_live_data($graph_date, "shift2", $graph_zone), true);
        } else {
            $graph_data1 = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'graph'), true);
            $graph_data2 = json_decode(get_live_data($graph_date, "shift2", $graph_zone), true);
        }

        $daily_opr = ($graph_data1['daily_opr'] + $graph_data2['daily_opr']) / 2;
        $last15_opr = $graph_data2['last15_opr'];
        $chartData = array_merge($graph_data1['chartData'], $graph_data2['chartData']);
        $graph_data_array = array();

        $graph_data_array['daily_opr'] = $daily_opr;
        $graph_data_array['last15_opr'] = $last15_opr;
        $graph_data_array['chartData'] = $chartData;

        $graph_data = json_encode($graph_data_array, true);

        $g_data = array();
        if($live_shift == "shift1") {
            $g_data[0] = json_decode(get_andon_data_red($graph_date, "shift1", $graph_zone), true);
            $g_data[1] = json_decode(get_andon_data_red($graph_date, "shift2", $graph_zone), true);
        } else {
            $g_data[0] = json_decode(get_history_andon_data($graph_date, "shift1", $graph_fault, $graph_zone), true);
            $g_data[1] = json_decode(get_andon_data_red($graph_date, "shift2", $graph_zone), true);

        }

    } else {
        $box_array = array();

        $graph_data1 = json_decode(get_history_data($graph_date, "shift1", $graph_zone, 'graph'), true);
        $graph_data2 = json_decode(get_history_data($graph_date, "shift2", $graph_zone, 'graph'), true);

        $daily_opr = ($graph_data1['daily_opr'] + $graph_data2['daily_opr']) / 2;
        $last15_opr = $graph_data2['last15_opr'];
        $chartData = array_merge($graph_data1['chartData'], $graph_data2['chartData']);
        $graph_data_array = array();

        $graph_data_array['daily_opr'] = $daily_opr;
        $graph_data_array['last15_opr'] = $last15_opr;
        $graph_data_array['chartData'] = $chartData;

        $graph_data = json_encode($graph_data_array, true);

        $g_data[0] = json_decode(get_history_andon_data($graph_date, "shift1", $graph_fault, $graph_zone), true);
        $g_data[1] = json_decode(get_history_andon_data($graph_date, "shift2", $graph_fault, $graph_zone), true);
    }


    $andon_data = array();

    array_walk_recursive($g_data, function($item, $key) use (&$andon_data){
        $andon_data[$key] = isset($andon_data[$key]) ?  $item + $andon_data[$key] : $item;
    });

    $view_data = $andon_data;

} else {
    if ($page_index == "live") {
        $graph_data = get_live_data($graph_date, $shift, $graph_zone);

        $andon_data = get_andon_data_red($graph_date, $shift, $graph_zone);
        $view_data = json_decode($andon_data);

    } else {
        $graph_data = get_history_data($graph_date, $shift, $graph_zone, 'graph');

        $andon_data = get_history_andon_data($graph_date, $shift, $graph_fault, $graph_zone);
        $view_data = json_decode($andon_data);
    }
}

if(isset($_POST['stop_refresh_status']))
    $stop_refresh_status = $_POST['stop_refresh_status'];
else
    $stop_refresh_status = "refresh";

if($stop_refresh_status == "refresh")
    $refresh_button_text = "RESUME REFRESH";
else
    $refresh_button_text = "STOP REFRESH";

if($graph_zone != 'a&b')
    $set_zone = $graph_zone;
else
    $set_zone = "ab";


//Get Trend Value of time and count
$time_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'time_trend' AND set_zone='{$graph_zone}'";
$time_trend_res = $db->query($time_trend_query);
$time_trend_obj = mysqli_fetch_object($time_trend_res);

if($time_trend_obj) {
    $time_trend = $time_trend_obj->set_value;
} else {
    $time_trend = 40;
}

$count_trend_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'count_trend' AND set_zone='{$graph_zone}'";
$count_trend_res = $db->query($count_trend_query);
$count_trend_obj = mysqli_fetch_object($count_trend_res);

if($count_trend_obj) {
    $count_trend = $count_trend_obj->set_value;
} else {
    $count_trend = 15;
}

$shift_color = get_shift_color($graph_date, $shift);

$tabs_index = "all_graph_data";
if(isset($_POST['tabs_index']))
    $tabs_index = $_POST['tabs_index'];

$yellow_c = 0;
$yellow_t = 0;
$yellow = json_decode(get_andon_data($graph_date, $shift, $graph_zone), true);
foreach ($yellow as $key=>$y){
    if(strpos($key,"count") !== false){
        $yellow_c += $y;
    } else{
        $yellow_t += $y;
    }
}

if($yellow_t > 0) {
    $y_min = floor($yellow_t / 60);
    $y_sec = $yellow_t % 60;

    if($y_min < 10)
        $y_min = "0".$y_min;
    if($y_sec < 10)
        $y_sec = "0".$y_sec;

    $yellow_t = $y_min.":".$y_sec;
} else{
    $yellow_t = "00:00";
}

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
        .amcharts-chart-div{
            top:-30px;
        }

        .andon {
            width: 60%;
            background-color: #fff;
            height: 30px;margin: 0 auto;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
            text-align: center;
            padding: 5px;
            font-weight: bold
        }

        .andon-title {
            width: 33%;
            color: #fff;
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            padding-top: 5px;
        }

        .andon-content {
            background-color: #fff;
            color:#000;
            height: 30px;
            text-align: center;
        }

        .marquee {
            background-color: #2b2b2b;
            overflow: hidden;
            border: 1px solid #ccc;
            height: 40px;
            padding: 10px;
            font-size: 16px;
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

            <div class="row" style="min-height: 40px; background-color: #373950; color: #fff; padding: 10px; margin-top: 10px;">
                <form method="post" action="" id="graph_form" name="graph_form">
                    <div class="col-md-4">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date"
                               id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker"
                               data-date-end-date="0d" autocomplete='off'>
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="form_graph_date" id="form_graph_date" value="<?php echo $graph_date; ?>">
                        <input type="hidden" name="graph_zone" id="graph_zone" value="<?php echo $graph_zone; ?>">
                        <input type="hidden" name="stop_refresh_status" id="stop_refresh_status" value="<?php echo $stop_refresh_status; ?>">
                        <input type="hidden" name="tabs_index" id="tabs_index" value="<?php echo $tabs_index; ?>">
                        <button type="button" class="btn btn-primary" id="load_date">Load Date</button>
                    </div>
                </form>
                <div class="col-md-4">
                    <strong>SELECT ZONE:</strong>&nbsp;&nbsp;
                    <div id='select_zone' data-zone='d' class="btn-group zone-select" style='width: 150px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false" style='width: 150px;'>
                            <span id='selected_zone' style="text-transform: uppercase">
                                <?php
                                if($graph_zone == 'short_block')
                                    echo $graph_zone;
                                else
                                    echo 'Zone '.$graph_zone;
                                ?>
                            </span>&nbsp;&nbsp;
                            <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-zone="a&b"><a href="#">ZONE A&B</a></li>
                            <li data-zone="c"><a href="#">ZONE C</a></li>
                            <li data-zone="d"><a href="#">ZONE D</a></li>
                            <li data-zone="short_block"><a href="#">SHORT BLOCK</a></li>
                        </ul>
                    </div>

                </div>
                <div class="col-md-4">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift; ?>' class="btn-group shift-select"
                         style='width: 120px;'>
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
                            <li data-shift="shift1&2"><a href="#">SHIFT 1&2</a></li>
                            <li data-shift="shift1"><a href="#">SHIFT 1</a></li>
                            <li data-shift="shift2"><a href="#">SHIFT 2</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="row" style="padding: 10px 0px; border: 1px solid #5d5d5d">
                <div class="col-md-12">
                    <div style="width:100%;padding: 10px;" class="row">
                        <div class="col-md-2"
                             style="height:40px; margin:10px;padding:10px;background-color: #373950; color: #fff">
                            <div style="width: 65%; text-transform: uppercase;dding-top: 10px; float: left;">Daily OPR Result
                            </div>
                            <div style="width: 100px;margin: -12px -15px 0px 0px;font-size: 24px;
                                        background-color: #8eae4b;padding: 05px 1px 5px 15px;float: right;"
                                 id="daily_opr"></div>
                        </div>
                        <div class="col-md-2"
                             style="height:40px;  margin:10px;padding: ;background-color: #373950; color: #fff">
                            <div style="width: 65%; text-transform: uppercase;padding-top: 10px;float: left;">Last 15" OPR Result</div>
                            <div style="width: 100px;margin: -2px -15px 0px 0px;font-size: 24px;background-color: #8eae4b;padding: 5px 1px 5px 15px;float: right;"
                                 id="last15_opr"></div>
                        </div>
                        <div class="col-md-2"
                             style="height:40px;  margin:10px;padding: ;background-color: #373950; color: #fff">
                            <div style="width: 65%; text-transform: uppercase;padding-top: 10px;float: left;">Build Amount</div>
                            <div style="width: 100px;margin: -2px -15px 0px 0px;font-size: 24px;background-color: #8eae4b;padding: 5px 1px 5px 15px;float: right;"
                                 id="build_amount">000</div>
                        </div>
                        <div class="topbtn" id="topbtn">

                            <button class='btn btn-danger2 mf_add_button main-button-last'>Add Change Point</button>
                            <button type="button" class="btn btn-warning main-button-last" data-toggle="modal"
                                    data-target="#defects_modal">Defects
                            </button>
                        </div>
                    </div>

                    <div style="text-align: ; width: 100%;padding:0px;">

                        <a type="button" class="btn btn-primary main-button">
                            <span class="main-button-span">Total Time:</span>
                            <span class="main-button-span2" id="total_faults_time"></span>
                        </a>
                        <button type="button" class="btn btn-primary main-button nw-button">
                            <span class="main-button-span">NW Time:</span>
                            <span class="main-button-span2" id="nw_time"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button fw-button">
                            <span class="main-button-span">FW Time:</span>
                            <span class="main-button-span2" id="fw_time"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button own-button">
                            <span class="main-button-span">Own Time:</span>
                            <span class="main-button-span2" id="man_time"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button other_button">
                            <?php
                            if ($graph_zone == 'a&b') {
                                echo '<span class="main-button-span">Machine:</span>';
                            } else {
                                echo '<span class="main-button-span">Other:</span>';
                            }
                            ?>
                            <span class="main-button-span2" id="other_time"></span>
                        </button>
                        <button type="button" class="btn btn-warning main-button own-button">
                            <span class="main-button-span">Yellow Time:</span>
                            <span class="main-button-span2" id="yellow_time"><?php echo $yellow_t;?></span>
                        </button>
                    </div>

                    <div style="text-align: ; width: 100%;padding: 0px;">
                        <a type="button" class="btn btn-primary main-button">
                            <span class="main-button-span">Total Faults:</span>
                            <span class="main-button-span2" id="total_faults_count"></span>
                        </a>
                        <button type="button" class="btn btn-primary main-button nw-button">
                            <span class="main-button-span">NW Line Stops:</span>
                            <span class="main-button-span2" id="nw_count"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button fw-button">
                            <span class="main-button-span">FW Lines Stops:</span>
                            <span class="main-button-span2" id="fw_count"></span>
                        </button>
                        <button type="button" class="btn btn-primary main-button own-button">
                            <span class="main-button-span">Own Lines Stops:</span>
                            <span class="main-button-span2" id="man_count"></span></button>
                        <button type="button" class="btn btn-primary main-button other_button">
                            <?php
                            if ($graph_zone == 'a&b') {
                                echo '<span class="main-button-span">Machine:</span>';
                            } else {
                                echo '<span class="main-button-span">Other:</span>';
                            }
                            ?>
                            <span class="main-button-span2" id="other_count">0</span>

                        </button>

                        <button type="button" class="btn btn-warning main-button own-button">
                            <span class="main-button-span">Yellow Counts:</span>
                            <span class="main-button-span2" id="yellow_count"><?php echo $yellow_c;?></span>
                        </button>


                    </div>

                    <div class="stopbtn" id="stopbtn">
                        <form id="stop_form">
                            <?php
                            //Get Stop time
                            $stop_time = $current;
                            $stop_time_id = 0;
                            $query = "SELECT * FROM {$tblStops} WHERE graph_date='{$graph_date}' AND graph_shift='{$shift}' AND graph_zone='{$graph_zone}'";
                            $result = $db->query($query);
                            $row = mysqli_fetch_object($result);
                            if ($row) {
                                $stop_time = $row->stop_time;
                                $stop_time_id = $row->id;
                            }
                            ?>
                            <?php
                            if ($page_index == "live") {
                                if ($stop_time_id > 0) {
                                    echo '<button type="button" class="btn btn-danger3" id="reset_button">Restart</button>&nbsp;&nbsp;';
                                } else {
                                    echo '<button type="button" class="btn btn-danger3" id="stop_button">Shift Finish</button>&nbsp;&nbsp;';
                                }
                                ?>

                                <input type="hidden" name="action" value="update_stop_time">
                                <input type="hidden" id="stop_id" name="stop_id" value="<?php echo $stop_time_id; ?>">
                                <input type="hidden" id="stop_time" name="stop_time" value="<?php echo $stop_time; ?>">
                                <input type="hidden" id="s_date" name="s_date" value="<?php echo $graph_date; ?>">
                                <input type="hidden" id="s_shift" name="s_shift" value="<?php echo $shift; ?>">
                                <input type="hidden" id="s_zone" name="s_zone" value="<?php echo $graph_zone; ?>">
                                <span id="stop_time_change" style="cursor: pointer">
                                    <?php
                                    if ($stop_time != $current) {
                                        echo date('d-m-Y H:i:s', strtotime($stop_time));
                                    }
                                    ?>
                                </span>
                                <?php
                            } else {
                                if (isset($stop_time) && !empty($stop_time)) {
                                    echo '<button type="button" class="btn btn-danger3" disabled>Stop Time</button>&nbsp;&nbsp;';
                                    if ($stop_time != $current) {
                                        echo date('d-m-Y H:i:s', strtotime($stop_time));
                                    }
                                }
                            }
                            ?>
                        </form>
                    </div>

                    <div style="text-align: left; padding-right: 50px;">
                        <div class="col-md-5" style="padding-top: ; font-size: 14px;text-align: left;">
                            <div style="width: 30px; height: 10px; background-color: #92b24f; display: inline-block "></div>
                            Target @ 100%
                            &nbsp;&nbsp;
                            <div style="width: 30px; height: 10px; background-color: #5071b8; display: inline-block "></div>
                            Target @ 97%
                            &nbsp;&nbsp;
                            <div style="width: 30px; height: 10px; background-color: #ff0000; display: inline-block "></div>
                            Actual
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div id="chartdiv" style="height: 540px;"></div>
                </div>

                <div class="col-md-12">
                    <div class="col-md-12" style="">
                        <ul class="nav nav-tabs">
                            <li class="<?php echo ($tabs_index == "all_graph_data")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#all_graph_data">ALL</a></li>
                            <li class="<?php echo ($tabs_index == "all_data")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#all_data">DATA</a></li>
                            <li class="<?php echo ($tabs_index == "all_faults")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#all_faults">All Faults</a></li>
                            <li class="<?php echo ($tabs_index == "defects")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#defects">Defects</a></li>
                            <li class="<?php echo ($tabs_index == "change_point")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#change_point">Change Point</a></li>
                            <li class="<?php echo ($tabs_index == "fw_faults")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#fw_faults">FW</a></li>
                            <li class="<?php echo ($tabs_index == "nw_faults")?"active":""; ?>"><a class="tab-index" data-toggle="tab" href="#nw_faults">NW & SPS</a></li>
                            <?php
                            if ($graph_zone == 'a&b') {
                                if($tabs_index == "own_faults")
                                    echo '<li class="active"><a data-toggle="tab" href="#own_faults">Own & Machine</a></li>';
                                else
                                    echo '<li><a data-toggle="tab" href="#own_faults">Own & Machine</a></li>';
                            } else {
                                if($tabs_index == "own_faults")
                                    echo '<li class="active"><a data-toggle="tab" href="#own_faults">Own</a></li>';
                                else
                                    echo '<li><a data-toggle="tab" href="#own_faults">Own</a></li>';
                            }
                            ?>
                        </ul>
                    </div>

                    <div class="tab-content col-md-12">

                        <div id="all_graph_data" class="tab-pane fade <?php echo ($tabs_index == "all_graph_data")?"in active":""; ?>" style="padding: 10px;">

                            <div class="col-md-12">
                                <?php
                                if($graph_zone == "a&b") {
                                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                                    echo '<div id="own_issues_graph" style="width: 100%; height: 460px;"></div>';
                                    echo '</div>';
                                } else {
                                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                                    echo '<div style="height: 480px;width: 35%;float: left; border: 1px solid #2e2e2e">';
                                    echo '<div id="sps_auto_bar" style="width: 100%; height: 460px;"></div>';
                                    echo '</div>';
                                    echo '<div style="height: 480px;width: 65%;float: left; border: 1px solid #2e2e2e">';
                                    echo '<div id="own_issues_bar" style="width: 100%; height: 460px;"></div>';
                                    echo '</div>';
                                    echo '</div>';
                                }
                                ?>
                            </div>

                            <?php
                            if($graph_zone == 'short_block') {
                                echo '<div class="col-md-12" style="padding-top: 20px;">';
                                echo '<div style="height: 560px;width: 100%;float: left; border: 1px solid #2e2e2e">';
                                echo '<div id="short_block_graph" style="width: 100%; height: 540px; margin-top: 25px;"></div>';
                                echo '</div>';
                                echo '</div>';
                            }
                            ?>

                            <div class="col-md-12">
                                <?php
                                if($graph_zone == "d"){
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 21</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount21; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount21; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime21); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="21" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 22</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount22; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount22; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime22); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="22" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 23</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount23; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount23; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime23); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="23" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 24</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount24; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount24; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime24); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="24" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 25</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount25; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount25; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime25); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="25" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 26</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount26; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount26; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime26); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="26" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                }

                                else if($graph_zone == "c") {
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 18</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount18; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount18; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime18); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="18" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 19</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount19; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount19; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime19); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="19" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 20</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount20; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount20; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime20); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="20" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 20A</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content">
                                                            0
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="20a" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 20B</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content">
                                                            0
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="20b" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;"></div>
                                    </div>

                                    <?php
                                } else if($graph_zone == "a&b") {
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <?php
                                        for($i=1; $i<18; $i++) {
                                            switch ($i) {
                                                case 1:
                                                    $yellow_count = $view_data->zdstopyellowcount1;
                                                    $count = $view_data->zdstopcount1;
                                                    $time = $view_data->zdstoptime1;
                                                    break;
                                                case 2:
                                                    $yellow_count = $view_data->zdstopyellowcount2;
                                                    $count = $view_data->zdstopcount2;
                                                    $time = $view_data->zdstoptime2;
                                                    break;
                                                case 3:
                                                    $yellow_count = $view_data->zdstopyellowcount3;
                                                    $count = $view_data->zdstopcount3;
                                                    $time = $view_data->zdstoptime3;
                                                    break;
                                                case 4:
                                                    $yellow_count = $view_data->zdstopyellowcount4;
                                                    $count = $view_data->zdstopcount4;
                                                    $time = $view_data->zdstoptime4;
                                                    break;
                                                case 5:
                                                    $yellow_count = $view_data->zdstopyellowcount5;
                                                    $count = $view_data->zdstopcount5;
                                                    $time = $view_data->zdstoptime5;
                                                    break;
                                                case 6:
                                                    $yellow_count = $view_data->zdstopyellowcount6;
                                                    $count = $view_data->zdstopcount6;
                                                    $time = $view_data->zdstoptime6;
                                                    break;
                                                case 7:
                                                    $yellow_count = $view_data->zdstopyellowcount7;
                                                    $count = $view_data->zdstopcount7;
                                                    $time = $view_data->zdstoptime7;
                                                    break;
                                                case 8:
                                                    $yellow_count = $view_data->zdstopyellowcount8;
                                                    $count = $view_data->zdstopcount8;
                                                    $time = $view_data->zdstoptime8;
                                                    break;
                                                case 9:
                                                    $yellow_count = $view_data->zdstopyellowcount9;
                                                    $count = $view_data->zdstopcount9;
                                                    $time = $view_data->zdstoptime9;
                                                    break;
                                                case 10:
                                                    $yellow_count = $view_data->zdstopyellowcount10;
                                                    $count = $view_data->zdstopcount10;
                                                    $time = $view_data->zdstoptime10;
                                                    break;
                                                case 11:
                                                    $yellow_count = $view_data->zdstopyellowcount11;
                                                    $count = $view_data->zdstopcount11;
                                                    $time = $view_data->zdstoptime11;
                                                    break;
                                                case 12:
                                                    $yellow_count = $view_data->zdstopyellowcount12;
                                                    $count = $view_data->zdstopcount12;
                                                    $time = $view_data->zdstoptime12;
                                                    break;
                                                case 13:
                                                    $yellow_count = $view_data->zdstopyellowcount13;
                                                    $count = $view_data->zdstopcount13;
                                                    $time = $view_data->zdstoptime13;
                                                    break;
                                                case 14:
                                                    $yellow_count = $view_data->zdstopyellowcount14;
                                                    $count = $view_data->zdstopcount14;
                                                    $time = $view_data->zdstoptime14;
                                                    break;
                                                case 15:
                                                    $yellow_count = $view_data->zdstopyellowcount15;
                                                    $count = $view_data->zdstopcount15;
                                                    $time = $view_data->zdstoptime15;
                                                    break;
                                                case 16:
                                                    $yellow_count = $view_data->zdstopyellowcount16;
                                                    $count = $view_data->zdstopcount16;
                                                    $time = $view_data->zdstoptime16;
                                                    break;
                                                case 17:
                                                    $yellow_count = $view_data->zdstopyellowcount17;
                                                    $count = $view_data->zdstopcount17;
                                                    $time = $view_data->zdstoptime17;
                                                    break;
                                            }

                                            ?>
                                            <div class="col-sm-2" style="padding: 10px;">
                                                <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                    <div class="andon">ANDON <?php echo $i;?></div>
                                                    <table style="width: 100%">
                                                        <tr>
                                                            <td class="andon-title">
                                                                <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                            </td>
                                                            <td class="andon-title">
                                                                <span style="color: red">RED</span><br/>COUNT:
                                                            </td>
                                                            <td class="andon-title">
                                                                <span style="color: red">RED</span><br/>TIME:
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                                <?php echo $yellow_count; ?>
                                                            </td>
                                                            <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                                <?php echo $count; ?>
                                                            </td>
                                                            <td class="andon-content">
                                                                <?php echo gmdate("i:s", $time); ?>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="3" class="view-andon-line" data-andon="<?php echo $i;?>" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                                click to view details
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    </div>
                                    <?php
                                } else { // Short Block
                                    ?>
                                <div style="text-align: center; width: 100%;padding: 10px;">
                                    <?php
                                    for($i=1; $i<9; $i++) {
                                        switch ($i) {
                                            case 1:
                                                $yellow_count = $view_data->zdstopyellowcount1;
                                                $count = $view_data->zdstopcount1;
                                                $time = $view_data->zdstoptime1;
                                                break;
                                            case 2:
                                                $yellow_count = $view_data->zdstopyellowcount2;
                                                $count = $view_data->zdstopcount2;
                                                $time = $view_data->zdstoptime2;
                                                break;
                                            case 3:
                                                $yellow_count = $view_data->zdstopyellowcount3;
                                                $count = $view_data->zdstopcount3;
                                                $time = $view_data->zdstoptime3;
                                                break;
                                            case 4:
                                                $yellow_count = $view_data->zdstopyellowcount4;
                                                $count = $view_data->zdstopcount4;
                                                $time = $view_data->zdstoptime4;
                                                break;
                                            case 5:
                                                $yellow_count = $view_data->zdstopyellowcount5;
                                                $count = $view_data->zdstopcount5;
                                                $time = $view_data->zdstoptime5;
                                                break;
                                            case 6:
                                                $yellow_count = $view_data->zdstopyellowcount6;
                                                $count = $view_data->zdstopcount6;
                                                $time = $view_data->zdstoptime6;
                                                break;
                                            case 7:
                                                $yellow_count = $view_data->zdstopyellowcount7;
                                                $count = $view_data->zdstopcount7;
                                                $time = $view_data->zdstoptime7;
                                                break;
                                            case 8:
                                                $yellow_count = $view_data->zdstopyellowcount8;
                                                $count = $view_data->zdstopcount8;
                                                $time = $view_data->zdstoptime8;
                                                break;
                                        }

                                        ?>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON <?php echo $i;?></div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $yellow_count; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $count; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $time); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="<?php echo $i;?>" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                    ?>
                                </div>
                                <?php
                                }
                                ?>
                            </div>

                            <div class="row" id="print_andon_fault">
                                <div class="col-md-12" id="andon_fault_line" style="padding-top:5px;padding-bottom:5px;"></div>

                                <div class="col-md-12" id="andon_fault_box" style="padding-top:5px;padding-bottom:25px;"></div>
                            </div>
                            <div class="col-md-12">
                                <?php
                                if($page_index == "live") {
                                    $grid_data = get_fault_grid_data($graph_date, $shift, $graph_zone);
                                } else {
                                    $grid_data = get_fault_grid_data($graph_date, $shift, $graph_zone, 'history');
                                }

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
                                echo "</tr>";

                                foreach($global_andons as $andon) {
                                    if($andon['zone'] == $graph_zone){
                                        echo "<tr>";
                                        echo "<td class='header-td'>".$andon['title']."</td>";

                                        foreach ($times as $index=>$time) {

                                            echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
                                            $end_div_time = $time['start'];

                                            foreach ($grid_data as $datum) {

                                                if(($datum['name'] == $andon['red_tag'] || $datum['name'] == $andon['yellow_tag']) && strtotime($datum['datetime']) >= strtotime($time['start']) && strtotime($datum['datetime']) <= strtotime($time['end'])) {
                                                    $color = $datum['color'];

                                                    $time_def0 = strtotime($datum['datetime']) - strtotime($end_div_time);
                                                    $width_0 = floor($time_def0 / 1800 * 100);

                                                    if($width_0 > 30 && $width_0 < 70)
                                                        $width_0 = $width_0 - 10;
                                                    else if($width_0 >= 70)
                                                        $width_0 = $width_0 - 30;

                                                    if($width_0 > 0)
                                                        echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                                                    $width = floor($datum['stop_time'] / 1800 * 100);
                                                    if($width < 5)
                                                        $width += 5;

                                                    echo "<div class='fault-div2' style='width:".$width."%; background-color: ".$color."; height: 100%; float: left'>&nbsp;</div>";

                                                    $end_div_time = date("Y-m-d H:i:s", strtotime("+".$datum['stop_time']." seconds", strtotime($datum['datetime'])));

                                                    insert_andon_fault($datum, $graph_zone, str_replace("Andon", "", $andon['title']), $graph_date, $shift);
                                                }
                                            }

                                            echo '</td>';
                                        }

                                        echo "</tr>";

                                        //Machine Fault
                                        $andon_number = str_replace("Andon", "", $andon['title']);
                                        $m_query = "SELECT * FROM {$tblAndonMachines} WHERE andon ='{$andon_number}' limit 1";
                                        $m_result = $db->query($m_query);
                                        $m_row = mysqli_fetch_object($m_result);
                                        if($m_row && $m_row->machines != ""){
                                            $ms = explode(",", $m_row->machines);
                                            /*$machine_name = "";
                                            $machine_tag = "";*/
                                            $andon_number = $m_row->andon;
                                            foreach($ms as $m_item) {
                                                $machine_tag = "";
                                                $machine_name = "";
                                                foreach($global_machines as $g_machine){
                                                    if($g_machine['machine'] == $m_item) {
                                                        $machine_tag = $g_machine['name'];
                                                        $machine_name = $g_machine['title'];
                                                        break;
                                                    }
                                                }

                                                if($machine_name != "") {
                                                    echo "<tr>";
                                                    echo "<td class='header-td' style='background-color: #ececec;'>".$machine_name."</td>";

                                                    foreach ($times as $index=>$time) {

                                                        echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
                                                        $end_div_time = $time['start'];

                                                        foreach ($grid_data as $datum) {

                                                            if($datum['name'] == $machine_tag && strtotime($datum['datetime']) >= strtotime($time['start']) && strtotime($datum['datetime']) <= strtotime($time['end'])) {
                                                                $color = $datum['color'];

                                                                $time_def0 = strtotime($datum['datetime']) - strtotime($end_div_time);
                                                                $width_0 = floor($time_def0 / 1800 * 100);

                                                                if($width_0 > 30 && $width_0 < 70)
                                                                    $width_0 = $width_0 - 10;
                                                                else if($width_0 >= 70)
                                                                    $width_0 = $width_0 - 30;

                                                                if($width_0 > 0)
                                                                    echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                                                                $width = floor($datum['stop_time'] / 1800 * 100);
                                                                if($width < 5)
                                                                    $width += 5;

                                                                echo "<div class='fault-div2' style='width:".$width."%; background-color: ".$color."; height: 100%; float: left'>&nbsp;</div>";

                                                                $end_div_time = date("Y-m-d H:i:s", strtotime("+".$datum['stop_time']." seconds", strtotime($datum['datetime'])));

                                                                insert_andon_fault($datum, $graph_zone, $andon_number, $graph_date, $shift, $machine_name);
                                                            }
                                                        }

                                                        echo '</td>';
                                                    }

                                                    echo "</tr>";
                                                }

                                            }
                                        }
                                    }

                                }
                                echo "</table>";
                                ?>
                            </div>

                            <?php
                            if($graph_zone != 'a&b') {
                                echo '<div class="col-md-12" style="margin-top: 50px;">';
                                if($graph_zone == 'd') {
                                    echo '<div class="col-md-7">';
                                    echo '<div id="auto_zone_machines_graph" style="width: 100%; height:300px;"></div>';
                                    echo '</div>';
                                    echo '<div class="col-md-5">';
                                    echo '<div id="cold_test_machines_graph" style="width: 100%; height:300px;"></div>';
                                    echo '</div>';
                                }

                                if($graph_zone == 'c') {
                                    echo '<div class="col-md-5">';
                                    echo '<div id="ck_machines_graph" style="width: 100%; height:480px;"></div>';
                                    echo '</div>';
                                    echo '<div class="col-md-7">';
                                    echo '<div id="c_auto_zone_machines_graph" style="width: 100%; height:480px;"></div>';
                                    echo '</div>';
                                }
                                echo '</div>';
                            }
                            ?>

                            <div class="col-md-12" style="margin-bottom: 10px; margin-top: 10px;">
                                <h3>All Fault List</h3>
                                <?php
                                echo "<div class='col-md-12' style='padding: 10px'>";
                                echo "<h4>Defects List</h4>";
                                echo '<table class="table table-bordered">
                                        <thead>
                                            <tr  style=\'background: #eae8e8\'>
                                                <th>Supplier</th>
                                                <th>Engine Number</th>
                                                <th>Type</th>
                                                <th>Whats the defect</th>
                                                <th>How Required</th>
                                                <th>Who</th>
                                                <th>Overcheck</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>';

                                $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' ORDER BY created_at DESC ";
                                $defect_res = $db->query($defect_query);
                                $num_rows = mysqli_num_rows($defect_res);
                                if ($num_rows > 0) {
                                    while ($row = mysqli_fetch_object($defect_res)) {
                                        echo '<tr>';
                                        echo '<td>' . $row->supplier . '</td>';
                                        echo '<td>' . $row->engine_number . '</td>';

                                        if (!$row->type)
                                            $row_type = 0;
                                        else
                                            $row_type = $row->type;

                                        //Type
                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                        $result = $db->query($query);
                                        $type = mysqli_fetch_object($result);
                                        if ($type)
                                            echo '<td>' . $type->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo '<td>' . $row->description . '</td>';
                                        echo '<td>' . $row->repaired . '</td>';

                                        //Who
                                        if (!$row->who)
                                            $row_who = 0;
                                        else
                                            $row_who = $row->who;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                        $result = $db->query($query);
                                        $who = mysqli_fetch_object($result);
                                        if ($who)
                                            echo '<td>' . $who->set_value . '</td>';
                                        else
                                            echo '<td></td>';

                                        //Overcheck
                                        if (!$row->over_check)
                                            $row_over_check = 0;
                                        else
                                            $row_over_check = $row->over_check;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                        $result = $db->query($query);
                                        $over_check = mysqli_fetch_object($result);
                                        if ($over_check)
                                            echo '<td>' . $over_check->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo "<td><button class='btn btn-primary btn-xs def-edit' data-def='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs def-delete' data-def='" . $row->id . "'>Delete</button></td>";
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="8" style="text-align: center; padding: 10px 0px;">No Defects</td></tr>';
                                }

                                echo '</table>';
                                echo "</div>";

                                if ($shift == "shift1&2") {
                                    echo "<h3>Shift 1</h3>";
                                    get_error_list($graph_date, "shift1", $graph_zone);
                                    echo "<h3>Shift2</h3>";
                                    get_error_list($graph_date, "shift2", $graph_zone);
                                } else {
                                    get_error_list($graph_date, $shift, $graph_zone);
                                }


                                ?>
                            </div>
                        </div>

                        <div id="all_data" class="tab-pane fade <?php echo ($tabs_index == "all_data")?"in active":""; ?>">

                            <div class="col-md-12">
                                <?php
                                if($graph_zone == "a&b") {
                                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                                    echo '<div id="own_issues_graph2" style="width: 100%; height: 460px;"></div>';
                                    echo '</div>';
                                } else {
                                    echo '<div class="col-md-12" style="padding-top: 20px;">';
                                    echo '<div style="height: 480px;width: 35%;float: left; border: 1px solid #2e2e2e">';
                                    echo '<div id="sps_auto_bar2" style="width: 100%; height: 460px;"></div>';
                                    echo '</div>';
                                    echo '<div style="height: 480px;width: 65%;float: left; border: 1px solid #2e2e2e">';
                                    echo '<div id="own_issues_bar2" style="width: 100%; height: 460px;"></div>';
                                    echo '</div>';
                                    echo '</div>';
                                }
                                ?>
                            </div>

                            <?php
                            if($graph_zone == 'short_block') {
                                echo '<div class="col-md-12" style="padding-top: 20px;">';
                                echo '<div style="height: 560px;width: 100%;float: left; border: 1px solid #2e2e2e">';
                                echo '<div id="short_block_graph2" style="width: 100%; height: 540px;margin-top: 25px;"></div>';
                                echo '</div>';
                                echo '</div>';
                            }
                            ?>

                            <div class="col-md-12">
                                <?php
                                if($graph_zone == "d"){
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 21</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount21; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount21; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime21); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="21" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 22</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount22; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount22; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime22); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="22" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 23</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount23; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount23; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime23); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="23" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 24</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount24; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount24; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime24); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="24" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 25</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount25; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount25; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime25); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="25" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 26</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount26; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount26; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime26); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="26" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                }

                                else if($graph_zone == "c") {
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 18</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount18; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount18; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime18); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="18" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 19</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount19; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount19; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime19); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="19" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 20</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopyellowcount20; ?>
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            <?php echo $view_data->zdstopcount20; ?>
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime20); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="20" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 20A</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content">
                                                            <?php echo gmdate("i:s", $view_data->zdstoptime20); ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="20a" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;">
                                            <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                <div class="andon">ANDON 20B</div>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td class="andon-title">
                                                            <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>COUNT:
                                                        </td>
                                                        <td class="andon-title">
                                                            <span style="color: red">RED</span><br/>TIME:
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                            0
                                                        </td>
                                                        <td class="andon-content">
                                                            0
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="3" class="view-andon-line" data-andon="20b" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                            click to view details
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-sm-2" style="padding: 10px;"></div>
                                    </div>

                                    <?php
                                } else if($graph_zone == 'a&b') {
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <?php
                                        for($i=1; $i<18; $i++) {
                                            switch ($i) {
                                                case 1:
                                                    $yellow_count = $view_data->zdstopyellowcount1;
                                                    $count = $view_data->zdstopcount1;
                                                    $time = $view_data->zdstoptime1;
                                                    break;
                                                case 2:
                                                    $yellow_count = $view_data->zdstopyellowcount2;
                                                    $count = $view_data->zdstopcount2;
                                                    $time = $view_data->zdstoptime2;
                                                    break;
                                                case 3:
                                                    $yellow_count = $view_data->zdstopyellowcount3;
                                                    $count = $view_data->zdstopcount3;
                                                    $time = $view_data->zdstoptime3;
                                                    break;
                                                case 4:
                                                    $yellow_count = $view_data->zdstopyellowcount4;
                                                    $count = $view_data->zdstopcount4;
                                                    $time = $view_data->zdstoptime4;
                                                    break;
                                                case 5:
                                                    $yellow_count = $view_data->zdstopyellowcount5;
                                                    $count = $view_data->zdstopcount5;
                                                    $time = $view_data->zdstoptime5;
                                                    break;
                                                case 6:
                                                    $yellow_count = $view_data->zdstopyellowcount6;
                                                    $count = $view_data->zdstopcount6;
                                                    $time = $view_data->zdstoptime6;
                                                    break;
                                                case 7:
                                                    $yellow_count = $view_data->zdstopyellowcount7;
                                                    $count = $view_data->zdstopcount7;
                                                    $time = $view_data->zdstoptime7;
                                                    break;
                                                case 8:
                                                    $yellow_count = $view_data->zdstopyellowcount8;
                                                    $count = $view_data->zdstopcount8;
                                                    $time = $view_data->zdstoptime8;
                                                    break;
                                                case 9:
                                                    $yellow_count = $view_data->zdstopyellowcount9;
                                                    $count = $view_data->zdstopcount9;
                                                    $time = $view_data->zdstoptime9;
                                                    break;
                                                case 10:
                                                    $yellow_count = $view_data->zdstopyellowcount10;
                                                    $count = $view_data->zdstopcount10;
                                                    $time = $view_data->zdstoptime10;
                                                    break;
                                                case 11:
                                                    $yellow_count = $view_data->zdstopyellowcount11;
                                                    $count = $view_data->zdstopcount11;
                                                    $time = $view_data->zdstoptime11;
                                                    break;
                                                case 12:
                                                    $yellow_count = $view_data->zdstopyellowcount12;
                                                    $count = $view_data->zdstopcount12;
                                                    $time = $view_data->zdstoptime12;
                                                    break;
                                                case 13:
                                                    $yellow_count = $view_data->zdstopyellowcount13;
                                                    $count = $view_data->zdstopcount13;
                                                    $time = $view_data->zdstoptime13;
                                                    break;
                                                case 14:
                                                    $yellow_count = $view_data->zdstopyellowcount14;
                                                    $count = $view_data->zdstopcount14;
                                                    $time = $view_data->zdstoptime14;
                                                    break;
                                                case 15:
                                                    $yellow_count = $view_data->zdstopyellowcount15;
                                                    $count = $view_data->zdstopcount15;
                                                    $time = $view_data->zdstoptime15;
                                                    break;
                                                case 16:
                                                    $yellow_count = $view_data->zdstopyellowcount16;
                                                    $count = $view_data->zdstopcount16;
                                                    $time = $view_data->zdstoptime16;
                                                    break;
                                                case 17:
                                                    $yellow_count = $view_data->zdstopyellowcount17;
                                                    $count = $view_data->zdstopcount17;
                                                    $time = $view_data->zdstoptime17;
                                                    break;
                                            }

                                            ?>
                                            <div class="col-sm-2" style="padding: 10px;">
                                                <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                    <div class="andon">ANDON <?php echo $i;?></div>
                                                    <table style="width: 100%">
                                                        <tr>
                                                            <td class="andon-title">
                                                                <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                            </td>
                                                            <td class="andon-title">
                                                                <span style="color: red">RED</span><br/>COUNT:
                                                            </td>
                                                            <td class="andon-title">
                                                                <span style="color: red">RED</span><br/>TIME:
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                                <?php echo $yellow_count; ?>
                                                            </td>
                                                            <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                                <?php echo $count; ?>
                                                            </td>
                                                            <td class="andon-content">
                                                                <?php echo gmdate("i:s", $time); ?>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="3" class="view-andon-line" data-andon="<?php echo $i;?>" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                                click to view details
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    </div>
                                    <?php
                                } else { // Short Block
                                    ?>
                                    <div style="text-align: center; width: 100%;padding: 10px;">
                                        <?php
                                        for($i=1; $i<9; $i++) {
                                            switch ($i) {
                                                case 1:
                                                    $yellow_count = $view_data->zdstopyellowcount1;
                                                    $count = $view_data->zdstopcount1;
                                                    $time = $view_data->zdstoptime1;
                                                    break;
                                                case 2:
                                                    $yellow_count = $view_data->zdstopyellowcount2;
                                                    $count = $view_data->zdstopcount2;
                                                    $time = $view_data->zdstoptime2;
                                                    break;
                                                case 3:
                                                    $yellow_count = $view_data->zdstopyellowcount3;
                                                    $count = $view_data->zdstopcount3;
                                                    $time = $view_data->zdstoptime3;
                                                    break;
                                                case 4:
                                                    $yellow_count = $view_data->zdstopyellowcount4;
                                                    $count = $view_data->zdstopcount4;
                                                    $time = $view_data->zdstoptime4;
                                                    break;
                                                case 5:
                                                    $yellow_count = $view_data->zdstopyellowcount5;
                                                    $count = $view_data->zdstopcount5;
                                                    $time = $view_data->zdstoptime5;
                                                    break;
                                                case 6:
                                                    $yellow_count = $view_data->zdstopyellowcount6;
                                                    $count = $view_data->zdstopcount6;
                                                    $time = $view_data->zdstoptime6;
                                                    break;
                                                case 7:
                                                    $yellow_count = $view_data->zdstopyellowcount7;
                                                    $count = $view_data->zdstopcount7;
                                                    $time = $view_data->zdstoptime7;
                                                    break;
                                                case 8:
                                                    $yellow_count = $view_data->zdstopyellowcount8;
                                                    $count = $view_data->zdstopcount8;
                                                    $time = $view_data->zdstoptime8;
                                                    break;
                                            }

                                            ?>
                                            <div class="col-sm-2" style="padding: 10px;">
                                                <div class="col-sm-12" style="background-color: #337ab8; height: 120px; border-radius: 10px;padding-top: 1px;">
                                                    <div class="andon">ANDON <?php echo $i;?></div>
                                                    <table style="width: 100%">
                                                        <tr>
                                                            <td class="andon-title">
                                                                <span style="color: yellow">YELLOW</span><br/>COUNT:
                                                            </td>
                                                            <td class="andon-title">
                                                                <span style="color: red">RED</span><br/>COUNT:
                                                            </td>
                                                            <td class="andon-title">
                                                                <span style="color: red">RED</span><br/>TIME:
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                                <?php echo $yellow_count; ?>
                                                            </td>
                                                            <td class="andon-content" style="border-right: 1px solid #337ab8;">
                                                                <?php echo $count; ?>
                                                            </td>
                                                            <td class="andon-content">
                                                                <?php echo gmdate("i:s", $time); ?>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="3" class="view-andon-line" data-andon="<?php echo $i;?>" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                                click to view details
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    </div>
                                    <?php
                                }
                                ?>
                            </div>

                            <div class="col-md-12" id="andon_fault_line2" style="padding-top:5px;padding-bottom:5px;"></div>

                            <div class="col-md-12" id="andon_fault_box2" style="padding-top:5px;padding-bottom:25px;"></div>

                            <div class="col-md-12">
                                <?php
                                if($page_index == "live") {
                                    $grid_data = get_fault_grid_data($graph_date, $shift, $graph_zone);
                                } else {
                                    $grid_data = get_fault_grid_data($graph_date, $shift, $graph_zone, 'history');
                                }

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
                                echo "</tr>";

                                foreach($global_andons as $andon) {
                                    if($andon['zone'] == $graph_zone){
                                        echo "<tr>";
                                        echo "<td class='header-td'>".$andon['title']."</td>";

                                        foreach ($times as $index=>$time) {

                                            echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
                                            $end_div_time = $time['start'];

                                            foreach ($grid_data as $datum) {

                                                if(($datum['name'] == $andon['red_tag'] || $datum['name'] == $andon['yellow_tag']) && strtotime($datum['datetime']) >= strtotime($time['start']) && strtotime($datum['datetime']) <= strtotime($time['end'])) {
                                                    $color = $datum['color'];

                                                    $time_def0 = strtotime($datum['datetime']) - strtotime($end_div_time);
                                                    $width_0 = floor($time_def0 / 1800 * 100);

                                                    if($width_0 > 30 && $width_0 < 70)
                                                        $width_0 = $width_0 - 10;
                                                    else if($width_0 >= 70)
                                                        $width_0 = $width_0 - 30;

                                                    if($width_0 > 0)
                                                        echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                                                    $width = floor($datum['stop_time'] / 1800 * 100);
                                                    if($width < 5)
                                                        $width += 5;

                                                    echo "<div class='fault-div2' style='width:".$width."%; background-color: ".$color."; height: 100%; float: left'>&nbsp;</div>";

                                                    $end_div_time = date("Y-m-d H:i:s", strtotime("+".$datum['stop_time']." seconds", strtotime($datum['datetime'])));

                                                    insert_andon_fault($datum, $graph_zone, str_replace("Andon", "", $andon['title']), $graph_date, $shift);
                                                }
                                            }

                                            echo '</td>';
                                        }

                                        echo "</tr>";

                                        //Machine Fault
                                        $andon_number = str_replace("Andon", "", $andon['title']);
                                        $m_query = "SELECT * FROM {$tblAndonMachines} WHERE andon ='{$andon_number}' limit 1";
                                        $m_result = $db->query($m_query);
                                        $m_row = mysqli_fetch_object($m_result);
                                        if($m_row && $m_row->machines != ""){
                                            $ms = explode(",", $m_row->machines);
                                            $andon_number = $m_row->andon;
                                            foreach($ms as $m_item) {
                                                $machine_tag = "";
                                                $machine_name = "";
                                                foreach($global_machines as $g_machine){
                                                    if($g_machine['machine'] == $m_item) {
                                                        $machine_tag = $g_machine['name'];
                                                        $machine_name = $g_machine['title'];
                                                        break;
                                                    }
                                                }

                                                if($machine_name != "") {
                                                    echo "<tr>";
                                                    echo "<td class='header-td' style='background-color: #ececec;'>".$machine_name."</td>";

                                                    foreach ($times as $index=>$time) {

                                                        echo '<td class="header-td" style="padding-left:0px; padding-right: 0px;">';
                                                        $end_div_time = $time['start'];

                                                        foreach ($grid_data as $datum) {

                                                            if($datum['name'] == $machine_tag && strtotime($datum['datetime']) >= strtotime($time['start']) && strtotime($datum['datetime']) <= strtotime($time['end'])) {
                                                                $color = $datum['color'];

                                                                $time_def0 = strtotime($datum['datetime']) - strtotime($end_div_time);
                                                                $width_0 = floor($time_def0 / 1800 * 100);

                                                                if($width_0 > 30 && $width_0 < 70)
                                                                    $width_0 = $width_0 - 10;
                                                                else if($width_0 >= 70)
                                                                    $width_0 = $width_0 - 30;

                                                                if($width_0 > 0)
                                                                    echo "<div class='fault-div1' style='width:".$width_0."%; background-color: #fff; height: 100%; float: left'>&nbsp;</div>";

                                                                $width = floor($datum['stop_time'] / 1800 * 100);
                                                                if($width < 5)
                                                                    $width += 5;

                                                                echo "<div class='fault-div2' style='width:".$width."%; background-color: ".$color."; height: 100%; float: left'>&nbsp;</div>";

                                                                $end_div_time = date("Y-m-d H:i:s", strtotime("+".$datum['stop_time']." seconds", strtotime($datum['datetime'])));

                                                                //insert_machine_fault($datum, $graph_zone, $machine_name);
                                                                insert_andon_fault($datum, $graph_zone, $andon_number, $graph_date, $shift, $machine_name);
                                                            }
                                                        }

                                                        echo '</td>';
                                                    }

                                                    echo "</tr>";
                                                }
                                            }
                                        }
                                    }

                                }
                                echo "</table>";
                                ?>
                            </div>

                            <?php
                            if($graph_zone != 'a&b') {
                                echo '<div class="col-md-12" style="margin-top: 50px;">';
                                if($graph_zone == 'd') {
                                    echo '<div class="col-md-7">';
                                    echo '<div id="auto_zone_machines_graph1" style="width: 100%; height:300px;"></div>';
                                    echo '</div>';
                                    echo '<div class="col-md-5">';
                                    echo '<div id="cold_test_machines_graph1" style="width: 100%; height:300px;"></div>';
                                    echo '</div>';
                                }

                                if($graph_zone == 'c') {
                                    echo '<div class="col-md-5">';
                                    echo '<div id="ck_machines_graph1" style="width: 100%; height:480px;"></div>';
                                    echo '</div>';
                                    echo '<div class="col-md-7">';
                                    echo '<div id="c_auto_zone_machines_graph1" style="width: 100%; height:480px;"></div>';
                                    echo '</div>';
                                }
                                echo '</div>';
                            }
                            ?>
                        </div>

                        <div id="all_faults" class="tab-pane fade <?php echo ($tabs_index == "all_faults")?"in active":""; ?>">
                            <?php
                            echo "<div class='col-md-12' style='padding: 10px'>";
                            echo "<h4>Defects List</h4>";
                            echo '<table class="table table-bordered">
                                        <thead>
                                            <tr  style=\'background: #eae8e8\'>
                                                <th>Supplier</th>
                                                <th>Engine Number</th>
                                                <th>Type</th>
                                                <th>Whats the defect</th>
                                                <th>How Required</th>
                                                <th>Who</th>
                                                <th>Overcheck</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>';

                            $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' ORDER BY created_at DESC ";
                            $defect_res = $db->query($defect_query);
                            $num_rows = mysqli_num_rows($defect_res);
                            if ($num_rows > 0) {
                                while ($row = mysqli_fetch_object($defect_res)) {
                                    echo '<tr>';
                                    echo '<td>' . $row->supplier . '</td>';
                                    echo '<td>' . $row->engine_number . '</td>';

                                    if (!$row->type)
                                        $row_type = 0;
                                    else
                                        $row_type = $row->type;

                                    //Type
                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                    $result = $db->query($query);
                                    $type = mysqli_fetch_object($result);
                                    if ($type)
                                        echo '<td>' . $type->set_value . '</td>';
                                    else
                                        echo '<td></td>';
                                    echo '<td>' . $row->description . '</td>';
                                    echo '<td>' . $row->repaired . '</td>';

                                    //Who
                                    if (!$row->who)
                                        $row_who = 0;
                                    else
                                        $row_who = $row->who;

                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                    $result = $db->query($query);
                                    $who = mysqli_fetch_object($result);
                                    if ($who)
                                        echo '<td>' . $who->set_value . '</td>';
                                    else
                                        echo '<td></td>';

                                    //Overcheck

                                    if (!$row->over_check)
                                        $row_over_check = 0;
                                    else
                                        $row_over_check = $row->over_check;

                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                    $result = $db->query($query);
                                    $over_check = mysqli_fetch_object($result);
                                    if ($over_check)
                                        echo '<td>' . $over_check->set_value . '</td>';
                                    else
                                        echo '<td></td>';
                                    echo "<td><button class='btn btn-primary btn-xs def-edit' data-def='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs def-delete' data-def='" . $row->id . "'>Delete</button></td>";
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="8" style="text-align: center; padding: 10px 0px;">No Defects</td></tr>';
                            }

                            echo '</table>';
                            echo "</div>";

                            if ($shift == "shift1&2") {
                                echo "<h3>Shift 1</h3>";
                                get_error_list($graph_date, "shift1", $graph_zone);
                                echo "<h3>Shift2</h3>";
                                get_error_list($graph_date, "shift2", $graph_zone);
                            } else {
                                get_error_list($graph_date, $shift, $graph_zone);
                            }


                            ?>
                        </div>

                        <div id="defects" class="tab-pane fade <?php echo ($tabs_index == "defects")?"in active":""; ?>">
                            <div id="error_list" style="margin-bottom: 10px; margin-top:10px;">
                                <?php
                                echo '<table class="table table-bordered">
                                        <thead>
                                            <tr style=\'background: #eae8e8;\'>
                                                <th>Supplier</th>
                                                <th>Engine Number</th>
                                                <th>Type</th>
                                                <th>Whats the defect</th>
                                                <th>How Required</th>
                                                <th>Who</th>
                                                <th>Overcheck</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>';

                                $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' ORDER BY created_at DESC ";
                                $defect_res = $db->query($defect_query);
                                $num_rows = mysqli_num_rows($defect_res);
                                if ($num_rows > 0) {
                                    while ($row = mysqli_fetch_object($defect_res)) {
                                        echo '<tr>';
                                        echo '<td>' . $row->supplier . '</td>';
                                        echo '<td>' . $row->engine_number . '</td>';

                                        if (!$row->type)
                                            $row_type = 0;
                                        else
                                            $row_type = $row->type;

                                        //Type
                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                        $result = $db->query($query);
                                        $type = mysqli_fetch_object($result);
                                        if ($type)
                                            echo '<td>' . $type->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo '<td>' . $row->description . '</td>';
                                        echo '<td>' . $row->repaired . '</td>';

                                        //Who
                                        if (!$row->who)
                                            $row_who = 0;
                                        else
                                            $row_who = $row->who;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                        $result = $db->query($query);
                                        $who = mysqli_fetch_object($result);
                                        if ($who)
                                            echo '<td>' . $who->set_value . '</td>';
                                        else
                                            echo '<td></td>';

                                        //Overcheck

                                        if (!$row->over_check)
                                            $row_over_check = 0;
                                        else
                                            $row_over_check = $row->over_check;

                                        $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                        $result = $db->query($query);
                                        $over_check = mysqli_fetch_object($result);
                                        if ($over_check)
                                            echo '<td>' . $over_check->set_value . '</td>';
                                        else
                                            echo '<td></td>';
                                        echo "<td><button class='btn btn-primary btn-xs def-edit' data-def='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs def-delete' data-def='" . $row->id . "'>Delete</button></td>";
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="8" style="text-align: center; padding: 10px 0px;">No Defects</td></tr>';
                                }

                                echo '</table>';
                                ?>
                            </div>
                        </div>

                        <div id="change_point" class="tab-pane fade <?php echo ($tabs_index == "change_point")?"in active":""; ?>">
                            <div id="error_list" style="margin-bottom: 10px; margin-top:10px;">
                                <?php
                                echo "<button class='btn btn-primary mf_add_button' style='margin-bottom: 10px;'>Add Change Point</button>";
                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>CP</th><th>Start Eng No</th><th>What</th><th>Who</th><th>Finish ENG No</th><th>Other Info</th><th></th></tr>";
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' AND g_zone='{$graph_zone}' ORDER BY reg_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' AND g_shift = '{$shift}' AND g_zone='{$graph_zone}' ORDER BY reg_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        echo "<tr>";
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->reg_datetime)) . "</td>";
                                        echo "<td>" . $row->cp . "</td>";
                                        echo "<td>" . $row->start_eng_no . "</td>";
                                        echo "<td>" . $row->what . "</td>";
                                        echo "<td>" . $row->who . "</td>";
                                        echo "<td>" . $row->finish_eng_no . "</td>";
                                        echo "<td>" . $row->other_info . "</td>";
                                        echo "<td><button class='btn btn-primary btn-xs cp-edit' data-cp='" . $row->id . "'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs cp-delete' data-cp='" . $row->id . "'>Delete</button></td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8'>No Data</td></tr>";
                                }
                                echo "</table>";
                                ?>
                            </div>
                        </div>

                        <div id="fw_faults" class="tab-pane fade <?php echo ($tabs_index == "fw_faults")?"in active":""; ?>">
                            <div id="error_list" style="margin-bottom: 10px; margin-top:10px;">
                                <?php
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type = 'fw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);
                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        if ($row->stop_time > $fw_fault_amount && $row->reason == "") {
                                            echo "<tr style='background-color: #fedbdb;'>";
                                        } else {
                                            echo "<tr>";
                                        }
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                        echo "<td>" . $row->part_name . "</td>";
                                        echo "<td>" . $row->stop_time . " seconds</td>";
                                        if ($row->stop_time > $fw_fault_amount) {
                                            echo "<td style='width: 13%;'>";
                                            echo "<select class='form-control' id='reason" . $row->id . "'>";
                                            echo "<option disabled selected>[REASON]</option>";
                                            $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'fw_fault' AND set_zone='{$set_zone}'";
                                            $option_result = $db->query($option_query);
                                            while ($reason = mysqli_fetch_array($option_result)) {
                                                if ($row->reason != "" && $row->reason == $reason['set_value']) {
                                                    echo "<option selected value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                                } else {
                                                    echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                                }
                                            }
                                            echo "</select>";
                                            echo "</td>";
                                            if($row->description != "") {
                                                $description = json_decode($row->description, true);
                                                if($description != null){
                                                    echo "<td style='width: 20%'><input name='description" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                    if($description['action_taken']){
                                                        echo "<td style='width: 10%'>";
                                                        echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                        echo "<option selected>[ACTION TAKE]</option>";
                                                        read_faults_options($set_zone, 'action_take', $description['action_taken']);
                                                        echo "</select>";
                                                        echo "</td>";
                                                    }
                                                    else{
                                                        echo "<td style='width: 10%'>";
                                                        echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                        echo "<option selected>[ACTION TAKE]</option>";
                                                        read_faults_options($set_zone, 'action_take');
                                                        echo "</select>";
                                                        echo "</td>";
                                                    }
                                                } else{
                                                    echo "<td style='width: 10%'><input name='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                    echo "<td style='width: 10%'>";
                                                    echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                    echo "<option selected>[ACTION TAKE]</option>";
                                                    read_faults_options($set_zone, 'action_take');
                                                    echo "</select>";
                                                    echo "</td>";
                                                }

                                            } else{
                                                echo "<td style='width: 10%'><input name='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 10%'>";
                                                echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                echo "<option selected>[ACTION TAKE]</option>";
                                                read_faults_options($set_zone, 'action_take');
                                                echo "</select>";
                                                echo "</td>";
                                            }
                                            echo "<td><button class='btn btn-primary save-reason' id='reason_save" . $row->id . "'>Save</button> </td>";
                                        } else {
                                            echo "<td colspan='4'></td>";
                                        }

                                        echo "</tr>";

                                    }
                                } else {
                                    echo "<tr><td colspan='7'>No faults</td></tr>";
                                }
                                echo "</table>";
                                ?>
                            </div>
                        </div>

                        <div id="nw_faults" class="tab-pane fade <?php echo ($tabs_index == "nw_faults")?"in active":""; ?>">
                            <div id="error_list" style="margin-bottom: 10px; margin-top:10px;">
                                <?php
                                if ($shift == "shift1&2")
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type ='nw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                else
                                    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                                $result = $db->query($query);
                                $count = mysqli_num_rows($result);

                                echo "<table class='table-bordered table table-stripped'>";
                                echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                                if ($count > 0) {
                                    while ($row = mysqli_fetch_object($result)) {
                                        if ($row->stop_time > $nw_fault_amount && $row->reason == "") {
                                            echo "<tr style='background-color: #fedbdb;'>";
                                        } else {
                                            echo "<tr>";
                                        }
                                        echo "<td>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                        echo "<td>" . $row->part_name . "</td>";
                                        echo "<td>" . $row->stop_time . " seconds</td>";
                                        if ($row->stop_time > $nw_fault_amount) {
                                            echo "<td style='width: 13%;'>";
                                            echo "<select class='form-control' id='reason" . $row->id . "'>";
                                            echo "<option disabled selected>[REASON]</option>";
                                            $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'nw_fault' AND set_zone='{$set_zone}'";
                                            $option_result = $db->query($option_query);
                                            while ($reason = mysqli_fetch_array($option_result)) {
                                                if ($row->reason != "" && $row->reason == $reason['set_value']) {
                                                    echo "<option selected value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                                } else {
                                                    echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                                }
                                            }
                                            echo "</select>";
                                            echo "</td>";
                                            if($row->description != "") {
                                                $description = json_decode($row->description, true);
                                                if($description != null){
                                                    echo "<td style='width: 20%'><input name='description" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                    if($description['action_taken']){
                                                        echo "<td style='width: 10%'>";
                                                        echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                        echo "<option selected>[ACTION TAKE]</option>";
                                                        read_faults_options($set_zone, 'action_take', $description['action_taken']);
                                                        echo "</select>";
                                                        echo "</td>";
                                                    }
                                                    else{
                                                        echo "<td style='width: 10%'>";
                                                        echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                        echo "<option selected>[ACTION TAKE]</option>";
                                                        read_faults_options($set_zone, 'action_take');
                                                        echo "</select>";
                                                        echo "</td>";
                                                    }
                                                } else{
                                                    echo "<td style='width: 10%'><input name='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                    echo "<td style='width: 10%'>";
                                                    echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                    echo "<option selected>[ACTION TAKE]</option>";
                                                    read_faults_options($set_zone, 'action_take');
                                                    echo "</select>";
                                                    echo "</td>";
                                                }

                                            } else{
                                                echo "<td style='width: 10%'><input name='description_" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 10%'>";
                                                echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                echo "<option selected>[ACTION TAKE]</option>";
                                                read_faults_options($set_zone, 'action_take');
                                                echo "</select>";
                                                echo "</td>";
                                            }
                                            echo "<td><button class='btn btn-primary save-reason' id='reason_save" . $row->id . "'>Save</button> </td>";
                                        } else {
                                            echo "<td colspan='4'></td>";
                                        }

                                        echo "</tr>";

                                    }
                                } else {
                                    echo "<tr><td colspan='7'>No faults</td></tr>";
                                }
                                echo "</table>";
                                ?>
                            </div>
                        </div>

                        <?php
                        if($graph_zone != 'a&b'){
                            if ($shift == "shift1&2")
                                $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type ='man_fault' AND zone='{$graph_zone}' ORDER BY fault_datetime DESC";
                            else
                                $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone='{$graph_zone}' ORDER BY fault_datetime DESC";
                        } else{
                            if ($shift == "shift1&2")
                                $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND ( fault_type ='man_fault' OR fault_type = 'machine_fault') AND zone='{$graph_zone}' ORDER BY fault_datetime DESC";
                            else
                                $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND ( fault_type ='man_fault' OR fault_type = 'machine_fault') AND zone='{$graph_zone}' ORDER BY fault_datetime DESC";
                        }

                        $result = $db->query($query);
                        $count = mysqli_num_rows($result);
                        if($tabs_index == "own_faults")
                            echo '<div id="own_faults" class="tab-pane fade in active">';
                        else
                            echo '<div id="own_faults" class="tab-pane fade">';
                        echo "<table class='table-bordered table table-stripped'>";
                        echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='7'>Reason</th></tr>";
                        if ($count > 0) {
                            while ($row = mysqli_fetch_object($result)) {
                                if($row->fault_type == "machine_fault"){
                                    if ($row->stop_time > $machine_fault_amount && $row->reason == "") {
                                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='machine_fault'>";
                                    } else {
                                        echo "<tr>";
                                    }
                                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                                    if ($row->stop_time > $machine_fault_amount) {
                                        echo "<td style='width: 13%;'>";
                                        echo "<select class='form-control' id='reason" . $row->id . "'>";
                                        echo "<option disabled selected>[FAULT TYPE]</option>";
                                        $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault' AND set_zone='ab'";
                                        $option_result = $db->query($option_query);
                                        while ($reason = mysqli_fetch_array($option_result)) {
                                            if ($row->reason != "" && $row->reason == $reason['set_value']) {
                                                echo "<option selected value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                            } else {
                                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                            }
                                        }
                                        echo "</select>";
                                        echo "</td>";
                                        $info = json_decode($row->description, true);

                                        echo "<td style='width: 10%;'>";
                                        echo "<select class='form-control' name='description" . $row->id . "'>";
                                        echo "<option disabled selected>[FAULT]</option>";
                                        read_faults_options($set_zone, 'machine_fault_values', $info['description']);
                                        echo "</select>";
                                        echo "</td>";

                                        echo "<td style='width: 10%;'>";
                                        echo "<select class='form-control' name='axis" . $row->id . "'>";
                                        echo "<option disabled selected>[AXIS]</option>";
                                        if(isset($info['axis']))
                                            read_faults_options($set_zone, 'axis_values', $info['axis']);
                                        else
                                            read_faults_options($set_zone, 'axis_values');
                                        echo "</select>";
                                        echo "</td>";

                                        if(isset($info['engine_number']))
                                            echo "<td style='width: 10%;'><input name='engine_number" . $row->id . "' type='text' class='form-control' value='" . $info['engine_number'] . "' placeholder='Engine Number'></td>";
                                        else
                                            echo "<td style='width: 10%;'><input name='engine_number" . $row->id . "' type='text' class='form-control' value='' placeholder='Engine Number'></td>";

                                        echo "<td style='width: 10%;'>";
                                        echo "<select class='form-control' name='other" . $row->id . "'>";
                                        echo "<option disabled selected>[OTHER]</option>";
                                        if(isset($info['other']))
                                            read_faults_options($set_zone, 'other_values', $info['other']);
                                        else
                                            read_faults_options($set_zone, 'other_values');
                                        echo "</select>";
                                        echo "</td>";

                                        echo "<td><button class='btn btn-primary save-reason' id='reason_save" . $row->id . "'>Save</button> </td>";
                                        echo "<td data-fault='machine' class='copy'>";
                                        echo "<a style='cursor: pointer; color: #f00;font-size:16px;' class='copy-up' data-copy='".$row->id."'><i class='fa fa-toggle-up'></i></a><br/>";
                                        echo "<a style='cursor: pointer; color: #f00;font-size:16px;' class='copy-down' data-copy='".$row->id."'><i class='fa fa-toggle-down'></i></a>";
                                        echo "</td>";
                                    } else {
                                        echo "<td colspan='7'></td>";
                                    }
                                    echo "</tr>";
                                } else {
                                    if ($row->stop_time > $own_fault_amount && $row->reason == "") {
                                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='man_fault'>";
                                    } else {
                                        echo "<tr>";
                                    }
                                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                                    if ($row->stop_time > $own_fault_amount) {
                                        echo "<td style='width: 13%;'>";
                                        echo "<select class='form-control' id='reason" . $row->id . "'>";
                                        echo "<option disabled selected>[REASON]</option>";
                                        if($graph_zone != 'a&b')
                                            $set_zone = $graph_zone;
                                        else
                                            $set_zone = "ab";
                                        $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone='{$set_zone}'";
                                        $option_result = $db->query($option_query);
                                        while ($reason = mysqli_fetch_array($option_result)) {
                                            if ($row->reason != "" && $row->reason == $reason['set_value']) {
                                                echo "<option selected value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                            } else {
                                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                                            }
                                        }
                                        echo "</select>";
                                        echo "</td>";
                                        if($row->description != "") {
                                            $description = json_decode($row->description, true);
                                            if($description != null){
                                                echo "<td style='width: 20%' colspan='3'><input name='description" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                                if($description['action_taken']){
                                                    echo "<td style='width: 10%'>";
                                                    echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                    echo "<option selected>[ACTION TAKE]</option>";
                                                    read_faults_options($set_zone, 'action_take', $description['action_taken']);
                                                    echo "</select>";
                                                    echo "</td>";
                                                }
                                                else{
                                                    echo "<td style='width: 10%'>";
                                                    echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                    echo "<option selected>[ACTION TAKE]</option>";
                                                    read_faults_options($set_zone, 'action_take');
                                                    echo "</select>";
                                                    echo "</td>";
                                                }
                                            } else{
                                                echo "<td style='width: 10%' colspan='3'><input name='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                                echo "<td style='width: 10%'>";
                                                echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                                echo "<option selected>[ACTION TAKE]</option>";
                                                read_faults_options($set_zone, 'action_take');
                                                echo "</select>";
                                                echo "</td>";
                                            }

                                        } else{
                                            echo "<td style='width: 10%' colspan='3'><input name='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                            echo "<td style='width: 10%'>";
                                            echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                                            echo "<option selected>[ACTION TAKE]</option>";
                                            read_faults_options($set_zone, 'action_take');
                                            echo "</select>";
                                            echo "</td>";
                                        }

                                        echo "<td><button class='btn btn-primary save-reason' id='reason_save" . $row->id . "'>Save</button> </td>";
                                        echo "<td data-fault='own' class='copy'>";
                                        echo "<a style='cursor: pointer; color: #f00;font-size:16px;' class='copy-up' data-copy='".$row->id."'><i class='fa fa-toggle-up'></i></a><br/>";
                                        echo "<a style='cursor: pointer; color: #f00;font-size:16px;' class='copy-down' data-copy='".$row->id."'><i class='fa fa-toggle-down'></i></a>";
                                        echo "</td>";
                                    } else{
                                        echo "<td colspan='7'></td>";
                                    }

                                    echo "</tr>";

                                }
                            }
                        } else {
                            echo "<tr><td colspan='9'>No faults</td></tr>";
                        }
                        echo "</table>";
                        echo "</div>";
                        ?>
                    </div>
                </div>
            </div>

            <div id="fault_marquee">

            <?php
            $query = "SELECT * FROM {$tblAndonFaults} WHERE g_date = '{$graph_date}' AND g_shift ='{$shift}' AND g_zone = '{$graph_zone}' AND raised_by > 0 AND closed_by = 0";
            $result = $db->query($query);
            $num = mysqli_num_rows($result);
            if($num > 0) {
                echo '<div class="marquee col-md-12">';
                while($marquee = mysqli_fetch_object($result)) {
                    echo '<span style="font-weight: bold; color: #cfad0d; text-transform: uppercase;">';
                    if($marquee->machine != "")
                        echo $marquee->machine;
                    else
                        echo 'Andon' . $marquee->andon_number;

                    echo '</span>';
                    echo '<span style="color: #e5e5e5; text-transform: uppercase; margin-right: 30px;">';
                    echo " : ". $marquee->fault_type. ' Fault, ';
                    echo date("H:i:s", strtotime($marquee->fault_datetime));
                    echo "&nbsp;&nbsp; <span style='text-transform: lowercase'>raised by</span> ";
                    $s = "SELECT * FROM {$tblSettings} WHERE id = {$marquee->raised_by}";
                    $r = $db->query($s);
                    $raised = mysqli_fetch_object($r);
                    echo $raised->set_value;
                    echo '</span>';
                }
                echo '</div>';
            }
            ?>
            </div>
        </div>
    </main>
    <!-- page-content" -->
    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>
</div>


<!-- Modal -->

<div id="defects_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Select Supplier and Own</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <label>Supplier</label>
                        <select class="form-control supplier" id="supplier" name="supplier">
                            <option value="0" selected disabled>[Select]</option>
                            <?php
                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_dropdown' AND set_zone='{$set_zone}'";
                            $fault_result = $db->query($fault_query);
                            while ($row = mysqli_fetch_array($fault_result)) {
                                echo "<option>" . $row['set_value'] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" id="close_defect" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div id="defects_data_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Enter Fault</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <form name="defect_form" id="defect_form">
                            <table class="table">
                                <tbody>
                                <tr id="supplier_tr" style="display: none;">
                                    <td>Supplier</td>
                                    <td>
                                        <select class="form-control supplier" name="defect_supplier">
                                            <option value="0" selected disabled>[Select]</option>
                                            <?php

                                            $fault_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_dropdown' AND set_zone='{$set_zone}'";
                                            $fault_result = $db->query($fault_query);
                                            while ($row = mysqli_fetch_array($fault_result)) {
                                                echo "<option>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Engine Number</td>
                                    <td><input class="form-control" id="engine_number" name="engine_number"></td>
                                </tr>
                                <tr>
                                    <td>Type</td>
                                    <td>
                                        <select name="type" id="type" class="form-control">
                                            <option selected disabled>[Select Type]</option>
                                            <?php
                                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_type' AND set_zone='{$set_zone}'";
                                            $result = $db->query($query);
                                            while ($row = mysqli_fetch_array($result)) {
                                                echo "<option value='" . $row['id'] . "'>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Whats the defect</td>
                                    <td><input class="form-control" name="description" id="description"></td>
                                </tr>
                                <tr>
                                    <td>How Repaired</td>
                                    <td><input class="form-control" name="repaired" id="repaired"></td>
                                </tr>
                                <tr>
                                    <td>Who</td>
                                    <td>
                                        <select name="def_who" id="def_who" class="form-control">
                                            <option selected disabled>[Select Type]</option>
                                            <?php
                                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_who' AND set_zone='{$set_zone}'";
                                            $result = $db->query($query);
                                            while ($row = mysqli_fetch_array($result)) {
                                                echo "<option value='" . $row['id'] . "'>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Overcheck</td>
                                    <td>
                                        <select name="over_check" id="over_check" class="form-control">
                                            <option selected disabled>[Select Type]</option>
                                            <?php
                                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'defect_overcheck' AND set_zone='{$set_zone}'";
                                            $result = $db->query($query);
                                            while ($row = mysqli_fetch_array($result)) {
                                                echo "<option value='" . $row['id'] . "'>" . $row['set_value'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>
                                </tbody>
                            </table>

                            <table class="table table-bordered">
                                <thead>
                                <tr>
                                    <th>Engine Number</th>
                                    <th>Type</th>
                                    <th>Whats the defect</th>
                                    <th>How Repaired</th>
                                    <th>Who</th>
                                    <th>Overcheck</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' AND g_zone ='{$graph_zone}' ORDER BY created_at DESC ";
                                $defect_res = $db->query($defect_query);
                                while ($row = mysqli_fetch_object($defect_res)) {
                                    echo '<tr>';
                                    echo '<td>' . $row->engine_number . '</td>';

                                    if (!$row->type)
                                        $row_type = 0;
                                    else
                                        $row_type = $row->type;

                                    //Type
                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_type}";
                                    $result = $db->query($query);
                                    $type = mysqli_fetch_object($result);
                                    if ($type)
                                        echo '<td>' . $type->set_value . '</td>';
                                    else
                                        echo '<td></td>';
                                    echo '<td>' . $row->description . '</td>';
                                    echo '<td>' . $row->repaired . '</td>';

                                    //Who
                                    if (!$row->who)
                                        $row_who = 0;
                                    else
                                        $row_who = $row->who;

                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_who}";
                                    $result = $db->query($query);
                                    $who = mysqli_fetch_object($result);
                                    if ($who)
                                        echo '<td>' . $who->set_value . '</td>';
                                    else
                                        echo '<td></td>';

                                    //Overcheck

                                    if (!$row->over_check)
                                        $row_over_check = 0;
                                    else
                                        $row_over_check = $row->over_check;

                                    $query = "SELECT * FROM {$tblSettings} WHERE id = {$row_over_check}";
                                    $result = $db->query($query);
                                    $over_check = mysqli_fetch_object($result);
                                    if ($over_check)
                                        echo '<td>' . $over_check->set_value . '</td>';
                                    else
                                        echo '<td></td>';
                                    echo '</tr>';
                                }
                                ?>

                                </tbody>
                            </table>

                            <input type="hidden" name="action" value="defect_save">
                            <input type="hidden" name="defect_own" id="defect_own">
                            <input type="hidden" name="defect_id" id="defect_id">
                            <input type="hidden" name="d_shift" id="d_shift" value="<?php echo $shift; ?>">
                            <input type="hidden" name="d_date" id="d_date" value="<?php echo $graph_date; ?>">
                            <input type="hidden" name="d_zone" id="d_zone" value="<?php echo $graph_zone; ?>">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="defect_save">Save</button>
            </div>
        </div>
    </div>
</div>

<div id="mf_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">RED FAULT - ENTER DATA</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <form name="mf_form" id="mf_form">
                            <?php
                            echo "<table class='table-bordered table table-stripped'>";
                            echo "<tr><td>Date & Time</td><td><input class='form-control' name='reg_datetime' type='text' value='" . date('d-m-Y H:i:s') . "'></td></tr>";
                            echo "<tr><td>CP</td>";
                            echo "<td>";
                            echo "<select class='form-control' name='cp' id='cp'>";
                            echo "<option disabled selected>[Select CP]</option>";
                            $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'cp_dropdown' AND set_zone='{$set_zone}'";
                            $option_result = $db->query($option_query);
                            while ($reason = mysqli_fetch_array($option_result)) {
                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                            }
                            echo "</select>";
                            echo "</td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Start ENG no</td>";
                            echo "<td><input class='form-control' name='start_eng_no' id='start_eng_no' type='number' step='1' min='0'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>What</td>";
                            echo "<td><input class='form-control' name='what' id='what'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Who</td>";
                            echo "<td>";
                            echo "<select class='form-control' id='who' name='who'>";
                            echo "<option disabled selected>[Who]</option>";
                            $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'who_dropdown' AND set_zone='{$set_zone}'";
                            $option_result = $db->query($option_query);
                            while ($reason = mysqli_fetch_array($option_result)) {
                                echo "<option value='" . $reason['set_value'] . "'>" . $reason['set_value'] . "</option>";
                            }
                            echo "</select>";
                            echo "</td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Finish ENG no</td>";
                            echo "<td><input class='form-control' name='finish_eng_no' id='finish_eng_no' type='number' step='1' min='0'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Other Info</td>";
                            echo "<td><input name='other_info' id='other_info' type='text' class='form-control' value=''></td>";
                            echo "</tr>";
                            echo "</table>";
                            ?>
                            <input type="hidden" name="action" value="change_point_add">
                            <input type="hidden" name="g_zone" id="g_zone" value="<?php echo $graph_zone; ?>">
                            <input type="hidden" name="g_shift" id="g_shift" value="<?php echo $shift; ?>">
                            <input type="hidden" name="g_date" id="g_date" value="<?php echo $graph_date; ?>">
                            <input type="hidden" name="change_point_id" id="change_point_id">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="cp_save">Save</button>
            </div>
        </div>
    </div>
</div>

<div id="confirm_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure to save this data</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="confirm">Yes</button>
            </div>
        </div>
    </div>
</div>

<div id="stop_time_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <form id="update_stop_time_form">
                    Password : <input id="time_password" name="time_password" type="password" class="form-control"><br/>
                    Stop Time : <input name="stop_time" type="text" class="form-control"
                                       value="<?php echo date('d-m-Y H:i:s', strtotime($current)); ?>">
                    <input type="hidden" name="stop_id" value="<?php echo $stop_time_id; ?>">
                    <input type="hidden" name="action" value="update_stop_time">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="change_stop_time">Change</button>
            </div>
        </div>

    </div>
</div>

<div id="password_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <form id="reset_stop_time_form">
                    Password : <input id="reset_password" name="reset_password" type="password"
                                      class="form-control"><br/>
                    <input type="hidden" name="stop_id" value="<?php echo $stop_time_id; ?>">
                    <input type="hidden" name="action" value="reset_stop_time">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="reset_stop_time">Restart</button>
            </div>
        </div>

    </div>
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

<div id="fault_data_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header" style="background-color: red; color: #fff;">
                <!--<button type="button" class="close" data-dismiss="modal">&times;</button>-->
                <h4 class="modal-title">RED FAULT</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <form name="fault_data_form" id="fault_data_form">
                            <?php
                            echo "<table class='table-bordered table table-stripped'>";
                            echo "<tr><td>Date & Time</td><td id='f_datetime'></td></tr>";
                            echo "<tr><td>Tag Name</td><td id='tag_name'></td></tr>";
                            echo "<tr><td>Fault Seconds</td><td id='f_seconds'></td></tr>";
                            echo "</table>";
                            ?>
                            <input type="hidden" name="action" value="save_reason">
                            <input type="hidden" name="fault_id" id="fault_id">
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <!--<button type="button" class="btn btn-primary" id="reason_save">Save</button>-->
                <button type="button" class="btn btn-primary" id="cancel_fault_reason_modal" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script src="js/printThis.js"></script>
<script src="js/jquery.marquee.min.js"></script>
<script>
    $(document).ready(function () {

        $(".other-member").select2();

        if ($(".amount-over").length > 0) {
            var tr = $(".amount-over").first();
            var fault_id = tr.data('fault');
            $("#fault_id").val(fault_id);

            var fault_date = tr.find('.f_date').text();
            $("#f_datetime").text(fault_date);

            var fault_part = tr.find('.f_part').text();
            $("#tag_name").text(fault_part);

            var fault_time = tr.find('.f_time').text();
            $("#f_seconds").text(fault_time);

            var fault_type = tr.data('fault_type');

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {fault_type: fault_type, zone: '<?php echo $graph_zone; ?>', action: 'get_fault_reason'},
                dataType: 'html'
            }).done(function (html) {
                $("#f_reason").html(html);
                $("#fault_data_modal").modal();
            });
        }

        $(window).scroll(function() {
            var winScrollTop = $(window).scrollTop();
            var winHeight = $(window).height();
            var floaterHeight = $('#stop_refresh').outerHeight(true);
            var fromBottom = 60;
            var top = winScrollTop + winHeight - floaterHeight - fromBottom;
            $('#stop_refresh').css({'top': top + 'px'});


            var fault_marquee = $('#fault_marquee').outerHeight(true);
            var fromBottom2 = 28;
            var top2 = winScrollTop + winHeight - fault_marquee - fromBottom2;
            $('#fault_marquee').css({'top': top2 + 'px'});

        });

        var page_index = '<?php echo $page_index; ?>';

        var t = window.setInterval(function() {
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

        $("#load_date").on('click', function () {
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });

        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy'
        });

        get_fault_boxes();

        var graphData = JSON.parse('<?php echo $graph_data; ?>');

        var chartData = graphData.chartData;
        var daily_opr = graphData.daily_opr;
        var last15_opr = graphData.last15_opr;
        var build_amount = graphData.build_amount;
        var graph_title = graphData.title;


        $("#daily_opr").text(daily_opr + '%');
        $("#last15_opr").text(last15_opr + '%');
        $("#build_amount").text(build_amount);

        for (var i = 0; i < chartData.length; i++) {
            //chartData[i].date = new Date(chartData[i].date);
            if(typeof chartData[i].error !== 'undefined' && chartData[i].error != '') {
                chartData[i].bulletSize = 15;
                chartData[i].bulletField = "bubble";
            } else {
                chartData[i].bulletSize = 5;
                chartData[i].bulletField = "round";
            }

        }

        var chart = AmCharts.makeChart("chartdiv", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled": true,
            "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
            "titles": [
                {
                    "text": graph_title,
                    "size": 14,
                    "color":"#0d0d0c"
                }
            ],
            "balloon": {
                "borderThickness": 1,
                "shadowAlpha": 0
            },
            "graphs": [{
                "id": "g1",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineThickness": 2,
                "lineColor": "#92b24f",
                "useLineColorForBulletBorder": true,
                "valueField": "ay",
                "balloonText": "<span style='font-size:14px;'>[[value]]</span>",
            }, {
                "id": "g2",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#5071b8",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "by",
                "balloonFunction": function (graphDataItem, graph) {
                    var value = graphDataItem.values.value;
                    return "<div style='font-size:14px;'>" + Math.floor(value) + "</div>";
                }

            }, {
                "id": "g3",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#ff0000",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "cy",
                "balloonText": "<div style='margin:5px;'>[[value]]<br>[[error]]</div>",
                "eField": "error",
                "bulletSizeField": "bulletSize",
                "bulletField": "bulletField"
            }, {
                "id": "g4",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "grey",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "dy",
                "balloonText": "<div style='margin:5px;'>ZoneD:[[value]]</div>",
                "eField": "error",
                "bulletSizeField": "bulletSize",
                "bulletField": "bulletField"
            }, {
                "id": "stop",
                "balloonText": "Stop Line",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#ff0000",
                "lineThickness": 10,
                "useLineColorForBulletBorder": true,
                "valueField": "stop"
            }],
            "chartScrollbar": {
                "graph": "g1",
                "oppositeAxis": false,
                "offset": 30,
                "scrollbarHeight": 80,
                "backgroundAlpha": 0,
                "selectedBackgroundAlpha": 0.1,
                "selectedBackgroundColor": "#888888",
                "graphFillAlpha": 0,
                "graphLineAlpha": 0.5,
                "selectedGraphFillAlpha": 0,
                "selectedGraphLineAlpha": 1,
                "autoGridCount": true,
                "color": "#AAAAAA"
            },
            "valueScrollbar": {
                "oppositeAxis": false,
                "offset": 50,
                "scrollbarHeight": 10
            },
            "valueAxes": [{
                "id": "ValueAxis-1",
                "axisAlpha": 0
            }],
            "categoryField": "date",

            "export": {
                "enabled": true,
                "dateFormat": "YYYY-MM-DD HH:NN:SS"
            },

            "chartCursor": {
                "pan": true,
                "valueLineEnabled": true,
                "valueLineBalloonEnabled": true,
                "cursorAlpha": 1,
                "cursorColor": "#258cbb",
                "limitToGraph": "g1",
                "valueLineAlpha": 0.2,
                "valueZoomable": true,
                "categoryBalloonDateFormat": "YYYY-MM-DD HH:NN:SS"
            },

            "categoryAxis": {
                "minPeriod": "ss",
                "parseDates": true,
                "dashLength": 1,
                "minorGridEnabled": true,
                "position": "bottom"

            },

            "dataProvider": chartData,

            "listeners": [{
                "event": "rendered",
                "method": function (e) {
                    var page = '<?php echo $page_index; ?>';
                    var opr_time = '<?php echo $opr_time; ?>';
                    var cur = new Date();

                    if (page == 'history')
                        e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                    else {
                        var end = new Date(chartData[chartData.length - 1].date);
                        var curIndex = chartData.length - Math.floor((end.getTime() - cur.getTime()) / 1000 / parseInt(opr_time));
                        if (curIndex > chartData.length)
                            e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                        else
                            e.chart.zoomToIndexes(curIndex - 10, curIndex + 10);
                    }
                    /*
                    if (page == 'history')
                        e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                    else {
                        var end = new Date(chartData[chartData.length - 1].date);
                        var curIndex = chartData.length - Math.floor((end.getTime() - cur.getTime()) / 1000 / parseInt(opr_time));
                        if(chartData.length > 25) {
                            if (curIndex > chartData.length)
                                e.chart.zoomToIndexes(chartData.length - 20, chartData.length - 1);
                            else{
                                if(curIndex.length - 10 > 0)
                                    e.chart.zoomToIndexes(curIndex.length - 10, curIndex);
                            }
                        }
                    }*/
                }
            }]

        });


        $('.zone-select').find('li').click(function () {
            //console.log($(this).html());
            $('#selected_zone').html($(this).html());

            var zone = $(this).data('zone');
            $('#select_zone').attr('data-zone', zone);
            $("#graph_zone").val(zone);
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });

        $('.shift-select').find('li').click(function () {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").attr('action', '');



            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });

        $("#close_defect").on('click', function (e) {
            //var own = $("#own").val();
            e.preventDefault();
            var supplier = $("#supplier").val();
            if (supplier != null) {
                $("#defect_supplier").val(supplier);
                //$("#defect_own").val(own);
                $("#defects_data_modal").modal();
            } else {
                $("#defects_modal").modal('hide');
            }
        });

        $("#supplier").on('change', function (e) {
            //var own = $("#own").val();
            e.preventDefault();
            var supplier = $("#supplier").val();

            if (supplier != null) {
                $("#defects_modal").modal('hide');
                $("#defect_supplier").val(supplier);
                $(".supplier").val(supplier);
                //$("#defect_own").val(own);
                $("#defects_data_modal").modal();
            }
            else
                return;
        });


        $("#defect_save").on('click', function () {
            var form = $("#defect_form");
            var engine_number = $("#engine_number").val();
            if (engine_number == "") {
                $("#engine_number").focus();
                return false;
            }

            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#defects_data_modal").modal('hide');
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#success-alert").slideUp(500);
                    });

                    location.reload();
                }
            });
        });

        $(".mf_add_button").on('click', function () {
            $("#mf_modal").modal();
        });

        $("#cp_save").on('click', function () {

            if ($("#cp").val() == null) {
                $("#cp").focus();
                return false;
            }

            if ($("#start_eng_no").val() == '') {
                $("#start_eng_no").focus();
                return false;
            }

            if ($("#finish_eng_no").val() == '') {
                $("#finish_eng_no").focus();
                return false;
            }

            if ($("#what").val() == '') {
                $("#what").focus();
                return false;
            }

            if ($("#who").val() == null) {
                $("#who").focus();
                return false;
            }

            $("#confirm_modal").modal();

            setTimeout(function () {
                var form = $("#mf_form");
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: form.serialize()
                }).done(function (res) {
                    if (res == "fail") {
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                            $("#fault-alert").slideUp(500);
                        });
                    } else {
                        $("#mf_modal").modal('hide');
                        $("#confirm_modal").modal('hide');
                        location.reload();
                    }
                });
            }, 10000);
        });


        $("#confirm").on('click', function () {
            var form = $("#mf_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#mf_modal").modal('hide');
                    $("#confirm_modal").modal('hide');
                    location.reload();
                }
            });
        });

        window.onbeforeunload = function () {
            //var modal = $("#manning_modal");
            if ($('#manning_modal').hasClass('in') || $('#defects_modal').hasClass('in') || $('#defects_data_modal').hasClass('in')) {
                return false;
            }
        }

        $(".other_button").on('click', function () {
            var zone = $("#graph_zone").val();
            if(zone == 'a&b') {
                $("#graph_form").attr('action', 'machine_monitor.php');
                $("#graph_form").attr('target', '_blank');
                $("#graph_form").submit();
            } else{
                return false;
            }
        });

        $(".fw-button").on('click', function () {
            var zone = $("#graph_zone").val();
            if(zone == 'a&b') {
                $("#graph_form").attr('action', 'fw.php');
            } else{
                $("#graph_form").attr('action', 'fw_monitor.php');
                $("#graph_form").attr('target', '_blank');
            }

            $("#graph_form").submit();

        });

        $(".nw-button").on('click', function () {
            var zone = $("#graph_zone").val();

            if(zone == 'a&b') {
                $("#graph_form").attr('action', 'nw_sps.php');
            } else{
                $("#graph_form").attr('action', 'nw_monitor.php');
                $("#graph_form").attr('target', '_blank');
            }

            $("#graph_form").submit();
        });

        $(".own-button").on('click', function () {
            $("#graph_form").attr('action', 'own_monitor.php');
            $("#graph_form").attr('target', '_blank');

            $("#graph_form").submit();
        });

        $("#stop_button").on('click', function () {
            var form = $("#stop_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    location.reload();
                }
            });
        });

        $("#reset_button").on('click', function () {
            $("#password_modal").modal();
        });

        $("#stop_time_change").on('click', function () {
            $("#stop_time_modal").modal();
        });

        $("#change_stop_time").on('click', function () {
            var form = $("#update_stop_time_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "password") {
                    $("#stop_time_modal").modal('hide');
                    $("#fault_message").text('Password is incorrect!');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else if (res == "ok") {
                    $("#stop_time_modal").modal('hide');
                    location.reload();
                } else {
                    $("#stop_time_modal").modal('hide');
                    $("#fault_message").text('Change failed.');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });


        $("#reset_stop_time").on('click', function () {
            var form = $("#reset_stop_time_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "password") {
                    $("#password_modal").modal('hide');
                    $("#fault_message").text('Password is incorrect!');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else if (res == "ok") {
                    $("#password_modal").modal('hide');
                    location.reload();
                } else {
                    $("#password_modal").modal('hide');
                    $("#fault_message").text('Restart failed.');
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                }
            });
        });


        $(document).on('click', '.def-edit', function () {
            var id = $(this).data('def');
            $("#defect_id").val(id);
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {id: id, action: "get_defect"}
            }).done(function (res) {
                var data = JSON.parse(res);
                $(".supplier").val(data.supplier);
                $("#engine_number").val(data.engine_number);
                $("#type").val(data.type);
                $("#description").val(data.description);
                $("#def_who").val(data.who);
                $("#repaired").val(data.repaired);
                $("#over_check").val(data.over_check);
                $("#supplier_tr").show();
                $("#defects_data_modal").modal();
            });
        });

        $(document).on('click', '.cp-edit', function () {
            var id = $(this).data('cp');
            $("#def_id").val(id);
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {id: id, action: "get_change_point"}
            }).done(function (res) {
                //console.log(res);
                var data = JSON.parse(res);
                $("#reg_datetime").val(data.reg_datetime);
                $("#cp").val(data.cp);
                $("#start_eng_no").val(data.start_eng_no);
                $("#what").val(data.what);
                $("#who").val(data.who);
                $("#finish_eng_no").val(data.finish_eng_no);
                $("#other_info").val(data.other_info);
                $("#mf_modal").modal();
            });
        });

        $(document).on('click', '.cp-delete, .def-delete', function () {
            var id = 0;
            var delete_kind = 'cp';
            if ($(this).hasClass('cp-delete')) {
                id = $(this).data('cp');
                delete_kind = 'cp';
            } else {
                id = $(this).data('def');
                delete_kind = 'def';
            }

            if (confirm("Are you sure?")) {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {id: id, action: "del_cp_def", kind: delete_kind}
                }).done(function (res) {
                    if (res == "ok")
                        location.reload();
                });
            }
        });

        $(document).on('click', '.copy-up', function(){
            var tr = $(this).closest('tr');
            var fault_kind = $(this).closest('td').data('fault');

            //Get previous fault's kind
            var pre_tr = tr.prev();
            var pre_fault_kind = pre_tr.find('.copy').data('fault');

            if (typeof pre_fault_kind === 'undefined'){
                //alert("You can't copy fault reason.");
                return false;
            } else {
                if(fault_kind == pre_fault_kind) {
                    var description = tr.find("input[name*='description']").val();
                    var action_taken = tr.find("input[name*='action_taken']").val();
                    var axis = tr.find("input[name*='axis']").val();
                    var engine_number = tr.find("input[name*='engine_number']").val();
                    var other = tr.find("input[name*='other']").val();
                    var reason = tr.find('select').val();

                    pre_tr.find("input[name*='description']").val(description);
                    pre_tr.find("input[name*='action_taken']").val(action_taken);
                    pre_tr.find("input[name*='axis']").val(axis);
                    pre_tr.find("input[name*='engine_number']").val(engine_number);
                    pre_tr.find("input[name*='other']").val(other);
                    pre_tr.find('select').val(reason);


                } else {
                    if(pre_fault_kind == "own") {
                        var description = tr.find("input[name*='description']").val();
                        var other = tr.find("input[name*='other']").val();

                        pre_tr.find("input[name*='description']").val(description);
                        pre_tr.find("input[name*='action_taken']").val(other);
                    } else {
                        var description = tr.find("input[name*='description']").val();
                        var action_taken = tr.find("input[name*='action_taken']").val();

                        pre_tr.find("input[name*='description']").val(description);
                        pre_tr.find("input[name*='other']").val(action_taken);
                    }
                }
                pre_tr.find('.save-reason').click();
            }
        });

        $(document).on('click', '.copy-down', function(){
            var tr = $(this).closest('tr');
            var fault_kind = $(this).closest('td').data('fault');

            //Get previous fault's kind
            var next_tr = tr.next();
            var next_fault_kind = next_tr.find('.copy').data('fault');

            if (typeof next_fault_kind === 'undefined'){
                //alert("You can't copy fault reason.");
                return false;
            } else {
                if(fault_kind == next_fault_kind) {
                    var description = tr.find("input[name*='description']").val();
                    var action_taken = tr.find("input[name*='action_taken']").val();
                    var axis = tr.find("input[name*='axis']").val();
                    var engine_number = tr.find("input[name*='engine_number']").val();
                    var other = tr.find("input[name*='other']").val();
                    var reason = tr.find('select').val();

                    next_tr.find("input[name*='description']").val(description);
                    next_tr.find("input[name*='action_taken']").val(action_taken);
                    next_tr.find("input[name*='axis']").val(axis);
                    next_tr.find("input[name*='engine_number']").val(engine_number);
                    next_tr.find("input[name*='other']").val(other);
                    next_tr.find('select').val(reason);

                } else {
                    if(next_fault_kind == "own") {
                        var description = tr.find("input[name*='description']").val();
                        var other = tr.find("input[name*='other']").val();

                        next_tr.find("input[name*='description']").val(description);
                        next_tr.find("input[name*='action_taken']").val(other);
                    } else {
                        var description = tr.find("input[name*='description']").val();
                        var action_taken = tr.find("input[name*='action_taken']").val();

                        next_tr.find("input[name*='description']").val(description);
                        next_tr.find("input[name*='other']").val(action_taken);
                    }
                }
                next_tr.find('.save-reason').click();
            }
        });

        if($("#own_issues_graph").length > 0) {
            own_issues_graph(page_index);
        }

        $(document).on('click', '.view-andon-line', function() {
            var andon_number = $(this).data('andon');
            var graph_date = $("#form_graph_date").val();
            var shift = $("#graph_shift").val();
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {andon_number: andon_number, action: "get_andon_fault_line", graph_date:graph_date, shift:shift},
                dataType: "HTML"
            }).done(function (html) {
                $("#andon_fault_line").html(html);
                $("#andon_fault_line2").html(html);

                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {andon_number: andon_number, action: "get_raised_andon_fault_box", graph_date:graph_date, shift:shift},
                    dataType: "HTML"
                }).done(function (html) {
                    $("#andon_fault_box").html(html);
                    $("#andon_fault_box2").html(html);
                });

            });
        });

        $(document).on('click', '.fault-box', function () {
            var id = $(this).attr('id').replace("fault_", "");

            if($("#fault_box_div"+id).length == 0) {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {fault_id: id, action: "get_andon_fault_box"},
                    dataType: "HTML"
                }).done(function (html) {
                    $("#andon_fault_box").append(html);
                    $("#andon_fault_box2").append(html);
                });
            }

        });

        $(document).on('change', '.edit-fault-box', function () {
            var id = $(this).attr('name');
            if(id == "fault_status") {
                var color = $(this).val();
                $(".fault-status").css('background-color', color);
            }

            var form = $(this).closest('div').find("#fault_box_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize(),
                dataType:"HTML"
            }).done(function (html) {
                //console.log(res);
                $("#fault_marquee").html(html);
                $('.marquee').marquee({
                    //speed in milliseconds of the marquee
                    duration: 20000,
                    //gap in pixels between the tickers4
                    gap: 600,
                    //time in milliseconds before the marquee will start animating
                    delayBeforeStart: 0,
                    //'left' or 'right'
                    direction: 'left',
                    //true or false - should the marquee be duplicated to show an effect of continues flow
                    duplicated: true
                });
            });

        });

        $(document).bind('keydown', '#comment_fix', function(e) {
            if (e.keyCode == 13) {
                e.preventDefault();
                $(".edit-fault-box").change();
            }
        });

        if($("#sps_auto_bar").length > 0) {
            sps_auto_bar(page_index)
        }

        if($("#own_issues_bar").length > 0) {
            own_issues_bar(page_index)
        }

        $(document).on('click', '.print-andon-faults', function () {
            $("#print_andon_fault").printThis({
                importCSS: false,
                loadCSS: "andon/css/print_andon_fault.css",
                formValues: false,
                printContainer: true
            });
        });

        if($("#auto_zone_machines_graph").length > 0) {
            machines_graph("auto_zone_machines_graph");
        }

        if($("#ck_machines_graph").length > 0) {
            machines_graph("ck_machines_graph");
        }

        if($("#c_auto_zone_machines_graph").length > 0) {
            machines_graph("c_auto_zone_machines_graph");
        }

        if($("#cold_test_machines_graph").length > 0) {
            machines_graph("cold_test_machines_graph");
        }


        $('.marquee').marquee({
            //speed in milliseconds of the marquee
            duration: 20000,
            //gap in pixels between the tickers
            gap: 600,
            //time in milliseconds before the marquee will start animating
            delayBeforeStart: 0,
            //'left' or 'right'
            direction: 'left',
            //true or false - should the marquee be duplicated to show an effect of continues flow
            duplicated: true
        });


        $(".tab-index").on('click', function(){
            var tabs_index = $(this).attr('href').replace("#", "");
            $("#tabs_index").val(tabs_index);

        });
    });

    function get_fault_boxes()
    {
        //Get Faults box data
        var g_zone = '<?php echo $graph_zone; ?>';
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {
                graph_date: '<?php echo $graph_date; ?>',
                graph_shift: '<?php echo $shift; ?>',
                graph_zone: g_zone,
                action: 'get_box_data'
            }
        }).done(function (res) {
            var total_faults_time = res;

            var man_count = 0;
            if ($("#hidden_man_faults_count").length > 0) {
                man_count = $("#hidden_man_faults_count").val();
            }

            var fw_count = 0;
            if ($("#hidden_fw_faults_count").length > 0) {
                fw_count = $("#hidden_fw_faults_count").val();
            }

            var nw_count = 0;
            if ($("#hidden_nw_faults_count").length > 0) {
                nw_count = $("#hidden_nw_faults_count").val();
            }

            var machine_count = 0;
            if ($("#hidden_machine_fault_count").length > 0) {
                machine_count = $("#hidden_machine_fault_count").val();
            }

            if (g_zone != 'a&b') {
                var total_faults_count = parseInt(nw_count) + parseInt(fw_count) + parseInt(man_count);

            } else {
                //var total_faults_count = parseInt(nw_count) + parseInt(fw_count) + parseInt(man_count) + parseInt(machine_count);
                var total_faults_count = parseInt(nw_count) + parseInt(fw_count) + parseInt(man_count);
                $("#other_count").text(machine_count);
            }

            $("#total_faults_count").text(total_faults_count);
            $("#nw_count").text(nw_count);
            $("#fw_count").text(fw_count);
            $("#man_count").text(man_count);

            var man_time = 0;
            if ($("#hidden_man_faults_time").length > 0) {
                man_time = $("#hidden_man_faults_time").val();
            }

            var fw_time = 0;
            if ($("#hidden_fw_faults_time").length > 0) {
                fw_time = $("#hidden_fw_faults_time").val();
            }

            var nw_time = 0;
            if ($("#hidden_nw_faults_time").length > 0) {
                nw_time = $("#hidden_nw_faults_time").val();
            }

            var machine_time = 0;
            if ($("#hidden_machine_fault_time").length > 0) {
                machine_time = $("#hidden_machine_fault_time").val();
            }

            var sum_time = parseInt(nw_time) + parseInt(fw_time) + parseInt(man_time);
            man_time = convert_to_minutes(man_time);
            fw_time = convert_to_minutes(fw_time);
            nw_time = convert_to_minutes(nw_time);

            var other_time = 0;

            if (g_zone != 'a&b') {
                if (total_faults_time - sum_time > 0) {
                    other_time = total_faults_time - sum_time;
                }

                other_time = convert_to_minutes(other_time);

                $("#total_faults_time").text(convert_to_minutes(total_faults_time));

            } else {
                other_time = convert_to_minutes(machine_time);
                //sum_time = parseInt(sum_time) + parseInt(machine_time);
                $("#total_faults_time").text(convert_to_minutes(sum_time));
            }

            $("#man_time").text(man_time);
            $("#fw_time").text(fw_time);
            $("#nw_time").text(nw_time);
            $("#other_time").text(other_time);

        });
    }

    function convert_to_minutes(seconds)
    {
        var min = Math.floor(seconds / 60);
        var sec = seconds - min * 60;
        var min_str = (min > 9 ? min : "0" + min) + ':' + (sec > 9 ? sec : "0" + sec);
        return min_str;
    }

    function own_issues_graph(page_index)
    {
        var graph_date = $("#form_graph_date").val();
        var shift = $("#graph_shift").val();

        $.ajax({
            url: "./reporting/reporting_actions.php",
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

            AmCharts.makeChart("own_issues_graph", {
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

            AmCharts.makeChart("own_issues_graph2", {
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

    function sps_auto_bar(page_index)
    {
        var graph_date = $("#form_graph_date").val();
        var shift = $("#graph_shift").val();
        var g_zone = $("#graph_zone").val();
        $.ajax({
            url: "./reporting/reporting_actions.php",
            method: "post",
            data: {
                action:"get_sps_auto",
                graph_date:graph_date,
                page_index:page_index,
                g_zone:g_zone,
                shift:shift
            }
        }).done(function (res) {
            var g_data = JSON.parse(res);
            AmCharts.makeChart("sps_auto_bar", {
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

            AmCharts.makeChart("sps_auto_bar2", {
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

    function own_issues_bar(page_index)
    {
        var graph_date = $("#form_graph_date").val();
        var shift = $("#graph_shift").val();
        var g_zone = $("#graph_zone").val();
        $.ajax({
            url: "./reporting/reporting_actions.php",
            method: "post",
            data: {
                action:"get_own_issues",
                graph_date:graph_date,
                page_index:page_index,
                g_zone:g_zone,
                shift:shift
            }
        }).done(function (res) {
            var g_data = JSON.parse(res);
            g_data[0].time = parseFloat(g_data[0].time);
            g_data[1].time = parseFloat(g_data[1].time);

            AmCharts.makeChart("own_issues_bar", {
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

            AmCharts.makeChart("own_issues_bar2", {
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
    }

    function machines_graph(graph_div)
    {
        var graph_date = $("#form_graph_date").val();
        var shift = $("#graph_shift").val();
        var g_zone = $("#graph_zone").val();

        var time_trend = '<?php echo $time_trend; ?>';
        var count_trend = '<?php echo $count_trend; ?>';

        $.ajax({
            url: "actions.php",
            method: "post",
            data: {
                graph_date: graph_date,
                graph_shift: shift,
                graph_zone: g_zone,
                action: graph_div
            }
        }).done(function (res) {
            var data = JSON.parse(res);
            var title;
            switch (graph_div) {
                case "auto_zone_machines_graph": title = "Auto Zone Machines"; break;
                case "cold_test_machines_graph": title = "Cold Test Machines"; break;
                case "ck_machines_graph": title = "CK2 Machines"; break;
                case "c_auto_zone_machines_graph": title = "Auto Zone Machines"; break;
            }

            var graph2 = graph_div + "1";
            var guides = [];
            for(var i=0; i<data.length; i++ ) {
                data[i].category = data[i].name;
                data[i].time = time_trend;
                data[i].count = count_trend;
                if(data[i].name.includes('TIME')){
                    data[i].quarter = "TIME";
                    var label = data[i].name.replace("-TIME", "");
                    var next = i+1;
                    guides.push({
                        "category": data[i].name,
                        "toCategory": data[next].name,
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": label
                    });
                }

                else
                    data[i].quarter = "COUNT";
            }

            AmCharts.makeChart(graph_div, {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": title,
                        "size": 15,
                        "color": "#262626"
                    }
                ],

                "dataProvider": data,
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
                    "valueField": "value",
                    "lineColor": "#fa663d"
                }, {
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "title": "Count Trend Line",
                    "dashLengthField": "dashLengthLine",
                    "lineColor": "#fdd400"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "title": "Time Trend Line",
                    "dashLengthField": "dashLengthLine",
                    "lineColor": "#84b761"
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

            AmCharts.makeChart(graph2, {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": title,
                        "size": 15,
                        "color": "#262626"
                    }
                ],

                "dataProvider": data,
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
                    "valueField": "value",
                    "lineColor": "#fa663d"
                }, {
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "title": "Count Trend Line",
                    "dashLengthField": "dashLengthLine",
                    "lineColor": "#fdd400"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "title": "Time Trend Line",
                    "dashLengthField": "dashLengthLine",
                    "lineColor": "#84b761"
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

        });
    }

    if ($("#short_block_graph").length > 0) {
        short_block_bar();
    }

    function short_block_bar()
    {
        var date_from = $("#graph_date").val();
        var date_to = $("#graph_date").val();
        var shift = $("#graph_shift").val();
        var category = 'Short Block machines';
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {
                action:"get_short_block_graph",
                date_from:date_from,
                date_to:date_to,
                category:category,
                shift:shift
            }
        }).done(function (res) {
            var g_data = JSON.parse(res);
            var labelRotation = 0;
            if (g_data.length > 10)
                labelRotation = 45
            AmCharts.makeChart("short_block_graph", {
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
                    "labelFunction": function(data) {
                        var value = data.dataContext.time;
                        var seconds = (value % 60).toFixed(0);
                        var minutes = Math.floor(value / 60);
                        return minutes + ':' + seconds;
                    },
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
                    "gridPosition": "start",
                    "labelRotation": labelRotation
                },
                "export": {
                    "enabled": true
                }

            });

            AmCharts.makeChart("short_block_graph2", {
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
                    "labelFunction": function(data) {
                        var value = data.dataContext.time;
                        var seconds = (value % 60).toFixed(0);
                        var minutes = Math.floor(value / 60);
                        return minutes + ':' + seconds;
                    },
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
                    "gridPosition": "start",
                    "labelRotation": labelRotation
                },
                "export": {
                    "enabled": true
                }

            });
        });
    }

</script>
</html>