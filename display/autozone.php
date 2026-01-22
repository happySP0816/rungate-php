<div class="col-md-12">
    <div id="auto_g_div" style="height: 420px;"></div>
</div>

<div id="autozoneModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Auto Zone</h4>
            </div>
            <div class="modal-body" style="height: 480px">
                <div class="col-md-12">
                    <div id="auto_g_div2" style="height: 470px;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>

    </div>
</div>


<?php
//$graph_data = get_autozone_data($live_date, $live_shift);
$graph_data = get_autozone_data($live_date, $live_shift, 'd');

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

?>

<script>

    var data = JSON.parse('<?php echo $graph_data; ?>');
    var time_trend = '<?php echo $time_trend; ?>';
    var count_trend = '<?php echo $count_trend; ?>';
    var graphDate = '<?php echo $live_date; ?>';

    var colour1 = "#fd3e00", colour2 = "#fd2000";

    var dateString = graphDate.split('-');
    graphDate = dateString[2] + '-' + dateString[1] + '-' + dateString[0];

    var chartData = [];

    for (var auto_zone in data) {

        if( auto_zone == "EMTS0097TIME" || auto_zone == "EMTS0097COUNT" ||
            auto_zone == "EMAM0084TIME" || auto_zone == "EMAM0084COUNT" ||
            auto_zone == "EMTS0070TIME" ||auto_zone == "EMTS0070COUNT" ||
            auto_zone == "EMZY0103TIME" ||auto_zone == "EMZY0103COUNT" ||
            auto_zone == "EMTS0067TIME" ||auto_zone == "EMTS0067COUNT" ||
            auto_zone == "EMTS0093TIME" ||auto_zone == "EMTS0093COUNT" ) {

            var colour = colour1;
            var quarter = "Time";

            if(auto_zone.includes('COUNT')){

                colour = colour2;
                quarter = "Count";
            }

            chartData.push({
                "category": auto_zone,
                "quarter": quarter,
                "value": data[auto_zone],
                "time": time_trend,
                "count": count_trend,
                "date": graphDate,
                "color": colour
            });
        }
    }

    var chart = AmCharts.makeChart("auto_g_div", {
        "type": "serial",
        "theme": "light",
        "dataProvider": chartData,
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
                "category": "EMTS0097TIME",
                "toCategory": "EMTS0097COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMTS0097"
            }, {
                "category": "EMAM084TIME",
                "toCategory": "EMAM0084COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMAM0084"
            }, {
                "category": "EMTS0070TIME",
                "toCategory": "EMTS0070COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMTS0070"
            }, {
                "category": "EMZY0103TIME",
                "toCategory": "EMZY0103COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMZY0103"
            }, {
                "category": "EMTS0067TIME",
                "toCategory": "EMTS0067COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMTS0067"
            }, {
                "category": "EMTS0093TIME",
                "toCategory": "EMTS0093COUNT",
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


    var chart2 = AmCharts.makeChart("auto_g_div2", {
        "type": "serial",
        "theme": "light",


        "legend": {
            "horizontalGap": 10,
            "maxColumns": 1,
            "position": "right",
            "useGraphSettings": true,
            "markerSize": 10
        },

        "dataProvider": chartData,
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
                "category": "EMTS0097TIME",
                "toCategory": "EMTS0097COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMTS0097"
            }, {
                "category": "EMAM084TIME",
                "toCategory": "EMAM0084COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMAM0084"
            }, {
                "category": "EMTS0070TIME",
                "toCategory": "EMTS0070COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMTS0070"
            }, {
                "category": "EMZY0103TIME",
                "toCategory": "EMZY0103COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMZY0103"
            }, {
                "category": "EMTS0067TIME",
                "toCategory": "EMTS0067COUNT",
                "lineAlpha": 0.5,
                "tickLength": 30,
                "expand": true,
                "label": "EMTS0067"
            }, {
                "category": "EMTS0093TIME",
                "toCategory": "EMTS0093COUNT",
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
</script>
