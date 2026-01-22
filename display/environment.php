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
<div class="col-md-12 outside">
    <div class="row inside1">
        <h5 style="font-weight: bold">Solvent</h5>
        <div id="sovant" style="height: 360px;"></div>
    </div>
</div>

<div class="col-md-12">
    <form id="actual_form">
        <input name="actual" class="form-control" id="actual" type="number" min="0" step="1" style="width: 150px; display: inline-block" placeholder="Enter Actual">&nbsp;
        <button type="button" class="btn btn-primary" id="update_actual"> Update </button>
        <input type="hidden" id="action" name="action" value="sovant_update">
        <input type="hidden" id="g_shift" name="g_shift" value="<?php echo $live_shift?>">
        <input type="hidden" id="g_date" name="g_date" value="<?php echo $live_date?>">
    </form>
</div>


<div id="environmentModal" class="modal fade" role="dialog">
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
                        <div id="sovant2" style="height: 480px;"></div>
                    </div>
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
        for (var i = 0; i < chart_data.length; i++) {
            chart_data[i].date = new Date(chart_data[i].date);
        }
        var chart = AmCharts.makeChart("sovant", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled": true,
            "dataDateFormat": "DD-MM-YYYY JJ:NN",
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
                "hideBulletsCount": 2,
                "lineThickness": 2,
                "lineColor": "#d0021b",
                "useLineColorForBulletBorder": true,
                "valueField": "target",
                "balloonText": "<span style='font-size:14px;'>[[value]]</span>",

            }, {
                "id": "g2",
                "bullet": "round",
                "bulletBorderAlpha": 1,
                "bulletColor": "#FFFFFF",
                "bulletSize": 5,
                "hideBulletsCount": 2,
                "lineColor": "#7ed321",
                "lineThickness": 2,
                "useLineColorForBulletBorder": true,
                "valueField": "actual",

            }],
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
                "categoryBalloonDateFormat": "DD-MM-YYYY JJ:NN"
            },

            "categoryAxis": {
                "minPeriod": "ss",
                "parseDates": true,
                "dashLength": 1,
                "minorGridEnabled": true,
                "position": "bottom"
            },

            "dataProvider": chart_data
        });


        var chart2 = AmCharts.makeChart("sovant2", {
            "type": "serial",
            "theme": "light",
            "marginRight": 60,
            "autoMarginOffset": 20,
            "mouseWheelZoomEnabled": true,
            "dataDateFormat": "DD-MM-YYYY JJ:NN",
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
                "categoryBalloonDateFormat": "DD-MM-YYYY JJ:NN"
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
            var form = $("#actual_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "ok") {
                    location.reload();
                }
            });

        });

    });
</script>