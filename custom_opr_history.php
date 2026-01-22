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

$page_name = "Custom OPR History";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_name; ?></title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-datetimepicker.min.css" rel="stylesheet">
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
    <style>
        .table {
            margin-bottom: 0px;
            text-transform: none;
        }
    </style>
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
            <div class="row" style="min-height: 40px; background-color: #373950; padding-top: 10px; margin-top: 10px;">
                <form role="form" class="form-horizontal" id="graph_form">
                    <div class="form-group">
                        <label for="date_type" class="col-sm-2 control-label" style="color: #fff;">Date Type Select</label>
                        <div class="col-sm-1">
                            <select id="date_type" class="form-control" name="date_type">
                                <option value="day" selected>Day</option>
                                <option value="week">Week</option>
                                <option value="month">Month</option>
                                <option value="custom">Custom</option>
                            </select>
                        </div>
                        <label for="date_type" class="col-sm-2 control-label" style="color: #fff;">Date Range Select</label>
                        <div class="col-md-5">
                            <div class="input-group date" id="year_range">
                                <div class="input-group-addon">
                                    <i class="fa fa-calendar"></i>
                                </div>
                                <input type="text" class="form-control pull-right " id="day_picker" name="day_picker" value="<?php echo convert_date_string($live_date); ?>">
                            </div>

                            <div class="input-group date" id="month_range" style="display: none;">
                                <div class="input-group-addon">
                                    <i class="fa fa-calendar"></i>
                                </div>
                                <input type="text" class="form-control pull-right" id="month_picker" name="month_picker">
                            </div>

                            <div class="input-group date" id="week_range" style="display: none;">
                                <div class="input-group-addon">
                                    <i class="fa fa-calendar"></i>
                                </div>
                                <input type="text" class="form-control pull-right" id="week_picker" name="week_picker">
                            </div>

                            <div class="row date" id="custom_range" style="display: none;">
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <div class="input-group-addon">
                                            <i class="fa fa-calendar"></i>
                                        </div>
                                        <input type="text" class="form-control pull-right" id="from_date" name="from_date">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <div class="input-group-addon">
                                            <i class="fa fa-calendar"></i>
                                        </div>
                                        <input type="text" class="form-control pull-right" id="to_date" name="to_date" autocomplete="off">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-primary" id="load_opr_data">Load Data</button>
                        </div>
                    </div>
                    <input type="hidden" id="action" name="action" value="get_custom_opr_history_data">
                </form>
            </div>
            <div class="row" style="">
                <div class="col-md-12" style="padding-top:10px;">
                    <div id="chartdiv" style="height: 640px;"></div>
                </div>
            </div>
            <div class="row" style="margin-bottom: 20px;">
                <div class="col-md-12" style="padding-top:10px;">
                    <h3>Custom OPR Tag Setting</h3>
                    <form role="form" class="form-horizontal" id="custom_tag_form">
                        <div class="form-group">
                            <label for="custom_opr_name" class="col-sm-2 control-label">Custom OPR</label>
                            <div class="col-md-3">
                                <input type="text" class="form-control" id="custom_opr_name" name="custom_opr_name">
                            </div>
                            <label for="custom_opr_tag" class="col-sm-2 control-label">Custom OPR Tag</label>
                            <div class="col-md-3">
                                <input type="text" class="form-control" id="custom_opr_tag" name="custom_opr_tag">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-success" id="save_custom_opr" style="width: 120px;">Add New</button>
                            </div>
                        </div>
                        <input type="hidden" id="set_id" name="set_id" value="0">
                    </form>
                </div>
                <div class="col-md-12" id="table_custom_opr_tags">
                </div>
            </div>
        </div>
    </main>
</div>

<!----------Loading------------>
<style>
    #week_range .bootstrap-datetimepicker-widget tr:hover {
        background-color: #d3e2f6;
    }

    #loading {
        position: fixed;
        top: 0;
        z-index: 100;
        width: 100%;
        height: 100%;
        display: none;
        background: rgba(0, 0, 0, 0.6);
    }

    .cv-spinner {
        height: 100%;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .spinner {
        width: 40px;
        height: 40px;
        border: 4px #ddd solid;
        border-top: 4px #2e93e6 solid;
        border-radius: 50%;
        animation: sp-anime 0.8s infinite linear;
    }

    @keyframes sp-anime {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(359deg);
        }
    }

    .is-hide {
        display: none;
    }
</style>
<div id="loading">
    <div class="cv-spinner">
        <span class="spinner"></span>
    </div>
</div>


</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-datetimepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function () {
        load_opr_data();
        read_custom_opr_tags();

        $("#day_picker").datetimepicker({
            format: 'DD-MM-YYYY',
        });
        $("#month_picker").datetimepicker({
            format: 'MM-YYYY',
        });

        $("#week_picker").datetimepicker({
            format: 'DD-MM-YYYY'
        });

        //Get the value of Start and End of Week
        $('#week_picker').on('dp.change', function (e) {
            var value = $("#week_picker").val();
            var firstDate = moment(value, "DD-MM-YYYY").day(0).format("DD-MM-YYYY");
            var lastDate =  moment(value, "DD-MM-YYYY").day(6).format("DD-MM-YYYY");
            $("#week_picker").val(firstDate + " - " + lastDate);
        });

        $("#from_date").datetimepicker({
            format: 'DD-MM-YYYY'
        });
        $("#to_date").datetimepicker({
            format: 'DD-MM-YYYY',
            useCurrent: false
        });

        $("#from_date").on("dp.change", function (e) {
            $('#to_date').data("DateTimePicker").minDate(e.date);
        });
        $("#to_date").on("dp.change", function (e) {
            $('#from_date').data("DateTimePicker").maxDate(e.date);
        });

        $("#date_type").on('change', function () {
            var date_type = $(this).val();
            $(".date").hide();
            $("#"+date_type+"_range").show();
        });

        $("#load_opr_data").on('click', function () {
            load_opr_data();
        });

        $("#save_custom_opr").on('click', function () {
            var custom_opr_name = $("#custom_opr_name").val();
            var custom_opr_tag = $("#custom_opr_tag").val();
            if(custom_opr_name == "") {
                $("#custom_opr_name").focus();
                return false;
            }
            if(custom_opr_tag == "") {
                $("#custom_opr_tag").focus();
                return false;
            }

            var form = $("#custom_tag_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize() + '&action=save_custom_opr_tag'
            }).done(function (result) {
                if(result == "ok") {
                    $("#save_custom_opr").text('Add New');
                    $("#custom_opr_name").val('');
                    $("#custom_opr_tag").val('');
                    read_custom_opr_tags();
                    load_opr_data();
                }
            });
        });

        $(document).on('click', '.edit-custom-tag', function () {
            var custom_opr_tag = $(this).val();
            var custom_opr_name = $(this).data('set_type');
            $("#custom_opr_name").val(custom_opr_name);
            $("#custom_opr_tag").val(custom_opr_tag);
            $("#save_custom_opr").text('Save');
        });

        $(document).on('click', '.delete-custom-tag', function () {
            var set_id = $(this).val();
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {action:'delete_custom_opr_tags', set_id:set_id},
            }).done(function (result) {
                if(result == "ok") {
                    read_custom_opr_tags();
                    load_opr_data();
                }
            });
        });
    });

    function read_custom_opr_tags()
    {
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {action:'read_custom_opr_tags'},
            dataType: "HTML"
        }).done(function (result) {
            $("#table_custom_opr_tags").html(result);
        });
    }

    function load_opr_data()
    {
        var form = $("#graph_form");
        var colors = ['#ED1C24', '#FF7F27', '#22B14C', '#00A2E8', '#00A2E8', '#A349A4', '#B97A57', '#FF80C0', '#008000', '#800000'];
        $("#loading").fadeIn(500);
        $.ajax({
            url: "actions.php",
            method: "post",
            data: form.serialize()
        }).done(function (result) {
            console.log(JSON.parse(result));
            var graph_data = JSON.parse(result);
            var title = "Custom OPR, ";
            var date_type = $("#date_type").val();
            var date_string;
            if(date_type == "day")
                date_string = $("#day_picker").val();
            else if(date_type == "week")
                date_string = $("#week_picker").val();
            else if(date_type == "month")
                date_string = $("#month_picker").val();
            else
                date_string = $("#from_date").val() + " to " + $("#to_date").val();

            title += date_string
            var colour1 = "#fd3e00";
            var i = 0;
            var guides = [];
            var graphs = [];
            for(var key in graph_data) {
                if(i % 2 == 0) {
                    var next_key = parseInt(key) + 1;
                    if(graph_data[next_key]) {
                        guides.push({
                            "category": graph_data[key].category,
                            "toCategory": graph_data[next_key].category,
                            "lineAlpha": 0.5,
                            "tickLength": 30,
                            "expand": true,
                            "label": graph_data[key].g_date
                        });
                    }
                }
                i++;
            }

            var graphs = [];
            i = 0;
            if(graph_data.length > 0) {
                var tmp_data = graph_data[0];
                for(var index in tmp_data){
                    if(index != "g_date" && index != "quarter" && index != "category") {
                        graphs.push({
                            "id": index,
                            "bullet": "round",
                            "bulletBorderAlpha": 1,
                            "bulletColor": "#FFFFFF",
                            "bulletSize": 5,
                            "lineThickness": 2,
                            "useLineColorForBulletBorder": true,
                            "fillAlphas": 0,
                            "lineAlpha": 1,
                            "valueField": index,
                            "dashLengthField": "dashLengthLine",
                            "title": index.replace("_", " "),
                            "lineColor": colors[i]
                        });
                        i++;
                    }
                }
            }

            AmCharts.makeChart("chartdiv", {
                "type": "serial",
                "theme": "light",
                "titles": [
                    {
                        "text": title,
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

                "dataProvider": graph_data,
                "valueAxes": [{
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                }],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": graphs,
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


            $("#loading").fadeOut(500);

        });

    }
</script>
</html>