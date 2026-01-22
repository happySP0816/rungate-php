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

$page_name = "Overview";

//Get shift
if (isset($_POST['graph_shift'])) {
    $shift = $_POST['graph_shift'];
} else {
    $shift = $live_shift;
}

$date_from = $live_date;
$date_to = $live_date;

if (isset($_POST['date_from'])) {
    $date_from = convert_date_string($_POST['date_from']);
}

if (isset($_POST['date_to'])) {
    $date_to = convert_date_string($_POST['date_to']);
}

$category = 'All';
if (isset($_POST['category'])) {
    $category = $_POST['category'];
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
            <div class="row" style="min-height: 40px; background-color: #373950; color: #fff; padding: 10px; margin-top: 10px;">
                <div class="col-md-6">
                    <form class="form-inline" id="graph_form" method="post">
                        <div class="form-group">
                            <label class="control-label">Date Range</label>
                        </div>
                        <div class="form-group" style="margin-left: 30px;">
                            <label class="control-label">From</label>
                            <input class="form-control datepicker" id="date_from" name="date_from" value="<?php echo convert_date_string($date_from); ?>">
                        </div>
                        <div class="form-group" style="margin-left: 30px;">
                            <label class="control-label">To</label>
                            <input class="form-control datepicker" id="date_to" name="date_to" value="<?php echo convert_date_string($date_to); ?>">
                        </div>

                        <div class="form-group" style="margin-left: 100px;">
                            <button type="button" class="btn btn-primary" id="load_data">Load Data</button>
                        </div>
                        <input type="hidden" name="graph_shift" id="graph_shift" value="<?php echo $shift; ?>">
                        <input type="hidden" name="category" id="category" value="<?php echo $category; ?>">
                        <input type="hidden" name="stop_refresh_status" id="stop_refresh_status" value="<?php echo $stop_refresh_status; ?>">
                    </form>
                </div>

                <div class="col-md-3">
                    <strong>SELECT SHIFT:</strong>&nbsp;&nbsp;
                    <div id='select_shift' data-shift='<?php echo $shift; ?>' class="btn-group shift-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false"
                                style='width: 120px;'>
                            <span id='selected_shift' style="text-transform: uppercase"><?php echo $shift; ?></span>&nbsp;&nbsp;<span
                                    class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-shift="shift1"><a href="#">SHIFT 1</a></li>
                            <li data-shift="shift2"><a href="#">SHIFT 2</a></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-3">
                    <strong>SELECT CATEGORY:</strong>&nbsp;&nbsp;
                    <div id='select_category' data-shift='<?php echo $category; ?>' class="btn-group category-select" style='width: 120px;'>
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false"
                                style='width: 120px;'>
                            <span id='selected_category'><?php echo $category; ?></span>&nbsp;&nbsp;<span
                                    class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li data-category="All"><a href="#">All</a></li>
                            <?php
                            $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block_category' ORDER BY set_value ASC";
                            $result = $db->query($query);
                            $sb_categories = array();
                            while($row =  mysqli_fetch_object($result)) {
                                echo '<li data-category="'.$row->set_value.'"><a href="#">'.$row->set_value.'</a></li>';
                            }
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12" style="min-height: 600px;">
                    <h3>Short Block</h3>
                    <div id="short_block_bar" style="width: 100%; height: 500px;"></div>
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
    $(document).ready(function(){
        short_block_bar();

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

        $("#load_data").on('click', function () {
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });

        $('.datepicker').datepicker({
            format: 'dd-mm-yyyy'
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

        $('.category-select').find('li').click(function () {
            $('#selected_category').html($(this).html());
            var category = $(this).data('category');
            $('#select_category').attr('data-category', category);
            $("#category").val(category);
            $("#graph_form").attr('action', '');
            $("#graph_form").attr('target', '_self');
            $("#graph_form").submit();
        });
    })

    function short_block_bar()
    {
        var date_from = $("#date_from").val();
        var date_to = $("#date_to").val();
        var shift = $("#graph_shift").val();
        var category = $("#category").val();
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
            //console.log(res)
            var g_data = JSON.parse(res);
            //g_data[0].time = parseFloat(g_data[0].time);
            //g_data[1].time = parseFloat(g_data[1].time);
            var labelRotation = 0;
            if (g_data.length > 10)
                labelRotation = 45
            AmCharts.makeChart("short_block_bar", {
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
