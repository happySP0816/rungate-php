<style>
    .outside {
        padding-left: 0px;
        margin-bottom: 10px;
    }

    .inside1 {
        border: 1px solid #cacaca;
        padding: 5px 10px;
        margin-left: 0;
        margin-right: 0
    }

    .inside2 {
        padding: 2px;
    }

    h5{
        font-weight: bold;
        text-transform: uppercase;
    }

    .status-th {
        font-size: 10px;
    }

    .color-td1 {
        height: 90px;
        background-color: #7ed321;
    }

    .color-td2 {
        height: 90px;
        background-color: #d0021b;
    }

    .modal-title {
        text-transform: uppercase;
        font-weight: bold;
    }

    .modal-footer {
        border-top: 0px;
    }
</style>
<?php

$time_set = get_start_end_time($live_date, $live_shift);

$pastTime = strtotime($current) - strtotime($time_set['start']);

$cssClassManA = "color-td1";
$cssClassManB = "color-td1";
$cssClassManC = "color-td1";
$cssClassManD = "color-td1";

$cssClassResA = "color-td1";
$cssClassResB = "color-td1";
$cssClassResC = "color-td1";
$cssClassResD = "color-td1";

if($pastTime > 300) {
    //Manning Status
    $data = get_manning_status($live_date, $live_shift, 'a&b');

    $shift_type = $data['shift_type'];

    if ($data['unallocated_members'] > 0) {
        $cssClassManA = "color-td2";
        $cssClassManB = "color-td2";
    }

    $zones = ['a&b', 'c', 'd'];
    foreach ($zones as $zone) {

        if($zone == 'a&b')
            $set_zone = 'ab';
        else
            $set_zone = $zone;

        //OWN Fault Amount
        $f_query = "SELECT * FROM {$tblSettings} WHERE set_type='own_fault_amount' AND set_zone='{$set_zone}'";
        $f_result = $db->query($f_query);
        $f_row = mysqli_fetch_object($f_result);
        if ($f_row)
            $own_fault_amount = (int)$f_row->set_value;
        else
            $own_fault_amount = 10;


        //FW Fault Amount
        $f_query = "SELECT * FROM {$tblSettings} WHERE set_type='fw_fault_amount' AND set_zone='{$set_zone}'";
        $f_result = $db->query($f_query);
        $f_row = mysqli_fetch_object($f_result);
        if ($f_row)
            $fw_fault_amount = (int)$f_row->set_value;
        else
            $fw_fault_amount = 10;

        //NW_SPS Fault Amount
        $f_query = "SELECT * FROM {$tblSettings} WHERE set_type='nw_fault_amount' AND set_zone='{$set_zone}'";
        $f_result = $db->query($f_query);
        $f_row = mysqli_fetch_object($f_result);
        if ($f_row)
            $nw_fault_amount = (int)$f_row->set_value;
        else
            $nw_fault_amount = 10;

        //Line Stop Reason Status
        $num = 0;
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$live_date}' AND reason = '' AND shift ='{$live_shift}' AND fault_type = 'man_fault' AND stop_time >= {$own_fault_amount} AND zone = '{$zone}'";
        $result = $db->query($query);
        $num += mysqli_num_rows($result);

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$live_date}' AND reason = '' AND shift ='{$live_shift}' AND fault_type = 'nw_fault' AND stop_time >= {$nw_fault_amount} AND zone = '{$zone}'";
        $result = $db->query($query);
        $num += mysqli_num_rows($result);

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$live_date}' AND reason = '' AND shift ='{$live_shift}' AND fault_type = 'fw_fault' AND stop_time >= {$fw_fault_amount} AND zone = '{$zone}'";
        $result = $db->query($query);
        $num += mysqli_num_rows($result);

        if ($num > 0) {
            switch ($zone) {
                case 'a&b' :
                    $cssClassResA = "color-td2";
                    $cssClassResB = "color-td2";
                    break;
                case 'c' :
                    $cssClassResC = "color-td2";
                    break;
                case 'd':
                    $cssClassResD = "color-td2";
                    break;
            }
        }
    }
}

//Get Graph Data
$query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'other_process' GROUP BY set_value";
$result = $db->query($query);
$data = array();

while($row=mysqli_fetch_object($result)){
    $sql = "SELECT * FROM {$tblManningInfo} WHERE g_date = '{$live_date}' AND g_shift = '{$live_shift}'";
    $res = $db->query($sql);
    $process = $row->set_value;
    $count = 0;
    while($pro=mysqli_fetch_object($res)) {

        if($pro->other_processes) {
            $other_processes = json_decode($pro->other_processes, true);
            foreach($other_processes as $key => $process){
                if($key == $row->id) {
                    foreach ($process as $pro){
                        $members = explode(",", $pro);
                        $count += count($members);
                    }
                }

            }
        }
    }

    array_push($data, [
        'process' => $row->set_value,
        'value' => $count
    ]);

}

$g_data = json_encode($data);

if($shift_type == "not set")
    $color = "#fff";
else
    $color = $shift_type;


//Get Change Point Data
$query = "SELECT * FROM {$tblChangePoint} WHERE g_shift = '{$live_shift}' AND g_date ='{$live_date}'";
$result = $db->query($query);
$data = array();
$changeZoneAB = 0;
$changeZoneC = 0;
$changeZoneD = 0;

while($row=mysqli_fetch_object($result)){
    if($row->g_zone == 'a&b')
        $changeZoneAB += 1;
    else if($row->g_zone == 'c')
        $changeZoneC += 1;
    else
        $changeZoneD += 1;
}

array_push($data, [
    'zone' => 'Zone A&B',
    'value' => $changeZoneAB
]);

array_push($data, [
    'zone' => 'Zone C',
    'value' => $changeZoneC
]);

array_push($data, [
    'zone' => 'Zone D',
    'value' => $changeZoneD
]);

$change_data = json_encode($data);


?>
<div class="col-md-3 outside">
    <div class="row inside1">
        <h5>Manning Status</h5>
        <div class="col-md-12 inside2">
            <div class="<?php echo $cssClassManA; ?>" style="height: 195px; color:#fff;font-size: 16px; font-weight: bold;text-transform: uppercase;text-align: center; padding-top: 60px;">
                SHIFT TYPE: <br/><span style="color:<?php echo $color;?>;"><?php echo $shift_type; ?></span>
            </div>
        </div>
    </div>

</div>


<div class="col-md-9 outside">
    <div class="row inside1">
        <h5 style="font-weight: bold">Manning Status others</h5>
        <div id="hrd_status" style="height: 200px;"></div>
    </div>
</div>


<div class="col-md-12 outside">
    <div class="inside1" style="width: 100%; height: 100px;">
        <h3>To be confirmed</h3>
    </div>

</div>

<div class="col-md-12 outside">
    <div class="row inside1">
        <h5 style="font-weight: bold">Change Point</h5>
        <div id="change_point" style="height: 150px;"></div>
    </div>
</div>


<script>

    var graph_data = JSON.parse('<?php echo $g_data; ?>');

    var change_data = JSON.parse('<?php echo $change_data; ?>');

    var hrd_status = AmCharts.makeChart( "hrd_status", {
        "type": "serial",
        "theme": "light",
        "dataProvider": graph_data,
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
        "categoryField": "process",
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

    var hrd_status2 = AmCharts.makeChart( "hrd_status2", {
        "type": "serial",
        "theme": "light",
        "dataProvider": graph_data,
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
        "categoryField": "process",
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

    var change_point = AmCharts.makeChart( "change_point", {
        "type": "serial",
        "theme": "light",
        "dataProvider": change_data,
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

    var change_point2 = AmCharts.makeChart( "change_point2", {
        "type": "serial",
        "theme": "light",
        "dataProvider": change_data,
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