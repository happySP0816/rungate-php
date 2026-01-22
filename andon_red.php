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
if(isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    $shift = $live_shift;
}

if(isset($_POST['graph_date'])) {
    $graph_date = convert_date_string($_POST['graph_date']);
} else {
    $graph_date = $live_date;
}

if(isset($_POST['graph_fault'])) {
    $graph_fault = $_POST['graph_fault'];
} else {
    $graph_fault = "red";
}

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

/////////////////////////////////////////////

$page_index = "live";

if($graph_date == $live_date && $shift == $live_shift) {
    $page_index = "live";
} else {
    $page_index = "history";
}

if($shift == "shift1&2") {
    if($graph_date == $live_date) {
        $g_data = array();
        if($live_shift == "shift1") {
            $g_data[0] = json_decode(get_andon_data_red($graph_date, "shift1", $graph_zone), true);
            $g_data[1] = json_decode(get_andon_data_red($graph_date, "shift2", $graph_zone), true);
        } else {
            $g_data[0] = json_decode(get_history_andon_data($graph_date, "shift1", $graph_fault, $graph_zone), true);
            $g_data[1] = json_decode(get_andon_data_red($graph_date, "shift2", $graph_zone), true);

        }

    } else{
        $g_data[0] = json_decode(get_history_andon_data($graph_date, "shift1", $graph_fault, $graph_zone), true);
        $g_data[1] = json_decode(get_history_andon_data($graph_date, "shift2", $graph_fault, $graph_zone), true);
    }

    $data = array();

    array_walk_recursive($g_data, function($item, $key) use (&$data){
        $data[$key] = isset($data[$key]) ?  $item + $data[$key] : $item;
    });

    $graph_data = json_encode($data, true);
    $view_data = json_decode($graph_data);

} else {
    if($page_index == "live") {
        $graph_data = get_andon_data_red($graph_date, $shift, $graph_zone);
        $view_data = json_decode($graph_data);
    } else {
        $graph_data = get_history_andon_data($graph_date, $shift, $graph_fault, $graph_zone);
        $view_data = json_decode($graph_data);
    }
}

$page_name = "Andon Page";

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
    <script src="js/amcharts/gantt.js"></script>

    <script src="js/amcharts/themes/light.js"></script>
    <script src="js/amcharts/plugins/export/export.min.js"></script>
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all" />

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>
<style>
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
            <div class="row" style="min-height: 40px; background-color: #373950; color: #fff; padding: 10px; margin-top: 10px;">
                <form method="post" action="" id="graph_form" name="graph_form">
                    <div class="col-md-3">
                        <strong>SELECT DATE:</strong>&nbsp;&nbsp;
                        <input style="width: 100px; display: inline-block" class="form-control datepicker" name="graph_date" id="graph_date" value="<?php echo convert_date_string($graph_date); ?>" data-provide="datepicker" data-date-end-date="0d">
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="graph_zone" id="graph_zone"  value="<?php echo $graph_zone;?>">
                        <input type="hidden" name="graph_fault" id="graph_fault"  value="<?php echo $graph_fault; ?>">
                        <button type="submit" class="btn btn-primary">Load Date</button>
                    </div>
                </form>
                <div class="col-md-3">
                    <strong>SELECT ZONE:</strong>&nbsp;&nbsp;
                    <!--<input type="text" style="width: 150px; display: inline-block" class="form-control" value="ZONE D">-->
                    <div id='select_zone' data-zone="<?php echo $graph_zone;?>" class="btn-group zone-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_zone' style="text-transform: uppercase">Zone <?php echo $graph_zone;?></span>&nbsp;&nbsp;<span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-zone="a&b"><a href="#">Zone A&B</a></li>
                            <li data-zone="c"><a href="#">Zone C</a></li>
                            <li data-zone="d"><a href="#">Zone D</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-3">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift;?>' class="btn-group shift-select" style='width: 120px;'>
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

                <div class="col-md-3">
                    <strong>SELECT FAULT:</strong>&nbsp;&nbsp;
                    <div id='select_fault' data-fault='<?php echo $graph_fault;?>' class="btn-group fault-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style='width: 120px;'>
                            <span id='selected_fault' style="text-transform: uppercase"><?php echo $graph_fault;?></span>&nbsp;&nbsp;<span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-fault="red"><a href="#">RED</a></li>
                            <li data-fault="yellow"><a href="#">YELLOW</a></li>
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

            <div class="row" style="padding: 10px 0px; display: none" id="main_div">
                <div class="col-md-12" style="min-height: 640px; border: 1px solid #5d5d5d">
                    <div id="chartdiv" style="height: 540px;"></div>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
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
                                            <td colspan="3" style="text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <div class="col-sm-2" style="padding: 10px;"></div>
                        </div>

                        <?php
                    } else {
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
                                                <td colspan="3" class="view-machine-chart" data-andon="<?php echo $i;?>" style="cursor:pointer; text-align: center; text-transform: uppercase;font-size: 11px;color: #efeeee;padding-top: 3px;">
                                                    click to view details
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                <?php
                            }
                            ?>
                            <div class="col-sm-2" style="padding: 10px;">
                                <button type="button" class="btn btn-success view-all-machine" value="all" style="width: 260px;font-size: 20px;margin-right: 20px;">
                                    <span style="font-size: 20px; padding-top:4px;float: left">Show All</span></button>
                            </div>


                        </div>
                        <?php
                    }
                    ?>


                    <div class="col-md-12">
                        <div id="machine_chart" style="height: 540px; display: none"></div>
                        <div id="machine_chart_bar" style="height: 540px; display: none"></div>
                    </div>


                    <div class="col-md-12" style="width: 100%;padding: 20px;">
                        <h3>Own Fault List</h3>
                        <?php

                        check_error_list($graph_date, $shift, $graph_zone, "own");

                        if ($shift == "shift1&2")
                            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND fault_type = 'man_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                        else
                            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'man_fault' AND zone = '{$graph_zone}' ORDER BY fault_datetime DESC";
                        $result = $db->query($query);
                        $count = mysqli_num_rows($result);
                        echo "<table class='table-bordered table table-stripped'>";
                        echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
                        if ($count > 0) {
                            while ($row = mysqli_fetch_object($result)) {
                                if($row->stop_time > $own_fault_amount && $row->reason == "") {
                                    echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='man_fault'>";
                                } else {
                                    echo "<tr>";
                                }
                                echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                                echo "<td class='f_part'>" . $row->part_name . "</td>";
                                echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                                if ($row->stop_time > $own_fault_amount) {
                                    echo "<td>";
                                    echo "<select class='form-control' id='reason" . $row->id . "'>";
                                    echo "<option disabled selected>[Select Reason]</option>";
                                    $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'man_fault' AND set_zone='{$graph_zone}'";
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
                                            echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='" . $description['description'] . "'></td>";
                                            if($description['action_taken'])
                                                echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='" . $description['action_taken'] . "'></td>";
                                            else
                                                echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                        } else{
                                            echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                            echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
                                        }

                                    } else{
                                        echo "<td style='width: 15%'><input name='description" . $row->id . "' id='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                                        echo "<td style='width: 15%'><input name='action_taken" . $row->id . "' id='action_taken" . $row->id . "' type='text' class='form-control' value='' placeholder='Action Taken'></td>";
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
            </div>
        </div>
    </main>

    <div id="stop_refresh" data-stop="stop">STOP REFRESH</div>

</div>

<div id="fault_data_modal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header" style="background-color: red; color: #fff;">
                <!--<button type="button" class="close" data-dismiss="modal">&times;</button>-->
                <h4 class="modal-title">FAULT INFORMATION</h4>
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
                            /*echo "<tr><td>Reason</td><td id='f_reason'></td></tr>";
                            echo "<tr>";
                            echo "<td>Description</td>";
                            echo "<td><input class='form-control' name='f_description' id='f_description' type='text'></td>";
                            echo "</tr>";
                            echo "<tr>";
                            echo "<td>Action Taken</td>";
                            echo "<td><input class='form-control' name='action_taken' id='action_taken' type='text'></td>";
                            echo "</tr>";*/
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

<div class="my-alert alert alert-danger" id="fault-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="fault_title">No Data! </strong>
    <span id="fault_message">No machines associated or no machine data.</span>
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

        if($(".amount-over").length > 0)
        {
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
            console.log(fault_type)
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {fault_type:fault_type, zone:'<?php echo $graph_zone; ?>', action:'get_fault_reason'},
                dataType: 'html'
            }).done(function (html) {
                $("#f_reason").html(html);
            });

            $("#fault_data_modal").modal();
        }

        $('.zone-select').find('li').click(function() {
            $('#selected_zone').html($(this).html());
            var zone = $(this).data('zone');
            $('#select_zone').attr('data-zone', zone);
            $("#graph_zone").val(zone);
            $("#graph_form").submit();
        });

        $('.shift-select').find('li').click(function() {
            $('#selected_shift').html($(this).html());
            var shift = $(this).data('shift');
            $('#select_shift').attr('data-shift', shift);
            $("#graph_shift").val(shift);
            $("#graph_form").submit();
        });


        $('.fault-select').find('li').click(function() {
            $('#selected_fault').html($(this).html());
            var fault = $(this).data('fault');
            $('#select_fault').attr('data-fault', fault);
            $("#graph_fault").val(fault);
            if(fault == "yellow") {
                $("#graph_form").attr('action', 'andon.php')
            }
            $("#graph_form").submit();

        });

        var data = JSON.parse('<?php echo $graph_data; ?>');
        var time_trend = '<?php echo $time_trend; ?>';
        var count_trend = '<?php echo $count_trend; ?>';
        var graphDate = '<?php echo $graph_date; ?>';
        var fault_type = '<?php echo $graph_fault?>';
        var zone = '<?php echo $graph_zone?>';
        var colour1 = "#fd3e00", colour2 = "#8B0000", colour3 = "#e9a307";

        var graphShift = '<?php echo $shift; ?>';

        $(".view-all-machine").on('click', function () {
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    action:"get_machines_data",
                    machines:"all",
                    g_date: graphDate,
                    g_shift:graphShift
                },
            }).done(function (res) {
                if(res == "fail") {
                    return false;
                } else {
                    var machine_chart_data = JSON.parse(res);
                    var machine_chart = machine_chart_data.gannt;
                    var machine_chart_barchart = machine_chart_data.barchart;

                    var dateStr = graphDate.split('-');
                    var gdate = dateStr[2] + '-' + dateStr[1] + '-' + dateStr[0];

                    if(machine_chart_data.length == 0) {
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                            $("#fault-alert").slideUp(500);
                        });
                        $("#machine_chart").hide();
                        $("#machine_chart_bar").hide();
                    } else {
                        $("#machine_chart").show();
                        $("#machine_chart_bar").show();

                        var gannt_chart = AmCharts.makeChart( "machine_chart", {
                            "type": "gantt",
                            "theme": "light",
                            "marginRight": 70,
                            "period": "ss",
                            "dataDateFormat":"YYYY-MM-DD",
                            "balloonDateFormat": "JJ:NN",
                            "columnWidth": 0.5,
                            "valueAxis": {
                                "type": "date"
                            },
                            "brightnessStep": 10,
                            "graph": {
                                "fillAlphas": 1,
                                "balloonText": "<b>Duration: [[duration]]</b>"
                            },
                            "rotate": true,
                            "categoryField": "category",
                            "segmentsField": "segments",
                            "colorField": "color",
                            "startDate": gdate,
                            "startField": "start",
                            "endField": "end",
                            "durationField": "duration",
                            "dataProvider": machine_chart,
                            "valueScrollbar": {
                                "autoGridCount":true
                            },
                            "chartCursor": {
                                "cursorColor":"#55bb76",
                                "valueBalloonsEnabled": false,
                                "cursorAlpha": 0,
                                "valueLineAlpha":0.5,
                                "valueLineBalloonEnabled": true,
                                "valueLineEnabled": true,
                                "zoomable":false,
                                "valueZoomable":true
                            },
                            "export": {
                                "enabled": true
                            }
                        } );

                        var bar_chart = AmCharts.makeChart( "machine_chart_bar", {
                            "type": "serial",
                            "theme": "light",
                            "titles": [
                                {
                                    "text": "FW Fault Kind, Date: " + graphDate,
                                    "size": 15,
                                    "color": "#47679b"
                                }
                            ],
                            "dataProvider": machine_chart_barchart,
                            "gridAboveGraphs": true,
                            "startDuration": 1,
                            "graphs": [ {
                                "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                                "fillAlphas": 0.8,
                                "lineAlpha": 0.2,
                                "type": "column",
                                "valueField": "value",
                                "dateField": "date"
                            } ],
                            "chartCursor": {
                                "categoryBalloonEnabled": false,
                                "cursorAlpha": 0,
                                "zoomable": false
                            },
                            "categoryField": "name",
                            "categoryAxis": {
                                "gridPosition": "start",
                                "gridAlpha": 0,
                                "tickPosition": "start",
                                "tickLength": 20,
                            },
                            "export": {
                                "enabled": true
                            }

                        } );
                    }
                }
            });

        });

        $(".view-machine-chart").on('click', function () {
            //console.log($(this).val());
            var andon = $(this).data('andon');
            //alert(andon);
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    action:"get_andon_machines",
                    andon_number:andon,
                },
            }).done(function (res) {
                if(res == "fail") {
                    return false;
                } else {
                    //console.log(res);
                    $.ajax({
                        url: "actions.php",
                        method: "post",
                        data: {
                            action:"get_machines_data",
                            machines:res,
                            g_date: graphDate,
                            g_shift:graphShift
                        },
                    }).done(function (res) {
                        if(res == "fail") {
                            return false;
                        } else {

                            var machine_chart_data = JSON.parse(res);

                            var machine_chart = machine_chart_data.gannt;
                            var machine_chart_barchart = machine_chart_data.barchart;

                            var dateStr = graphDate.split('-');
                            var gdate = dateStr[2] + '-' + dateStr[1] + '-' + dateStr[0];

                            if(machine_chart_data.length == 0) {
                                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                                    $("#fault-alert").slideUp(500);
                                });
                                $("#machine_chart").hide();
                                $("#machine_chart_bar").hide();
                            } else {
                                $("#machine_chart").show();
                                $("#machine_chart_bar").show();

                                var gannt_chart = AmCharts.makeChart( "machine_chart", {
                                    "type": "gantt",
                                    "theme": "light",
                                    "marginRight": 70,
                                    "period": "ss",
                                    "dataDateFormat":"YYYY-MM-DD",
                                    "balloonDateFormat": "JJ:NN",
                                    "columnWidth": 0.5,
                                    "valueAxis": {
                                        "type": "date"
                                    },
                                    "brightnessStep": 10,
                                    "graph": {
                                        "fillAlphas": 1,
                                        "balloonText": "<b>Duration: [[duration]]</b>"
                                    },
                                    "rotate": true,
                                    "categoryField": "category",
                                    "segmentsField": "segments",
                                    "colorField": "color",
                                    "startDate": gdate,
                                    "startField": "start",
                                    "endField": "end",
                                    "durationField": "duration",
                                    "dataProvider": machine_chart,
                                    "valueScrollbar": {
                                        "autoGridCount":true
                                    },
                                    "chartCursor": {
                                        "cursorColor":"#55bb76",
                                        "valueBalloonsEnabled": false,
                                        "cursorAlpha": 0,
                                        "valueLineAlpha":0.5,
                                        "valueLineBalloonEnabled": true,
                                        "valueLineEnabled": true,
                                        "zoomable":false,
                                        "valueZoomable":true
                                    },
                                    "export": {
                                        "enabled": true
                                    }
                                } );

                                var bar_chart = AmCharts.makeChart( "machine_chart_bar", {
                                    "type": "serial",
                                    "theme": "light",
                                    "titles": [
                                        {
                                            "text": "FW Fault Kind, Date: " + graphDate,
                                            "size": 15,
                                            "color": "#47679b"
                                        }
                                    ],
                                    "dataProvider": machine_chart_barchart,
                                    "gridAboveGraphs": true,
                                    "startDuration": 1,
                                    "graphs": [ {
                                        "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                                        "fillAlphas": 0.8,
                                        "lineAlpha": 0.2,
                                        "type": "column",
                                        "valueField": "value",
                                        "dateField": "date"
                                    } ],
                                    "chartCursor": {
                                        "categoryBalloonEnabled": false,
                                        "cursorAlpha": 0,
                                        "zoomable": false
                                    },
                                    "categoryField": "name",
                                    "categoryAxis": {
                                        "gridPosition": "start",
                                        "gridAlpha": 0,
                                        "tickPosition": "start",
                                        "tickLength": 20,
                                    },
                                    "export": {
                                        "enabled": true
                                    }

                                } );
                            }
                        }
                    });

                }
            });

        });

        for (var key in data) {
            if (data.hasOwnProperty(key)) {
                if(key.includes('time')) {
                    //console.log(key);
                    if(data[key] < time_trend) {
                        data[key+'value1'] = data[key];
                        data[key+'value2'] = data[key];
                    } else {
                        data[key+'value1'] = time_trend;
                        data[key+'value2'] = data[key];
                    }
                } else{
                    if(data[key] < count_trend) {
                        data[key+'value1'] = data[key];
                        data[key+'value2'] = data[key];
                    } else {
                        data[key+'value1'] = count_trend;
                        data[key+'value2'] = data[key];
                    }
                }

            }
        }

        var dateString = graphDate.split('-');
        graphDate = dateString[2] + '-' + dateString[1] + '-' + dateString[0];

        if(zone == "d") {
            var chart = AmCharts.makeChart( "chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Andon Fault Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": colour1
                    }
                ],
                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10,
                    "data":[{
                        title:'Time Trend Line', color:'#84b761', markerType:'square'
                    }, {
                        title:'Count Trend Line', color:'#fdd400',markerType:'square'
                    }]
                },
                "dataProvider": [ {
                    "category": "andon21-yellow-count",
                    "quarter": "Yellow Count",
                    "value1": data.zdstopyellowcount21value1,
                    "value2": data.zdstopyellowcount21value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon21-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount21value1,
                    "value2": data.zdstopcount21value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon21-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime21value1,
                    "value2": data.zdstoptime21value1,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },  {
                    "category": "andon22-yellow-count",
                    "quarter": "Yellow Count",
                    "value1": data.zdstopyellowcount22value1,
                    "value2": data.zdstopyellowcount22value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon22-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount22value1,
                    "value2": data.zdstopcount22value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon22-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime22value1,
                    "value2": data.zdstoptime22value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon23-yellow-count",
                    "quarter": "Yellow Count",
                    "value1": data.zdstopyellowcount23value1,
                    "value2": data.zdstopyellowcount23value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon23-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount23value1,
                    "value2": data.zdstopcount23value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon23-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime23value1,
                    "value2": data.zdstoptime23value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon24-yellow-count",
                    "quarter": "Yellow Count",
                    "value1": data.zdstopyellowcount24value1,
                    "value2": data.zdstopyellowcount24value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon24-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount24value1,
                    "value2": data.zdstopcount24value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon24-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime24value1,
                    "value2": data.zdstoptime24value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon25-yellow-count",
                    "quarter": "Yellow Count",
                    "value1": data.zdstopyellowcount25value1,
                    "value2": data.zdstopyellowcount25value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon25-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount25value1,
                    "value2": data.zdstopcount25value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon25-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime25value1,
                    "value2": data.zdstoptime25value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon26-yellow-count",
                    "quarter": "Yellow Count",
                    "value1": data.zdstopyellowcount26value1,
                    "value2": data.zdstopyellowcount26value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon26-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount26value1,
                    "value2": data.zdstopcount26value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon26-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime26value1,
                    "value2": data.zdstoptime26value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }],
                "valueAxes": [ {
                    "stackType":"3d",
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                } ],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [ {
                    "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value2",
                    "dateField": "date",
                    "title": "Andon Value",
                    "colorField": "color"
                },{
                    "showBalloon": false,
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value1",
                    "legendAlpha" :0,
                    "dateField": "date",
                    "lineColor": colour1
                },{
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "title":"Count Trend Line",
                    "dashLengthField": "dashLengthLine",
                    "lineColor": "#fdd400"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "title":"Time Trend Line",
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
                    "guides": [ {
                        "category": "andon21-yellow-count",
                        "toCategory": "andon21-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 21"
                    }, {
                        "category": "andon22-yellow-count",
                        "toCategory": "andon22-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 22"
                    }, {
                        "category": "andon23-yellow-count",
                        "toCategory": "andon23-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 23"
                    }, {
                        "category": "andon24-yellow-count",
                        "toCategory": "andon24-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 24"
                    }, {
                        "category": "andon25-yellow-count",
                        "toCategory": "andon25-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 25"
                    }, {
                        "category": "andon26-yellow-count",
                        "toCategory": "andon26-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 26"
                    } ],
                    "labelFunction": function( label, item ) {
                        return item.dataContext.quarter;
                    }
                },
                "export": {
                    "enabled": true
                }

            } );
        }

        else if(zone == "c") {
            var chart = AmCharts.makeChart( "chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Andon Fault Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": colour1
                    }
                ],
                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10,
                    "data":[{
                        title:'Time Trend Line', color:'#84b761', markerType:'square'
                    }, {
                        title:'Count Trend Line', color:'#fdd400',markerType:'square'
                    }]
                },
                "dataProvider": [ {
                    "category": "andon18-yellow-count",
                    "quarter": "Yellow-Count",
                    "value1": data.zdstopyellowcount18value1,
                    "value2": data.zdstopyellowcount18value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon18-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount18value1,
                    "value2": data.zdstopcount18value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon18-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime18value1,
                    "value2": data.zdstoptime18value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon19-yellow-count",
                    "quarter": "Yellow-Count",
                    "value1": data.zdstopyellowcount19value1,
                    "value2": data.zdstopyellowcount19value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon19-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount19value1,
                    "value2": data.zdstopcount19value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon19-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime19value1,
                    "value2": data.zdstoptime19value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },{
                    "category": "andon20-yellow-count",
                    "quarter": "Yellow-Count",
                    "value1": data.zdstopyellowcount20value1,
                    "value2": data.zdstopyellowcount20value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon20-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount20value1,
                    "value2": data.zdstopcount20value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon20-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime20value1,
                    "value2": data.zdstoptime20value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },{
                    "category": "andon20a-yellow-count",
                    "quarter": "Yellow-Count",
                    "value1": 0,
                    "value2": 0,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon20a-count",
                    "quarter": "Count",
                    "value1": 0,
                    "value2": 0,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon20a-time",
                    "quarter": "Time",
                    "value1": 0,
                    "value2": 0,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },{
                    "category": "andon20b-yellow-count",
                    "quarter": "Yellow-Count",
                    "value1": 0,
                    "value2": 0,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon20b-count",
                    "quarter": "Count",
                    "value1": 0,
                    "value2": 0,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon20b-time",
                    "quarter": "Time",
                    "value1": 0,
                    "value2": 0,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }],
                "valueAxes": [ {
                    "stackType":"3d",
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                } ],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [{
                    "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value2",
                    "dateField": "date",
                    "title": "Andon Value",
                    "colorField": "color"
                },{
                    "showBalloon": false,
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value1",
                    "legendAlpha" :0,
                    "dateField": "date",
                    "lineColor": colour1
                },{
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "dashLengthField": "dashLengthLine",
                    "title": "Count Trend",
                    "lineColor": "#fdd400"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "dashLengthField": "dashLengthLine",
                    "title": "Time Trend",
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
                    "guides": [ {
                        "category": "andon18-yellow-count",
                        "toCategory": "andon18-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 18"
                    }, {
                        "category": "andon19-yellow-count",
                        "toCategory": "andon19-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 19"
                    }, {
                        "category": "andon20-yellow-count",
                        "toCategory": "andon20-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 20"
                    },{
                        "category": "andon20a-yellow-count",
                        "toCategory": "andon20a-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 20a"
                    },{
                        "category": "andon20b-yellow-count",
                        "toCategory": "andon20b-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 20b"
                    }],
                    "labelFunction": function( label, item ) {
                        return item.dataContext.quarter;
                    }
                },
                "export": {
                    "enabled": true
                }

            } );
        }

        else { //AB
            var chart = AmCharts.makeChart( "chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": "Andon Fault Time and Count, Date: " + graphDate,
                        "size": 15,
                        "color": colour1
                    }
                ],
                "legend": {
                    "horizontalGap": 10,
                    "maxColumns": 1,
                    "position": "right",
                    "useGraphSettings": true,
                    "markerSize": 10,
                    "data":[{
                        title:'Time Trend Line', color:'#84b761', markerType:'square'
                    }, {
                        title:'Count Trend Line', color:'#fdd400',markerType:'square'
                    }]
                },
                "dataProvider": [ {
                    "category": "andon1-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount1value1,
                    "value2": data.zdstopyellowcount1value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon1-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount1value1,
                    "value2": data.zdstopcount1value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon1-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime1value1,
                    "value2": data.zdstoptime1value1,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2

                }, {
                    "category": "andon2-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount2value1,
                    "value2": data.zdstopyellowcount2value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon2-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount2value1,
                    "value2": data.zdstopcount2value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon2-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime2value1,
                    "value2": data.zdstoptime2value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon3-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount3value1,
                    "value2": data.zdstopyellowcount3value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon3-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount3value1,
                    "value2": data.zdstopcount3value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon3-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime3value1,
                    "value2": data.zdstoptime3value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon4-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount4value1,
                    "value2": data.zdstopyellowcount4value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon4-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount4value1,
                    "value2": data.zdstopcount4value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon4-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime4value1,
                    "value2": data.zdstoptime4value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon5-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount5value1,
                    "value2": data.zdstopyellowcount5value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                },{
                    "category": "andon5-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount5value1,
                    "value2": data.zdstopcount5value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon5-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime5value1,
                    "value2": data.zdstoptime5value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon6-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount6value1,
                    "value2": data.zdstopyellowcount6value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon6-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount6value1,
                    "value2": data.zdstopcount6value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon6-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime6value1,
                    "value2": data.zdstoptime6value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon7-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount7value1,
                    "value2": data.zdstopyellowcount7value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon7-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount7value1,
                    "value2": data.zdstopcount7value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon7-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime7value1,
                    "value2": data.zdstoptime7value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },{
                    "category": "andon8-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount8value1,
                    "value2": data.zdstopyellowcount8value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon8-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount8value1,
                    "value2": data.zdstopcount8value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon8-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime8value1,
                    "value2": data.zdstoptime8value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon9-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount9value1,
                    "value2": data.zdstopyellowcount9value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon9-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount9value1,
                    "value2": data.zdstopcount9value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon9-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime9value1,
                    "value2": data.zdstoptime9value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon10-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount10value1,
                    "value2": data.zdstopyellowcount10value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon10-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount10value1,
                    "value2": data.zdstopcount10value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon10-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime10value1,
                    "value2": data.zdstoptime10value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon11-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount11value1,
                    "value2": data.zdstopyellowcount11value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon11-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount11value1,
                    "value2": data.zdstopcount11value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon11-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime11value1,
                    "value2": data.zdstoptime11value1,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon12-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount12value1,
                    "value2": data.zdstopyellowcount12value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon12-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount12value1,
                    "value2": data.zdstopcount12value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon12-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime12value1,
                    "value2": data.zdstoptime12value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon13-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount13value1,
                    "value2": data.zdstopyellowcount13value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon13-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount13value1,
                    "value2": data.zdstopcount13value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon13-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime13value1,
                    "value2": data.zdstoptime13value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon14-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount14value1,
                    "value2": data.zdstopyellowcount14value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon14-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount14value1,
                    "value2": data.zdstopcount14value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon14-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime14value1,
                    "value2": data.zdstoptime14value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },{
                    "category": "andon15-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount15value1,
                    "value2": data.zdstopyellowcount15value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon15-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount15value1,
                    "value2": data.zdstopcount15value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon15-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime15value1,
                    "value2": data.zdstoptime15value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon16-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount16value1,
                    "value2": data.zdstopyellowcount16value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon16-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount16value1,
                    "value2": data.zdstopcount16value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon16-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime16value1,
                    "value2": data.zdstoptime16value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                },{
                    "category": "andon17-yellow-count",
                    "quarter": "Yellow",
                    "value1": data.zdstopyellowcount17value1,
                    "value2": data.zdstopyellowcount17value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour3
                }, {
                    "category": "andon17-count",
                    "quarter": "Count",
                    "value1": data.zdstopcount17value1,
                    "value2": data.zdstopcount17value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }, {
                    "category": "andon17-time",
                    "quarter": "Time",
                    "value1": data.zdstoptime17value1,
                    "value2": data.zdstoptime17value2,
                    "time": time_trend,
                    "count": count_trend,
                    "date": graphDate,
                    "color":colour2
                }],
                "valueAxes": [ {
                    "stackType":"3d",
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                } ],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [ {
                    "balloonText": "[[date]]<br/>[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value2",
                    "dateField": "date",
                    "title": "Andon Value",
                    "colorField": "color"
                },{
                    "showBalloon": false,
                    "fillAlphas": 0.8,
                    "fillColorsField": "color",
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value1",
                    "legendAlpha" :0,
                    "dateField": "date",
                    "lineColor": colour1
                },{
                    "id": "count_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "count",
                    "title":"Count Trend Line",
                    "dashLengthField": "dashLengthLine",
                    "lineColor": "#fdd400"
                }, {
                    "id": "time_trend",
                    "lineThickness": 3,
                    "useLineColorForBulletBorder": true,
                    "fillAlphas": 0,
                    "lineAlpha": 1,
                    "valueField": "time",
                    "title":"Time Trend Line",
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
                    "guides": [ {
                        "category": "andon1-yellow-count",
                        "toCategory": "andon1-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 1"
                    }, {
                        "category": "andon2-yellow-count",
                        "toCategory": "andon2-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 2"
                    }, {
                        "category": "andon3-yellow-count",
                        "toCategory": "andon3-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 3"
                    }, {
                        "category": "andon4-yellow-count",
                        "toCategory": "andon4-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 4"
                    }, {
                        "category": "andon5-yellow-count",
                        "toCategory": "andon5-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 5"
                    }, {
                        "category": "andon6-yellow-count",
                        "toCategory": "andon6-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 6"
                    },{
                        "category": "andon7-yellow-count",
                        "toCategory": "andon7-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 7"
                    }, {
                        "category": "andon8-yellow-count",
                        "toCategory": "andon8-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 8"
                    }, {
                        "category": "andon9-yellow-count",
                        "toCategory": "andon9-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 9"
                    }, {
                        "category": "andon10-yellow-count",
                        "toCategory": "andon10-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 10"
                    },{
                        "category": "andon11-yellow-count",
                        "toCategory": "andon11-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 11"
                    }, {
                        "category": "andon12-yellow-count",
                        "toCategory": "andon12-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 12"
                    }, {
                        "category": "andon13-yellow-count",
                        "toCategory": "andon13-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 13"
                    }, {
                        "category": "andon14-yellow-count",
                        "toCategory": "andon14-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 14"
                    }, {
                        "category": "andon15-yellow-count",
                        "toCategory": "andon15-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 15"
                    }, {
                        "category": "andon16-yellow-count",
                        "toCategory": "andon16-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 16"
                    }, {
                        "category": "andon17-yellow-count",
                        "toCategory": "andon17-time",
                        "lineAlpha": 0.5,
                        "tickLength": 30,
                        "expand": true,
                        "label": "Andon 17"
                    }],
                    "labelFunction": function( label, item ) {
                        return item.dataContext.quarter;
                    }
                },
                "export": {
                    "enabled": true
                }

            } );
        }


        $("#loading").fadeOut();
        $("#main_div").fadeIn();

    });




</script>
</html>
