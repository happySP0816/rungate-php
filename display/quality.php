
<?php

//Get Defect data
$query = "SELECT * FROM {$tblDefects} WHERE shift = '{$live_shift}' AND g_date ='{$live_date}'";
$result = $db->query($query);
$data = array();
$defectsZoneAB = 0;
$defectsZoneC = 0;
$defectsZoneD = 0;

while($row=mysqli_fetch_object($result)){
    if($row->g_zone == 'a&b')
        $defectsZoneAB += 1;
    else if($row->g_zone == 'c')
        $defectsZoneC += 1;
    else
        $defectsZoneD += 1;
}

array_push($data, [
    'zone' => 'Zone A&B',
    'value' => $defectsZoneAB
]);

array_push($data, [
    'zone' => 'Zone C',
    'value' => $defectsZoneC
]);

array_push($data, [
    'zone' => 'Zone D',
    'value' => $defectsZoneD
]);

$defects_data = json_encode($data);


//Get Repair Data
$query = "SELECT * FROM {$tblDefects} WHERE shift = '{$live_shift}' AND g_date ='{$live_date}'";
$result = $db->query($query);
$data = array();
$repairsZoneAB = 0;
$repairsZoneC = 0;
$repairsZoneD = 0;

while($row=mysqli_fetch_object($result)){
    if($row->g_zone == 'a&b')
        $repairsZoneAB += 1;
    else if($row->g_zone == 'c')
        $repairsZoneC += 1;
    else
        $repairsZoneD += 1;
}

array_push($data, [
    'zone' => 'Zone A&B',
    'value' => $repairsZoneAB
]);

array_push($data, [
    'zone' => 'Zone C',
    'value' => $repairsZoneC
]);

array_push($data, [
    'zone' => 'Zone D',
    'value' => $repairsZoneD
]);

$repairs_data = json_encode($data);




?>
<div class="col-md-12 outside">
    <div class="row inside1">
        <h5 style="font-weight: bold">Defects</h5>
        <div id="defects" style="height: 100px;"></div>
    </div>
</div>

<div class="col-md-12 outside">
    <div class="row inside1">
        <h5 style="font-weight: bold">Repairs</h5>
        <div id="repairs" style="height: 100px;"></div>
    </div>
</div>



<div id="qualityModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Quality</h4>
            </div>
            <div class="modal-body" style="height: 480px">

                <div class="col-md-12 outside">
                    <div class="row inside1">
                        <h5 style="font-weight: bold">Defects</h5>
                        <div id="defects2" style="height: 200px;"></div>
                    </div>
                </div>

                <div class="col-md-12 outside">
                    <div class="row inside1">
                        <h5 style="font-weight: bold">Repairs</h5>
                        <div id="repairs2" style="height: 200px;"></div>
                    </div>
                </div>

                <div class="col-md-12 outside">
                    <div class="row inside1">
                        <h5 style="font-weight: bold">Change Point</h5>
                        <div id="change_point2" style="height: 200px;"></div>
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

    var defects_data = JSON.parse('<?php echo $defects_data; ?>');
    var repairs_data = JSON.parse('<?php echo $repairs_data; ?>');


    var defects = AmCharts.makeChart( "defects", {
        "type": "serial",
        "theme": "light",
        "dataProvider": defects_data,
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
            "lineColor": '#7ed321'
        } ],
        "chartCursor": {
            "categoryBalloonEnabled": false,
            "cursorAlpha": 0,
            "zoomable": false
        },
        "categoryField": "zone",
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

    var defects2 = AmCharts.makeChart( "defects2", {
        "type": "serial",
        "theme": "light",
        "dataProvider": defects_data,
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
            "lineColor": '#7ed321'
        } ],
        "chartCursor": {
            "categoryBalloonEnabled": false,
            "cursorAlpha": 0,
            "zoomable": false
        },
        "categoryField": "zone",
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


    var repairs = AmCharts.makeChart( "repairs", {
        "type": "serial",
        "theme": "light",
        "dataProvider": repairs_data,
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
            "lineColor": '#7ed321'
        } ],
        "chartCursor": {
            "categoryBalloonEnabled": false,
            "cursorAlpha": 0,
            "zoomable": false
        },
        "categoryField": "zone",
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

    var repairs2 = AmCharts.makeChart( "repairs2", {
        "type": "serial",
        "theme": "light",
        "dataProvider": repairs_data,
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
            "lineColor": '#7ed321'
        } ],
        "chartCursor": {
            "categoryBalloonEnabled": false,
            "cursorAlpha": 0,
            "zoomable": false
        },
        "categoryField": "zone",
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



</script>