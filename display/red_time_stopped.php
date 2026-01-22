
<?php
$graph_filter = "red_time";
if(isset($_POST['graph_filter']))
    $graph_filter = $_POST['graph_filter'];
?>


<div class="col-md-12">
    <form id="graph_form" method="post">
    <select class="form-control" id="graph_filter" name="graph_filter">
        <?php
        if($graph_filter == "red_count") {
            echo '<option value="red_count" selected>Red Count</option>
                    <option value="red_time">Red Time</option>
                    <option value="yellow_count">Yellow Count</option>';
        } else if($graph_filter == "red_time") {
            echo '<option value="red_count">Red Count</option>
                    <option value="red_time" selected>Red Time</option>
                    <option value="yellow_count">Yellow Count</option>';
        } else {
            echo '<option value="red_count">Red Count</option>
                    <option value="red_time">Red Time</option>
                    <option value="yellow_count" selected>Yellow Count</option>';
        }
        ?>

    </select>
    </form>
</div>
<div class="col-md-12">
    <div id="red_time_stop" style="height: 500px;"></div>
</div>

<div id="redTimeStopModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg" style="width: 90%;">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">RED TIME STOPPED</h4>
            </div>
            <div class="modal-body" style="height: 480px">
                <div class="col-md-12">
                    <div id="red_time_stop2" style="height: 470px;"></div>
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
$graph_data = get_red_stopped_data($live_date, $live_shift);

?>

<script>

    $(document).ready(function () {

        draw_graph();

        $("#graph_filter").on('change', function () {
            draw_graph();
        });

    });

    function draw_graph()
    {
        var filter = $("#graph_filter").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {"action":"get_monitor_red_time", "filter":filter, "graph_date":"<?php echo $live_date;?>", "g_shift":"<?php echo $live_shift;?>"}
        }).done(function (res) {

            var data = JSON.parse(res);
            var colour1 = "#ff0001";

            if(filter == "red_time") {
                colour1 = "#257bba";
            } else if(filter == "yellow_count") {
                colour1 = "#f6ee29";
            }

            var chartData = [];

            for (var andon in data) {
                chartData.push({"andon":andon.replace('andon',''),"value":data[andon]});
            }

            var chart = AmCharts.makeChart( "red_time_stop", {
                "type": "serial",
                "theme": "light",
                "dataProvider": chartData,
                "valueAxes": [ {
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                } ],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [ {
                    "balloonText": "[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value",
                    "labelText": "[[value]]",
                    "labelPosition": "top",
                    "lineColor": colour1
                } ],
                "chartCursor": {
                    "categoryBalloonEnabled": false,
                    "cursorAlpha": 0,
                    "zoomable": false
                },
                "categoryField": "andon",
                "categoryAxis": {
                    "gridPosition": "start",
                    "gridAlpha": 0,
                    "tickPosition": "start",
                    "tickLength": 20
                },
                "export": {
                    "enabled": true
                }

            } );


            var chart2 = AmCharts.makeChart("red_time_stop2", {
                "type": "serial",
                "theme": "light",
                "dataProvider": chartData,
                "valueAxes": [ {
                    "gridColor": "#FFFFFF",
                    "gridAlpha": 0.2,
                    "dashLength": 0
                } ],
                "gridAboveGraphs": true,
                "startDuration": 1,
                "graphs": [ {
                    "balloonText": "[[category]]: <b>[[value]]</b>",
                    "fillAlphas": 0.8,
                    "lineAlpha": 0.2,
                    "type": "column",
                    "valueField": "value",
                    "lineColor": colour1
                } ],
                "chartCursor": {
                    "categoryBalloonEnabled": false,
                    "cursorAlpha": 0,
                    "zoomable": false
                },
                "categoryField": "andon",
                "categoryAxis": {
                    "gridPosition": "start",
                    "gridAlpha": 0,
                    "tickPosition": "start",
                    "tickLength": 20
                },
                "export": {
                    "enabled": true
                }

            });
        });
    }





</script>
