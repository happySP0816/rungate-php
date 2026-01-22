<?php

//Get Target
$sovant_target_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'sovant_target'";
$sovant_target_res = $db->query($sovant_target_query);
$sovant_target_obj = mysqli_fetch_object($sovant_target_res);

if($sovant_target_obj) {
    $sovant_targets = json_decode($sovant_target_obj->set_value, true);
} else {
    $sovant_targets = ['shift1'=>1000, 'shift2'=>1000];
    $set_val = json_encode($sovant_targets, true);
    $insert = "INSERT INTO {$tblSettings} (set_value, set_type) VALUES ('{$set_val}','sovant_target')";
    $result = $db->query($insert);
}

$target = $sovant_targets[$live_shift];

$time_set = get_start_end_time($live_date, $live_shift);


//Get Graph DATA
$chartData = array();
$query = "SELECT * FROM {$tblSovant} WHERE g_shift = '{$live_shift}' AND g_date ='{$live_date}' ORDER BY timestamp ASC";
$result = $db->query($query);
$i=0;

array_push($chartData, [
    "date" => $time_set['start'],
    "target" => 0,
    "actual" => 0,
]);


//$time_diff = strtotime($time_set['end']) - strtotime($time_set['start']);
//$unit_target = $target / $time_diff;

while($row=mysqli_fetch_object($result)) {
    if($row->timestamp >= $time_set['start'] && $row->timestamp <= $time_set['end']){
        array_push($chartData, [
            "date" => $row->timestamp,
            "actual" => $row->actual,
        ]);
    }
}

array_push($chartData, [
    "date" => $time_set['end'],
    "target" => $target,

]);

$g_data = json_encode($chartData);

?>

<nav id="sidebar" class="sidebar-wrapper">
    <div class="sidebar-content">
        <div id="toggle-sidebar">
            <div></div>
            <div></div>
            <div></div>
        </div>
        <div class="sidebar-brand">
            <a href="#">ANDON</a>
        </div>
        <div class="sidebar-header">
            <!-- sidebar-header  --><!-- sidebar-search  -->
            <div class="sidebar-menu">
                <ul>
                    <li class="header-menu">
                        <span>MENU</span>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>LIVE SCREEN</span>

                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../index.php">Live</a>
                                </li>
                                <li>
                                    <a href="../all_live.php">ALL Zone</a>
                                </li>
                                <li>
                                    <a href="../output_live.php">Output Live</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>FW</span>
                            <span class="badge"></span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../fw.php">ZONE D FW</a>
                                </li>
                                <li>
                                    <a href="../fw.php?g_zone=c">ZONE C FW</a>
                                </li>
                                <li>
                                    <a href="../fw.php?g_zone=ab">ZONE A&B FW</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>NW SPS</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../nw_sps.php">ZONE D NW</a>
                                </li>
                                <li>
                                    <a href="../nw_sps.php?g_zone=c">ZONE C NW</a>
                                </li>
                                <li>
                                    <a href="../nw_sps.php?g_zone=ab">ZONE A&B NW</a>
                                </li>

                            </ul>
                        </div>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>ANDON</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../andon.php">ZONE D ANDON</a>
                                </li>
                                <li>
                                    <a href="../andon.php?g_zone=c">ZONE C ANDON</a>
                                </li>
                                <li>
                                    <a href="../andon.php?g_zone=ab">ZONE A&B ANDON</a>
                                </li>

                            </ul>
                        </div>
                    </li>
                    <!--<li class="sidebar-dropdown">
                        <a href="#">
                            <span>ZONE MONITOR</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../fw_monitor.php">FW MONITOR</a>
                                </li>
                                <li>
                                    <a href="../nw_monitor.php">NW MONITOR</a>
                                </li>
                                <li>
                                    <a href="../own_monitor.php">OWN MONITOR</a>
                                </li>
                            </ul>
                        </div>
                    </li>-->
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>STOCK</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <!--<li>
                                    <a href="../stock_page.php">STOCK</a>
                                </li>-->
                                <li>
                                    <a href="../drill_down_stock.php">STOCK DRILLDOWN</a>
                                </li>
                                <li>
                                    <a href="../trend_stock.php">STOCK TREND</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li>
                        <a href="../auto_zone.php">
                            <span>AUTO ZONE</span>
                        </a>
                    </li>
                    <li>
                        <a href="../monitor.php">
                            <span>OVERVIEW</span>
                        </a>
                    </li>
                    <li>
                        <a href="../opr_history.php">
                            <span>OPR</span>
                        </a>
                    </li>
                    <li>
                        <a href="../custom_opr_history.php">
                            <span>CUSTOM OPR</span>
                        </a>
                    </li>
                    <!--<li>
                        <a data-target="#solventModal" data-toggle="modal" style="cursor: pointer;">
                            <span>ENVIRONMENT</span>
                        </a>
                    </li>-->
                    <li>
                        <a href="manning_input.php">
                            <span>MANNING INPUT</span>
                        </a>
                    </li>
                    <li>
                        <a href="manning_show.php">
                            <span>MANNING SHOW</span>
                        </a>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>RED ANDON</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../red_andon_overview.php">OVERVIEW</a>
                                </li>
                                <li>
                                    <a href="../red_andon_process_shift.php">Total Process Red Andons Per Shift</a>
                                </li>
                                <li>
                                    <a href="../red_andon_process.php">Total Red Andons By Process</a>
                                </li>
                                <li>
                                    <a href="../red_andon_machine_shift.php">Total Machine Red Andons Per Shift</a>
                                </li>
                                <li>
                                    <a href="../red_andon_machine.php">Total Red Andons Machines</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>REPORTING</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../reporting/reporting.php">Generate Report</a>
                                </li>
                                <li>
                                    <a href="../reporting/reporting_admin.php">Report Admin</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li>
                        <a href="../short_block.php">
                            <span>SHORT BLOCK</span>
                        </a>
                    </li>
                    <li class="header-menu">
                        <span>ADMIN / SETTING</span>
                    </li>
                    <li class="sidebar-dropdown">
                        <a href="#">
                            <span>ZONE SETTINGS</span>
                        </a>
                        <div class="sidebar-submenu">
                            <ul>
                                <li>
                                    <a href="../settings.php?zone=d">ZONE D</a>
                                </li>
                                <li>
                                    <a href="../settings.php?zone=c">ZONE C</a>
                                </li>
                                <li>
                                    <a href="../settings.php?zone=ab">ZONE A&B</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li>
                        <a href="../tags_setting.php">
                            <span>TAG SETTINGS</span>
                        </a>
                    </li>
                    <li>
                        <a href="manning_admin.php">
                            <span>MANNING ADMIN</span>
                        </a>
                    </li>
                </ul>
            </div>
            <!-- sidebar-menu  -->
        </div>
        <!-- sidebar-content  -->
        <div class="sidebar-footer">
            INSPIRED
        </div>
    </div>
</nav>
<div id="solventModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">ENVIRONMENT</h4>
            </div>
            <div class="modal-body" style="height: 480px">
                <div class="col-md-12 outside">
                    <div class="row inside1">
                        <h5 style="font-weight: bold">Solvent</h5>
                        <div id="sovant3" style="height: 480px;"></div>
                    </div>
                </div>
                <div class="col-md-12">
                    <form id="actual_form">
                        <input name="sactual" class="form-control" id="sactual" type="number" min="0" step="1" style="width: 150px; display: inline-block" placeholder="Enter Actual">&nbsp;
                        <button type="button" class="btn btn-primary" id="update_actual"> Update </button>
                        <input type="hidden" id="saction" name="saction" value="sovant_update">
                        <input type="hidden" id="sg_shift" name="sg_shift" value="<?php echo $live_shift?>">
                        <input type="hidden" id="sg_date" name="sg_date" value="<?php echo $live_date?>">
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>

    </div>
</div>
<script>
    $(document).ready(function () {

        var chart_data = JSON.parse('<?php echo $g_data; ?>');
        /*for (var i = 0; i < chart_data.length; i++) {
            chart_data[i].date = new Date(chart_data[i].date);
        }*/

        var sovant3 = AmCharts.makeChart("sovant3", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled": true,
            "dataDateFormat": "YYYY-MM-DD HH:NN:SS",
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
                "lineColor": "#d0021b",
                "useLineColorForBulletBorder": true,
                "valueField": "target",
                "balloonText": "<span style='font-size:14px;'>[[value]]</span>"
            }, {
                "id": "g2",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 50,
                "lineColor": "#7ed321",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "actual",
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
                "axisAlpha": 0,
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

            "dataProvider": chart_data,
        });


        $("#update_actual").on('click', function () {

            var g_date = $("#sg_date").val();
            var g_shift = $("#sg_shift").val();
            var actual = $("#sactual").val();
            $.ajax({
                url: "../actions.php",
                method: "post",
                data: {
                    action:"sovant_update",
                    g_date:g_date,
                    g_shift:g_shift,
                    actual:actual
                }
            }).done(function (res) {
                if (res == "ok") {
                    location.reload();
                }
            });

        });

    });


</script>