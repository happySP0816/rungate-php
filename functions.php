<?php

//Get Live Graph Data and Save History Graph Data
function get_live_data($graph_date, $shift, $zone, $history = null)
{
    global $today, $tomorrow;
    global $tblAndon, $tblLive, $tblMainGraphHistory, $tblFaults, $tblStops, $db, $tblSettings;
    global $shift_settings, $opr_time, $current;

    $graph_week = date('N', strtotime($graph_date));

    // Get shift
    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
            } else {
                $shiftKind = 'night';
            }
            $day = $today;
            $nextDay = $tomorrow;
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
            } else {
                $shiftKind = 'night';
            }
            $day = $graph_date;
            $nextDay = $afterDay;
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }

    //Planed Stop Time
    if($zone == 'a&b')
        $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='ab'  AND set_date = '{$graph_date}'";
    else
        $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='{$zone}'  AND set_date = '{$graph_date}'";

    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else{
        $string = file_get_contents("./config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }

    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];


    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    $timeDif = ceil((strtotime($endTime) - strtotime($startTime)) / $opr_time);

    $opr100 = 0;
    $opr96 = 0;
    $chartData = array();
    $newDate = $startTime;
    for ($i = 0; $i <= $timeDif; $i++) {
        // each time we add 46s
        $newDate = date("Y-m-d H:i:s", (strtotime(date($newDate)) + $opr_time));
        if ((strtotime($newDate) > strtotime($dummy_start1) && strtotime($newDate) < strtotime($dummy_end1)) ||
            (strtotime($newDate) > strtotime($dummy_start2) && strtotime($newDate) < strtotime($dummy_end2)) ||
            (strtotime($newDate) > strtotime($dummy_start3) && strtotime($newDate) < strtotime($dummy_end3)) ||
            (strtotime($newDate) > strtotime($firstBreakStart) && strtotime($newDate) < strtotime($firstBreakEnd)) ||
            (strtotime($newDate) > strtotime($secondBreakStart) && strtotime($newDate) < strtotime($secondBreakEnd)) ||
            (strtotime($newDate) > strtotime($thirdBreakStart) && strtotime($newDate) < strtotime($thirdBreakEnd)) ||
            (strtotime($newDate) > strtotime($fourthBreakStart) && strtotime($newDate) < strtotime($fourthBreakEnd))
        ) {
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100,
                "by" => $opr96,
            ]);
        } else {
            $opr100++;
            $opr96 = floor($opr100 * 0.97);
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100,
                "by" => $opr96,
            ]);
        }
    }

    //Get real data for cy
    switch ($zone) {
        case 'd': $amount_field = "ZR_Assembly.Andon.R_Total_CountZR"; break;
        case 'c': $amount_field = "ZR_Assembly.Andon.stocktags.ZonecBuild"; break;
        case 'a&b': $amount_field = "ZR_Assembly.Andon.stocktags.A&B"; break;
        case 'short_block': $amount_field = "ZR_Assembly.Andon.stocktags.SHORTBLOCK"; break;
        default: $amount_field = ""; break;
    }

    if($endTime > $current) {
        $endTime = $current;
    }

    $query = "SELECT * FROM {$main_table} WHERE name='{$amount_field}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC ";
    $result = $db->query($query);
    while ($row = mysqli_fetch_array($result)) {
        $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $opr_time);
        for ($i = 0; $i <= $index; $i++) {
            if (!isset($chartData[$i]['cy'])) {
                $chartData[$i]['cy'] = $row['value'];

            }
        }
    }

    if ($zone != "d") {
        $query = "SELECT * FROM {$main_table} WHERE name='ZR_Assembly.Andon.R_Total_CountZR' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC ";
        $result = $db->query($query);
        while ($row = mysqli_fetch_array($result)) {
            $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $opr_time);
            for ($i = 0; $i <= $index; $i++) {
                if (!isset($chartData[$i]['dy'])) {
                    $chartData[$i]['dy'] = $row['value'];
                }
            }
        }
    }

    // Get man fault by zone
    $index = 0;
    $errors = array();

    if ($zone == "d") {
        for($i=21; $i<27; $i++) {
            $tag_name = "ZR_Assembly.Andon.zdstoptime".$i;
            $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
            $result = $db->query($query);
            $last_time = 0;
            $tmp_timestamp = $startTime;
            while($row = mysqli_fetch_object($result)) {
                if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                    $index ++;
                    $stop_time = $row->value - $last_time;
                    $last_time = $row->value;

                    $errors[$index]['date'] = $row->timestamp;
                    $errors[$index][$tag_name] = $stop_time;
                    $errors[$index]['type'] = 'man_fault';
                } else {
                    $stop_time = $row->value - $last_time;
                    if(isset($errors[$index][$tag_name]))
                        $errors[$index][$tag_name] += $stop_time;
                    else
                        $errors[$index][$tag_name] = $stop_time;
                    $last_time = $row->value;
                }

                $tmp_timestamp = $row->timestamp;
            }
        }
    } else if ($zone == 'c') {
        for($i=18; $i<21; $i++) {
            $tag_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$i."REDTIME";
            $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
            $result = $db->query($query);
            $last_time = 0;
            $tmp_timestamp = $startTime;
            while($row = mysqli_fetch_object($result)) {
                if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                    $index ++;
                    $stop_time = $row->value - $last_time;
                    $last_time = $row->value;

                    $errors[$index]['date'] = $row->timestamp;
                    $errors[$index][$tag_name] = $stop_time;
                    $errors[$index]['type'] = 'man_fault';
                } else {
                    $stop_time = $row->value - $last_time;
                    if(isset($errors[$index][$tag_name]))
                        $errors[$index][$tag_name] += $stop_time;
                    else
                        $errors[$index][$tag_name] = $stop_time;
                    $last_time = $row->value;
                }

                $tmp_timestamp = $row->timestamp;
            }
        }
    } else if ($zone == 'a&b') {
        for($i=1; $i<18; $i++) {
            $tag_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$i."-RED-TIME";
            $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
            $result = $db->query($query);
            $last_time = 0;
            $tmp_timestamp = $startTime;
            while($row = mysqli_fetch_object($result)) {
                if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                    $index ++;
                    $stop_time = $row->value - $last_time;
                    $last_time = $row->value;

                    $errors[$index]['date'] = $row->timestamp;
                    $errors[$index][$tag_name] = $stop_time;
                    $errors[$index]['type'] = 'man_fault';
                } else {
                    $stop_time = $row->value - $last_time;
                    if(isset($errors[$index][$tag_name]))
                        $errors[$index][$tag_name] += $stop_time;
                    else
                        $errors[$index][$tag_name] = $stop_time;
                    $last_time = $row->value;
                }

                $tmp_timestamp = $row->timestamp;
            }
        }

        $machines = "EMZY0102,EMAM0081,EMTS0069,EMZY0054,EMAM0078,EMZY0194,EMAM0079,EMZK0098,EMZY0101,EMAM0080,EMAM0086,EMAM0085,EMAM0082,EMAM0083,CUMZY28569";

        $g_machines = explode(',', $machines);

        foreach($g_machines as $machine) {
            $t_string = "ZR_Assembly.Andon.A&B.MACHINE.".$machine.'-TIME';
            $query = "SELECT * FROM {$main_table} WHERE name = '{$t_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
            $result = $db->query($query);

            $last_time = 0;
            $tmp_timestamp = $startTime;
            while($row = mysqli_fetch_object($result)) {
                if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > 5){
                    $index ++;
                    $stop_time = $row->value - $last_time;
                    $last_time = $row->value;

                    $errors[$index]['date'] = $row->timestamp;
                    $errors[$index][$t_string] = $stop_time;
                    $errors[$index]['type'] = 'machine_fault';
                } else {
                    $stop_time = $row->value - $last_time;
                    if(isset($errors[$index][$t_string]))
                        $errors[$index][$tag_name] += $stop_time;
                    else
                        $errors[$index][$tag_name] = $stop_time;
                    $last_time = $row->value;
                }

                $tmp_timestamp = $row->timestamp;
            }
        }
    } else { //Short Block
        for($i=1; $i<9; $i++) {
            $tag_name = "ZR_Assembly.Andon.Short Block.RED ".$i. " time";
            $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
            $result = $db->query($query);
            $last_time = 0;
            $tmp_timestamp = $startTime;
            while($row = mysqli_fetch_object($result)) {
                if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                    $index ++;
                    $stop_time = $row->value - $last_time;
                    $last_time = $row->value;

                    $errors[$index]['date'] = $row->timestamp;
                    $errors[$index][$tag_name] = $stop_time;
                    $errors[$index]['type'] = 'man_fault';
                } else {
                    $stop_time = $row->value - $last_time;
                    if(isset($errors[$index][$tag_name]))
                        $errors[$index][$tag_name] += $stop_time;
                    else
                        $errors[$index][$tag_name] = $stop_time;
                    $last_time = $row->value;
                }

                $tmp_timestamp = $row->timestamp;
            }
        }
    }

    // Make FW Fault List
    if ($zone == "d") {
        $tag_name = 'ZR_Assembly.Andon.ZoneD_fullwork_time';
    } else if($zone == "c") {
        $tag_name = 'ZR_Assembly.Andon.ZONEC.ZONECFULLWORKTIME';
    } else if($zone == "a&b") {
        $tag_name = 'ZR_Assembly.Andon.A&B.ZONE-A/B-FULLWORK-TIME';
    } else { //Short Block
        $tag_name = 'ZR_Assembly.Andon.Short Block.RED FW time';
    }

    $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index][$tag_name] = $stop_time;
            $errors[$index]['type'] = 'fw_fault';
        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index][$tag_name] += $stop_time;
            $last_time = $row->value;
        }

        $tmp_timestamp = $row->timestamp;
    }


    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    ///NO Work And SPS
    ///
    if ($zone == "d") {
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZoneD_nowork_time' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index]['ZR_Assembly.Andon.ZoneD_nowork'] = $stop_time;
                $errors[$index]['type'] = 'nw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index]['ZR_Assembly.Andon.ZoneD_nowork'] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }

        //No work SPS time
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.zonednoworkspstime' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index]['ZR_Assembly.Andon.zonednoworkspstime'] = $stop_time;
                $errors[$index]['type'] = 'nw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index]['ZR_Assembly.Andon.zonednoworkspstime'] += $stop_time;
                $last_time = $row->value;
            }
            $tmp_timestamp = $row->timestamp;
        }
    } else if ($zone == "c") {
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] = $stop_time;
                $errors[$index]['type'] = 'nw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                if(isset($errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME']))
                    $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] += $stop_time;
                else
                    $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] = $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    } else if ($zone == "a&b") { //A&B
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] = $stop_time;
                $errors[$index]['type'] = 'nw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                if(isset($errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME']))
                    $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] += $stop_time;
                else
                    $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] = $stop_time;
                $last_time = $row->value;
            }
            $tmp_timestamp = $row->timestamp;
        }
    } else { //Short block
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.Short Block.RED NW time' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index]['SHORT_BLOCK-NOWORK-TIME'] = $stop_time;
                $errors[$index]['type'] = 'nw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                if(isset($errors[$index]['SHORT_BLOCK-NOWORK-TIME']))
                    $errors[$index]['SHORT_BLOCK-NOWORK-TIME'] += $stop_time;
                else
                    $errors[$index]['SHORT_BLOCK-NOWORK-TIME'] = $stop_time;
                $last_time = $row->value;
            }
            $tmp_timestamp = $row->timestamp;
        }
    }

    //Insert errors in Chart Data
    foreach ($errors as $key => $error) {
        if ($key > 0) {
            $errorDatetime = $error['date'];
            $errorTotalTime = 0;
            $errorText = "";
            $errorType = $error['type'];

            foreach ($error as $k => $value) {
                if ($k != "date" && $k!= "type") {
                    $errorTotalTime += $value;
                    $errorText .= $k;

                    $sql = "SELECT * FROM {$tblFaults} WHERE fault_datetime = '{$error['date']}' AND zone='{$zone}' AND part_name='{$k}' limit 1";
                    $res = $db->query($sql);
                    $count = mysqli_num_rows($res);
                    if ($count == 0) {
                        if($value > 0) {
                            $insert = "INSERT INTO {$tblFaults} (fault_datetime, part_name, stop_time, reason, description, graph_date, shift, fault_type, zone) 
                                        VALUES ('{$error['date']}', '{$k}', '{$value}', '', '', '{$graph_date}', '{$shift}', '{$errorType}', '{$zone}')";
                            $db->query($insert);
                        }
                    } else {
                        $row = mysqli_fetch_object($res);
                        if($value > 0){
                            $update = "UPDATE {$tblFaults} SET stop_time = {$value} WHERE id = {$row->id}";
                            $db->query($update);
                        }

                    }
                }
            }

            foreach ($chartData as $index => $chart) {
                if ($chart['date'] == $errorDatetime) {
                    $chartData[$index]['error'] = $errorText;
                    break;
                } else if ($chart['date'] > $errorDatetime) {

                    if (isset($chart['cy'])) {
                        $errorData = array([
                            "date" => $errorDatetime,
                            "cy" => $chart['cy'],
                            "error" => $errorText
                        ]);
                    } else {
                        $errorData = array([
                            "date" => $errorDatetime,
                            "error" => $errorText
                        ]);
                    }

                    array_splice($chartData, $index, 0, $errorData);
                    break;
                }
            }
        }
    }

    $daily_opr = 0;
    $last15_opr = 100;
    $max_cy = 0;
    $max_key = 0;

    //If Stop time
    $query = "SELECT * FROM {$tblStops} WHERE graph_date='{$graph_date}' AND graph_shift='{$shift}' AND graph_zone='{$zone}'";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row) {
        $stop_time = $row->stop_time;
        if (strtotime($stop_time) > strtotime($startTime)) {
            $index = 0;
            foreach ($chartData as $key=>$chart) {
                if($chart['date'] > $stop_time) {
                    $index = $key;
                    break;
                }
            }

            if (!isset($chartData[$index - 1]['ay'])) {
                $index = count($chartData);
            }

            $stopData = array([
                "date" => $stop_time,
                "stop" => $chartData[$index - 1]['ay'] + 50,
            ], [
                "date" => $stop_time,
                "stop" => 0,
            ]);
            array_splice($chartData, $index, 1, $stopData);
            $chartData = array_slice($chartData, 0, $index + 2, true);

        }
    }

    foreach ($chartData as $key => $chart) {
        foreach ($chart as $index => $value) {
            if ($index == "cy" && ($value > $max_cy)) {
                $max_cy = $value;
                $max_key = $key;
            }
        }
    }

    $ay = 0;

    if(isset($chartData[$max_key]['ay']))
        $ay = $chartData[$max_key]['ay'];
    else {
        for($i = $max_key; $i<count($chartData); $i++) {
            if(isset($chartData[$i]['ay'])){
                $chartData[$max_key]['ay'] = $chartData[$i]['ay'];
                $ay = $chartData[$max_key]['ay'];
                break;
            }
        }
    }

    if ($ay > 0 && $max_cy > 0)
        $daily_opr = number_format(($max_cy / $ay) * 100, 1, '.', '');

    $last15_opr_index = floor($max_key - (15 * 60 / $opr_time));
    if ($last15_opr_index > 0) {
        if(!isset($chartData[$last15_opr_index]['ay'])){
            for($i=$last15_opr_index; $i>0; $i--){
                if(isset($chartData[$i]['ay'])){
                    $ay = $chartData[$i]['ay'];
                    break;
                }
            }
        } else {
            $ay = $chartData[$last15_opr_index]['ay'];
        }

        $diff_ay = $chartData[$max_key]['ay'] - $ay;
        $diff_cy = $chartData[$max_key]['cy'] - $chartData[$last15_opr_index]['cy'];
        if ($diff_ay > $diff_cy)
            $last15_opr = number_format(($diff_cy / $diff_ay) * 100, 1, '.', '');
    } else {
        $diff_ay = $chartData[$max_key]['ay'];
        $diff_cy = $max_cy;
        if ($diff_ay > $diff_cy)
            $last15_opr = number_format(($diff_cy / $diff_ay) * 100, 1, '.', '');
    }

    $graph_data['daily_opr'] = $daily_opr;
    $graph_data['last15_opr'] = $last15_opr;
    $graph_data['chartData'] = $chartData;

    $query = "SELECT MAX(value) as value FROM {$main_table} WHERE name = '{$amount_field}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}'";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if($row->value)
        $graph_data['build_amount'] = $row->value;
    else
        $graph_data['build_amount'] = 0;

    if($zone == "short_block")
        $graph_data['title'] = convert_date_string($graph_date).",  Short Block Graph";
    else
        $graph_data['title'] = convert_date_string($graph_date).",  Zone ".$zone." Graph";

    $g_data = json_encode($graph_data, true);

    //if we get history data from Andon table, we save graph data into history table and delete data from live table
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', '{$g_data}', 'graph')";
        $db->query($insert);
    }

    //Delete Double Fault
    $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime > '{$startTime}' AND fault_datetime < '{$endTime}'";
    $result = $db->query($query);
    while($row = mysqli_fetch_object($result)) {
        $check_query = "SELECT * FROM {$tblFaults} WHERE fault_datetime = '{$row->fault_datetime}' AND part_name = '{$row->part_name}' AND zone = '{$row->zone}' AND id != {$row->id}";
        $check_result = $db->query($check_query);
        $checks = mysqli_num_rows($check_result);
        if($checks > 0) {
            while($check_row = mysqli_fetch_object($check_result)) {
                $del = "DELETE FROM {$tblFaults} WHERE id = {$check_row->id}";
                $db->query($del);
            }
        }
    }
    return $g_data;
}

//Get Live Graph Data and Save History Graph Data
function get_live_all_zone($graph_date, $shift, $history = null)
{
    global $today, $tomorrow;
    global $tblAndon, $tblLive, $tblMainGraphHistory, $tblFaults, $db, $tblSettings;
    global $shift_settings, $opr_time, $current;
    global $global_machines;

    $graph_week = date('N', strtotime($graph_date));

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));

    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }


    //Planed Stop Time
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}'";
    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else{
        $string = file_get_contents("./config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }


    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];


    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    $timeDif = ceil((strtotime($endTime) - strtotime($startTime)) / $opr_time);

    $opr100 = 0;
    $opr96 = 0;
    $chartData = array();
    $newDate = $startTime;
    for ($i = 0; $i <= $timeDif; $i++) {
        // each time we add 46s
        $newDate = date("Y-m-d H:i:s", (strtotime(date($newDate)) + $opr_time));
        if ((strtotime($newDate) > strtotime($dummy_start1) && strtotime($newDate) < strtotime($dummy_end1)) ||
            (strtotime($newDate) > strtotime($dummy_start2) && strtotime($newDate) < strtotime($dummy_end2)) ||
            (strtotime($newDate) > strtotime($dummy_start3) && strtotime($newDate) < strtotime($dummy_end3)) ||
            (strtotime($newDate) > strtotime($firstBreakStart) && strtotime($newDate) < strtotime($firstBreakEnd)) ||
            (strtotime($newDate) > strtotime($secondBreakStart) && strtotime($newDate) < strtotime($secondBreakEnd)) ||
            (strtotime($newDate) > strtotime($thirdBreakStart) && strtotime($newDate) < strtotime($thirdBreakEnd)) ||
            (strtotime($newDate) > strtotime($fourthBreakStart) && strtotime($newDate) < strtotime($fourthBreakEnd))
        ) {
            array_push($chartData, [
                "date" => $newDate,
                //"ay" => $opr100,
                //"by" => $opr96,
            ]);
        } else {
            $opr100++;
            $opr96 = floor($opr100 * 0.97);
            array_push($chartData, [
                "date" => $newDate,
                //"ay" => $opr100,
                //"by" => $opr96,
            ]);
        }
    }

    $amount_fields = array(
        'a' => get_setting('all_live_graph_100', 'global'),
        'b' => get_setting('all_live_graph_97', 'global'),
        'd' => 'ZR_Assembly.Andon.R_Total_CountZR',
        'c' => 'ZR_Assembly.Andon.stocktags.ZonecBuild',
        'ab' => 'ZR_Assembly.Andon.stocktags.A&B',
        'auto'=> 'ZR_Assembly.Andon.stocktags.AUTOZONE',
        'cold' => 'ZR_Assembly.Andon.R_Total_CountCT'
    );


    if($endTime > $current) {
        $endTime = $current;
    }

    foreach($amount_fields as $key => $amount_field) {
        $query = "SELECT * FROM {$main_table} WHERE name='{$amount_field}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC ";
        $result = $db->query($query);
        while ($row = mysqli_fetch_array($result)) {
            $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $opr_time);
            if($key == 'a')
                $chartData[$index]['ay'] = $row['value'];
            if($key == 'b')
                $chartData[$index]['by'] = $row['value'];
            if($key == 'd')
                $chartData[$index]['dy'] = $row['value'];
            if($key == 'c')
                $chartData[$index]['cy'] = $row['value'];
            if($key == 'ab')
                $chartData[$index]['aby'] = $row['value'];
            if($key == 'cold')
                $chartData[$index]['cold'] = $row['value'];
            if($key == 'auto')
                $chartData[$index]['auto'] = $row['value'];
        }
    }

    $index = 0;
    $errors = array();

    for($i=21; $i<27; $i++) {
        $tag_name = "ZR_Assembly.Andon.zdstoptime".$i;
        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    //$index = 0;
    for($i=18; $i<21; $i++) {

        $tag_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$i."REDTIME";

        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    //$index = 0;
    for($i=1; $i<18; $i++) {

        $tag_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$i."-RED-TIME";

        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    foreach($global_machines as $machine) {

        $t_string = $machine['name'];
        if($t_string != "") {
            $query = "SELECT * FROM {$main_table} WHERE name = '{$t_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
            $result = $db->query($query);

            $last_time = 0;
            $tmp_timestamp = $startTime;
            while($row = mysqli_fetch_object($result)) {
                if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                    $index ++;
                    $stop_time = $row->value - $last_time;
                    $last_time = $row->value;

                    $errors[$index]['date'] = $row->timestamp;
                    $errors[$index][$t_string] = $stop_time;
                    $errors[$index]['type'] = 'machine_fault';
                } else {
                    $stop_time = $row->value - $last_time;
                    $errors[$index][$t_string] += $stop_time;
                    $last_time = $row->value;
                }

                $tmp_timestamp = $row->timestamp;
            }
        }


    }

    // Make FW Fault List
    $tag_names = array(
        'd' => 'ZR_Assembly.Andon.ZoneD_fullwork_time',
        'c' => 'ZR_Assembly.Andon.ZONEC.ZONECFULLWORKTIME',
        'ab' => 'ZR_Assembly.Andon.A&B.ZONE-A/B-FULLWORK-TIME',

    );

    foreach($tag_names as $tag_name) {
        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        //$index = 0;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'fw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }


    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    ///NO Work And SPS
    ///
    //$index = 0;
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZoneD_nowork_time' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";

    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.ZoneD_nowork'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';

        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.ZoneD_nowork'] += $stop_time;
            $last_time = $row->value;
        }

        $tmp_timestamp = $row->timestamp;
    }


    //No work SPS time
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.zonednoworkspstime' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    //$index = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.zonednoworkspstime'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';
        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.zonednoworkspstime'] += $stop_time;
            $last_time = $row->value;
        }
        $tmp_timestamp = $row->timestamp;
    }

    //$index = 0;
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';

        } else {
            $stop_time = $row->value - $last_time;
            if(!isset($errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME']))
                $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] = 0;
            $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] += $stop_time;
            $last_time = $row->value;
        }

        $tmp_timestamp = $row->timestamp;
    }

    //$index = 0;
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';

        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] += $stop_time;
            $last_time = $row->value;
        }
        $tmp_timestamp = $row->timestamp;
    }


    //Insert errors in Chart Data
    foreach ($errors as $key => $error) {
        if ($key > 0) {
            $errorDatetime = $error['date'];
            $errorTotalTime = 0;
            $errorText = "";
            $errorType = $error['type'];

            foreach ($error as $k => $value) {
                if ($k != "date" && $k!= "type") {
                    $errorTotalTime += $value;
                    $errorText .= "<br/>" . $k;

                    $sql = "SELECT * FROM {$tblFaults} WHERE fault_datetime = '{$error['date']}' AND zone='all' AND part_name='{$k}' limit 1";
                    $res = $db->query($sql);
                    $count = mysqli_num_rows($res);
                    if ($count == 0) {
                        if($value > 0) {
                            $insert = "INSERT INTO {$tblFaults} (fault_datetime, part_name, stop_time, reason, description, graph_date, shift, fault_type, zone) 
                                        VALUES ('{$error['date']}', '{$k}', '{$value}', '', '', '{$graph_date}', '{$shift}', '{$errorType}', 'all')";
                            $db->query($insert);
                        }
                    } else {
                        $row = mysqli_fetch_object($res);
                        if($value > 0){
                            $update = "UPDATE {$tblFaults} SET stop_time = {$value} WHERE id = {$row->id}";
                            $db->query($update);
                        }

                    }
                }
            }

            foreach ($chartData as $index => $chart) {
                if ($chart['date'] == $errorDatetime) {
                    $chartData[$index]['error'] = $errorText;
                    break;
                } else if ($chart['date'] > $errorDatetime) {

                    if (isset($chart['dy'])) {
                        $errorData = array([
                            "date" => $errorDatetime,
                            "dy" => $chart['dy'],
                            "error" => $errorText
                        ]);
                    } else {
                        $errorData = array([
                            "date" => $errorDatetime,
                            "error" => $errorText
                        ]);
                    }

                    array_splice($chartData, $index, 0, $errorData);
                    break;
                }
            }
        }
    }

    $graph_data['chartData'] = $chartData;

    $g_data = json_encode($graph_data, true);

    //if we get history data from Andon table, we save graph data into history table and delete data from live table
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '', '{$g_data}', 'all_zone')";
        $db->query($insert);
    }

    return $g_data;
}

function get_live_all_zone_report($graph_date, $shift, $history = null)
{
    global $today, $tomorrow;
    global $tblAndon, $tblLive, $tblMainGraphHistory, $tblFaults, $db, $tblSettings;
    global $shift_settings, $opr_time, $current, $global_machines;

    $graph_week = date('N', strtotime($graph_date));

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }


    //Planed Stop Time
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}'";
    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else{
        $string = file_get_contents("./config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }


    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];


    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    $timeDif = ceil((strtotime($endTime) - strtotime($startTime)) / $opr_time);

    $opr100 = 0;
    $opr96 = 0;
    $chartData = array();
    $newDate = $startTime;
    for ($i = 0; $i <= $timeDif; $i++) {
        // each time we add 46s
        $newDate = date("Y-m-d H:i:s", (strtotime(date($newDate)) + $opr_time));
        if ((strtotime($newDate) > strtotime($dummy_start1) && strtotime($newDate) < strtotime($dummy_end1)) ||
            (strtotime($newDate) > strtotime($dummy_start2) && strtotime($newDate) < strtotime($dummy_end2)) ||
            (strtotime($newDate) > strtotime($dummy_start3) && strtotime($newDate) < strtotime($dummy_end3)) ||
            (strtotime($newDate) > strtotime($firstBreakStart) && strtotime($newDate) < strtotime($firstBreakEnd)) ||
            (strtotime($newDate) > strtotime($secondBreakStart) && strtotime($newDate) < strtotime($secondBreakEnd)) ||
            (strtotime($newDate) > strtotime($thirdBreakStart) && strtotime($newDate) < strtotime($thirdBreakEnd)) ||
            (strtotime($newDate) > strtotime($fourthBreakStart) && strtotime($newDate) < strtotime($fourthBreakEnd))
        ) {
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100,
                "by" => $opr96,
            ]);
        } else {
            $opr100++;
            $opr96 = floor($opr100 * 0.97);
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100,
                "by" => $opr96,
            ]);
        }
    }

    $amount_fields = array(
        'd' => 'ZR_Assembly.Andon.R_Total_CountZR',
        'c' => 'ZR_Assembly.Andon.stocktags.ZonecBuild',
        'ab' => 'ZR_Assembly.Andon.stocktags.A&B',
        'auto'=> 'ZR_Assembly.Andon.stocktags.AUTOZONE',
    );


    if($endTime > $current) {
        $endTime = $current;
    }

    foreach($amount_fields as $key => $amount_field) {
        $query = "SELECT * FROM {$main_table} WHERE name='{$amount_field}' AND timestamp > '{$startTime}' AND timestamp < '{$endTime}' ORDER BY timestamp ASC ";
        $result = $db->query($query);
        while ($row = mysqli_fetch_array($result)) {
            $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $opr_time);
            if($key == 'd')
                $chartData[$index]['dy'] = $row['value'];
            if($key == 'c')
                $chartData[$index]['cy'] = $row['value'];
            if($key == 'ab')
                $chartData[$index]['aby'] = $row['value'];
            if($key == 'auto')
                $chartData[$index]['auto'] = $row['value'];
        }
    }

    $index = 0;
    $errors = array();

    for($i=21; $i<27; $i++) {
        $tag_name = "ZR_Assembly.Andon.zdstoptime".$i;
        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    //$index = 0;
    for($i=18; $i<21; $i++) {

        $tag_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$i."REDTIME";

        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    //$index = 0;
    for($i=1; $i<18; $i++) {

        $tag_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$i."-RED-TIME";

        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    //$machines = "EMZY0102,EMAM0081,EMTS0069,EMZY0054,EMAM0078,EMZY0194,EMAM0079,EMZK0098,EMZY0101,EMAM0080,EMAM0086,EMAM0085,EMAM0082,EMAM0083,CUMZY28569";

    //$g_machines = explode(',', $machines);

    //$index = 0;

    foreach($global_machines as $machine) {

        $t_string = $machine['name'];

        $query = "SELECT * FROM {$main_table} WHERE name = '{$t_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);

        $last_time = 0;
        $tmp_timestamp = $startTime;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$t_string] = $stop_time;
                $errors[$index]['type'] = 'machine_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$t_string] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }

    // Make FW Fault List
    $tag_names = array(
        'd' => 'ZR_Assembly.Andon.ZoneD_fullwork_time',
        'c' => 'ZR_Assembly.Andon.ZONEC.ZONECFULLWORKTIME',
        'ab' => 'ZR_Assembly.Andon.A&B.ZONE-A/B-FULLWORK-TIME',

    );

    foreach($tag_names as $tag_name) {
        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        //$index = 0;
        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;
                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index][$tag_name] = $stop_time;
                $errors[$index]['type'] = 'fw_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index][$tag_name] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }
    }


    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    ///NO Work And SPS
    ///
    //$index = 0;
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZoneD_nowork_time' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";

    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.ZoneD_nowork'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';

        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.ZoneD_nowork'] += $stop_time;
            $last_time = $row->value;
        }

        $tmp_timestamp = $row->timestamp;
    }


    //No work SPS time
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.zonednoworkspstime' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    //$index = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.zonednoworkspstime'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';
        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.zonednoworkspstime'] += $stop_time;
            $last_time = $row->value;
        }
        $tmp_timestamp = $row->timestamp;
    }

    //$index = 0;
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';

        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME'] += $stop_time;
            $last_time = $row->value;
        }

        $tmp_timestamp = $row->timestamp;
    }

    //$index = 0;
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while($row = mysqli_fetch_object($result)) {
        if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
            $index ++;
            $stop_time = $row->value - $last_time;
            $last_time = $row->value;

            $errors[$index]['date'] = $row->timestamp;
            $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] = $stop_time;
            $errors[$index]['type'] = 'nw_fault';

        } else {
            $stop_time = $row->value - $last_time;
            $errors[$index]['ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME'] += $stop_time;
            $last_time = $row->value;
        }
        $tmp_timestamp = $row->timestamp;
    }


    //Insert errors in Chart Data
    foreach ($errors as $key => $error) {
        if ($key > 0) {
            $errorDatetime = $error['date'];
            $errorTotalTime = 0;
            $errorText = "";
            $errorType = $error['type'];

            foreach ($error as $k => $value) {
                if ($k != "date" && $k!= "type") {
                    $errorTotalTime += $value;
                    $errorText .= $k;

                    $sql = "SELECT * FROM {$tblFaults} WHERE fault_datetime = '{$error['date']}' AND zone='all' AND part_name='{$k}' limit 1";
                    $res = $db->query($sql);
                    $count = mysqli_num_rows($res);
                    if ($count == 0) {
                        if($value > 0) {
                            $insert = "INSERT INTO {$tblFaults} (fault_datetime, part_name, stop_time, reason, description, graph_date, shift, fault_type, zone) 
                                        VALUES ('{$error['date']}', '{$k}', '{$value}', '', '', '{$graph_date}', '{$shift}', '{$errorType}', 'all')";
                            $db->query($insert);
                        }
                    } else {
                        $row = mysqli_fetch_object($res);
                        if($value > 0){
                            $update = "UPDATE {$tblFaults} SET stop_time = {$value} WHERE id = {$row->id}";
                            $db->query($update);
                        }

                    }
                }
            }

            foreach ($chartData as $index => $chart) {
                if ($chart['date'] == $errorDatetime) {
                    $chartData[$index]['error'] = $errorText;
                    break;
                } else if ($chart['date'] > $errorDatetime) {

                    if (isset($chart['dy'])) {
                        $errorData = array([
                            "date" => $errorDatetime,
                            "dy" => $chart['dy'],
                            "error" => $errorText
                        ]);
                    } else {
                        $errorData = array([
                            "date" => $errorDatetime,
                            "error" => $errorText
                        ]);
                    }

                    array_splice($chartData, $index, 0, $errorData);
                    break;
                }
            }
        }
    }

    $graph_data['chartData'] = $chartData;

    $g_data = json_encode($graph_data, true);

    //if we get history data from Andon table, we save graph data into history table and delete data from live table
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '', '{$g_data}', 'report_graph')";
        $db->query($insert);
    }

    return $g_data;
}

//Get Boxes Data
function get_faults_box($date, $shift, $zone)
{
    global $shift_settings, $db, $tblAndon, $tblLive, $current;

    if ($shift == "shift1") {
        $query_date = $date . " " . $shift_settings['days']['end'];
        $query_start_date = $date . " " . $shift_settings['days']['start'];
    } else {
        $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($date)));
        $day_of_the_week = date('N', strtotime($date));
        if ($day_of_the_week == 5) {
            $query_date = $afterDay . " " . $shift_settings['fnight']['end'];
            $query_start_date = $date . " " . $shift_settings['fnight']['start'];
        } else {
            $query_date = $afterDay . " " . $shift_settings['night']['end'];
            $query_start_date = $date . " " . $shift_settings['night']['start'];
        }
    }

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($query_start_date) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }

    if ($zone == "c") {
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZONEC.ZONECMACHINETIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime = $row->value;
        else
            $tolTime = 0;

    } else if ($zone == "d") {
        $query = "SELECT * FROM {$main_table} WHERE `name` = 'ZR_Assembly.Andon.R_Total_LinestopZR' AND `timestamp` > '{$query_start_date}' AND `timestamp` < '{$query_date}' ORDER BY `timestamp` DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime = $row->value * 60;
        else
            $tolTime = 0;
    } else if ($zone == "a&b") { //A&B
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-A-MACHINE-TIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime = $row->value;
        else
            $tolTime = 0;

        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-B-MACHINE-TIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' GROUP BY timestamp DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime += $row->value;
    } else { //Short Block
        $query = "SELECT * FROM {$main_table} WHERE `name` = 'SHORT_BLOCK_LinestopZR' AND `timestamp` > '{$query_start_date}' AND `timestamp` < '{$query_date}' ORDER BY `timestamp` DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime = $row->value * 60;
        else
            $tolTime = 0;
    }

    return $tolTime;
}

function get_all_faults_box($date, $shift)
{
    global $shift_settings, $db, $tblAndon, $tblLive, $current;

    if ($shift == "shift1") {
        $query_date = $date . " " . $shift_settings['days']['end'];
        $query_start_date = $date . " " . $shift_settings['days']['start'];
    } else {
        $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($date)));
        $day_of_the_week = date('N', strtotime($date));
        if ($day_of_the_week == 5) {
            $query_date = $afterDay . " " . $shift_settings['fnight']['end'];
            $query_start_date = $date . " " . $shift_settings['fnight']['start'];
        } else {
            $query_date = $afterDay . " " . $shift_settings['night']['end'];
            $query_start_date = $date . " " . $shift_settings['night']['start'];
        }
    }


    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($query_start_date) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }

    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZONEC.ZONECMACHINETIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row)
        $tolTime = $row->value;
    else
        $tolTime = 0;

    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.R_Total_LinestopZR' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row)
        $tolTime += $row->value * 60;


    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-A-MACHINE-TIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row)
        $tolTime += $row->value;

    return $tolTime;
}

function get_all_faults_box_report($date, $shift, $zones)
{
    global $shift_settings, $db, $tblAndon, $tblLive, $current;

    $g_zones = explode( ",", $zones);


    if ($shift == "shift1") {
        $query_date = $date . " " . $shift_settings['days']['end'];
        $query_start_date = $date . " " . $shift_settings['days']['start'];
    } else {
        $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($date)));
        $day_of_the_week = date('N', strtotime($date));
        if ($day_of_the_week == 5) {
            $query_date = $afterDay . " " . $shift_settings['fnight']['end'];
            $query_start_date = $date . " " . $shift_settings['fnight']['start'];
        } else {
            $query_date = $afterDay . " " . $shift_settings['night']['end'];
            $query_start_date = $date . " " . $shift_settings['night']['start'];
        }
    }


    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($query_start_date) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }

    $tolTime = 0;

    if(in_array("c", $g_zones)){
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZONEC.ZONECMACHINETIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime = $row->value;
    }

    if(in_array("d", $g_zones)) {
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.R_Total_LinestopZR' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime += $row->value * 60;
    }

    if(in_array("a&b", $g_zones)) {
        $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.A&B.ZONE-A-MACHINE-TIME' AND TIMESTAMP > '{$query_start_date}' AND TIMESTAMP < '{$query_date}' ORDER BY timestamp DESC limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if ($row)
            $tolTime += $row->value;
    }
    return $tolTime;
}

//Get Error List
function get_error_list($graph_date, $shift, $zone)
{

    global $own_fault_amount, $fw_fault_amount, $nw_fault_amount, $machine_fault_amount;
    global $tblFaults, $tblChangePoint, $db, $tblSettings;

    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<button class='btn btn-primary mf_add_button' style='margin-bottom: 10px;'>Add Change Point</button>";

    //Change Point
    $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' AND g_shift = '{$shift}' AND g_zone='{$zone}' ORDER BY reg_datetime DESC";
    $result = $db->query($query);
    $count = mysqli_num_rows($result);

    echo "<h4>Change Point</h4>";
    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>CP</th><th>Start Eng No</th><th>What</th><th>Who</th><th>Finish ENG No</th><th>Other Info</th><th></th></tr>";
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
            echo "<td><button class='btn btn-primary btn-xs cp-edit' data-cp='".$row->id."'>Edit</button>&nbsp;&nbsp;<button class='btn btn-danger btn-xs cp-delete' data-cp='".$row->id."'>Delete</button></td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='8'>No Data</td></tr>";
    }
    echo "</table>";
    echo "</div>";

    //Get FW Faults

    check_error_list($graph_date, $shift, $zone, "fw");
    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
    $result = $db->query($query);
    $count = mysqli_num_rows($result);
    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<h4>FW Fault List</h4>";
    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
    $total = 0;
    if ($count > 0) {
        while ($row = mysqli_fetch_object($result)) {
            if ($row->stop_time > $fw_fault_amount && $row->reason == "") {
                echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='fw_fault'>";
            } else {
                echo "<tr>";
            }
            echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
            echo "<td class='f_part'>" . $row->part_name . "</td>";
            echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
            if ($row->stop_time > $fw_fault_amount) {
                echo "<td style='width: 13%'>";
                echo "<select class='form-control' id='reason" . $row->id . "'>";
                echo "<option disabled selected>[REASON]</option>";
                if($zone != 'a&b')
                    $set_zone = $zone;
                else
                    $set_zone = "ab";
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
                        echo "<td style='width: 10%'><input name='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                        echo "<td style='width: 10%'>";
                        echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                        echo "<option selected>[ACTION TAKE]</option>";
                        read_faults_options($set_zone, 'action_take');
                        echo "</select>";
                        echo "</td>";

                    }

                } else{
                    echo "<td style='width: 10%'><input name='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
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
            $total += $row->stop_time;
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='7'>No faults</td></tr>";
    }

    echo "</table>";
    echo "<input type='hidden' id='hidden_fw_faults_count' value='" . $count . "'>";
    echo "<input type='hidden' id='hidden_fw_faults_time' value='" . $total . "'>";
    echo "</div>";


    //NW + SPS
    check_error_list($graph_date, $shift, $zone, "nw_sps");

    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
    $result = $db->query($query);
    $count = mysqli_num_rows($result);
    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<h4>No Work(+ SPS) Fault List</h4>";
    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='4'>Reason</th></tr>";
    $total = 0;
    if ($count > 0) {
        while ($row = mysqli_fetch_object($result)) {
            if($row->stop_time > 0) {
                if ($row->stop_time > $nw_fault_amount && $row->reason == "") {
                    echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='nw_fault'>";
                } else {
                    echo "<tr>";
                };
                echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                echo "<td class='f_part'>" . $row->part_name . "</td>";
                echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                if ($row->stop_time > $nw_fault_amount) {
                    echo "<td style='width: 13%'>";
                    echo "<select class='form-control' id='reason" . $row->id . "'>";
                    echo "<option disabled selected>[REASON]</option>";
                    if($zone != 'a&b')
                        $set_zone = $zone;
                    else
                        $set_zone = "ab";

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
                            echo "<td style='width: 10%'><input name='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
                            echo "<td style='width: 10%'>";
                            echo "<select class='form-control' name='action_taken_" . $row->id . "'>";
                            echo "<option selected>[ACTION TAKE]</option>";
                            read_faults_options($set_zone, 'action_take');
                            echo "</select>";
                            echo "</td>";
                        }

                    } else{
                        echo "<td style='width: 10%'><input name='description" . $row->id . "' type='text' class='form-control' value='' placeholder='Description'></td>";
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

                $total += $row->stop_time;
                echo "</tr>";
            }

        }
    } else {
        echo "<tr><td colspan='7'>No faults</td></tr>";
    }

    echo "</table>";
    echo "<input type='hidden' id='hidden_nw_faults_count' value='" . $count . "'>";
    echo "<input type='hidden' id='hidden_nw_faults_time' value='" . $total . "'>";
    echo "</div>";

    //===============Own Fault List
    check_error_list($graph_date, $shift, $zone, "own");
    if($zone != 'a&b'){
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC";
    } else{
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND ( fault_type ='man_fault' OR fault_type = 'machine_fault') AND zone='{$zone}' ORDER BY fault_datetime DESC";
    }

    $result = $db->query($query);
    $count = mysqli_num_rows($result);
    echo "<div class='col-md-12' style='padding: 10px'>";
    if($zone != 'a&b') {
        echo "<h4>Own Fault List</h4>";
    } else {
        echo "<h4>Own & Machine Fault List</h4>";
    }

    if($zone != 'a&b')
        $set_zone = $zone;
    else
        $set_zone = "ab";

    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th><th colspan='7'>Reason</th></tr>";
    $own_total = 0;
    $own_count = 0;
    $machine_total = 0;
    $machine_count = 0;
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
                    echo "<td style='width: 13%'>";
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
                    echo "<a style='cursor: pointer; color: #f00;font-size:16px;'  class='copy-down' data-copy='".$row->id."'><i class='fa fa-toggle-down'></i></a>";
                    echo "</td>";
                } else {
                    echo "<td colspan='7'></td>";
                }
                echo "</tr>";
                $machine_total += $row->stop_time;
                $machine_count ++;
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
                    echo "<td style='width: 13%'>";
                    echo "<select class='form-control' id='reason" . $row->id . "'>";
                    echo "<option disabled selected>[REASON]</option>";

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
                    echo "<a style='cursor: pointer; color: #f00;font-size:16px;'  class='copy-down' data-copy='".$row->id."'><i class='fa fa-toggle-down'></i></a>";
                    echo "</td>";
                } else{
                    echo "<td colspan='7'></td>";
                }

                echo "</tr>";
                if($row->part_name != 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME' && $row->part_name != 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME' && $row->part_name != 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME') {
                    $own_total += $row->stop_time;
                    $own_count ++;
                }

            }
        }
    } else {
        echo "<tr><td colspan='9'>No faults</td></tr>";
    }
    echo "</table>";
    echo "<input type='hidden' id='hidden_man_faults_count' value='" . $own_count . "'>";
    echo "<input type='hidden' id='hidden_man_faults_time' value='" . $own_total . "'>";
    echo "<input type='hidden' id='hidden_machine_fault_count' value='" . $machine_count . "'>";
    echo "<input type='hidden' id='hidden_machine_fault_time' value='" . $machine_total . "'>";
    echo "</div>";
}

function get_all_error_list($graph_date, $shift)
{

    global $own_fault_amount, $fw_fault_amount, $nw_fault_amount, $machine_fault_amount;
    global $tblFaults, $db;

    //===============Own Fault List
    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone = 'all' ORDER BY fault_datetime DESC";
    $result = $db->query($query);
    $count = mysqli_num_rows($result);
    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<h4>Own Fault List</h4>";

    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
    $total = 0;
    if ($count > 0) {
        while ($row = mysqli_fetch_object($result)) {
            if ($row->stop_time > $own_fault_amount && $row->reason == "") {
                echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='man_fault'>";
            } else {
                echo "<tr>";
            }
            echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
            echo "<td class='f_part'>" . $row->part_name . "</td>";
            echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

            echo "</tr>";
            $total += $row->stop_time;
        }
    } else {
        echo "<tr><td colspan='3'>No faults</td></tr>";
    }
    echo "</table>";
    echo "<input type='hidden' id='hidden_man_faults_count' value='" . $count . "'>";
    echo "<input type='hidden' id='hidden_man_faults_time' value='" . $total . "'>";
    echo "</div>";


    //Get FW Faults
    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone = 'all' ORDER BY fault_datetime DESC";
    $result = $db->query($query);
    $count = mysqli_num_rows($result);
    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<h4>FW Fault List</h4>";
    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
    $total = 0;
    if ($count > 0) {
        while ($row = mysqli_fetch_object($result)) {
            if ($row->stop_time > $fw_fault_amount && $row->reason == "") {
                echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='fw_fault'>";
            } else {
                echo "<tr>";
            }
            echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
            echo "<td class='f_part'>" . $row->part_name . "</td>";
            echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
            $total += $row->stop_time;
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='3'>No faults</td></tr>";
    }

    echo "</table>";
    echo "<input type='hidden' id='hidden_fw_faults_count' value='" . $count . "'>";
    echo "<input type='hidden' id='hidden_fw_faults_time' value='" . $total . "'>";
    echo "</div>";


    //NW + SPS
    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone = 'all' ORDER BY fault_datetime DESC";
    $result = $db->query($query);
    $count = mysqli_num_rows($result);
    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<h4>No Work(+ SPS) Fault List</h4>";
    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
    $total = 0;
    if ($count > 0) {
        while ($row = mysqli_fetch_object($result)) {
            if($row->stop_time > 0) {
                if ($row->stop_time > $nw_fault_amount && $row->reason == "") {
                    echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='nw_fault'>";
                } else {
                    echo "<tr>";
                };
                echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                echo "<td class='f_part'>" . $row->part_name . "</td>";
                echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                $total += $row->stop_time;
                echo "</tr>";
            }

        }
    } else {
        echo "<tr><td colspan='3'>No faults</td></tr>";
    }

    echo "</table>";
    echo "<input type='hidden' id='hidden_nw_faults_count' value='" . $count . "'>";
    echo "<input type='hidden' id='hidden_nw_faults_time' value='" . $total . "'>";
    echo "</div>";

}

function get_all_error_list_report($graph_date, $shift, $faults, $zone, $all_zone=null)
{

    global $own_fault_amount, $fw_fault_amount, $nw_fault_amount;
    global $tblFaults, $db;
    global $shift_settings, $today, $tomorrow;

    $graph_week = date('N', strtotime($graph_date));

    //Get Break Time
    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    if($all_zone != null){
        if(in_array("nw", $faults)){
            //NW + SPS
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone IN ('a&b', 'c', 'd', 'auto') ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>No Work(+ SPS) Fault List</h4>";
            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > 0) {
                        if ($row->stop_time > $nw_fault_amount) {
                            echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            $fault_datetime = $row->fault_datetime;
                            if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                                ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                                ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                                ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                                echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                            } else {
                                echo "<tr>";
                            }
                        };
                        echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                        echo "<td class='f_part'>" . $row->part_name . "</td>";
                        echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                        $total += $row->stop_time;
                        echo "</tr>";
                    }

                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }

            echo "</table>";
            echo "</div>";
        }

        if(in_array("fw", $faults)){
            //Get FW Faults
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone IN ('a&b', 'c', 'd', 'auto') ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>FW Fault List</h4>";
            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > $fw_fault_amount) {
                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='fw_fault'>";
                    } else {
                        $fault_datetime = $row->fault_datetime;
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            echo "<tr>";
                        }
                    }
                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                    $total += $row->stop_time;
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }

            echo "</table>";
            echo "</div>";
        }

        if(in_array("own", $faults)){
            //===============Own Fault List
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone IN ('a&b', 'c', 'd', 'auto') ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>Own Fault List</h4>";

            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > $own_fault_amount) {
                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='".$row->id."' data-fault_type='man_fault'>";
                    } else {
                        $fault_datetime = $row->fault_datetime;
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            echo "<tr>";
                        }
                    }
                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                    echo "</tr>";
                    $total += $row->stop_time;
                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }
            echo "</table>";
            echo "</div>";
        }

        if(in_array("other", $faults)) {
            //Other
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'machine_fault' AND zone IN ('a&b', 'c', 'd', 'auto') ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>Machine Fault List</h4>";
            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > $nw_fault_amount) {
                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                    } else {
                        $fault_datetime = $row->fault_datetime;
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            echo "<tr>";
                        }
                    }
                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                    $total += $row->stop_time;
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }

            echo "</table>";
            echo "</div>";
        }

    } else{
        if(in_array("nw", $faults)){
            //NW + SPS
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>No Work(+ SPS) Fault List</h4>";
            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > 0) {
                        if ($row->stop_time > $nw_fault_amount) {
                            echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            $fault_datetime = $row->fault_datetime;
                            if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                                ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                                ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                                ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                                echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                            } else {
                                echo "<tr>";
                            }
                        }
                        echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                        echo "<td class='f_part'>" . $row->part_name . "</td>";
                        echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                        $total += $row->stop_time;
                        echo "</tr>";
                    }

                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }

            echo "</table>";
            echo "</div>";
        }

        if(in_array("fw", $faults)){
            //Get FW Faults
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>FW Fault List</h4>";
            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > $nw_fault_amount) {
                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                    } else {
                        $fault_datetime = $row->fault_datetime;
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            echo "<tr>";
                        }
                    }
                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";
                    $total += $row->stop_time;
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }

            echo "</table>";
            echo "</div>";
        }

        if(in_array("own", $faults)){
            //===============Own Fault List
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>Own Fault List</h4>";

            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > $nw_fault_amount) {
                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                    } else {
                        $fault_datetime = $row->fault_datetime;
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            echo "<tr>";
                        }
                    }
                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                    echo "</tr>";
                    $total += $row->stop_time;
                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }
            echo "</table>";
            echo "</div>";
        }

        if(in_array("other", $faults)) {
            //Other
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'machine_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            echo "<div class='col-md-12' style='padding: 10px'>";
            echo "<h4>Machine Fault List</h4>";
            echo "<table class='table-bordered table table-stripped'>";
            echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>Fault</th><th>Time</th></tr>";
            $total = 0;
            if ($count > 0) {
                while ($row = mysqli_fetch_object($result)) {
                    if ($row->stop_time > $nw_fault_amount) {
                        echo "<tr style='background-color: #fedbdb;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                    } else {
                        $fault_datetime = $row->fault_datetime;
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;' class='amount-over' data-fault='" . $row->id . "' data-fault_type='nw_fault'>";
                        } else {
                            echo "<tr>";
                        }
                    }
                    echo "<td class='f_date'>" . date('d-m-Y H:i:s', strtotime($row->fault_datetime)) . "</td>";
                    echo "<td class='f_part'>" . $row->part_name . "</td>";
                    echo "<td class='f_time'>" . $row->stop_time . " seconds</td>";

                    $total += $row->stop_time;
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='3'>No faults</td></tr>";
            }

            echo "</table>";
            echo "</div>";
        }
    }

}

//=================No Work + SPS Page=========================
function get_nw_sps_data($graph_date, $shift, $zone, $history = null)
{
    global $tblFaults, $db, $tblMainGraphHistory, $tblAndon, $tblLive, $current, $tblSettings;

    $data = array();

    if ($zone == "d") {
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.ZoneD_nowork' AND fault_type='nw_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $nw_count = mysqli_num_rows($result);

        $nw_time = 0;
        while ($row = mysqli_fetch_object($result)) {
            $nw_time += $row->stop_time;
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zonednoworkspstime' AND fault_type='nw_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $sps_count = mysqli_num_rows($result);

        $sps_time = 0;
        while ($row = mysqli_fetch_object($result)) {
            if($row->stop_time > 0)
                $sps_time += $row->stop_time;
        }
        $data['nw_count'] = $nw_count;
        $data['nw_time'] = $nw_time;
        $data['sps_count'] = $sps_count;
        $data['sps_time'] = $sps_time;
    } else {
        if ($zone == "c") {
            $part_name = 'ZR_Assembly.Andon.ZONEC.ZONECNOWORKTIME';
        } else { //AB
            $part_name = 'ZR_Assembly.Andon.A&B.ZONE-A/B-NOWORK-TIME';
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='{$part_name}' AND fault_type='nw_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $nw_count = mysqli_num_rows($result);

        $nw_time = 0;
        while ($row = mysqli_fetch_object($result)) {
            $nw_time += $row->stop_time;
        }

        $data['nw_count'] = $nw_count;
        $data['nw_time'] = $nw_time;
    }

    $data['options'] = array();
    $reason_count = 0;
    $reason_time = 0;

    //Fault kind data
    if($zone == 'a&b') {
        $setting_zone = 'ab';
    }
    else {
        $setting_zone = $zone;
    }
    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $set_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'nw_fault' AND set_zone = '{$setting_zone}'";
    $set_result = $db->query($set_query);
    while ($setting = mysqli_fetch_object($set_result)) {
        $option = $setting->set_value;
        $time_tag = $setting->set_shift;
        $count_tag = $setting->other;
        $option_time = 0;
        $option_count = 0;

        if(!empty($time_tag)) {
            $query = "SELECT * FROM `{$mainTable}` WHERE `timestamp` >= '{$startTime}' AND `timestamp` <= '{$endTime}' AND `name` = '{$time_tag}' ORDER BY `timestamp` DESC LIMIT 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if($count > 0) {
                $row = mysqli_fetch_object($result);
                $option_time = $row->value;
            }
        }

        if(!empty($count_tag)) {
            $query = "SELECT * FROM `{$mainTable}` WHERE `timestamp` >= '{$startTime}' AND `timestamp` <= '{$endTime}' AND `name` = '{$count_tag}' ORDER BY `timestamp` DESC LIMIT 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if($count > 0) {
                $row = mysqli_fetch_object($result);
                $option_count = $row->value;
            }
        }

        $op_data = [
            'name' => $option,
            'count' => $option_count,
            'time' => $option_time,
            'color' => '#ff0000'
        ];
        $reason_count += $option_count;
        $reason_time += $option_time;
        array_push($data['options'], $op_data);
    }

    $g_data = json_encode($data);

    //Save History
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', '{$g_data}', 'nw_sps')";
        $db->query($insert);
    }

    return $g_data;
}

//=================FW Page=========================
function get_fw_data($graph_date, $shift, $zone, $history = null)
{
    global $tblFaults, $db, $tblMainGraphHistory, $tblSettings, $tblAndon, $tblLive, $current;

    $data = array();

    check_error_list($graph_date, $shift, $zone, 'fw');

    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type='fw_fault' AND zone='{$zone}'";
    $result = $db->query($query);
    $fw_count = mysqli_num_rows($result);

    $fw_time = 0;
    while ($row = mysqli_fetch_object($result)) {
        $fw_time += $row->stop_time;
    }

    $data['fw_count'] = $fw_count;
    $data['fw_time'] = $fw_time;

    $data['options'] = array();
    $reason_count = 0;
    $reason_time = 0;

    //Fault kind data
    if($zone == 'a&b') {
        $setting_zone = 'ab';
    }
    else {
        $setting_zone = $zone;
    }

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }


    $set_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'fw_fault' AND set_zone = '{$setting_zone}'";
    $set_result = $db->query($set_query);
    while ($setting = mysqli_fetch_object($set_result)) {
        $option = $setting->set_value;
        $time_tag = $setting->set_shift;
        $count_tag = $setting->other;
        $option_time = 0;
        $option_count = 0;

        if(!empty($time_tag)) {
            $query = "SELECT * FROM `{$mainTable}` WHERE `timestamp` >= '{$startTime}' AND `timestamp` <= '{$endTime}' AND `name` = '{$time_tag}' ORDER BY `timestamp` DESC LIMIT 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if($count > 0) {
                $row = mysqli_fetch_object($result);
                $option_time = $row->value;
            }
        }

        if(!empty($count_tag)) {
            $query = "SELECT * FROM `{$mainTable}` WHERE `timestamp` >= '{$startTime}' AND `timestamp` <= '{$endTime}' AND `name` = '{$count_tag}' ORDER BY `timestamp` DESC LIMIT 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if($count > 0) {
                $row = mysqli_fetch_object($result);
                $option_count = $row->value;
            }
        }

        $op_data = [
            'name' => $option,
            'count' => $option_count,
            'time' => $option_time
        ];
        $reason_count += $option_count;
        $reason_time += $option_time;
        array_push($data['options'], $op_data);
    }

    $g_data = json_encode($data);

    //Save History
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', '{$g_data}', 'fw')";
        $db->query($insert);
    }

    return $g_data;
}

//======================Andon Page============================
function get_andon_data($graph_date, $shift, $zone, $history = null)
{
    global $tblAndon, $tblLive, $tblAndonHistory, $db, $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }


    $data = array();
    if ($zone == "d") {
        $zdstopcount21 = 0;
        $zdstoptime21 = 0;

        $zdstopcount22 = 0;
        $zdstoptime22 = 0;

        $zdstopcount23 = 0;
        $zdstoptime23 = 0;

        $zdstopcount24 = 0;
        $zdstoptime24 = 0;

        $zdstopcount25 = 0;
        $zdstoptime25 = 0;

        $zdstopcount26 = 0;
        $zdstoptime26 = 0;

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.ZDYCOUNT21' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME21' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT22' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME22' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT23' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME23' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT24' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME24' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT25' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME25' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT26' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME26' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);


        while ($row = mysqli_fetch_object($result)) {

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT21') {
                $zdstopcount21 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYSTOPTIME21') {
                $zdstoptime21 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT22') {
                $zdstopcount22 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYSTOPTIME22') {
                $zdstoptime22 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT23') {
                $zdstopcount23 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYSTOPTIME23') {
                $zdstoptime23 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT24') {
                $zdstopcount24 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYSTOPTIME24') {
                $zdstoptime24 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT25') {
                $zdstopcount25 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYSTOPTIME25') {
                $zdstoptime25 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT26') {
                $zdstopcount26 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYSTOPTIME26') {
                $zdstoptime26 += $row->value;
            }
        }

        $data['zdstopcount21'] = $zdstopcount21;
        $data['zdstoptime21'] = $zdstoptime21;

        $data['zdstopcount22'] = $zdstopcount22;
        $data['zdstoptime22'] = $zdstoptime22;

        $data['zdstopcount23'] = $zdstopcount23;
        $data['zdstoptime23'] = $zdstoptime23;

        $data['zdstopcount24'] = $zdstopcount24;
        $data['zdstoptime24'] = $zdstoptime24;

        $data['zdstopcount25'] = $zdstopcount25;
        $data['zdstoptime25'] = $zdstoptime25;

        $data['zdstopcount26'] = $zdstopcount26;
        $data['zdstoptime26'] = $zdstoptime26;


    } else if ($zone == "c") {

        $zdstopcount18 = 0;
        $zdstoptime18 = 0;

        $zdstopcount19 = 0;
        $zdstoptime19 = 0;

        $zdstopcount20 = 0;
        $zdstoptime20 = 0;

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWTIME' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);


        while ($row = mysqli_fetch_object($result)) {

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT' || $row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWCOUNT') {
                $zdstopcount18 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME' || $row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWTIME') {
                $zdstoptime18 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT' || $row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWCOUNT') {
                $zdstopcount19 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME' || $row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWTIME') {
                $zdstoptime19 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT' || $row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWCOUNT') {
                $zdstopcount20 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME' || $row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWTIME') {
                $zdstoptime20 += $row->value;
            }
        }

        $data['zdstopcount18'] = $zdstopcount18;
        $data['zdstoptime18'] = $zdstoptime18;

        $data['zdstopcount19'] = $zdstopcount19;
        $data['zdstoptime19'] = $zdstoptime19;

        $data['zdstopcount20'] = $zdstopcount20;
        $data['zdstoptime20'] = $zdstoptime20;

    } else { ///===========A&B===================
        $zdstopcount1 = 0;
        $zdstoptime1 = 0;

        $zdstopcount2 = 0;
        $zdstoptime2 = 0;

        $zdstopcount3 = 0;
        $zdstoptime3 = 0;

        $zdstopcount4 = 0;
        $zdstoptime4 = 0;

        $zdstopcount5 = 0;
        $zdstoptime5 = 0;

        $zdstopcount6 = 0;
        $zdstoptime6 = 0;

        $zdstopcount7 = 0;
        $zdstoptime7 = 0;

        $zdstopcount8 = 0;
        $zdstoptime8 = 0;

        $zdstopcount9 = 0;
        $zdstoptime9 = 0;

        $zdstopcount10 = 0;
        $zdstoptime10 = 0;

        $zdstopcount11 = 0;
        $zdstoptime11 = 0;

        $zdstopcount12 = 0;
        $zdstoptime12 = 0;

        $zdstopcount13 = 0;
        $zdstoptime13 = 0;

        $zdstopcount14 = 0;
        $zdstoptime14 = 0;

        $zdstopcount15 = 0;
        $zdstoptime15 = 0;

        $zdstopcount16 = 0;
        $zdstoptime16 = 0;

        $zdstopcount17 = 0;
        $zdstoptime17 = 0;

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-TIME' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);


        while ($row = mysqli_fetch_object($result)) {

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-COUNT') {
                $zdstopcount1 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-TIME') {
                $zdstoptime1 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-COUNT') {
                $zdstopcount2 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-TIME') {
                $zdstoptime2 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-COUNT') {
                $zdstopcount3 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-TIME') {
                $zdstoptime3 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-COUNT') {
                $zdstopcount4 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-TIME') {
                $zdstoptime4 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-COUNT') {
                $zdstopcount5 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-TIME') {
                $zdstoptime5 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-COUNT') {
                $zdstopcount6 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-TIME') {
                $zdstoptime6 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-COUNT') {
                $zdstopcount7 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-TIME') {
                $zdstoptime7 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-COUNT') {
                $zdstopcount8 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-TIME') {
                $zdstoptime8 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-COUNT') {
                $zdstopcount9 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-TIME') {
                $zdstoptime9 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-COUNT') {
                $zdstopcount10 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-TIME') {
                $zdstoptime10 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-COUNT') {
                $zdstopcount11 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-TIME') {
                $zdstoptime11 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-COUNT') {
                $zdstopcount12 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-TIME') {
                $zdstoptime12 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-COUNT') {
                $zdstopcount13 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-TIME') {
                $zdstoptime13 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-COUNT') {
                $zdstopcount14 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-TIME') {
                $zdstoptime14 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-COUNT') {
                $zdstopcount15 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-TIME') {
                $zdstoptime15 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-COUNT') {
                $zdstopcount16 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-TIME') {
                $zdstoptime16 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-COUNT') {
                $zdstopcount17 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-TIME') {
                $zdstoptime17 += $row->value;
            }
        }

        $data['zdstopcount1'] = $zdstopcount1;
        $data['zdstoptime1'] = $zdstoptime1;

        $data['zdstopcount2'] = $zdstopcount2;
        $data['zdstoptime2'] = $zdstoptime2;

        $data['zdstopcount3'] = $zdstopcount3;
        $data['zdstoptime3'] = $zdstoptime3;

        $data['zdstopcount4'] = $zdstopcount4;
        $data['zdstoptime4'] = $zdstoptime4;

        $data['zdstopcount5'] = $zdstopcount5;
        $data['zdstoptime5'] = $zdstoptime5;

        $data['zdstopcount6'] = $zdstopcount6;
        $data['zdstoptime6'] = $zdstoptime6;

        $data['zdstopcount7'] = $zdstopcount7;
        $data['zdstoptime7'] = $zdstoptime7;

        $data['zdstopcount8'] = $zdstopcount8;
        $data['zdstoptime8'] = $zdstoptime8;

        $data['zdstopcount9'] = $zdstopcount9;
        $data['zdstoptime9'] = $zdstoptime9;

        $data['zdstopcount10'] = $zdstopcount10;
        $data['zdstoptime10'] = $zdstoptime10;

        $data['zdstopcount11'] = $zdstopcount11;
        $data['zdstoptime11'] = $zdstoptime11;

        $data['zdstopcount12'] = $zdstopcount12;
        $data['zdstoptime12'] = $zdstoptime12;

        $data['zdstopcount13'] = $zdstopcount13;
        $data['zdstoptime13'] = $zdstoptime13;

        $data['zdstopcount14'] = $zdstopcount14;
        $data['zdstoptime14'] = $zdstoptime14;

        $data['zdstopcount15'] = $zdstopcount15;
        $data['zdstoptime15'] = $zdstoptime15;

        $data['zdstopcount16'] = $zdstopcount16;
        $data['zdstoptime16'] = $zdstoptime16;

        $data['zdstopcount17'] = $zdstopcount17;
        $data['zdstoptime17'] = $zdstoptime17;

    }


    $andon_data = json_encode($data);

    if ($history != null) {
        $insert = $insert = "INSERT INTO {$tblAndonHistory} (andon_date, andon_shift, andon_zone, andon_fault, andon_data) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', 'yellow', '{$andon_data}')";
        $db->query($insert);
    }

    return $andon_data;
}

function get_andon_data_red($graph_date, $shift, $zone, $history = null)
{
    global $tblAndon, $tblLive, $tblFaults, $tblAndonHistory, $db, $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }
    
    $data = array();
    if ($zone == "d") {
        $zdstopyellowcount21 = 0;
        $zdstoptime21 = 0;

        $zdstopyellowcount22 = 0;
        $zdstoptime22 = 0;

        $zdstopyellowcount23 = 0;
        $zdstoptime23 = 0;

        $zdstopyellowcount24 = 0;
        $zdstoptime24 = 0;

        $zdstopyellowcount25 = 0;
        $zdstoptime25 = 0;

        $zdstopyellowcount26 = 0;
        $zdstoptime26 = 0;


        check_error_list($graph_date, $shift, $zone, 'own');

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime21' AND fault_type='man_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $zdstopcount21 = mysqli_num_rows($result);

        while ($row = mysqli_fetch_object($result)) {
            $zdstoptime21 += $row->stop_time;
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime22' AND fault_type='man_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $zdstopcount22 = mysqli_num_rows($result);

        while ($row = mysqli_fetch_object($result)) {
            $zdstoptime22 += $row->stop_time;
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime23' AND fault_type='man_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $zdstopcount23 = mysqli_num_rows($result);

        while ($row = mysqli_fetch_object($result)) {
            $zdstoptime23 += $row->stop_time;
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime24' AND fault_type='man_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $zdstopcount24 = mysqli_num_rows($result);

        while ($row = mysqli_fetch_object($result)) {
            $zdstoptime24 += $row->stop_time;
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime25' AND fault_type='man_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $zdstopcount25 = mysqli_num_rows($result);

        while ($row = mysqli_fetch_object($result)) {
            $zdstoptime25 += $row->stop_time;
        }

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime26' AND fault_type='man_fault' AND zone='{$zone}'";
        $result = $db->query($query);
        $zdstopcount26 = mysqli_num_rows($result);

        while ($row = mysqli_fetch_object($result)) {
            $zdstoptime26 += $row->stop_time;
        }

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.ZDYCOUNT21' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME21' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT22' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME22' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT23' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME23' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT24' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME24' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT25' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME25' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT26' OR 
                name = 'ZR_Assembly.Andon.ZDYSTOPTIME26' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);
        while ($row = mysqli_fetch_object($result)) {
            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT21') {
                $zdstopyellowcount21 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT22') {
                $zdstopyellowcount22 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT23') {
                $zdstopyellowcount23 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT24') {
                $zdstopyellowcount24 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT25') {
                $zdstopyellowcount25 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT26') {
                $zdstopyellowcount26 += $row->value;
            }
        }

        $data['zdstopyellowcount21'] = $zdstopyellowcount21;
        $data['zdstopcount21'] = $zdstopcount21;
        $data['zdstoptime21'] = $zdstoptime21;

        $data['zdstopyellowcount22'] = $zdstopyellowcount22;
        $data['zdstopcount22'] = $zdstopcount22;
        $data['zdstoptime22'] = $zdstoptime22;

        $data['zdstopyellowcount23'] = $zdstopyellowcount23;
        $data['zdstopcount23'] = $zdstopcount23;
        $data['zdstoptime23'] = $zdstoptime23;

        $data['zdstopyellowcount24'] = $zdstopyellowcount24;
        $data['zdstopcount24'] = $zdstopcount24;
        $data['zdstoptime24'] = $zdstoptime24;

        $data['zdstopyellowcount25'] = $zdstopyellowcount25;
        $data['zdstopcount25'] = $zdstopcount25;
        $data['zdstoptime25'] = $zdstoptime25;

        $data['zdstopyellowcount26'] = $zdstopyellowcount26;
        $data['zdstopcount26'] = $zdstopcount26;
        $data['zdstoptime26'] = $zdstoptime26;


    } else if ($zone == "c") {

        $zdstopyellowcount18 = 0;
        $zdstopcount18 = 0;
        $zdstoptime18 = 0;

        $zdstopyellowcount19 = 0;
        $zdstopcount19 = 0;
        $zdstoptime19 = 0;

        $zdstopyellowcount20 = 0;
        $zdstopcount20 = 0;
        $zdstoptime20 = 0;

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWCOUNT' OR  
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);


        while ($row = mysqli_fetch_object($result)) {

            if($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWCOUNT') {
                $zdstopyellowcount18 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT') {
                $zdstopcount18 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME') {
                $zdstoptime18 += $row->value;
            }

            if($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWCOUNT') {
                $zdstopyellowcount19 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT') {
                $zdstopcount19 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME') {
                $zdstoptime19 += $row->value;
            }

            if($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWCOUNT') {
                $zdstopyellowcount20 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT') {
                $zdstopcount20 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME') {
                $zdstoptime20 += $row->value;
            }
        }

        $data['zdstopyellowcount18'] = $zdstopyellowcount18;
        $data['zdstopcount18'] = $zdstopcount18;
        $data['zdstoptime18'] = $zdstoptime18;

        $data['zdstopyellowcount19'] = $zdstopyellowcount19;
        $data['zdstopcount19'] = $zdstopcount19;
        $data['zdstoptime19'] = $zdstoptime19;

        $data['zdstopyellowcount20'] = $zdstopyellowcount20;
        $data['zdstopcount20'] = $zdstopcount20;
        $data['zdstoptime20'] = $zdstoptime20;

    } else if($zone == "a&b") { ///===========A&B===================
        $zdstopyellowcount1 = 0;
        $zdstopcount1 = 0;
        $zdstoptime1 = 0;

        $zdstopyellowcount2 = 0;
        $zdstopcount2 = 0;
        $zdstoptime2 = 0;

        $zdstopyellowcount3 = 0;
        $zdstopcount3 = 0;
        $zdstoptime3 = 0;

        $zdstopyellowcount4 = 0;
        $zdstopcount4 = 0;
        $zdstoptime4 = 0;

        $zdstopyellowcount5 = 0;
        $zdstopcount5 = 0;
        $zdstoptime5 = 0;

        $zdstopyellowcount6 = 0;
        $zdstopcount6 = 0;
        $zdstoptime6 = 0;

        $zdstopyellowcount7 = 0;
        $zdstopcount7 = 0;
        $zdstoptime7 = 0;

        $zdstopyellowcount8 = 0;
        $zdstopcount8 = 0;
        $zdstoptime8 = 0;

        $zdstopyellowcount9 = 0;
        $zdstopcount9 = 0;
        $zdstoptime9 = 0;

        $zdstopyellowcount10 = 0;
        $zdstopcount10 = 0;
        $zdstoptime10 = 0;

        $zdstopyellowcount11 = 0;
        $zdstopcount11 = 0;
        $zdstoptime11 = 0;

        $zdstopyellowcount12 = 0;
        $zdstopcount12 = 0;
        $zdstoptime12 = 0;

        $zdstopyellowcount13 = 0;
        $zdstopcount13 = 0;
        $zdstoptime13 = 0;

        $zdstopyellowcount14 = 0;
        $zdstopcount14 = 0;
        $zdstoptime14 = 0;

        $zdstopyellowcount15 = 0;
        $zdstopcount15 = 0;
        $zdstoptime15 = 0;

        $zdstopyellowcount16 = 0;
        $zdstopcount16 = 0;
        $zdstoptime16 = 0;

        $zdstopyellowcount17 = 0;
        $zdstopcount17 = 0;
        $zdstoptime17 = 0;

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);


        while ($row = mysqli_fetch_object($result)) {

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-COUNT') {
                $zdstopyellowcount1 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT') {
                $zdstopcount1 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME') {
                $zdstoptime1 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-COUNT') {
                $zdstopyellowcount2 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT') {
                $zdstopcount2 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME') {
                $zdstoptime2 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-COUNT') {
                $zdstopyellowcount3 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT') {
                $zdstopcount3 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME') {
                $zdstoptime3 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-COUNT') {
                $zdstopyellowcount4 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT') {
                $zdstopcount4 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME') {
                $zdstoptime4 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-COUNT') {
                $zdstopyellowcount5 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT') {
                $zdstopcount5 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME') {
                $zdstoptime5 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-COUNT') {
                $zdstopyellowcount6 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT') {
                $zdstopcount6 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME') {
                $zdstoptime6 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-COUNT') {
                $zdstopyellowcount7 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT') {
                $zdstopcount7 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME') {
                $zdstoptime7 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-COUNT') {
                $zdstopyellowcount8 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT') {
                $zdstopcount8 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME') {
                $zdstoptime8 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-COUNT') {
                $zdstopyellowcount9 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT') {
                $zdstopcount9 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME') {
                $zdstoptime9 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-COUNT') {
                $zdstopyellowcount10 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT') {
                $zdstopcount10 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME') {
                $zdstoptime10 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-COUNT') {
                $zdstopyellowcount11 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT') {
                $zdstopcount11 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME') {
                $zdstoptime11 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-COUNT') {
                $zdstopyellowcount12 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT') {
                $zdstopcount12 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME') {
                $zdstoptime12 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-COUNT') {
                $zdstopyellowcount13 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT') {
                $zdstopcount13 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME') {
                $zdstoptime13 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-COUNT') {
                $zdstopyellowcount14 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT') {
                $zdstopcount14 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME') {
                $zdstoptime14 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-COUNT') {
                $zdstopyellowcount15 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT') {
                $zdstopcount15 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME') {
                $zdstoptime15 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-COUNT') {
                $zdstopyellowcount16 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT') {
                $zdstopcount16 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME') {
                $zdstoptime16 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-COUNT') {
                $zdstopyellowcount17 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT') {
                $zdstopcount17 += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME') {
                $zdstoptime17 += $row->value;
            }
        }

        $data['zdstopyellowcount1'] = $zdstopyellowcount1;
        $data['zdstopcount1'] = $zdstopcount1;
        $data['zdstoptime1'] = $zdstoptime1;

        $data['zdstopyellowcount2'] = $zdstopyellowcount2;
        $data['zdstopcount2'] = $zdstopcount2;
        $data['zdstoptime2'] = $zdstoptime2;

        $data['zdstopyellowcount3'] = $zdstopyellowcount3;
        $data['zdstopcount3'] = $zdstopcount3;
        $data['zdstoptime3'] = $zdstoptime3;

        $data['zdstopyellowcount4'] = $zdstopyellowcount4;
        $data['zdstopcount4'] = $zdstopcount4;
        $data['zdstoptime4'] = $zdstoptime4;

        $data['zdstopyellowcount5'] = $zdstopyellowcount5;
        $data['zdstopcount5'] = $zdstopcount5;
        $data['zdstoptime5'] = $zdstoptime5;

        $data['zdstopyellowcount6'] = $zdstopyellowcount6;
        $data['zdstopcount6'] = $zdstopcount6;
        $data['zdstoptime6'] = $zdstoptime6;

        $data['zdstopyellowcount7'] = $zdstopyellowcount7;
        $data['zdstopcount7'] = $zdstopcount7;
        $data['zdstoptime7'] = $zdstoptime7;

        $data['zdstopyellowcount8'] = $zdstopyellowcount8;
        $data['zdstopcount8'] = $zdstopcount8;
        $data['zdstoptime8'] = $zdstoptime8;

        $data['zdstopyellowcount9'] = $zdstopyellowcount9;
        $data['zdstopcount9'] = $zdstopcount9;
        $data['zdstoptime9'] = $zdstoptime9;

        $data['zdstopyellowcount10'] = $zdstopyellowcount10;
        $data['zdstopcount10'] = $zdstopcount10;
        $data['zdstoptime10'] = $zdstoptime10;

        $data['zdstopyellowcount11'] = $zdstopyellowcount11;
        $data['zdstopcount11'] = $zdstopcount11;
        $data['zdstoptime11'] = $zdstoptime11;

        $data['zdstopyellowcount12'] = $zdstopyellowcount12;
        $data['zdstopcount12'] = $zdstopcount12;
        $data['zdstoptime12'] = $zdstoptime12;

        $data['zdstopyellowcount13'] = $zdstopyellowcount13;
        $data['zdstopcount13'] = $zdstopcount13;
        $data['zdstoptime13'] = $zdstoptime13;

        $data['zdstopyellowcount14'] = $zdstopyellowcount14;
        $data['zdstopcount14'] = $zdstopcount14;
        $data['zdstoptime14'] = $zdstoptime14;

        $data['zdstopyellowcount15'] = $zdstopyellowcount15;
        $data['zdstopcount15'] = $zdstopcount15;
        $data['zdstoptime15'] = $zdstoptime15;

        $data['zdstopyellowcount16'] = $zdstopyellowcount16;
        $data['zdstopcount16'] = $zdstopcount16;
        $data['zdstoptime16'] = $zdstoptime16;

        $data['zdstopyellowcount17'] = $zdstopyellowcount17;
        $data['zdstopcount17'] = $zdstopcount17;
        $data['zdstoptime17'] = $zdstoptime17;
    } else { // Short Block
        for($i = 1; $i < 9; $i ++) {
            $data['zdstopyellowcount'.$i] = 0;
            $data['zdstopcount'.$i] = 0;
            $data['zdstoptime'.$i] = 0;
        }

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB1 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 1 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 1 time' OR 
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB2 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 2 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 2 time' OR 
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB3 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 3 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 3 time' OR 
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB4 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 4 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 4 time' OR
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB5 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 5 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 5 time' OR 
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB6 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 6 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 6 time' OR 
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB7 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 7 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 7 time' OR 
                name = 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB8 count' OR
                name = 'ZR_Assembly.Andon.Short Block.RED 8 count' OR 
                name = 'ZR_Assembly.Andon.Short Block.RED 8 time') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

        $result = $db->query($query);


        while ($row = mysqli_fetch_object($result)) {

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB1 count') {
                $data['zdstopyellowcount1'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 1 count') {
                $data['zdstopcount1'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 1 time') {
                $data['zdstoptime1'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB2 count') {
                $data['zdstopyellowcount2'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 2 count') {
                $data['zdstopcount2'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 2 time') {
                $data['zdstoptime2'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB3 count') {
                $data['zdstopyellowcount3'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 3 count') {
                $data['zdstopcount3'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 3 time') {
                $data['zdstoptime3'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB4 count') {
                $data['zdstopyellowcount4'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 4 count') {
                $data['zdstopcount4'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 4 time') {
                $data['zdstoptime4'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB5 count') {
                $data['zdstopyellowcount5'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 5 count') {
                $data['zdstopcount5'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 5 time') {
                $data['zdstoptime5'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB6 count') {
                $data['zdstopyellowcount6'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 6 count') {
                $data['zdstopcount6'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 6 time') {
                $data['zdstoptime6'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB7 count') {
                $data['zdstopyellowcount7'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 7 count') {
                $data['zdstopcount7'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 7 time') {
                $data['zdstoptime7'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.YELLOW CALL SB8 count') {
                $data['zdstopyellowcount8'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 8 count') {
                $data['zdstopcount8'] += $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.Short Block.RED 8 time') {
                $data['zdstoptime8'] += $row->value;
            }
        }
    }

    $andon_data = json_encode($data);

    if ($history != null) {
        $insert = $insert = "INSERT INTO {$tblAndonHistory} (andon_date, andon_shift, andon_zone, andon_fault, andon_data) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', 'red', '{$andon_data}')";
        $db->query($insert);
    }

    return $andon_data;
}

function get_history_andon_data($graph_date, $shift, $fault, $zone)
{
    global $db, $tblAndonHistory;
    $query = "SELECT * FROM {$tblAndonHistory} WHERE andon_date = '{$graph_date}' AND andon_shift = '{$shift}' AND andon_zone = '{$zone}' AND andon_fault = '{$fault}' limit 1 ";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row) {  //If exist history.
        $data = $row->andon_data;
    } else {    //If no exist history
        if($fault == "yellow")
            $data = get_andon_data($graph_date, $shift, $zone, "history");
        else
            $data = get_andon_data_red($graph_date, $shift, $zone, "history");
    }
    return $data;
}

//=====================Auto Zone Page=========================
function get_autozone_data($graph_date, $shift, $zone, $history = null)
{
    global $tblAndon, $tblMainGraphHistory, $tblLive, $db, $current, $g_check_numbers, $gTS70Tags, $tblChecks;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $data = array();

    $emts0067time = 0;
    $emts0070time = 0;
    $emam0078time = 0;
    $emam0079time = 0;
    $emam0080time = 0;
    $emam0081time = 0;
    $emam0082time = 0;
    $emam0083time = 0;
    $emam0084time = 0;
    $emam0085time = 0;
    $emam0086time = 0;
    $emts0093time = 0;
    $emts0097time = 0;
    $emzk0098time = 0;
    $emzy0101time = 0;
    $emzy0102time = 0;
    $emzy0103time = 0;
    $emzy0194time = 0;
    $cumzy28569time = 0;
    $emzk0096time = 0;
    $emts0069time = 0;
    $emzy0054time = 0;



    if($zone == 'c' || $zone == 'd') {
        $machines = ['EMTS0097', 'EMAM0084', 'EMTS0070', 'EMZY0103', 'EMTS0067', 'EMTS0093'];

    } else {
        $machines = ['EMZY0102', 'EMAM0081', 'EMAM0082', 'EMAM0083', 'EMZK0096', 'EMTS0069', 'EMZY0054', 'EMAM0078', 'EMZY0194', 'EMAM0079', 'EMZK0098', 'EMZY0101', 'EMAM0080', 'EMAM0086', 'EMAM0085', 'CUMZY28569'];
    }

    $tmp_data = array();

    foreach($machines as $machine) {
        $count = 0;

        if($machine == "EMTS0070") {
            $i = 0;
            foreach ($gTS70Tags as $index => $tag) {
                if($i == 0 || $i == 2) {
                    $query = "SELECT * FROM {$tblChecks} WHERE name = '{$tag}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' AND value = 1";
                    $result = $db->query($query);
                    $count += mysqli_num_rows($result);
                }
                $i++;
            }
        } else {
            $tags = array();
            foreach ($g_check_numbers as $check_number) {
                if($check_number['machine'] == $machine) {
                    $tags = $check_number['check_numbers'];
                    break;
                }
            }

            foreach ($tags as $tag) {
                $query = "SELECT * FROM {$tblChecks} WHERE name = '{$tag['tag_name']}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' AND value = 1";
                $result = $db->query($query);
                $count += mysqli_num_rows($result);
            }
        }
        

        $count_key = $machine.'COUNT';
        $tmp_data[$count_key] = $count;
    }


    if($zone == 'c' || $zone == 'd') {
        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
          ( name = 'ZR_Assembly.Andon.machines.EMTS0067TIME' OR  
            name = 'ZR_Assembly.Andon.machines.EMTS0070TIME' OR 
            name = 'ZR_Assembly.Andon.machines.EMAM084TIME' OR 
            name = 'ZR_Assembly.Andon.machines.EMTS0093TIME' OR 
            name = 'ZR_Assembly.Andon.machines.EMTS0097TIME' OR 
            name = 'ZR_Assembly.Andon.machines.EMZY0103TIME') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";
    } else {
        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
          ( name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0082-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0098-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0101-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMZY-0102-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0194-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0054-TIME' OR 
            name = 'ZR_Assembly.Andon.A&B.MACHINE.CUMZY28569-TIME') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";
    }


    $result = $db->query($query);

    while ($row = mysqli_fetch_object($result)) {

        if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0067TIME') {
            $emts0067time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0070TIME') {
            $emts0070time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-TIME') {
            $emam0078time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-TIME') {
            $emam0079time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-TIME') {
            $emam0080time += $row->value;
        }


        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-TIME') {
            $emam0081time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0082-TIME') {
            $emam0082time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-TIME') {
            $emam0083time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.machines.EMAM084TIME') {
            $emam0084time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-TIME') {
            $emam0085time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-TIME') {
            $emam0086time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0093TIME') {
            $emts0093time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0097TIME') {
            $emts0097time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0098-TIME') {
            $emzk0098time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0101-TIME') {
            $emzy0101time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY-0102-TIME') {
            $emzy0102time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.machines.EMZY0103TIME') {
            $emzy0103time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0194-TIME') {
            $emzy0194time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.CUMZY28569-TIME') {
            $cumzy28569time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-TIME') {
            $emzk0096time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-TIME') {
            $emts0069time += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0054-TIME') {
            $emzy0054time += $row->value;
        }

    }

    $data['EMTS0067TIME'] = $emts0067time;
    $data['EMTS0070TIME'] = $emts0070time;
    $data['EMAM0078TIME'] = $emam0078time;
    $data['EMAM0079TIME'] = $emam0079time;
    $data['EMAM0080TIME'] = $emam0080time;
    $data['EMAM0081TIME'] = $emam0081time;
    $data['EMAM0082TIME'] = $emam0082time;
    $data['EMAM0083TIME'] = $emam0083time;
    $data['EMAM0084TIME'] = $emam0084time;
    $data['EMAM0085TIME'] = $emam0085time;
    $data['EMAM0086TIME'] = $emam0086time;
    $data['EMTS0093TIME'] = $emts0093time;
    $data['EMTS0097TIME'] = $emts0097time;
    $data['EMZK0098TIME'] = $emzk0098time;
    $data['EMZY0101TIME'] = $emzy0101time;
    $data['EMZY0102TIME'] = $emzy0102time;
    $data['EMZY0103TIME'] = $emzy0103time;
    $data['EMZY0194TIME'] = $emzy0194time;
    $data['CUMZY28569TIME'] = $cumzy28569time;
    $data['EMZK0096TIME'] = $emzk0096time;
    $data['EMTS0069TIME'] = $emts0069time;
    $data['EMZY0054TIME'] = $emzy0054time;

    arsort($tmp_data);

    $return_data = array();

    foreach ($tmp_data as $key=>$count){
        $time_key = str_replace("COUNT", "TIME", $key);
        $return_data[$key] = $count;
        if($count > 0)
            $return_data[$time_key] = $data[$time_key];
        else
            $return_data[$time_key] = 0;

    }

    $g_data = json_encode($return_data, true);

    //Save history
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', '{$g_data}', 'auto_zone')";
        $db->query($insert);
    }

    return $g_data;
}

function get_autozone_machine_data($graph_date, $shift, $machines)
{

    global $tblAndon, $tblLive, $db, $opr_time, $current;

    $graph_date = convert_date_string($graph_date);

    if($shift == "shift1&2") {
        $actionDate = get_start_end_time($graph_date, "shift1");
        $startTime = $actionDate['start'];
        $actionDate = get_start_end_time($graph_date, "shift2");
        $endTime = $actionDate['end'];
    } else {
        $actionDate = get_start_end_time($graph_date, $shift);
        $startTime = $actionDate['start'];
        $endTime = $actionDate['end'];
    }


    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    if($machines == "all") {
        $machines = "EMZY0102,EMAM0081,EMTS0069,EMZY0054,EMAM0078,EMZY0194,EMAM0079,EMZK0098,EMZY0101,EMAM0080,EMAM0086,EMAM0085,EMAM0082,EMAM0083,CUMZY28569";
    }


    $g_machines = explode(',', $machines);

    $data = array();
    $i = 0;

    $start_graph_datetime = $graph_date. " 00:00:00";

    foreach($g_machines as $machine) {

        $t_string = "ZR_Assembly.Andon.A&B.MACHINE.".$machine.'-TIME';

        $query = "SELECT * FROM {$mainTable} WHERE name = '{$t_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);

        $data[$i]['category'] =  $machine;
        $data[$i]['segments'] = array();

        $last_time = 0;
        $tmp_timestamp = $startTime;
        $index = 0;
        $errors = array();

        while($row = mysqli_fetch_object($result)) {
            if(strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time){
                $index ++;

                $stop_time = $row->value - $last_time;
                $last_time = $row->value;

                $errors[$index]['date'] = $row->timestamp;
                $errors[$index]['stoptime'] = $stop_time;
                $errors[$index]['type'] = 'man_fault';
            } else {
                $stop_time = $row->value - $last_time;
                $errors[$index]['stoptime'] += $stop_time;
                $last_time = $row->value;
            }

            $tmp_timestamp = $row->timestamp;
        }

        foreach ($errors as $error){
            $sDate = strtotime($error['date']) - strtotime($start_graph_datetime);
            $duration = $error['stoptime'];
            $color = '#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT);
            $segment = [
                "start" => $sDate,
                "duration" => $duration,
                "color" => $color,

            ];

            array_push($data[$i]['segments'], $segment);
        }

        $i++;
    }


    $i = 0;
    $data2 = array();

    foreach($g_machines as $machine) {
        $c_string = "ZR_Assembly.Andon.A&B.MACHINE.".$machine.'-COUNT';

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE name = '{$c_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";
        $result = $db->query($query);
        $num_rows = mysqli_num_rows($result);

        if($num_rows > 0 ) {
            while ($row = mysqli_fetch_object($result)) {
                $name = str_replace('ZR_Assembly.Andon.A&B.MACHINE.', '', $row->name);
                $data2[$i]['name'] =  $name;
                $data2[$i]['value'] =  $row->value;
                $i++;
            }
        } else {
            $data2[$i]['name'] =  $machine.'-COUNT';
            $data2[$i]['value'] =  0;
            $i++;
        }


        $t_string = "ZR_Assembly.Andon.A&B.MACHINE.".$machine.'-TIME';

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE name = '{$t_string}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";
        $result = $db->query($query);
        $num_rows = mysqli_num_rows($result);
        //$i = 0;
        if($num_rows > 0 ) {
            while ($row = mysqli_fetch_object($result)) {
                $name = str_replace('ZR_Assembly.Andon.A&B.MACHINE.', '', $row->name);
                $data2[$i]['name'] =  $name;
                $data2[$i]['value'] =  $row->value;
                $i++;
            }
        } else {
            $data2[$i]['name'] =  $machine.'-COUNT';
            $data2[$i]['value'] =  0;
            $i++;
        }


    }

    $g_data['gannt'] = $data;
    $g_data['barchart'] = $data2;

    $graph_data = json_encode($g_data, true);

    return $graph_data;
}

//====================Stock Page==============================
function get_stock_data($graph_date, $shift, $history = null)
{
    global $tblAndon, $tblLive, $tblMainGraphHistory, $db, $today, $current, $opr_time, $tomorrow, $shift_settings;
    $data = array();

    $graph_week = date('N', strtotime($graph_date));

    //Get Trend value
    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    $zoneD = 0;
    $auto = 0;
    $c = 0;
    $ab = 0;
    $sb = 0;
    $hsa = 0;
    $chg = 0;
    $cold = 0;

    if($endTime > $current) {
        $endTime = $current;
    }

    $data['d_end'] = $endTime;
    $data['auto_end'] = $endTime;
    $data['c_end'] = $endTime;
    $data['a&b_end'] = $endTime;
    $data['sb_end'] = $endTime;
    $data['hsa_end'] = $endTime;
    $data['chg_end'] = $endTime;
    $data['cold_end'] = $endTime;

    $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.R_Total_CountZR' OR 
                name = 'ZR_Assembly.Andon.stocktags.AUTOZONE' OR 
                name = 'ZR_Assembly.Andon.stocktags.ZonecBuild' OR 
                name = 'ZR_Assembly.Andon.stocktags.A&B' OR 
                name = 'ZR_Assembly.Andon.stocktags.SHORTBLOCK' OR 
                name = 'ZR_Assembly.Andon.stocktags.HEADSUB' OR 
                name = 'ZR_Assembly.Andon.stocktags.camhousingbuild' OR 
                name = 'ZR_Assembly.Andon.R_Total_CountCT' ) AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

    $result = $db->query($query);

    while ($row = mysqli_fetch_object($result)) {

        if ($row->name == 'ZR_Assembly.Andon.R_Total_CountZR') {
            $zoneD += $row->value;
            //$data['d_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.AUTOZONE') {
            $auto += $row->value;
            //$data['auto_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.ZonecBuild') {
            $c += $row->value;
            //$data['c_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.A&B') {
            $ab += $row->value;
            //$data['a&b_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.SHORTBLOCK') {
            $sb += $row->value;
            //$data['sb_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.HEADSUB') {
            $hsa += $row->value;
            //$data['hsa_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.camhousingbuild') {
            $chg += $row->value;
            //$data['chg_end'] = $row->timestamp;
        }

        if ($row->name == 'ZR_Assembly.Andon.R_Total_CountCT') {
            $cold += $row->value;
            //$data['cold_end'] = $row->timestamp;
        }
    }


    $data['zoneD'] = $zoneD;
    $data['auto'] = $auto;
    $data['c'] = $c;
    $data['ab'] = $ab;
    $data['sb'] = $sb;
    $data['hsa'] = $hsa;
    $data['chg'] = $chg;
    $data['cold'] = $cold;

    //Get Trend Value
    if ($graph_date == $today) {
        $stop = 0;
        if ($current > $firstBreakStart) {
            $stop = strtotime($firstBreakEnd) - strtotime($firstBreakStart);
        }

        if ($current > $secondBreakStart) {
            $stop += strtotime($secondBreakEnd) - strtotime($secondBreakStart);
        }

        if ($current > $thirdBreakStart) {
            $stop += strtotime($thirdBreakEnd) - strtotime($thirdBreakStart);
        }

        if ($current > $fourthBreakStart) {
            $stop += strtotime($fourthBreakEnd) - strtotime($fourthBreakStart);
        }

        $trendVal = ceil((strtotime($current) - strtotime($startTime) - $stop) / $opr_time);
    } else {
        $stop = strtotime($firstBreakEnd) - strtotime($firstBreakStart);
        $stop += strtotime($secondBreakEnd) - strtotime($secondBreakStart);
        $stop += strtotime($thirdBreakEnd) - strtotime($thirdBreakStart);
        $stop += strtotime($fourthBreakEnd) - strtotime($fourthBreakStart);

        $trendVal = ceil((strtotime($endTime) - strtotime($startTime) - $stop) / $opr_time);
    }

    $data['trendVal'] = $trendVal;


    $g_data = json_encode($data, true);

    //Save history
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '', '{$g_data}', 'stock_data')";
        $db->query($insert);
    }

    return $g_data;
}

//====================Stock Drill Down Page====================
function get_stock_drill_data($graph_date, $shift, $kind)
{
    global $today;
    $graph_data = array();

    if ($kind == "week") {
        $tmp_date = explode(" to ", $graph_date);
        $start_date = convert_date_string($tmp_date[0]);
        $new_date = $start_date;
        for ($i = 0; $i < 7; $i++) {

            if ($new_date >= $today) {
                $data = json_decode(get_stock_data($new_date, $shift), true);
            } else {
                $data = json_decode(get_history_data($new_date, $shift, "", "stock_data"), true);
            }

            //$graph_data['zoned'][$i] = $data['zoneD'];
            $graph_data['auto'][$i] = $data['auto'] - $data['zoneD'];
            $graph_data['c'][$i] = $data['c'] - $data['zoneD'];
            $graph_data['ab'][$i] = $data['ab'] - $data['zoneD'];
            $graph_data['sb'][$i] = $data['sb'] - $data['zoneD'];
            $graph_data['hsa'][$i] = $data['hsa'] - $data['zoneD'];
            $graph_data['chg'][$i] = $data['chg'] - $data['zoneD'];
            $graph_data['cold'][$i] = $data['cold'] - $data['zoneD'];

            $new_date = date("Y-m-d", strtotime("+1 days", strtotime($new_date)));
        }
    }

    if ($kind == "month") {
        $tmp_date = explode("-", $graph_date);
        $number = cal_days_in_month(CAL_GREGORIAN, $tmp_date[0], $tmp_date[1]);
        $start_date = $tmp_date[1] . '-' . $tmp_date[0] . "-01";
        $new_date = $start_date;
        $week = 0;

        for ($i = 0; $i < $number; $i++) {

            if ($new_date >= $today) {
                $data = json_decode(get_stock_data($new_date, $shift), true);
            } else {
                $data = json_decode(get_history_data($new_date, $shift, "", "stock_data"), true);
            }

            //get week day
            $dayofweek = date('N', strtotime($new_date));

            if ($dayofweek == 1 && $i > 0) {
                $week++;
            }

            if (isset($graph_data['auto'][$week])) {
                $graph_data['auto'][$week] += $data['auto'] - $data['zoneD'];
            } else {
                $graph_data['auto'][$week] = $data['auto'] - $data['zoneD'];
            }

            if (isset($graph_data['c'][$week])) {
                $graph_data['c'][$week] += $data['c'] - $data['zoneD'];
            } else {
                $graph_data['c'][$week] = $data['c'] - $data['zoneD'];
            }

            if (isset($graph_data['ab'][$week])) {
                $graph_data['ab'][$week] += $data['ab'] - $data['zoneD'];
            } else {
                $graph_data['ab'][$week] = $data['ab'] - $data['zoneD'];
            }

            if (isset($graph_data['sb'][$week])) {
                $graph_data['sb'][$week] += $data['sb'] - $data['zoneD'];
            } else {
                $graph_data['sb'][$week] = $data['sb'] - $data['zoneD'];
            }

            if (isset($graph_data['hsa'][$week])) {
                $graph_data['hsa'][$week] += $data['hsa'] - $data['zoneD'];
            } else {
                $graph_data['hsa'][$week] = $data['hsa'] - $data['zoneD'];
            }

            if (isset($graph_data['chg'][$week])) {
                $graph_data['chg'][$week] += $data['chg'] - $data['zoneD'];
            } else {
                $graph_data['chg'][$week] = $data['chg'] - $data['zoneD'];
            }

            if (isset($graph_data['cold'][$week])) {
                $graph_data['cold'][$week] += $data['cold'] - $data['zoneD'];
            } else {
                $graph_data['cold'][$week] = $data['cold'] - $data['zoneD'];
            }

            $new_date = date("Y-m-d", strtotime("+1 days", strtotime($new_date)));

        }

    }

    foreach ($graph_data as $index=>$g_data) {
        foreach($g_data as $key=>$val) {
            if($val > 0 ) {
                $graph_data[$index][$key] = 0;
            }
        }
    }

    return json_encode($graph_data, true);
}

function drill_down_list($data, $kind)
{
    if ($kind == "week") {
        echo "<table class=\"table table-bordered table-responsive table-straped\">
                    <thead>
                        <tr>
                            <th></th>";
        foreach ($data as $key => $zone) {
            echo "<th style='text-align: center; text-transform: uppercase'>" . $key . "</th>";
        }
        echo "        </tr>
                    </thead>
                    <tbody>";
        $week = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');

        for ($i = 0; $i < count($week); $i++) {
            echo "<tr><td>" . $week[$i] . "</td>";
            foreach ($data as $zone) {
                echo "<td>" . $zone[$i] . "</td>";
            }
            echo "</tr>";
        }
        echo "</tbody>
            </table>";
    }


    if ($kind == "month") {
        echo "<table class=\"table table-bordered table-responsive table-straped\">
                    <thead>
                        <tr>
                            <th></th>";
        foreach ($data as $key => $zone) {
            echo "<th style='text-align: center; text-transform: uppercase'>" . $key . "</th>";
        }
        echo "        </tr>
                    </thead>
                    <tbody>";

        $week = array('Week1', 'Week2', 'Week3', 'Week4', 'Week5');

        for ($i = 0; $i < count($week); $i++) {
            echo "<tr><td>" . $week[$i] . "</td>";
            foreach ($data as $zone) {
                echo "<td>" . $zone[$i] . "</td>";
            }
            echo "</tr>";
        }
        echo "</tbody>
            </table>";
    }


}

//====================Stock Trend Page=========================
function get_stock_trend_data($graph_date, $shift, $zone, $history = null)
{
    global $tblAndon, $tblLive, $tblMainGraphHistory, $db;
    global $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $name = "";

    switch ($zone) {
        case "auto":
            $name = "ZR_Assembly.Andon.stocktags.AUTOZONE";
            break;
        case "zone C":
            $name = "ZR_Assembly.Andon.stocktags.ZonecBuild";
            break;
        case "zone A&B":
            $name = "ZR_Assembly.Andon.stocktags.A&B";
            break;
        case "s/b":
            $name = "ZR_Assembly.Andon.stocktags.SHORTBLOCK";
            break;
        case "hsa":
            $name = "ZR_Assembly.Andon.stocktags.HEADSUB";
            break;
        case "chg":
            $name = "ZR_Assembly.Andon.stocktags.camhousingbuild";
            break;
        case "cold test":
            $name = "ZR_Assembly.Andon.R_Total_CountCT";
            break;
    }

    $act_time = 10; //minutes

    $ay_array = array();
    $by_array = array();

    $query = "SELECT * FROM {$mainTable} WHERE ( name ='ZR_Assembly.Andon.R_Total_CountZR' OR name = '{$name}') AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $i = 0;
    $k = 0;
    $ay_time = $startTime;
    $by_time = $startTime;

    while ($row = mysqli_fetch_object($result)) {
        if ($row->name == 'ZR_Assembly.Andon.R_Total_CountZR') {
            if (strtotime($row->timestamp) - strtotime($ay_time) > 60 || $i == 0) {
                $ay_array[$i]['val'] = $row->value;
                $ay_array[$i]['date'] = $row->timestamp;
                $i++;
                $ay_time = $row->timestamp;
            }

        } else {
            if (strtotime($row->timestamp) - strtotime($by_time) > 60 || $k == 0) {
                $by_array[$k]['date'] = $row->timestamp;
                $by_array[$k]['val'] = $row->value;
                $k++;
                $by_time = $row->timestamp;
            }

        }
    }

    $chartData = array();
    for ($i = 0; $i < count($ay_array); $i++) {

        for($j=0; $j<count($by_array); $j++) {
            if(abs(strtotime($ay_array[$i]['date']) - strtotime($by_array[$j]['date'])) < 46){
                array_push($chartData, [
                    "date" => $ay_array[$i]['date'],
                    "by" => $by_array[$j]['val'] - $ay_array[$i]['val'],
                ]);

                break;
            }
        }
    }


    $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.R_Total_CountZR' OR 
                name = '{$name}') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";


    $result = $db->query($query);

    $zoneD = 0;
    $value = 0;
    while ($row = mysqli_fetch_object($result)) {

        if ($row->name == 'ZR_Assembly.Andon.R_Total_CountZR') {
            $zoneD += $row->value;
        }

        if ($row->name == $name) {
            $value += $row->value;
        }
    }

    if(count($chartData) > 0 ) {
        $chartData[count($chartData)-1]['date'] = $ay_array[count($ay_array)-1]['date'];
        $chartData[count($chartData)-1]['by'] = $value - $zoneD;
    }


    $g_data = json_encode($chartData, true);

    //Save History
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', '{$g_data}', 'trend_stock')";
        $db->query($insert);
    }

    return $g_data;
}

function get_stock_trend_data_graph($graph_date, $shift, $zone, $history = null)
{
    global $tblAndon, $tblLive, $tblMainGraphHistory, $db;
    global $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $name = "";

    switch ($zone) {
        case "auto":
            $name = "ZR_Assembly.Andon.stocktags.AUTOZONE";
            break;
        case "zone C":
            $name = "ZR_Assembly.Andon.stocktags.ZonecBuild";
            break;
        case "zone A&B":
            $name = "ZR_Assembly.Andon.stocktags.A&B";
            break;
        case "s/b":
            $name = "ZR_Assembly.Andon.stocktags.SHORTBLOCK";
            break;
        case "hsa":
            $name = "ZR_Assembly.Andon.stocktags.HEADSUB";
            break;
        case "chg":
            $name = "ZR_Assembly.Andon.stocktags.camhousingbuild";
            break;
        case "cold test":
            $name = "ZR_Assembly.Andon.R_Total_CountCT";
            break;
    }

    $act_time = 10; //minutes

    $ay_array = array();
    $by_array = array();
    $auto_array = array();
    $ab_array = array();
    $cold_array = array();

    $query = "SELECT * FROM {$mainTable} WHERE ( name ='ZR_Assembly.Andon.R_Total_CountZR' OR name = '{$name}' OR name ='ZR_Assembly.Andon.stocktags.AUTOZONE' OR name ='ZR_Assembly.Andon.stocktags.A&B' OR name ='ZR_Assembly.Andon.R_Total_CountCT') AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC";
    $result = $db->query($query);
    $i = 0;
    $k = 0;
    $auto_i = 0;
    $ab_i = 0;
    $cold_i = 0;
    $ay_time = $startTime;
    $by_time = $startTime;
    $auto_time = $startTime;
    $ab_time = $startTime;
    $cold_time = $startTime;

    while ($row = mysqli_fetch_object($result)) {
        switch ($row->name) {
            case 'ZR_Assembly.Andon.R_Total_CountZR':
                if (strtotime($row->timestamp) - strtotime($ay_time) > 60 || $i == 0) {
                    $ay_array[$i]['val'] = $row->value;
                    $ay_array[$i]['date'] = $row->timestamp;
                    $i++;
                    $ay_time = $row->timestamp;
                }
                break;
            case $name :
                if (strtotime($row->timestamp) - strtotime($by_time) > 60 || $k == 0) {
                    $by_array[$k]['date'] = $row->timestamp;
                    $by_array[$k]['val'] = $row->value;
                    $k++;
                    $by_time = $row->timestamp;
                }
                break;
            case 'ZR_Assembly.Andon.stocktags.AUTOZONE' :
                if (strtotime($row->timestamp) - strtotime($auto_time) > 60 || $auto_i == 0) {
                    $auto_array[$auto_i]['date'] = $row->timestamp;
                    $auto_array[$auto_i]['val'] = $row->value;
                    $auto_i++;
                    $auto_time = $row->timestamp;
                }
                break;
            case 'ZR_Assembly.Andon.stocktags.A&B' :
                if (strtotime($row->timestamp) - strtotime($ab_time) > 60 || $ab_i == 0) {
                    $ab_array[$ab_i]['date'] = $row->timestamp;
                    $ab_array[$ab_i]['val'] = $row->value;
                    $ab_i++;
                    $ab_time = $row->timestamp;
                }
                break;
            case 'ZR_Assembly.Andon.R_Total_CountCT' :
                if (strtotime($row->timestamp) - strtotime($cold_time) > 60 || $cold_i == 0) {
                    $cold_array[$cold_i]['date'] = $row->timestamp;
                    $cold_array[$cold_i]['val'] = $row->value;
                    $cold_i++;
                    $cold_time = $row->timestamp;
                }
                break;
        }
    }

    $chartData = array();
    for ($i = 0; $i < count($ay_array); $i++) {

        for($j=0; $j<count($by_array); $j++) {
            if(abs(strtotime($ay_array[$i]['date']) - strtotime($by_array[$j]['date'])) < 46){
                array_push($chartData, [
                    "date" => $ay_array[$i]['date'],
                    "val" => $ay_array[$i]['val'],
                    "by" => $by_array[$j]['val'] - $ay_array[$i]['val'],
                ]);
                break;
            }
        }
    }


    foreach($chartData as $index=>$data) {

        for($j=0; $j<count($auto_array); $j++) {
            if(abs(strtotime($data['date']) - strtotime($auto_array[$j]['date'])) < 46){
                $chartData[$index]['auto'] = $auto_array[$j]['val'] - $data['val'];
                break;
            }
        }

        for($j=0; $j<count($ab_array); $j++) {
            if(abs(strtotime($data['date']) - strtotime($ab_array[$j]['date'])) < 46){
                $chartData[$index]['ab'] = $ab_array[$j]['val'] - $data['val'];
                break;
            }
        }

        for($j=0; $j<count($cold_array); $j++) {
            if(abs(strtotime($data['date']) - strtotime($cold_array[$j]['date'])) < 46){
                $chartData[$index]['cold'] = $cold_array[$j]['val'] - $data['val'];
                break;
            }
        }

    }


    $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.R_Total_CountZR' OR 
                name = '{$name}' OR name ='ZR_Assembly.Andon.stocktags.AUTOZONE' OR name ='ZR_Assembly.Andon.stocktags.A&B' OR name ='ZR_Assembly.Andon.R_Total_CountCT') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";


    $result = $db->query($query);

    $zoneD = 0;
    $value = 0;
    $auto = 0;
    $ab = 0;
    $cold = 0;
    while ($row = mysqli_fetch_object($result)) {

        if ($row->name == 'ZR_Assembly.Andon.R_Total_CountZR') {
            $zoneD += $row->value;
        }

        if ($row->name == $name) {
            $value += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.AUTOZONE') {
            $auto += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.stocktags.A&B') {
            $ab += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.R_Total_CountCT') {
            $cold += $row->value;
        }

    }

    if(count($chartData) > 0 ) {
        $chartData[count($chartData)-1]['date'] = $ay_array[count($ay_array)-1]['date'];
        $chartData[count($chartData)-1]['by'] = $value - $zoneD;
        $chartData[count($chartData)-1]['auto'] = $auto - $zoneD;
        $chartData[count($chartData)-1]['ab'] = $ab - $zoneD;
        $chartData[count($chartData)-1]['cold'] = $cold - $zoneD;
    }


    $g_data = json_encode($chartData, true);

    //Save History
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', '{$zone}', '{$g_data}', 'trend_stock')";
        $db->query($insert);
    }

    return $g_data;
}

//=============================================================
//Get All Page Graph History Data
//=============================================================
function get_history_data($graph_date, $shift, $zone, $data_type)
{
    global $db, $tblMainGraphHistory;
    if ($zone != '') {
        $query = "SELECT * FROM {$tblMainGraphHistory} WHERE graph_date = '{$graph_date}' AND graph_shift = '{$shift}' AND graph_zone = '{$zone}' AND data_type = '{$data_type}' limit 1 ";
    } else {
        $query = "SELECT * FROM {$tblMainGraphHistory} WHERE graph_date = '{$graph_date}' AND graph_shift = '{$shift}' AND data_type = '{$data_type}' limit 1 ";
    }

    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row) {  //If exist history.
        $data = $row->graph_data;
    } else {    //If no exist history
        switch ($data_type) {
            case 'all_zone' :
                $data = get_live_all_zone($graph_date, $shift, "history");
                break;
            case 'graph':
                $data = get_live_data($graph_date, $shift, $zone, "history");
                break;
            case 'report_graph' :
                $data = get_live_all_zone_report($graph_date, $shift, "history");
                break;
            case 'nw_sps':
                $data = get_nw_sps_data($graph_date, $shift, $zone, "history");
                break;
            case 'auto_zone':
                $data = get_autozone_data($graph_date, $shift, $zone, "history");
                break;
            case 'stock_data':
                $data = get_stock_data($graph_date, $shift, "history");
                break;
            case 'trend_stock':
                $data = get_stock_trend_data($graph_date, $shift, $zone, "history");
                break;
            case 'fw':
                $data = get_fw_data($graph_date, $shift, $zone, "history");
                break;
            default:
                $data = '{}';
                break;
        }
    }

    return $data;
}

function get_start_end_time($graph_date, $shift)
{
    global $today, $tomorrow;
    global $shift_settings;

    $graph_week = date('N', strtotime($graph_date));

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    $date['start'] = $day . " " . $shift_settings[$shiftKind]['start'];
    $date['end'] = $nextDay . " " . $shift_settings[$shiftKind]['end'];
    return $date;
}

function make_time_string($time)
{
    if (strlen($time) < 5) {
        $time = "0" . $time;
    }
    return $time;
}

function convert_date_string($date)
{
    $string = explode("-", $date);
    return $string[2] . '-' . $string[1] . '-' . $string[0];
}

function check_error_list($graph_date, $shift, $zone, $error_kind)
{
    global $tblFaults, $db;

    return;

    //Own Fault Data
    if ($error_kind == "own") {
        $chk_log = check_andon_log("check_man_fault");
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC limit 1";
        $result = $db->query($query);
        $count = mysqli_num_rows($result);
        if ($count == 0 && $chk_log == true) {
            get_live_data($graph_date, $shift, $zone);
        }
    }

    //FW Fault DATA
    if ($error_kind == "fw") {
        $chk_log = check_andon_log("check_fw_fault");
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='fw_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC limit 1";
        $result = $db->query($query);
        $count = mysqli_num_rows($result);
        if ($count == 0 && $chk_log == true) {
            get_live_data($graph_date, $shift, $zone);
        }
    }

    if ($error_kind == "nw_sps") {
        if ($zone == "d") {
            //No work time
            $chk_log = check_andon_log("check_nw_fault_d");
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' ANd part_name = 'ZoneD_nowork_time' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC limit 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if ($count == 0 && $chk_log == true) {
                get_live_data($graph_date, $shift, $zone);
            }

            //No work SPS time
            $chk_log = check_andon_log("check_nw_sps_fault_d");
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' ANd part_name = 'ZoneD_nowork_sps_time' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC limit 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if ($count == 0 && $chk_log == true) {
                get_live_data($graph_date, $shift, $zone);
            }
        } else if ($zone == "c") {
            $chk_log = check_andon_log("check_nw_fault_c");
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND part_name = 'ZONEC.ZONECNOWORKTIME' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC limit 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if ($count == 0 && $chk_log == true) {
                get_live_data($graph_date, $shift, $zone);
            }
        } else { //A&B
            $chk_log = check_andon_log("check_nw_fault_ab");
            $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' ANd part_name = 'ZONE-A/B-NOWORK-TIME' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC limit 1";
            $result = $db->query($query);
            $count = mysqli_num_rows($result);
            if ($count == 0 && $chk_log == true) {
                get_live_data($graph_date, $shift, $zone);
            }

        }
    }
}

function get_process_members($process, $graph_zone, $selectId=null, $all_members)
{
    global $tblMemberProcesses, $db;

    $select = "SELECT * FROM {$tblMemberProcesses} WHERE process = '{$process}' AND mp_zone='{$graph_zone}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);

    echo "<option></option>";

    if($num == 0) {
        echo "";
    } else {
        $row = mysqli_fetch_object($res);
        $members = explode(",", $row->members);
        foreach($members as $member) {
            if(in_array($member, $all_members)) {
                if($selectId != null && $selectId == $member)
                    echo "<option value='".$member."' selected>";
                else
                    echo "<option value='".$member."'>";
                echo get_member_name($member);
                echo "</option>";
            }

        }
    }
}

function get_member_name($id)
{
    global $tblSettings, $db;
    $select = "SELECT * FROM {$tblSettings} WHERE id = '{$id}' limit 1";
    $res = $db->query($select);
    $num = mysqli_num_rows($res);
    if($num == 0) {
        return "";
    } else {
        $row = mysqli_fetch_object($res);
        return $row->set_value;
    }
}

function get_manning_status($graph_date, $shift, $graph_zone, $kind = null)
{
    global $db, $tblManningInfo, $tblManningSetting;
    $unallocated_members = 0;
    $query = "SELECT * FROM {$tblManningInfo} WHERE g_shift = '{$shift}' AND g_date='{$graph_date}'";
    $result = $db->query($query);
    $manning = mysqli_fetch_object($result);

    if($manning) {
        $shift_type = $manning->g_shift_type;
        $tl_boxes = json_decode($manning->tl_boxes, true);
        $processes = json_decode($manning->processes, true);
        $other_processes = json_decode($manning->other_processes, true);

        //Current GL
        $allocated['gl'] = $manning->group_leader;
        $query = "SELECT * FROM {$tblManningSetting} WHERE (set_type = 'team_leader' OR set_type = 'group_leader' OR set_type = 'member')  AND shift_type='{$shift_type}'";
        $result = $db->query($query);
        while($row=mysqli_fetch_object($result)){

            $key = $row->set_type;

            if($tl_boxes) {
                foreach ($tl_boxes as $tl) {
                    foreach ($tl as $member){
                        if($member == $row->id){
                            if(isset($allocated[$key][$member]))
                                $allocated[$key][$member] += 1;
                            else
                                $allocated[$key][$member] = 1;
                        }
                    }
                }
            }

            if($processes) {
                foreach ($processes as $process) {
                    foreach ($process as $member){
                        if($member == $row->id){
                            if(isset($allocated[$key][$member]))
                                $allocated[$key][$member] += 1;
                            else
                                $allocated[$key][$member] = 1;
                        }
                    }
                }
            }

            if($other_processes) {
                foreach ($other_processes as $process) {
                    foreach ($process as $member){
                        $members = explode(",", $member);
                        foreach($members as $m) {
                            if($m == $row->id){
                                if(isset($allocated[$key][$m]))
                                    $allocated[$key][$m] += 1;
                                else
                                    $allocated[$key][$m] = 1;
                            }
                        }

                    }
                }
            }
        }


        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'group_leader' AND shift_type='{$shift_type}' AND id != '{$allocated['gl']}'";
        $result = $db->query($query);
        $num = mysqli_num_rows($result);
        if($num > 0) {
            while ($row = mysqli_fetch_array($result)) {
                if(!isset($allocated['group_leader'][$row['id']])) {
                    $unallocated_members ++;
                } else {
                    if($allocated['group_leader'][$row['id']] < 4) {
                        $unallocated_members ++;
                    }
                }
            }
        }

        if($unallocated_members == 0) {
            $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'team_leader' AND shift_type='{$shift_type}' AND id != '{$allocated['gl']}'";
            $result = $db->query($query);
            $num = mysqli_num_rows($result);
            if($num > 0) {
                while ($row = mysqli_fetch_array($result)) {
                    if(!isset($allocated['team_leader'][$row['id']])) {
                        $unallocated_members ++;
                    } else{
                        if($allocated['team_leader'][$row['id']] < 4) {
                            $unallocated_members ++;
                        }
                    }
                }
            }
        }

        if($unallocated_members == 0) {
            $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'member' AND shift_type='{$shift_type}' AND id != '{$allocated['gl']}'";
            $result = $db->query($query);
            $num = mysqli_num_rows($result);
            if($num > 0) {
                while ($row = mysqli_fetch_array($result)) {
                    if(!isset($allocated['member'][$row['id']])) {
                        $unallocated_members ++;
                    } else {
                        if($allocated['member'][$row['id']] < 4) {
                            $unallocated_members ++;
                        }
                    }
                }
            }
        }
    } else{
        $shift_type = "not set";
        $unallocated_members  = 100;
    }

    $data['shift_type'] = $shift_type;
    $data['unallocated_members'] = $unallocated_members;

    return $data;
}

function get_all_manning_members($graph_zone, $kind=null)
{
    global $db, $tblSettings;
    $members = array();
    if($kind == null)
        $kind = 1;

    $m_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'manning_member' AND set_zone ='{$graph_zone}' AND activated = {$kind}";
    $m_res = $db->query($m_query);
    while($m_row = mysqli_fetch_object($m_res)){
        array_push($members, $m_row->id);
    }

    return $members;
}

function get_red_stopped_data($graph_date, $shift)
{
    global $tblAndon, $tblLive, $tblFaults, $db, $current , $today, $tblRedAndon;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $history = "";

    if($graph_date != $today) {
        $query = "SELECT * FROM {$tblRedAndon} WHERE andon_date = '{$graph_date}' AND shift = '{$shift}' AND andon_machine = 'andon' limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if($row) {
            //$data = json_decode($row->data, true);
            $data = $row->g_data;
            return $data;
        } else {
            $history = "empty";
        }
    }

    if($history == "empty" || $graph_date == $today) {
        $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
        if(strtotime($startTime) < strtotime($two_days_ago)) {
            $mainTable = $tblAndon;
        } else{
            $mainTable = $tblLive;
        }

        $data = array();

        check_error_list($graph_date, $shift, 'd', 'own');
        check_error_list($graph_date, $shift, 'c', 'own');
        check_error_list($graph_date, $shift, 'a&b', 'own');

        $zdstopcount1 = 0;
        $zdstopcount2 = 0;
        $zdstopcount3 = 0;
        $zdstopcount4 = 0;
        $zdstopcount5 = 0;
        $zdstopcount6 = 0;
        $zdstopcount7 = 0;
        $zdstopcount8 = 0;
        $zdstopcount9 = 0;
        $zdstopcount10 = 0;
        $zdstopcount11 = 0;
        $zdstopcount12 = 0;
        $zdstopcount13 = 0;
        $zdstopcount14 = 0;
        $zdstopcount15 = 0;
        $zdstopcount16 = 0;
        $zdstopcount17 = 0;
        $zdstopcount18 = 0;
        $zdstopcount19 = 0;
        $zdstopcount20 = 0;

        $tags = [
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT',
            'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT',
            'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT',
            'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT',
            'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT'
        ];

        foreach ($tags as $tag) {
            $query = "SELECT * FROM {$mainTable} WHERE name = '{$tag}' AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' ORDER BY timestamp DESC limit 1";
            $result = $db->query($query);
            $row= mysqli_fetch_object($result);
            if($row){
                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT') {
                    $zdstopcount1 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT') {
                    $zdstopcount2 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT') {
                    $zdstopcount3 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT') {
                    $zdstopcount4 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT') {
                    $zdstopcount5 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT') {
                    $zdstopcount6 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT') {
                    $zdstopcount7 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT') {
                    $zdstopcount8 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT') {
                    $zdstopcount9 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT') {
                    $zdstopcount10 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT') {
                    $zdstopcount11 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT') {
                    $zdstopcount12 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT') {
                    $zdstopcount13 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT') {
                    $zdstopcount14 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT') {
                    $zdstopcount15 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT') {
                    $zdstopcount16 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT') {
                    $zdstopcount17 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT') {
                    $zdstopcount18 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT') {
                    $zdstopcount19 += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT') {
                    $zdstopcount20 += $row->value;
                }
            }

        }

        $data['andon1'] = $zdstopcount1;
        $data['andon2'] = $zdstopcount2;
        $data['andon3'] = $zdstopcount3;
        $data['andon4'] = $zdstopcount4;
        $data['andon5'] = $zdstopcount5;
        $data['andon6'] = $zdstopcount6;
        $data['andon7'] = $zdstopcount7;
        $data['andon8'] = $zdstopcount8;
        $data['andon9'] = $zdstopcount9;
        $data['andon10'] = $zdstopcount10;
        $data['andon11'] = $zdstopcount11;
        $data['andon12'] = $zdstopcount12;
        $data['andon13'] = $zdstopcount13;
        $data['andon14'] = $zdstopcount14;
        $data['andon15'] = $zdstopcount15;
        $data['andon16'] = $zdstopcount16;
        $data['andon17'] = $zdstopcount17;
        $data['andon18'] = $zdstopcount18;
        $data['andon19'] = $zdstopcount19;
        $data['andon20'] = $zdstopcount20;


        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime21' AND fault_type='man_fault' AND zone='d'";
        $result = $db->query($query);
        $zdstopcount21 = mysqli_num_rows($result);


        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime22' AND fault_type='man_fault' AND zone='d'";
        $result = $db->query($query);
        $zdstopcount22 = mysqli_num_rows($result);


        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime23' AND fault_type='man_fault' AND zone='d'";
        $result = $db->query($query);
        $zdstopcount23 = mysqli_num_rows($result);


        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime24' AND fault_type='man_fault' AND zone='d'";
        $result = $db->query($query);
        $zdstopcount24 = mysqli_num_rows($result);


        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime25' AND fault_type='man_fault' AND zone='d'";
        $result = $db->query($query);
        $zdstopcount25 = mysqli_num_rows($result);

        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime26' AND fault_type='man_fault' AND zone='d'";
        $result = $db->query($query);
        $zdstopcount26 = mysqli_num_rows($result);


        $data['andon21'] = $zdstopcount21;
        $data['andon22'] = $zdstopcount22;
        $data['andon23'] = $zdstopcount23;
        $data['andon24'] = $zdstopcount24;
        $data['andon25'] = $zdstopcount25;
        $data['andon26'] = $zdstopcount26;

        arsort($data);

        $andon_data = json_encode($data, true);

        if($graph_date != $today && $graph_date < $today) {
            $insert = "INSERT INTO {$tblRedAndon} (andon_date, shift, g_data, andon_machine) VALUES ('{$graph_date}', '{$shift}', '{$andon_data}', 'andon')";
            $db->query($insert);
        }

        return $andon_data;
    }
}

function get_red_time_stopped_data($graph_date, $shift)
{
    global $tblLive, $tblAndon, $tblFaults, $db, $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $data = array();

    $zdstoptime1 = 0;
    $zdstoptime2 = 0;
    $zdstoptime3 = 0;
    $zdstoptime4 = 0;
    $zdstoptime5 = 0;
    $zdstoptime6 = 0;
    $zdstoptime7 = 0;
    $zdstoptime8 = 0;
    $zdstoptime9 = 0;
    $zdstoptime10 = 0;
    $zdstoptime11 = 0;
    $zdstoptime12 = 0;
    $zdstoptime13 = 0;
    $zdstoptime14 = 0;
    $zdstoptime15 = 0;
    $zdstoptime16 = 0;
    $zdstoptime17 = 0;
    $zdstoptime18 = 0;
    $zdstoptime19 = 0;
    $zdstoptime20 = 0;

    $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

    $result = $db->query($query);


    while ($row = mysqli_fetch_object($result)) {

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME') {
            $zdstoptime1 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME') {
            $zdstoptime2 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME') {
            $zdstoptime3 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME') {
            $zdstoptime4 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME') {
            $zdstoptime5 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME') {
            $zdstoptime6 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME') {
            $zdstoptime7 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME') {
            $zdstoptime8 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME') {
            $zdstoptime9 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME') {
            $zdstoptime10 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME') {
            $zdstoptime11 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME') {
            $zdstoptime12 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME') {
            $zdstoptime13 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME') {
            $zdstoptime14 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME') {
            $zdstoptime15 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME') {
            $zdstoptime16 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME') {
            $zdstoptime17 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME') {
            $zdstoptime18 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME') {
            $zdstoptime19 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME') {
            $zdstoptime20 += $row->value;
        }
    }

    $data['andon1'] = $zdstoptime1;
    $data['andon2'] = $zdstoptime2;
    $data['andon3'] = $zdstoptime3;
    $data['andon4'] = $zdstoptime4;
    $data['andon5'] = $zdstoptime5;
    $data['andon6'] = $zdstoptime6;
    $data['andon7'] = $zdstoptime7;
    $data['andon8'] = $zdstoptime8;
    $data['andon9'] = $zdstoptime9;
    $data['andon10'] = $zdstoptime10;
    $data['andon11'] = $zdstoptime11;
    $data['andon12'] = $zdstoptime12;
    $data['andon13'] = $zdstoptime13;
    $data['andon14'] = $zdstoptime14;
    $data['andon15'] = $zdstoptime15;
    $data['andon16'] = $zdstoptime16;
    $data['andon17'] = $zdstoptime17;
    $data['andon18'] = $zdstoptime18;
    $data['andon19'] = $zdstoptime19;
    $data['andon20'] = $zdstoptime20;


    $zdstoptime21 = 0;
    $zdstoptime22 = 0;
    $zdstoptime23 = 0;
    $zdstoptime24 = 0;
    $zdstoptime25 = 0;
    $zdstoptime26 = 0;

    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime21' AND fault_type='man_fault' AND zone='d'";
    $result = $db->query($query);
    while ($row = mysqli_fetch_object($result)) {
        $zdstoptime21 += $row->stop_time;
    }


    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime22' AND fault_type='man_fault' AND zone='d'";
    $result = $db->query($query);
    while ($row = mysqli_fetch_object($result)) {
        $zdstoptime22 += $row->stop_time;
    }


    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime23' AND fault_type='man_fault' AND zone='d'";
    $result = $db->query($query);
    while ($row = mysqli_fetch_object($result)) {
        $zdstoptime23 += $row->stop_time;
    }


    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime24' AND fault_type='man_fault' AND zone='d'";
    $result = $db->query($query);
    while ($row = mysqli_fetch_object($result)) {
        $zdstoptime24 += $row->stop_time;
    }


    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime25' AND fault_type='man_fault' AND zone='d'";
    $result = $db->query($query);
    while ($row = mysqli_fetch_object($result)) {
        $zdstoptime25 += $row->stop_time;
    }

    $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND part_name ='ZR_Assembly.Andon.zdstoptime26' AND fault_type='man_fault' AND zone='d'";
    $result = $db->query($query);
    while ($row = mysqli_fetch_object($result)) {
        $zdstoptime26 += $row->stop_time;
    }


    $data['andon21'] = $zdstoptime21;
    $data['andon22'] = $zdstoptime22;
    $data['andon23'] = $zdstoptime23;
    $data['andon24'] = $zdstoptime24;
    $data['andon25'] = $zdstoptime25;
    $data['andon26'] = $zdstoptime26;

    arsort($data);

    $andon_data = json_encode($data);

    return $andon_data;

}

function get_red_yellow_stopped_data($graph_date, $shift)
{
    global $tblLive, $tblAndon, $db, $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $data = array();

    $zdstopyellowcount1 = 0;
    $zdstopyellowcount2 = 0;
    $zdstopyellowcount3 = 0;
    $zdstopyellowcount4 = 0;
    $zdstopyellowcount5 = 0;
    $zdstopyellowcount6 = 0;
    $zdstopyellowcount7 = 0;
    $zdstopyellowcount8 = 0;
    $zdstopyellowcount9 = 0;
    $zdstopyellowcount10 = 0;
    $zdstopyellowcount11 = 0;
    $zdstopyellowcount12 = 0;
    $zdstopyellowcount13 = 0;
    $zdstopyellowcount14 = 0;
    $zdstopyellowcount15 = 0;
    $zdstopyellowcount16 = 0;
    $zdstopyellowcount17 = 0;
    $zdstopyellowcount18 = 0;
    $zdstopyellowcount19 = 0;
    $zdstopyellowcount20 = 0;
    $zdstopyellowcount21 = 0;
    $zdstopyellowcount22 = 0;
    $zdstopyellowcount23 = 0;
    $zdstopyellowcount24 = 0;
    $zdstopyellowcount25 = 0;
    $zdstopyellowcount26 = 0;

    $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-COUNT' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-COUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWCOUNT' OR  
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT21' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT22' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT23' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT24' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT25' OR 
                name = 'ZR_Assembly.Andon.ZDYCOUNT26') AND TIMESTAMP >= '{$startTime}' AND TIMESTAMP <= '{$endTime}' GROUP BY `name`";

    $result = $db->query($query);


    while ($row = mysqli_fetch_object($result)) {

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-YELLOW-COUNT') {
            $zdstopyellowcount1 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-YELLOW-COUNT') {
            $zdstopyellowcount2 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-YELLOW-COUNT') {
            $zdstopyellowcount3 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-YELLOW-COUNT') {
            $zdstopyellowcount4 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-YELLOW-COUNT') {
            $zdstopyellowcount5 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-YELLOW-COUNT') {
            $zdstopyellowcount6 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-YELLOW-COUNT') {
            $zdstopyellowcount7 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-YELLOW-COUNT') {
            $zdstopyellowcount8 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-YELLOW-COUNT') {
            $zdstopyellowcount9 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-YELLOW-COUNT') {
            $zdstopyellowcount10 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-YELLOW-COUNT') {
            $zdstopyellowcount11 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-YELLOW-COUNT') {
            $zdstopyellowcount12 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-YELLOW-COUNT') {
            $zdstopyellowcount13 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-YELLOW-COUNT') {
            $zdstopyellowcount14 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-YELLOW-COUNT') {
            $zdstopyellowcount15 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-YELLOW-COUNT') {
            $zdstopyellowcount16 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-YELLOW-COUNT') {
            $zdstopyellowcount17 += $row->value;
        }

        if($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18YELLOWCOUNT') {
            $zdstopyellowcount18 += $row->value;
        }

        if($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19YELLOWCOUNT') {
            $zdstopyellowcount19 += $row->value;
        }

        if($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20YELLOWCOUNT') {
            $zdstopyellowcount20 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT21') {
            $zdstopyellowcount21 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT22') {
            $zdstopyellowcount22 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT23') {
            $zdstopyellowcount23 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT24') {
            $zdstopyellowcount24 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT25') {
            $zdstopyellowcount25 += $row->value;
        }

        if ($row->name == 'ZR_Assembly.Andon.ZDYCOUNT26') {
            $zdstopyellowcount26 += $row->value;
        }

    }

    $data['andon1'] = $zdstopyellowcount1;
    $data['andon2'] = $zdstopyellowcount2;
    $data['andon3'] = $zdstopyellowcount3;
    $data['andon4'] = $zdstopyellowcount4;
    $data['andon5'] = $zdstopyellowcount5;
    $data['andon6'] = $zdstopyellowcount6;
    $data['andon7'] = $zdstopyellowcount7;
    $data['andon8'] = $zdstopyellowcount8;
    $data['andon9'] = $zdstopyellowcount9;
    $data['andon10'] = $zdstopyellowcount10;
    $data['andon11'] = $zdstopyellowcount11;
    $data['andon12'] = $zdstopyellowcount12;
    $data['andon13'] = $zdstopyellowcount13;
    $data['andon14'] = $zdstopyellowcount14;
    $data['andon15'] = $zdstopyellowcount15;
    $data['andon16'] = $zdstopyellowcount16;
    $data['andon17'] = $zdstopyellowcount17;
    $data['andon18'] = $zdstopyellowcount18;
    $data['andon19'] = $zdstopyellowcount19;
    $data['andon20'] = $zdstopyellowcount20;
    $data['andon21'] = $zdstopyellowcount21;
    $data['andon22'] = $zdstopyellowcount22;
    $data['andon23'] = $zdstopyellowcount23;
    $data['andon24'] = $zdstopyellowcount24;
    $data['andon25'] = $zdstopyellowcount25;
    $data['andon26'] = $zdstopyellowcount26;

    arsort($data);

    $andon_data = json_encode($data);

    return $andon_data;

}

function get_nw_graph_data($graph_date, $shift, $zone, $graph_kind, $fault_type, $shift_range)
{
    global $tblFaults, $db;

    if($shift_range == 0) {
        $start_date = $graph_date;
        $time_space = "+30 minutes";
    } else if($shift_range == 2) {
        $start_date = date('Y-m-d', strtotime("-1 days", strtotime($graph_date)));
        //$time_space = "+60 minutes";
        $time_space = "+30 minutes";
    } else if($shift_range == 4) {
        $start_date = date('Y-m-d', strtotime("-2 days", strtotime($graph_date)));
        //$time_space = "+120 minutes";
        $time_space = "+30 minutes";
    } else{
        $start_date = date('Y-m-d', strtotime("-3 days", strtotime($graph_date)));
        //$time_space = "+240 minutes";
        $time_space = "+30 minutes";
    }

    if($shift == "shift1&2") {
        $timeset1 = get_start_end_time($start_date, "shift1");
        $timeset2 = get_start_end_time($graph_date, "shift2");

        $start = $timeset1['start'];
        $end = $timeset2['end'];
    } else {
        $timeset1 = get_start_end_time($start_date, $shift);
        $timeset2 = get_start_end_time($graph_date, $shift);

        $start = $timeset1['start'];
        $end = $timeset2['end'];
    }


    $start_time = $start;

    $data = array();

    while (strtotime($start_time) < strtotime($end)) {
        $end_time = date("Y-m-d H:i:s", strtotime($time_space, strtotime($start_time)));
        $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type='nw_fault' AND reason='{$fault_type}' AND zone='{$zone}'";
        $result = $db->query($query);
        $nw_time = 0;

        $nw_count = mysqli_num_rows($result);
        while ($row = mysqli_fetch_object($result)) {
            $nw_time += $row->stop_time;

            if($row->description != "") {
                $description = json_decode($row->description, true);
                if($description != null){
                    if($description['action_taken']) {
                        $display_time = explode(" ", $row->fault_datetime);
                        array_push($data, [
                            "d_time" => substr($display_time[1], 0, 5),
                            "fault_time" => $nw_time,
                            "taken" => $description['action_taken'],
                            "time" => $nw_time,
                        ]);
                    }

                }
            }
        }

        $start_time = $end_time;

        $display_time = explode(" ", $start_time);

        if($graph_kind=='td_time') {
            array_push($data, [
                "d_time" => substr($display_time[1], 0, 5),
                //"count" => $nw_count,
                "time" => $nw_time,
            ]);
        } else {
            array_push($data, [
                "d_time" => substr($display_time[1], 0, 5),
                "count" => $nw_count,
                //"time" => $nw_time,
            ]);
        }

    }


    return $data;

}

function get_nw_graph_data1($graph_date, $shift, $zone, $filter_count, $filter_time)
{
    global $tblFaults, $db, $tblSettings, $current;

    $data = array();

    $timeset = get_start_end_time($graph_date, $shift);

    $start = $timeset['start'];
    $end = $timeset['end'];

    //sort

    //Get reasons
    $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'nw_fault' AND set_zone='{$zone}'";
    $option_result = $db->query($option_query);
    $reasons = array();
    while ($reason = mysqli_fetch_array($option_result)) {
        array_push($reasons, $reason['set_value']);
    }

    $r_counts = array();

    if($filter_time == "shift") {
        $start_ = $start;
        $end_ = $end;
    } else if($filter_time == "30mins") {
        $end_ = $end;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-30 minutes", strtotime($end_)));
    } else {
        $end_ = $end;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-2 hours", strtotime($end_)));
    }


    if($filter_count == "count") {
        foreach($reasons as $reason) {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type='nw_fault' AND reason='{$reason}' AND zone='{$zone}'";
            $result = $db->query($query);
            $r_counts[$reason] = mysqli_num_rows($result);
        }
    } else {
        foreach($reasons as $reason) {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type='nw_fault' AND reason='{$reason}' AND zone='{$zone}'";
            $result = $db->query($query);
            $r_counts[$reason] = 0;

            while ($row = mysqli_fetch_object($result)) {
                $r_counts[$reason] += $row->stop_time;
            }
        }
    }

    arsort($r_counts);

    //Get start and end for 30mins
    if(strtotime($current) >= strtotime($start) && strtotime($current) <= strtotime($end)) {
        $end = $current;
        $start_tmp = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($end)));

        if(strtotime($start) < strtotime($start_tmp)) {
            $start = $start_tmp;
        }
    } else{
        $start = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($end)));
    }


    $i = 0;
    foreach($r_counts as $key=>$reason){

        if($i<5) {
            $start_time = $start;

            $data[$key] = array();

            while (strtotime($start_time) < strtotime($end)) {
                $end_time = date("Y-m-d H:i:s", strtotime("+2 minutes", strtotime($start_time)));
                $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type='nw_fault' AND reason='{$key}' AND zone='{$zone}'";
                $result = $db->query($query);
                $nw_time = 0;

                $nw_count = mysqli_num_rows($result);
                while ($row = mysqli_fetch_object($result)) {
                    $nw_time += $row->stop_time;

                    if($row->description != "") {
                        $description = json_decode($row->description, true);
                        if($description != null){
                            if($description['action_taken']) {
                                $display_time = explode(" ", $row->fault_datetime);
                                array_push($data[$key], [
                                    "d_time" => substr($display_time[1], 0, 5),
                                    "fault_time" => $nw_time,
                                    "taken" => $description['action_taken'],
                                    "time" => $nw_time,
                                ]);
                            }

                        }
                    }
                }

                $start_time = $end_time;

                $display_time = explode(" ", $start_time);

                array_push($data[$key], [
                    "d_time" => substr($display_time[1], 0, 5),
                    "count" => $nw_count,
                    "time" => $nw_time,
                ]);
            }

            $i++;
        }

    }

    $g_data = json_encode($data);

    return $g_data;

}

function get_fw_graph_data($graph_date, $shift, $zone, $graph_kind, $fault_type, $shift_range)
{
    global $tblFaults, $db;

    if($shift_range == 0) {
        $start_date = $graph_date;
        $time_space = "+30 minutes";
    } else if($shift_range == 2) {
        $start_date = date('Y-m-d', strtotime("-1 days", strtotime($graph_date)));
        //$time_space = "+60 minutes";
        $time_space = "+30 minutes";
    } else if($shift_range == 4) {
        $start_date = date('Y-m-d', strtotime("-2 days", strtotime($graph_date)));
        //$time_space = "+120 minutes";
        $time_space = "+30 minutes";
    } else{
        $start_date = date('Y-m-d', strtotime("-3 days", strtotime($graph_date)));
        //$time_space = "+240 minutes";
        $time_space = "+30 minutes";
    }


    if($shift == "shift1&2") {
        $timeset1 = get_start_end_time($start_date, "shift1");
        $timeset2 = get_start_end_time($graph_date, "shift2");

        $start = $timeset1['start'];
        $end = $timeset2['end'];
    } else {
        $timeset1 = get_start_end_time($start_date, $shift);
        $timeset2 = get_start_end_time($graph_date, $shift);

        $start = $timeset1['start'];
        $end = $timeset2['end'];
    }

    $start_time = $start;

    $data = array();

    while (strtotime($start_time) < strtotime($end)) {
        $end_time = date("Y-m-d H:i:s", strtotime($time_space, strtotime($start_time)));
        $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type='fw_fault' AND reason='{$fault_type}' AND zone='{$zone}'";
        $result = $db->query($query);
        $nw_time = 0;

        $nw_count = mysqli_num_rows($result);
        while ($row = mysqli_fetch_object($result)) {
            $nw_time += $row->stop_time;

            if($row->description != "") {
                $description = json_decode($row->description, true);
                if($description != null){
                    if($description['action_taken']) {
                        $display_time = explode(" ", $row->fault_datetime);
                        array_push($data, [
                            "d_time" => substr($display_time[1], 0, 5),
                            "date_time" => $start_time,
                            "fault_time" => $nw_time,
                            "taken" => $description['action_taken'],
                            "time" => $nw_time,
                        ]);
                    }

                }
            }
        }

        $start_time = $end_time;

        $display_time = explode(" ", $start_time);

        if($graph_kind=='td_time') {
            array_push($data, [
                "d_time" => substr($display_time[1], 0, 5),
                "date_time" => $start_time,
                //"count" => $nw_count,
                "time" => $nw_time,
            ]);
        } else {
            array_push($data, [
                "d_time" => substr($display_time[1], 0, 5),
                "date_time" => $start_time,
                "count" => $nw_count,
                //"time" => $nw_time,
            ]);
        }

    }

    return $data;
}

function get_fw_graph_data1($graph_date, $shift, $zone, $filter_count, $filter_time)
{
    global $current, $tblFaults, $db, $tblSettings;

    $data = array();

    $timeset = get_start_end_time($graph_date, $shift);

    $start = $timeset['start'];
    $end = $timeset['end'];

    //Get reasons
    $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'fw_fault' AND set_zone='{$zone}'";
    $option_result = $db->query($option_query);
    $reasons = array();
    while ($reason = mysqli_fetch_array($option_result)) {
        array_push($reasons, $reason['set_value']);
    }

    $r_counts = array();

    if($filter_time == "shift") {
        $start_ = $start;
        $end_ = $end;
    } else if($filter_time == "30mins") {
        $end_ = $end;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-30 minutes", strtotime($end_)));
    } else {
        $end_ = $end;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-2 hours", strtotime($end_)));
    }


    if($filter_count == "count") {
        foreach($reasons as $reason) {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type='fw_fault' AND reason='{$reason}' AND zone='{$zone}'";
            $result = $db->query($query);
            $r_counts[$reason] = mysqli_num_rows($result);
        }
    } else {
        foreach($reasons as $reason) {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type='fw_fault' AND reason='{$reason}' AND zone='{$zone}'";
            $result = $db->query($query);
            $r_counts[$reason] = 0;

            while ($row = mysqli_fetch_object($result)) {
                $r_counts[$reason] += $row->stop_time;
            }
        }
    }

    arsort($r_counts);

    //Get start and end for 30mins
    if(strtotime($current) >= strtotime($start) && strtotime($current) <= strtotime($end)) {
        $end = $current;
        $start_tmp = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($end)));

        if(strtotime($start) < strtotime($start_tmp)) {
            $start = $start_tmp;
        }
    } else{
        $start = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($end)));
    }

    $i = 0;

    foreach($r_counts as $key=>$reason){

        if($i<5) {
            $start_time = $start;

            $data[$key] = array();

            while (strtotime($start_time) < strtotime($end)) {
                $end_time = date("Y-m-d H:i:s", strtotime("+2 minutes", strtotime($start_time)));
                $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type='fw_fault' AND reason='{$key}' AND zone='{$zone}'";
                $result = $db->query($query);
                $nw_time = 0;

                $nw_count = mysqli_num_rows($result);
                while ($row = mysqli_fetch_object($result)) {
                    $nw_time += $row->stop_time;

                    if($row->description != "") {
                        $description = json_decode($row->description, true);
                        if($description != null){
                            if($description['action_taken']) {
                                $display_time = explode(" ", $row->fault_datetime);
                                array_push($data[$key], [
                                    "d_time" => substr($display_time[1], 0, 5),
                                    "fault_time" => $nw_time,
                                    "taken" => $description['action_taken'],
                                    "time" => $nw_time,
                                ]);
                            }

                        }
                    }
                }

                $start_time = $end_time;

                $display_time = explode(" ", $start_time);

                array_push($data[$key], [
                    "d_time" => substr($display_time[1], 0, 5),
                    "count" => $nw_count,
                    "time" => $nw_time,
                ]);
            }

            $i++;
        }

    }

    $g_data = json_encode($data);

    return $g_data;
}

function get_own_graph_data($graph_date, $shift, $zone, $graph_kind, $fault_type, $shift_range)
{
    global $tblLive, $tblFaults, $tblAndon, $db, $tblAndonMachines, $current;

    $fault_type = str_replace('andon', '', $fault_type);

    if($shift_range == 0) {
        $start_date = $graph_date;
        $time_space = "+30 minutes";
    } else if($shift_range == 2) {
        $start_date = date('Y-m-d', strtotime("-1 days", strtotime($graph_date)));
        //$time_space = "+60 minutes";
        $time_space = "+30 minutes";
    } else if($shift_range == 4) {
        $start_date = date('Y-m-d', strtotime("-2 days", strtotime($graph_date)));
        //$time_space = "+120 minutes";
        $time_space = "+30 minutes";
    } else{
        $start_date = date('Y-m-d', strtotime("-3 days", strtotime($graph_date)));
        //$time_space = "+240 minutes";
        $time_space = "+30 minutes";
    }


    if($shift == "shift1&2") {
        $timeset1 = get_start_end_time($start_date, "shift1");
        $timeset2 = get_start_end_time($graph_date, "shift2");

        $startTime = $timeset1['start'];
        $endTime = $timeset2['end'];
    } else {
        $timeset1 = get_start_end_time($start_date, $shift);
        $timeset2 = get_start_end_time($graph_date, $shift);

        $startTime = $timeset1['start'];
        $endTime = $timeset2['end'];
    }


    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $data = array();

    if ($zone == "d"){
        $start_time = $startTime;
        $part_name = "ZR_Assembly.Andon.zdstoptime".$fault_type;
        $yellow_part_name = "ZR_Assembly.Andon.ZDYCOUNT".$fault_type;
        $tmp_zdstopyellowcount = 0;
        $zdstopyellowcount = 0;

        while (strtotime($start_time) < strtotime($endTime)) {

            $end_time = date("Y-m-d H:i:s", strtotime($time_space, strtotime($start_time)));
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND part_name ='{$part_name}' AND fault_type='man_fault' AND zone='{$zone}'";
            $result = $db->query($query);
            $zdstopcount = mysqli_num_rows($result);
            $zdstoptime = 0;


            while ($row = mysqli_fetch_object($result)) {
                $zdstoptime += $row->stop_time;

                if($row->description != "") {
                    $description = json_decode($row->description, true);
                    if($description != null){
                        if($description['action_taken']) {
                            $display_time = explode(" ", $row->fault_datetime);
                            array_push($data, [
                                "d_time" => substr($display_time[1], 0, 5),
                                "fault_time" => $zdstoptime,
                                "taken" => $description['action_taken'],
                                "time" => $zdstoptime,
                            ]);
                        }

                    }
                }
            }


            $query = "SELECT name, value FROM {$mainTable} WHERE name = '{$yellow_part_name}' AND TIMESTAMP >= '{$start_time}' AND TIMESTAMP <= '{$end_time}' ORDER BY value DESC limit 1";
            $result = $db->query($query);
            $row = mysqli_fetch_object($result);

            if($row && $row->value){
                $zdstopyellowcount = $row->value - $tmp_zdstopyellowcount;
                $tmp_zdstopyellowcount = $row->value;
            }


            $start_time = $end_time;
            $display_time = explode(" ", $start_time);



            if($graph_kind=='td_time') {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "time" => $zdstoptime,
                ]);
            } else if($graph_kind == "td_count") {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "count" => $zdstopcount,
                ]);
            } else {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "yellow" => $zdstopyellowcount,
                ]);
            }
        }
    }

    else if ($zone == "c") {
        $start_time = $startTime;

        $count_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$fault_type."REDCOUNT";
        $time_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$fault_type."REDTIME";
        $yellow_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$fault_type."YELLOWCOUNT";


        while (strtotime($start_time) < strtotime($endTime)) {
            $end_time = date("Y-m-d H:i:s", strtotime($time_space, strtotime($start_time)));

            $zdstopyellowcount = 0;
            $zdstopcount = 0;
            $zdstoptime = 0;

            $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
                ( name = '{$count_part_name}' OR  
                  name = '{$time_part_name}' OR 
                  name = '{$yellow_part_name}') AND TIMESTAMP >= '{$start_time}' AND TIMESTAMP <= '{$end_time}' GROUP BY `name`";

            $result = $db->query($query);

            while ($row = mysqli_fetch_object($result)) {

                if($row->name == $count_part_name) {
                    $zdstopcount += $row->value;
                }

                if ($row->name == $time_part_name) {
                    $zdstoptime += $row->value;
                }

                if ($row->name == $zdstopyellowcount) {
                    $zdstopyellowcount += $row->value;
                }
            }

            $start_time = $end_time;
            $display_time = explode(" ", $start_time);

            if($graph_kind=='td_time') {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "time" => $zdstoptime,
                ]);
            } else if($graph_kind == "td_count") {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "count" => $zdstopcount,
                ]);
            } else {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "yellow" => $zdstopyellowcount,
                ]);
            }
        }
    }

    else { /////A&B

        /// //GET ANDON MACHINES
        $query = "SELECT * FROM {$tblAndonMachines}";
        $result = $db->query($query);
        $machines = array();
        while($row=mysqli_fetch_object($result)) {
            $machines[$row->andon] = $row->machines;
        }

        $start_time = $startTime;
        $yellow_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$fault_type."-YELLOW-COUNT";

        while (strtotime($start_time) < strtotime($endTime)) {
            $end_time = date("Y-m-d H:i:s", strtotime($time_space, strtotime($start_time)));

            $zdstopyellowcount = 0;

            $query = "SELECT name , value FROM {$mainTable} WHERE  name = '{$yellow_part_name}' AND TIMESTAMP >= '{$start_time}' AND TIMESTAMP <= '{$end_time}' ORDER BY value DESC limit 1";

            $result = $db->query($query);
            $row = mysqli_fetch_object($result);

            if($row)
                $zdstopyellowcount = $row->value;

            foreach($machines as $idx => $machine){
                $machine_names = explode(",", $machine);

                $part_names = array();

                foreach ($machine_names as $name) {
                    array_push($part_names , "ZR_Assembly.Andon.A&B.MACHINE.".$name."-TIME");
                }

                $name_array = implode("','",$part_names);

                $q = "SELECT * FROM {$tblFaults} WHERE part_name IN ('".$name_array."') AND fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type ='machine_fault' AND zone = 'a&b'";

                $res = $db->query($q);
                $machinecount[$idx] = mysqli_num_rows($res);
            }

            $display_time = explode(" ", $end_time);

            if(!isset($machinecount[$fault_type]))
                $machinecount[$fault_type] = 0;

            $andon_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$fault_type."-RED-TIME";

            $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$andon_part_name}' AND fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type = 'man_fault' AND zone = 'a&b'";
            $result = $db->query($query);
            $zdstopcount = mysqli_num_rows($result);
            $zdstoptime = 0;

            while($fault = mysqli_fetch_object($result)){
                $zdstoptime += $fault->stop_time;
            }

            if($graph_kind=='td_time') {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "time" => $zdstoptime,
                ]);
            } else if($graph_kind == "td_count") {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "count" => $zdstopcount,
                ]);
            } else if($graph_kind == "td_yellow") {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "yellow" => $zdstopyellowcount,
                    "machine" => $machinecount[$fault_type],
                ]);
            } else {
                array_push($data, [
                    "d_time" => substr($display_time[1], 0, 5),
                    "machine" => $machinecount[$fault_type],
                ]);
            }

            $start_time = $end_time;
        }
    }

    return $data;
}

function get_own_graph_data1($graph_date, $shift, $zone, $filter_count, $filter_time)
{

    global $tblLive, $tblFaults, $tblAndon, $db, $tblAndonMachines, $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($startTime) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    $data = array();


    $r_counts = array();

    if($filter_time == "shift") {
        $start_ = $startTime;
        $end_ = $endTime;
    } else if($filter_time == "30mins") {
        $end_ = $endTime;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-30 minutes", strtotime($end_)));
    } else {
        $end_ = $endTime;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-2 hours", strtotime($end_)));
    }

    if ($zone == "d") {
        check_error_list($graph_date, $shift, $zone, 'own');

        //GET SORT
        $andons = ['21', '22', '23','24','25','26'];
        if($filter_count == "count") {
            foreach($andons as $andon) {
                $part_name = "ZR_Assembly.Andon.zdstoptime".$andon;
                $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND part_name ='{$part_name}' AND fault_type='man_fault' AND zone='{$zone}'";
                $result = $db->query($query);
                $r_counts[$andon] = mysqli_num_rows($result);
            }
        } else if($filter_count == "time"){
            foreach($andons as $andon) {
                $part_name = "ZR_Assembly.Andon.zdstoptime".$andon;
                $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND part_name ='{$part_name}' AND fault_type='man_fault' AND zone='{$zone}'";
                $result = $db->query($query);
                $r_counts[$andon] = 0;
                while ($row = mysqli_fetch_object($result)) {
                    $r_counts[$andon] += $row->stop_time;
                }
            }
        } else{
            foreach($andons as $andon) {
                $part_name = "ZR_Assembly.Andon.ZDYCOUNT".$andon;
                $r_counts[$andon] = 0;
                $query = "SELECT name, value FROM {$mainTable} WHERE name = '{$part_name}' AND TIMESTAMP >= '{$start_}' AND TIMESTAMP <= '{$end_}' ORDER BY value DESC limit 1";
                $result = $db->query($query);
                $row = mysqli_fetch_object($result);
                if($row)
                    $r_counts[$andon] = $row->value;
            }
        }

        arsort($r_counts);

        //Get start and end for 30mins
        if(strtotime($current) >= strtotime($startTime) && strtotime($current) <= strtotime($endTime)) {
            $endTime = $current;
            $start_tmp = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($endTime)));

            if(strtotime($startTime) < strtotime($start_tmp)) {
                $startTime = $start_tmp;
            }
        } else{
            $startTime = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($endTime)));
        }

        $i = 0;
        foreach($r_counts as $key=>$andon) {

            if($i<5) {
                $start_time = $startTime;

                $part_name = "ZR_Assembly.Andon.zdstoptime".$key;
                $index = "andon".$key;
                $data[$index] = array();
                $yellow_part_name = "ZR_Assembly.Andon.ZDYCOUNT".$key;

                while (strtotime($start_time) < strtotime($endTime)) {

                    $end_time = date("Y-m-d H:i:s", strtotime("+2 minutes", strtotime($start_time)));
                    $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND part_name ='{$part_name}' AND fault_type='man_fault' AND zone='{$zone}'";
                    $result = $db->query($query);
                    $zdstopcount = mysqli_num_rows($result);
                    $zdstoptime = 0;

                    while ($row = mysqli_fetch_object($result)) {
                        $zdstoptime += $row->stop_time;

                        if($row->description != "") {
                            $description = json_decode($row->description, true);
                            if($description != null){
                                if($description['action_taken']) {
                                    $display_time = explode(" ", $row->fault_datetime);
                                    array_push($data[$index], [
                                        "d_time" => substr($display_time[1], 0, 5),
                                        "fault_time" => $zdstoptime,
                                        "taken" => $description['action_taken'],
                                        "time" => $zdstoptime,
                                    ]);
                                }

                            }
                        }
                    }

                    $zdstopyellowcount = 0;
                    $query = "SELECT name, value FROM {$mainTable} WHERE name = '{$yellow_part_name}' AND TIMESTAMP >= '{$start_time}' AND TIMESTAMP <= '{$end_time}' ORDER BY value DESC limit 1";
                    $result = $db->query($query);
                    $row = mysqli_fetch_object($result);
                    if($row)
                        $zdstopyellowcount = $row->value;

                    $start_time = $end_time;
                    $display_time = explode(" ", $start_time);

                    array_push($data[$index], [
                        "d_time" => substr($display_time[1], 0, 5),
                        "count" => $zdstopcount,
                        "time" => $zdstoptime,
                        "yellow" => $zdstopyellowcount,
                    ]);
                }
                $i++;
            }
        }
    } else if ($zone == "c") {
        //GET SORT
        $andons = ['18', '19', '20'];
        if($filter_count == "count") {
            foreach($andons as $andon) {
                $part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andon."REDCOUNT";
                $query = "SELECT name, value FROM {$mainTable} WHERE name = '{$part_name}' AND TIMESTAMP >= '{$start_}' AND TIMESTAMP <= '{$end_}' ORDER BY value DESC limit 1";
                $result = $db->query($query);
                $row = mysqli_fetch_object($result);
                if($row)
                    $r_counts[$andon] = $row->value;
                else
                    $r_counts[$andon] = 0;
            }
        } else if($filter_count == "time"){
            foreach($andons as $andon) {
                $part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andon."REDTIME";
                $query = "SELECT name, value FROM {$mainTable} WHERE name = '{$part_name}' AND TIMESTAMP >= '{$start_}' AND TIMESTAMP <= '{$end_}' ORDER BY value DESC limit 1";
                $result = $db->query($query);
                $r_counts[$andon] = 0;
                $row = mysqli_fetch_object($result);
                if($row)
                    $r_counts[$andon] = $row->value;
            }
        } else {
            foreach($andons as $andon) {
                $yellow_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andon."YELLOWCOUNT";
                $query = "SELECT name, value FROM {$mainTable} WHERE name = '{$yellow_part_name}' AND TIMESTAMP >= '{$start_}' AND TIMESTAMP <= '{$end_}' ORDER BY value DESC limit 1";
                $result = $db->query($query);
                $r_counts[$andon] = 0;
                $row = mysqli_fetch_object($result);
                if($row)
                    $r_counts[$andon] = $row->value;
            }
        }

        arsort($r_counts);

        //Get start and end for 30mins
        if(strtotime($current) >= strtotime($startTime) && strtotime($current) <= strtotime($endTime)) {
            $endTime = $current;
            $start_tmp = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($endTime)));

            if(strtotime($startTime) < strtotime($start_tmp)) {
                $startTime = $start_tmp;
            }
        } else{
            $startTime = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($endTime)));
        }

        $i = 0;

        foreach($r_counts as $key=>$andon) {

            if($i < 5) {
                $start_time = $startTime;

                $count_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$key."REDCOUNT";
                $time_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$key."REDTIME";
                $yellow_part_name = "ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$key."YELLOWCOUNT";

                $index = "andon".$key;
                $data[$index] = array();

                while (strtotime($start_time) < strtotime($endTime)) {
                    $end_time = date("Y-m-d H:i:s", strtotime("+2 minutes", strtotime($start_time)));

                    $zdstopyellowcount = 0;
                    $zdstopcount = 0;
                    $zdstoptime = 0;

                    $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
                ( name = '{$count_part_name}' OR  
                  name = '{$time_part_name}' OR 
                  name = '{$yellow_part_name}') AND TIMESTAMP >= '{$start_time}' AND TIMESTAMP <= '{$end_time}' GROUP BY `name`";

                    $result = $db->query($query);

                    while ($row = mysqli_fetch_object($result)) {

                        if($row->name == $count_part_name) {
                            $zdstopcount += $row->value;
                        }

                        if ($row->name == $time_part_name) {
                            $zdstoptime += $row->value;
                        }

                        if ($row->name == $zdstopyellowcount) {
                            $zdstopyellowcount += $row->value;
                        }
                    }

                    $start_time = $end_time;
                    $display_time = explode(" ", $start_time);

                    array_push($data[$index], [
                        "d_time" => substr($display_time[1], 0, 5),
                        "count" => $zdstopcount,
                        "time" => $zdstoptime,
                        "yellow" => $zdstopyellowcount,
                    ]);
                }

                $i++;
            }

        }
    } else { ///===========A&B===================

        //GET ANDON MACHINES
        $query = "SELECT * FROM {$tblAndonMachines}";
        $result = $db->query($query);
        $machines = array();
        while($row=mysqli_fetch_object($result)) {
            $machines[$row->andon] = $row->machines;
        }


        //GET SORT
        $andons = ['1', '2', '3','4', '5', '6', '7', '8', '9', '10', '11', '12', '13','14', '15', '16', '17'];
        if($filter_count == "count") {
            foreach($andons as $andon) {
                $andon_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andon."-RED-TIME";
                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$andon_part_name}' AND fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type = 'man_fault' AND zone = 'a&b'";
                $result = $db->query($query);
                $r_counts[$andon] = mysqli_num_rows($result);
            }
        } else if($filter_count == "time"){
            foreach($andons as $andon) {
                $andon_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andon."-RED-TIME";
                $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$andon_part_name}' AND fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type = 'man_fault' AND zone = 'a&b'";
                $result = $db->query($query);
                $r_counts[$andon] = 0;
                while($fault = mysqli_fetch_object($result)){
                    $r_counts[$andon] += $fault->stop_time;
                }
            }
        } else {
            foreach($andons as $andon) {

                $yellow_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andon."-YELLOW-COUNT";
                $query = "SELECT name , value FROM {$mainTable} WHERE  name = '{$yellow_part_name}' AND TIMESTAMP >= '{$start_}' AND TIMESTAMP <= '{$end_}' ORDER BY value DESC limit 1";

                $result = $db->query($query);
                $row = mysqli_fetch_object($result);
                $r_counts[$andon] = 0;
                if($row)
                    $r_counts[$andon] = $row->value;
            }
        }


        arsort($r_counts);


        //Get start and end for 30mins
        if(strtotime($current) >= strtotime($startTime) && strtotime($current) <= strtotime($endTime)) {
            $endTime = $current;
            $start_tmp = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($endTime)));

            if(strtotime($startTime) < strtotime($start_tmp)) {
                $startTime = $start_tmp;
            }
        } else{
            $startTime = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($endTime)));
        }


        $i = 0;
        foreach($r_counts as $key=>$andon) {

            if($i < 5) {
                $start_time = $startTime;

                $yellow_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$key."-YELLOW-COUNT";

                $index = "andon".$key;
                $data[$index] = array();

                while (strtotime($start_time) < strtotime($endTime)) {
                    $end_time = date("Y-m-d H:i:s", strtotime("+2 minutes", strtotime($start_time)));

                    $zdstopyellowcount = 0;

                    $query = "SELECT name , value FROM {$mainTable} WHERE  name = '{$yellow_part_name}' AND TIMESTAMP >= '{$start_time}' AND TIMESTAMP <= '{$end_time}' ORDER BY value DESC limit 1";

                    $result = $db->query($query);
                    $row = mysqli_fetch_object($result);

                    if($row)
                        $zdstopyellowcount = $row->value;

                    foreach($machines as $idx => $machine){
                        $machine_names = explode(",", $machine);

                        $part_names = array();

                        foreach ($machine_names as $name) {
                            array_push($part_names , "ZR_Assembly.Andon.A&B.MACHINE.".$name."-TIME");
                        }

                        $name_array = implode("','",$part_names);

                        $q = "SELECT * FROM {$tblFaults} WHERE part_name IN ('".$name_array."') AND fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type ='machine_fault' AND zone = 'a&b'";

                        $res = $db->query($q);
                        $machinecount[$idx] = mysqli_num_rows($res);
                    }

                    $display_time = explode(" ", $end_time);



                    if(!isset($machinecount[$key]))
                        $machinecount[$key] = 0;

                    $andon_part_name = "ZR_Assembly.Andon.A&B.ANDON.ANDON-".$key."-RED-TIME";

                    $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$andon_part_name}' AND fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type = 'man_fault' AND zone = 'a&b'";
                    $result = $db->query($query);
                    $zdstopcount = mysqli_num_rows($result);
                    $zdstoptime = 0;
                    while($fault = mysqli_fetch_object($result)){
                        $zdstoptime += $fault->stop_time;
                    }


                    array_push($data[$index], [
                        "d_time" => substr($display_time[1], 0, 5),
                        "count" => $zdstopcount,
                        "time" => $zdstoptime,
                        "yellow" => $zdstopyellowcount,
                        "machine" => $machinecount[$key],
                    ]);

                    $start_time = $end_time;
                }

                $i++;
            }
        }
    }

    $andon_data = json_encode($data);

    return $andon_data;
}

function get_machine_fault_data($graph_date, $shift, $zone, $graph_kind, $fault_type, $shift_range)
{
    global $tblFaults, $db;

    $data = array();

    if($shift_range == 0) {
        $start_date = $graph_date;
        $time_space = "+30 minutes";
    } else if($shift_range == 2) {
        $start_date = date('Y-m-d', strtotime("-1 days", strtotime($graph_date)));
        //$time_space = "+60 minutes";
        $time_space = "+30 minutes";
    } else if($shift_range == 4) {
        $start_date = date('Y-m-d', strtotime("-2 days", strtotime($graph_date)));
        //$time_space = "+120 minutes";
        $time_space = "+30 minutes";
    } else{
        $start_date = date('Y-m-d', strtotime("-3 days", strtotime($graph_date)));
        //$time_space = "+240 minutes";
        $time_space = "+30 minutes";
    }


    if($shift == "shift1&2") {
        $timeset1 = get_start_end_time($start_date, "shift1");
        $timeset2 = get_start_end_time($graph_date, "shift2");

        $start = $timeset1['start'];
        $end = $timeset2['end'];
    } else {
        $timeset1 = get_start_end_time($start_date, $shift);
        $timeset2 = get_start_end_time($graph_date, $shift);

        $start = $timeset1['start'];
        $end = $timeset2['end'];
    }

    $start_time = $start;

    while (strtotime($start_time) < strtotime($end)) {
        $end_time = date("Y-m-d H:i:s", strtotime($time_space, strtotime($start_time)));
        $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type='machine_fault' AND reason='{$fault_type}' AND zone='{$zone}'";
        $result = $db->query($query);
        $nw_time = 0;

        $nw_count = mysqli_num_rows($result);
        while ($row = mysqli_fetch_object($result)) {
            $nw_time += $row->stop_time;
            if($row->description != "") {
                $description = json_decode($row->description, true);
                if($description != null){
                    if($description['other']) {
                        $display_time = explode(" ", $row->fault_datetime);
                        array_push($data, [
                            "d_time" => substr($display_time[1], 0, 5),
                            "fault_time" => $nw_time,
                            "taken" => $description['other'],
                            "time" => $nw_time,
                        ]);
                    }

                }
            }
        }

        $start_time = $end_time;

        $display_time = explode(" ", $start_time);

        if($graph_kind=='td_time') {
            array_push($data, [
                "d_time" => substr($display_time[1], 0, 5),
                //"count" => $nw_count,
                "time" => $nw_time,
            ]);
        } else {
            array_push($data, [
                "d_time" => substr($display_time[1], 0, 5),
                "count" => $nw_count,
                //"time" => $nw_time,
            ]);
        }
    }

    //$g_data = json_encode($data);

    return $data;
}

function get_machine_fault_data1($graph_date, $shift, $zone, $filter_count, $filter_time)
{
    global $tblFaults, $db, $tblSettings, $current;
    $data = array();

    $timeset = get_start_end_time($graph_date, $shift);

    $start = $timeset['start'];
    $end = $timeset['end'];

    //sort

    //Get reasons
    $option_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault' AND set_zone='{$zone}'";
    $option_result = $db->query($option_query);
    $reasons = array();
    while ($reason = mysqli_fetch_array($option_result)) {
        array_push($reasons, $reason['set_value']);
    }

    $r_counts = array();

    if($filter_time == "shift") {
        $start_ = $start;
        $end_ = $end;
    } else if($filter_time == "30mins") {
        $end_ = $end;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-30 minutes", strtotime($end_)));
    } else {
        $end_ = $end;
        if(strtotime($end_) > strtotime($current)) {
            $end_ = $current;
        }
        $start_ = date('Y-m-d H:i:s', strtotime("-2 hours", strtotime($end_)));
    }


    if($filter_count == "count") {
        foreach($reasons as $reason) {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type='fw_fault' AND reason='{$reason}' AND zone='{$zone}'";
            $result = $db->query($query);
            $r_counts[$reason] = mysqli_num_rows($result);
        }
    } else {
        foreach($reasons as $reason) {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_}' AND fault_datetime <= '{$end_}' AND fault_type='fw_fault' AND reason='{$reason}' AND zone='{$zone}'";
            $result = $db->query($query);
            $r_counts[$reason] = 0;

            while ($row = mysqli_fetch_object($result)) {
                $r_counts[$reason] += $row->stop_time;
            }
        }
    }


    arsort($r_counts);

    //Get start and end for 30mins
    if(strtotime($current) >= strtotime($start) && strtotime($current) <= strtotime($end)) {
        $end = $current;
        $start_tmp = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($end)));

        if(strtotime($start) < strtotime($start_tmp)) {
            $start = $start_tmp;
        }
    } else{
        $start = date("Y-m-d H:i:s", strtotime("-30 minutes", strtotime($end)));
    }

    $i = 0;
    foreach($r_counts as $key=>$reason){

        if($i<5) {
            $start_time = $start;

            $data[$key] = array();

            while (strtotime($start_time) < strtotime($end)) {
                $end_time = date("Y-m-d H:i:s", strtotime("+2 minutes", strtotime($start_time)));
                $query = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$start_time}' AND fault_datetime <= '{$end_time}' AND fault_type='machine_fault' AND reason='{$key}' AND zone='{$zone}'";
                $result = $db->query($query);
                $nw_time = 0;

                $nw_count = mysqli_num_rows($result);
                while ($row = mysqli_fetch_object($result)) {
                    $nw_time += $row->stop_time;
                    if($row->description != "") {
                        $description = json_decode($row->description, true);
                        if($description != null){
                            if($description['other']) {
                                $display_time = explode(" ", $row->fault_datetime);
                                array_push($data[$key], [
                                    "d_time" => substr($display_time[1], 0, 5),
                                    "fault_time" => $nw_time,
                                    "taken" => $description['other'],
                                    "time" => $nw_time,
                                ]);
                            }

                        }
                    }
                }

                $start_time = $end_time;

                $display_time = explode(" ", $start_time);

                array_push($data[$key], [
                    "d_time" => substr($display_time[1], 0, 5),
                    "count" => $nw_count,
                    "time" => $nw_time,
                ]);
            }

            $i++;
        }

    }

    $g_data = json_encode($data);

    return $g_data;
}

function get_opr_setting()
{
    global $tblSettings, $db;

    $zones = ['a&b', 'c', 'd'];

    $opr_time = array();
    foreach($zones as $zone) {
        $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type='opr' AND set_zone='{$zone}'";
        $opr_result = $db->query($opr_query);
        $opr_row = mysqli_fetch_object($opr_result);
        if($opr_row)
            $opr_time[$zone] = (int)$opr_row->set_value;
        else
            $opr_time = 44;
    }

    return $opr_time;

}

function get_report_andon($graph_date, $shift, $zone, $all_zone=null)
{
    global $db, $tblLive, $tblAndon, $current;
    $data = array();
    $times = array();
    $counts = array();

    $timeset = get_start_end_time($graph_date, $shift);

    $start = $timeset['start'];
    $end = $timeset['end'];


    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if(strtotime($start) < strtotime($two_days_ago)) {
        $mainTable = $tblAndon;
    } else{
        $mainTable = $tblLive;
    }

    if($all_zone != null){

        $andons = explode(",", $all_zone);

        $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE ( ";

        for($i=0; $i< count($andons); $i++){
            if($andons[$i] < 18) {
                if($i == count($andons) - 1){
                    $query .= " name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andons[$i]."-RED-COUNT' OR";
                    $query .= " name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andons[$i]."-RED-TIME' )";
                } else{
                    $query .= " name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andons[$i]."-RED-COUNT' OR ";
                    $query .= " name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-".$andons[$i]."-RED-TIME' OR ";
                }
            }

            else if($andons[$i] > 17 && $andons[$i] < 21) {
                if($i == count($andons) - 1){
                    $query .= " name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andons[$i]."REDCOUNT' OR ";
                    $query .= " name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andons[$i]."REDTIME' )";
                } else{
                    $query .= " name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andons[$i]."REDCOUNT' OR ";
                    $query .= " name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON".$andons[$i]."REDTIME' OR ";
                }
            } else {
                if($i == count($andons) - 1){
                    $query .= " name = 'ZR_Assembly.Andon.zdstopcount".$andons[$i]."' OR ";
                    $query .= " name = 'ZR_Assembly.Andon.zdstoptime".$andons[$i]."' )";
                } else{
                    $query .= " name = 'ZR_Assembly.Andon.zdstopcount".$andons[$i]."' OR ";
                    $query .= " name = 'ZR_Assembly.Andon.zdstoptime".$andons[$i]."' OR ";
                }
            }
        }

        $query .= " AND TIMESTAMP >= '{$start}' AND TIMESTAMP <= '{$end}' GROUP BY name";

        $result = $db->query($query);

        while($row=mysqli_fetch_object($result)){
            if($row->name == "ZR_Assembly.Andon.zdstoptime21"){
                $times['andon21'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstopcount21"){
                $counts['andon21'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstoptime22"){
                $times['andon22'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstopcount22"){
                $counts['andon22'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstoptime23"){
                $times['andon23'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstopcount23"){
                $counts['andon23'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstoptime24"){
                $times['andon24'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstopcount24"){
                $counts['andon24'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstoptime25"){
                $times['andon25'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstopcount25"){
                $counts['andon25'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstoptime26"){
                $times['andon26'] = $row->value;
            }

            if($row->name == "ZR_Assembly.Andon.zdstopcount26"){
                $counts['andon26'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT') {
                $counts['andon18'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME') {
                $times['andon18'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT') {
                $counts['andon19'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME') {
                $times['andon19'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT') {
                $counts['andon20'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME') {
                $times['andon20'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT') {
                $counts['andon1'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME') {
                $times['andon1'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT') {
                $counts['andon2'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME') {
                $times['andon2'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT') {
                $counts['andon3'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME') {
                $times['andon3'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT') {
                $counts['andon4'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME') {
                $times['andon4'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT') {
                $counts['andon5'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME') {
                $times['andon5'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT') {
                $counts['andon6'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME') {
                $times['andon6'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT') {
                $counts['andon7'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME') {
                $times['andon7'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT') {
                $counts['andon8'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME') {
                $times['andon8'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT') {
                $counts['andon9'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME') {
                $times['andon9'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT') {
                $counts['andon10'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME') {
                $times['andon10'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT') {
                $counts['andon11'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME') {
                $times['andon11'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT') {
                $counts['andon12']  = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME') {
                $times['andon12'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT') {
                $counts['andon13'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME') {
                $times['andon13'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT') {
                $counts['andon14'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME') {
                $times['andon14'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT') {
                $counts['andon15'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME') {
                $times['andon15'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT') {
                $counts['andon16'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME') {
                $times['andon16'] = $row->value;
            }


            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT') {
                $counts['andon17'] = $row->value;
            }

            if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME') {
                $times['andon17'] = $row->value;
            }
        }
    } else {
        if($zone == 'd'){
            $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.zdstoptime21' OR 
                name = 'ZR_Assembly.Andon.zdstopcount21' OR 
                name = 'ZR_Assembly.Andon.zdstoptime22' OR 
                name = 'ZR_Assembly.Andon.zdstopcount22' OR 
                name = 'ZR_Assembly.Andon.zdstoptime23' OR 
                name = 'ZR_Assembly.Andon.zdstopcount23' OR 
                name = 'ZR_Assembly.Andon.zdstoptime24' OR 
                name = 'ZR_Assembly.Andon.zdstopcount24' OR 
                name = 'ZR_Assembly.Andon.zdstoptime25' OR 
                name = 'ZR_Assembly.Andon.zdstopcount25' OR 
                name = 'ZR_Assembly.Andon.zdstoptime26' OR 
                name = 'ZR_Assembly.Andon.zdstopcount26') AND TIMESTAMP >= '{$start}' AND TIMESTAMP <= '{$end}' GROUP BY `name`";

            $result = $db->query($query);

            while($row=mysqli_fetch_object($result)){
                if($row->name == "ZR_Assembly.Andon.zdstoptime21"){
                    $times['andon21'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstopcount21"){
                    $counts['andon21'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstoptime22"){
                    $times['andon22'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstopcount22"){
                    $counts['andon22'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstoptime23"){
                    $times['andon23'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstopcount23"){
                    $counts['andon23'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstoptime24"){
                    $times['andon24'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstopcount24"){
                    $counts['andon24'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstoptime25"){
                    $times['andon25'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstopcount25"){
                    $counts['andon25'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstoptime26"){
                    $times['andon26'] = $row->value;
                }

                if($row->name == "ZR_Assembly.Andon.zdstopcount26"){
                    $counts['andon26'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT') {
                    $counts['andon18'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME') {
                    $times['andon18'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT') {
                    $counts['andon19'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME') {
                    $times['andon19'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT') {
                    $counts['andon20'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME') {
                    $times['andon20'] = $row->value;
                }
            }

        }

        if($zone == 'c'){
            $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT' OR 
                name = 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME' ) AND TIMESTAMP >= '{$start}' AND TIMESTAMP <= '{$end}' GROUP BY `name`";

            $result = $db->query($query);


            while ($row = mysqli_fetch_object($result)) {

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDCOUNT') {
                    $counts['andon18'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME') {
                    $times['andon18'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDCOUNT') {
                    $counts['andon19'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME') {
                    $times['andon19'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDCOUNT') {
                    $counts['andon20'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME') {
                    $times['andon20'] = $row->value;
                }
            }
        }

        if($zone == 'a&b'){
            $query = "SELECT name , MAX(value) AS value FROM {$mainTable} WHERE 
              ( name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME' OR
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT' OR 
                name = 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME') AND TIMESTAMP >= '{$start}' AND TIMESTAMP <= '{$end}' GROUP BY `name`";

            $result = $db->query($query);


            while ($row = mysqli_fetch_object($result)) {

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-COUNT') {
                    $counts['andon1'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME') {
                    $times['andon1'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-COUNT') {
                    $counts['andon2'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME') {
                    $times['andon2'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-COUNT') {
                    $counts['andon3'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME') {
                    $times['andon3'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-COUNT') {
                    $counts['andon4'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME') {
                    $times['andon4'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-COUNT') {
                    $counts['andon5'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME') {
                    $times['andon5'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-COUNT') {
                    $counts['andon6'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME') {
                    $times['andon6'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-COUNT') {
                    $counts['andon7'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME') {
                    $times['andon7'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-COUNT') {
                    $counts['andon8'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME') {
                    $times['andon8'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-COUNT') {
                    $counts['andon9'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME') {
                    $times['andon9'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-COUNT') {
                    $counts['andon10'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME') {
                    $times['andon10'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-COUNT') {
                    $counts['andon11'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME') {
                    $times['andon11'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-COUNT') {
                    $counts['andon12']  = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME') {
                    $times['andon12'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-COUNT') {
                    $counts['andon13'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME') {
                    $times['andon13'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-COUNT') {
                    $counts['andon14'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME') {
                    $times['andon14'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-COUNT') {
                    $counts['andon15'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME') {
                    $times['andon15'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-COUNT') {
                    $counts['andon16'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME') {
                    $times['andon16'] = $row->value;
                }


                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-COUNT') {
                    $counts['andon17'] = $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME') {
                    $times['andon17'] = $row->value;
                }
            }

        }
    }

    arsort($times);

    $no = 0;
    foreach($times as $key=>$time){
        $data[$key]['time'] = $time;
        $data[$key]['count'] = $counts[$key];
        $no ++;

        if($no > 5)
            break;
    }

    //return $data;

    echo '<div class="col-md-12" style="padding: 10px;">';
    if($all_zone != null) {
        echo '<h4>Top Andon Faults(All Zones)</h4>';
    } else{
        echo '<h4>Top Andon Faults(Zone '.$zone.')</h4>';
    }

    echo '<table class="table">';
    echo '<thead>
                            <tr>
                                <th style="text-align: left">Andon No.</th>
                                <th>Time</th>
                                <th>Count</th>
                            </tr>
                            </thead>
                            <tbody>';
    $i = 1;
    if(count($data) > 0) {
        foreach ($data as $key=>$andon){
            echo "<tr>";
            echo "<td style='text-align: left'>".$i.", ". $key."</td>";
            echo "<td>".gmdate("H:i:s", $andon['time'])."</td>";
            echo "<td>".$andon['count']."</td>";
            $i++;
        }
    } else {
        echo "<tr><td style='vertical-align: middle; height: 100px;' colspan='3'>No Andon Data</td></tr>";
    }


    echo '</tbody>
        </table>
    </div>';
}

function show_defects_list_report($graph_date, $shift, $zone, $all_zone=null)
{
    global $db, $tblDefects, $tblSettings;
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
                </tr>
            </thead>
            <tbody>';

    if($all_zone != null)
        $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' ORDER BY created_at DESC ";
    else
        $defect_query = "SELECT * FROM {$tblDefects} WHERE g_date='{$graph_date}' and shift='{$shift}' and g_zone = '{$zone}' ORDER BY created_at DESC ";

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
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="7" style="text-align: center; padding: 10px 0px;">No Defects</td></tr>';
    }

    echo '</table>';
    echo '</div>';
}

function show_chang_points_report($graph_date, $shift, $g_zone=null)
{
    global $tblChangePoint, $db;
    echo "<div class='col-md-12' style='padding: 10px'>";
    echo "<h4>Change Points</h4>";
    echo "<table class='table-bordered table table-stripped'>";
    echo "<tr style='background: #eae8e8;'><th>Date & Time</th><th>CP</th><th>Start Eng No</th><th>What</th><th>Who</th><th>Finish ENG No</th><th>Other Info</th></tr>";
    if ($g_zone == null)
        $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' ORDER BY reg_datetime DESC";
    else
        $query = "SELECT * FROM {$tblChangePoint} WHERE g_date = '{$graph_date}' AND g_shift = '{$shift}' AND g_zone='{$g_zone}' ORDER BY reg_datetime DESC";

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
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='8'>No Data</td></tr>";
    }
    echo "</table>";
    echo '</div>';
}

function get_zone_faults($graph_date, $shift, $zone, $all_zone=null)
{
    global $tblFaults, $db;

    $data = array();

    if($all_zone != null){
        //Own Fault List
        $query_own = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone IN ('a&b', 'd', 'c', 'auto') ORDER BY fault_datetime DESC";

        //Get FW Faults
        $query_fw = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone IN ('a&b', 'd', 'c', 'auto') ORDER BY fault_datetime DESC";

        //NW + SPS
        $query_nw = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone IN ('a&b', 'd', 'c', 'auto') ORDER BY fault_datetime DESC";

        //Total Fault Time
        $total_time = get_all_faults_box($graph_date, $shift);

    } else{
        //Own Fault List
        $query_own = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='man_fault' AND zone='{$zone}' ORDER BY fault_datetime DESC";

        //Get FW Faults
        $query_fw = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'fw_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";

        //NW + SPS
        $query_nw = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type ='nw_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";

        //Total Fault Time
        $total_time = get_faults_box($graph_date, $shift, $zone);
    }


    //Own Fault List
    $result = $db->query($query_own);
    $count = mysqli_num_rows($result);
    $total = 0;
    while ($row = mysqli_fetch_object($result)) {
        $total += $row->stop_time;
    }

    $data['own_faults'] = $count;
    $data['own_faults_time'] = $total;


    //Get FW Faults
    $result = $db->query($query_fw);
    $count = mysqli_num_rows($result);
    $total = 0;
    while ($row = mysqli_fetch_object($result)) {
        $total += $row->stop_time;
    }

    $data['fw_faults'] = $count;
    $data['fw_faults_time'] = $total;


    //NW + SPS
    $result = $db->query($query_nw);
    $count = mysqli_num_rows($result);
    $total = 0;
    while ($row = mysqli_fetch_object($result)) {
        $total += $row->stop_time;
    }

    $data['nw_faults'] = $count;
    $data['nw_faults_time'] = $total;

    $data['total_time'] = $total_time;
    $data['total_count'] = $data['own_faults'] + $data['fw_faults'] + $data['nw_faults'];

    $sum = $data['own_faults_time'] + $data['fw_faults_time'] + $data['nw_faults_time'];


    $data['other_faults'] = 0;
    if($total_time - $sum > 0)
        $data['other_faults_time'] = $total_time - $sum;
    else
        $data['other_faults_time'] = 0;



    if($zone == 'a&b' || $all_zone != null) {
        $query = "SELECT * FROM {$tblFaults} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND fault_type = 'machine_fault' AND zone = '{$zone}' ORDER BY fault_datetime DESC";
        $result = $db->query($query);
        $count = mysqli_num_rows($result);
        $total = 0;
        while ($row = mysqli_fetch_object($result)) {
            $total += $row->stop_time;
        }
        $data['machine_faults'] = $count;
        $data['machine_faults_time'] = $total;
    }


    return $data;
}

function make_export_table_for_report($graph_date, $shift, $table_data, $zones=null)
{
    global $today, $tomorrow, $todayWeek, $shift_settings;
    global $tblFaults, $nw_fault_amount, $fw_fault_amount, $own_fault_amount, $db;

    $graph_week = date('N', strtotime($graph_date));

    if($zones == null)
        echo "<table id='export_table'>";
    else
        echo "<table id='export_table_zone'>";

    echo "<thead>";
    echo "<tr>";
    echo "<th>Date</th>";
    echo "<th>Time</th>";
    echo "<th>Target</th>";
    echo "<th>Actual</th>";
    echo "<th>Fault Name</th>";
    echo "<th>Fault Time</th>";
    echo "<th>Zone</th>";
    echo "<tr>";
    echo "</thead>";
    echo "<tbody>";

    //Get Break Time

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    foreach($table_data as $index=>$record){
        $timestamp = explode(" ", $record['date']);

        if(isset($record['error'])){
            $error = str_replace("Fault: ", "", $record['error']);
            $error = str_replace("u003Cbr/u003E", "", $error);
            $error_query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$error}' AND fault_datetime = '{$record['date']}' AND zone != 'all'";
            $error_result = $db->query($error_query);
            $row = mysqli_fetch_object($error_result);
            if($row){
                $fault_time = $row->stop_time;
                $fault_zone = $row->zone;

                if($row->fault_type == "man_fault")
                    $fault_amount = $own_fault_amount;
                else if($row->fault_type == "nw_fault")
                    $fault_amount = $nw_fault_amount;
                else
                    $fault_amount = $fw_fault_amount;
            }
        }

        if($zones == null) {
            if (isset($fault_time) && isset($fault_amount) &&  $fault_time > $fault_amount) {
                echo "<tr style='background-color: #ff6868;'>";
            } else {
                $fault_datetime = $record['date'];
                if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                    ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                    ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                    ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                    echo "<tr style='background-color: #fedd7a;'>";
                } else {
                    echo "<tr>";
                }
            }

            echo "<td>".$timestamp[0]."</td>";
            echo "<td>".substr($timestamp[1], 0, 5)."</td>";

            if(isset($record['ay']))
                echo "<td>".$record['ay']."</td>";
            else
                echo "<td></td>";

            if(isset($record['by']))
                echo "<td>".$record['by']."</td>";
            else
                echo "<td></td>";

            if(isset($error) && !empty($error)){
                echo "<td>".$error."</td>";
            }
            else
                echo "<td></td>";

            if(isset($fault_time) && !empty($fault_time))
                echo "<td>".gmdate("i:s", $fault_time)."</td>";
            else
                echo "<td></td>";

            if(isset($fault_zone) && !empty($fault_zone))
                echo "<td>".$fault_zone."</td>";
            else
                echo "<td></td>";

            echo "</tr>";

            $error = "";
            $fault_time = "";
            $fault_zone = "";

        } else {
            if(!isset($error) || empty($error)){
                echo "<tr>";
                echo "<td>".$timestamp[0]."</td>";
                echo "<td>".substr($timestamp[1], 0, 5)."</td>";

                if(isset($record['ay']))
                    echo "<td>".$record['ay']."</td>";
                else
                    echo "<td></td>";

                if(isset($record['by']))
                    echo "<td>".$record['by']."</td>";
                else
                    echo "<td></td>";

                echo "<td></td>";
                echo "<td></td>";
                echo "<td></td>";
                echo "</tr>";
            } else{
                if (in_array($fault_zone, $zones )) {
                    if(isset($fault_zone) && isset($fault_time) && isset($fault_amount) &&  $fault_time > $fault_amount)
                        echo "<tr style='background-color: #ff6868;'>";
                    else{
                        $fault_datetime = $record['date'];
                        if(($fault_datetime >= $firstBreakStart && $fault_datetime <= $firstBreakEnd) ||
                            ($fault_datetime >= $secondBreakStart && $fault_datetime <= $secondBreakEnd) ||
                            ($fault_datetime >= $thirdBreakStart && $fault_datetime <= $thirdBreakEnd) ||
                            ($fault_datetime >= $fourthBreakStart && $fault_datetime <= $fourthBreakEnd)) {
                            echo "<tr style='background-color: #fedd7a;'>";
                        } else {
                            echo "<tr>";
                        }
                    }

                    echo "<td>".$timestamp[0]."</td>";
                    echo "<td>".substr($timestamp[1], 0, 5)."</td>";

                    if(isset($record['ay']))
                        echo "<td>".$record['ay']."</td>";
                    else
                        echo "<td></td>";

                    if(isset($record['by']))
                        echo "<td>".$record['by']."</td>";
                    else
                        echo "<td></td>";

                    echo "<td>".$error."</td>";

                    echo "<td>".gmdate("i:s", $fault_time)."</td>";

                    echo "<td>".$fault_zone."</td>";
                    echo "</tr>";
                }
            }

            $error = "";
            $fault_time = "";
            $fault_zone = "";
        }
    }
    echo "</tbody>";
    echo "</table>";
}

function get_shift_color($graph_date, $shift)
{
    global $tblShiftColors, $db;

    $shift_color = "";

    $week = date('W', strtotime($graph_date));
    $year = date('Y', strtotime($graph_date));

    $query = "SELECT * FROM {$tblShiftColors} WHERE week = '{$week}' AND g_year = '{$year}'";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if($row) {
        if($shift == "shift1")
            $shift_color = $row->shift1;
        else
            $shift_color = $row->shift2;
    }

    return $shift_color;
}

function get_line_stop_reasons($graph_date, $shift, $history=null)
{
    global $today, $tomorrow;
    global $tblAndon, $tblLive, $tblFaults, $db, $tblSettings, $tblReportingHistory;
    global $shift_settings, $opr_time, $current;

    $data = array();

    $graph_week = date('N', strtotime($graph_date));

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if (strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else {
        $main_table = $tblLive;
    }

    //$main_table = $tblAndon;

    $amount_field = "ZR_Assembly.Andon.R_Total_CountZR";

    if ($endTime > $current) {
        $endTime = $current;
    }

    $dummy_break_times = array();

    //Planed Stop Time

    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}'";
    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if ($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else {
        $string = file_get_contents("../config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }

    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    array_push($dummy_break_times, [
        'start' => $dummy_start1,
        'end' => $dummy_end1
    ]);

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    array_push($dummy_break_times, [
        'start' => $dummy_start2,
        'end' => $dummy_end2
    ]);

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];

    array_push($dummy_break_times, [
        'start' => $dummy_start3,
        'end' => $dummy_end3
    ]);

    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    array_push($dummy_break_times, [
        'start' => $firstBreakStart,
        'end' => $firstBreakEnd
    ]);

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    array_push($dummy_break_times, [
        'start' => $secondBreakStart,
        'end' => $secondBreakEnd
    ]);

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    array_push($dummy_break_times, [
        'start' => $thirdBreakStart,
        'end' => $thirdBreakEnd
    ]);

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    array_push($dummy_break_times, [
        'start' => $fourthBreakStart,
        'end' => $fourthBreakEnd
    ]);

    $from_datetime = $startTime;

    $tmp_amount = 0;

    $time_array = array();

    while (strtotime($from_datetime) < strtotime($endTime)) {
        $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));

        if(strtotime($to_datetime) > strtotime($endTime))
            $to_datetime = $endTime;

        array_push($time_array, [
            "start" => $from_datetime,
            "end" => $to_datetime,
            "break" => 0
        ]);
        $from_datetime = $to_datetime;
    }


    $query_time = array();
    //Add Dummy and Break Times

    foreach($time_array as $index=>$time) {

        if( count($query_time) == 0 || strtotime($query_time[count($query_time)-1]['end']) <= strtotime($time['start']))
            array_push($query_time, $time);

        foreach($dummy_break_times as $break_time) {
            if(strtotime($break_time['start']) == strtotime($time['start']) && strtotime($break_time['end']) == strtotime($time['end'])){
                $query_time[count($query_time)-1]['break'] = 1;
            } else {
                if(strtotime($break_time['start']) > strtotime($time['start']) && strtotime($break_time['start']) < strtotime($time['end'])) {
                    if(strtotime($break_time['end']) == strtotime($time['end'])) {
                        $query_time[count($query_time)-1]['end'] = $break_time['start'];
                        array_push($query_time, array(
                            'start' => $break_time['start'],
                            'end' => $break_time['end'],
                            'break' => 1
                        ));
                    }

                    if(strtotime($break_time['end']) < strtotime($time['end'])) {
                        $query_time[count($query_time)-1]['end'] = $break_time['start'];
                        array_push($query_time, array(
                            'start' => $break_time['start'],
                            'end' => $break_time['end'],
                            'break' => 1
                        ));

                        array_push($query_time, array(
                            'start' => $break_time['end'],
                            'end' => $time['end'],
                            'break' => 0
                        ));
                    }

                    if (strtotime($break_time['end']) > strtotime($time['end'])) {
                        $query_time[count($query_time)-1]['end'] = $break_time['start'];

                        array_push($query_time, array(
                            'start' => $break_time['start'],
                            'end' => $break_time['end'],
                            'break' => 1
                        ));

                        array_push($query_time, array(
                            'start' => $break_time['end'],
                            'end' => $time_array[$index+1]['end'],
                            'break' => 0
                        ));
                    }
                }
            }
        }
    }

    $fw_faults = 0;
    $nw_faults = 0;
    $own_faults = 0;
    $total_faults = 0;

    foreach ($query_time as $time) {
        if($time['break'] == 1) {
            if(count($data) > 0)
                $data[count($data)-1]['opr'] = 100;
            array_push($data, [
                'date_time' => date('H:i', strtotime($time['end'])),
                'opr' => 100,
                'fw_faults' => $fw_faults,
                'nw_faults' => $nw_faults,
                'own_faults' => $own_faults,
                'total_faults' => $total_faults,
                'target' => 97
            ]);
        } else {
            $from_datetime = $time['start'];
            $to_datetime = $time['end'];

            //GET TOTAL RUNTIME
            $seconds = strtotime($time['end']) - strtotime($time['start']);
            $target_amount = floor($seconds / $opr_time) + 1;

            $query = "SELECT * FROM {$main_table} WHERE name='{$amount_field}' AND timestamp > '{$from_datetime}' AND timestamp < '{$to_datetime}' ORDER BY timestamp Desc limit 1 ";
            $result = $db->query($query);
            $row = mysqli_fetch_object($result);

            if ($row) {
                $amount = $row->value;
            } else {
                $amount = 0;
            }

            $build_amount = $amount - $tmp_amount;
            if ($build_amount < 0)
                $build_amount = 0;

            if($amount >0 )
                $tmp_amount = $amount;

            $opr = number_format($build_amount / $target_amount * 100, 1, '.', '');

            //GET Fault Times

            //Own Fault Time
            $query_own = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$to_datetime}' AND fault_type ='man_fault' AND zone='d' ORDER BY fault_datetime DESC";
            $result = $db->query($query_own);
            $own_faults = 0;
            while ($row = mysqli_fetch_object($result)) {
                $own_faults += $row->stop_time;
            }

            //Get FW Faults
            $query_fw = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$to_datetime}' AND fault_type = 'fw_fault' AND zone = 'd' ORDER BY fault_datetime DESC";
            $result = $db->query($query_fw);
            $fw_faults = 0;
            while ($row = mysqli_fetch_object($result)) {
                $fw_faults += $row->stop_time;
            }

            //NW + SPS
            $query_nw = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$startTime}' AND fault_datetime <= '{$to_datetime}' AND fault_type ='nw_fault' AND zone = 'd' ORDER BY fault_datetime DESC";
            $result = $db->query($query_nw);
            $nw_faults = 0;
            while ($row = mysqli_fetch_object($result)) {
                $nw_faults += $row->stop_time;
            }

            $total_faults = $own_faults + $fw_faults + $nw_faults;

            array_push($data, [
                'date_time' => date('H:i', strtotime($to_datetime)),
                'opr' => $opr,
                'fw_faults' => $fw_faults,
                'nw_faults' => $nw_faults,
                'own_faults' => $own_faults,
                'total_faults' => $total_faults,
                'target' => 97
            ]);

        }

    }

    if($history != null) {
        $g_data = json_encode($data, true);
        $query = "INSERT INTO {$tblReportingHistory} (graph_date, shift, section_no, g_data) VALUES ('{$graph_date}', '{$shift}', 1, '{$g_data}')";
        $db->query($query);
    }
    return $data;
}

function get_auto_ct($graph_date, $shift, $history=null)
{
    global $tblAndon, $tblLive, $db, $tblReportingHistory;
    global $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if (strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else {
        $main_table = $tblLive;
    }

    if($history != null) {
        $query = "SELECT * FROM {$tblReportingHistory} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND section_no = 4 limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);

        if($row){
            $data = $row->g_data;
            return $data;
        }
    }

    if ($endTime > $current) {
        $endTime = $current;
    }

    $ay_array = array();
    $auto_array = array();
    $cold_array = array();
    $time_array = array();

    $from_datetime = $startTime;

    while (strtotime($from_datetime) < strtotime($endTime)) {
        $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));

        if(strtotime($to_datetime) > strtotime($endTime))
            $to_datetime = $endTime;

        array_push($time_array, [
            "start" => $from_datetime,
            "end" => $to_datetime,
        ]);
        $from_datetime = $to_datetime;
    }

    $i=0;

    foreach ($time_array as $time) {
        $query = "SELECT name , MAX(value) as value FROM {$main_table} WHERE ( name ='ZR_Assembly.Andon.R_Total_CountZR' OR name = 'ZR_Assembly.Andon.R_Total_CountCT' OR name ='ZR_Assembly.Andon.stocktags.AUTOZONE') AND timestamp >= '{$time['start']}' AND timestamp <= '{$time['end']}' GROUP BY `name`";
        $result = $db->query($query);

        if(count($ay_array) == 0) {
            $ay_array[$i]['val'] = 0;
        } else {
            $ay_array[$i]['val'] = $ay_array[$i-1]['val'];
        }

        $ay_array[$i]['date'] = $time['end'];

        if(count($auto_array) == 0) {
            $auto_array[$i]['val'] = 0;
        } else {
            $auto_array[$i]['val'] = $auto_array[$i-1]['val'];
        }

        $auto_array[$i]['date'] = $time['end'];

        if(count($cold_array) == 0) {
            $cold_array[$i]['val'] = 0;
        } else {
            $cold_array[$i]['val'] = $cold_array[$i-1]['val'];
        }

        $cold_array[$i]['date'] = $time['end'];


        while ($row = mysqli_fetch_object($result)) {
            switch ($row->name) {
                case 'ZR_Assembly.Andon.R_Total_CountZR':
                    $ay_array[$i]['val'] = $row->value;
                    break;
                case 'ZR_Assembly.Andon.stocktags.AUTOZONE' :
                    $auto_array[$i]['val'] = $row->value;
                    break;
                case 'ZR_Assembly.Andon.R_Total_CountCT' :
                    $cold_array[$i]['val'] = $row->value;
                    break;
            }
        }

        $ay_array[$i]['auto'] = $auto_array[$i]['val'] - $ay_array[$i]['val'];
        $ay_array[$i]['cold'] = $cold_array[$i]['val'] - $ay_array[$i]['val'];

        $i++;
    }

    if(count($ay_array) > 0) {
        $ay_array[0]['auto'] = 0;
        $ay_array[0]['cold'] = 0;
    }

    $g_data = json_encode($ay_array, true);

    if($history != null) {
        $query = "INSERT INTO {$tblReportingHistory} (graph_date, shift, section_no, g_data) VALUES ('{$graph_date}', '{$shift}', 4, '{$g_data}')";
        $db->query($query);
    }

    return $g_data;
}

function get_ab_c_output($graph_date, $shift, $history=null)
{
    global $tblAndon, $tblLive, $db, $tblReportingHistory;
    global $current;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if (strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else {
        $main_table = $tblLive;
    }

    $ay_array = array();

    if($history != null) {
        $query = "SELECT * FROM {$tblReportingHistory} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND section_no = 5 limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);

        if($row){
            $data = $row->g_data;
            return $data;
        }
    }

    if ($endTime > $current) {
        $endTime = $current;
    }

    $ab_array = array();
    $c_array = array();
    $time_array = array();

    $from_datetime = $startTime;

    while (strtotime($from_datetime) < strtotime($endTime)) {
        $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));

        if(strtotime($to_datetime) > strtotime($endTime))
            $to_datetime = $endTime;

        array_push($time_array, [
            "start" => $from_datetime,
            "end" => $to_datetime,
        ]);
        $from_datetime = $to_datetime;
    }

    $i=0;

    foreach ($time_array as $time) {
        $query = "SELECT name , MAX(value) as value FROM {$main_table} WHERE ( name ='ZR_Assembly.Andon.R_Total_CountZR' OR name = 'ZR_Assembly.Andon.stocktags.A&B' OR name ='ZR_Assembly.Andon.stocktags.ZonecBuild' ) AND timestamp >= '{$time['start']}' AND timestamp <= '{$time['end']}' GROUP BY `name`";
        $result = $db->query($query);

        if(count($ay_array) == 0)
            $ay_array[$i]['val'] = 0;
        else
            $ay_array[$i]['val'] = $ay_array[$i-1]['val'];

        $ay_array[$i]['date'] = $time['end'];

        if(count($ab_array) == 0)
            $ab_array[$i]['val'] = 0;
        else
            $ab_array[$i]['val'] = $ab_array[$i-1]['val'];

        $ab_array[$i]['date'] = $time['end'];

        if(count($c_array) == 0)
            $c_array[$i]['val'] = 0;
        else
            $c_array[$i]['val'] = $c_array[$i-1]['val'];

        $c_array[$i]['date'] = $time['end'];


        while ($row = mysqli_fetch_object($result)) {
            switch ($row->name) {
                case 'ZR_Assembly.Andon.R_Total_CountZR':
                    $ay_array[$i]['val'] = $row->value;
                    break;
                    break;
                case 'ZR_Assembly.Andon.stocktags.A&B' :
                    $ab_array[$i]['val'] = $row->value;
                    break;
                case 'ZR_Assembly.Andon.stocktags.ZonecBuild' :
                    $c_array[$i]['val'] = $row->value;
                    break;
            }

        }

        $ay_array[$i]['ab'] = $ab_array[$i]['val'] - $ay_array[$i]['val'];
        $ay_array[$i]['cy'] = $c_array[$i]['val'] - $ay_array[$i]['val'];

        $i++;
    }

    if(count($ay_array) > 0) {
        $ay_array[0]['ab'] = 0;
        $ay_array[0]['cy'] = 0;
    }

    $g_data = json_encode($ay_array, true);

    if($history != null) {
        $query = "INSERT INTO {$tblReportingHistory} (graph_date, shift, section_no, g_data) VALUES ('{$graph_date}', '{$shift}', 5, '{$g_data}')";
        $db->query($query);
    }
    return $g_data;
}

function get_ab_line_stop($graph_date, $shift, $history=null)
{

    global $today, $tomorrow;
    global $tblAndon, $tblLive, $tblFaults, $db, $tblSettings, $tblReportingHistory;
    global $shift_settings, $opr_time, $current;

    $data = array();

    if($history != null) {
        $query = "SELECT * FROM {$tblReportingHistory} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND section_no = 6 limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);

        if($row){
            $data = json_decode($row->g_data, true);
            return $data;
        }
    }

    $graph_week = date('N', strtotime($graph_date));

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $today;
                $nextDay = $tomorrow;
            } else {
                $shiftKind = 'night';
                $day = $today;
                $nextDay = $tomorrow;
            }
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));

            if ($graph_week == 5) {
                $shiftKind = 'fnight';
                $day = $graph_date;
                $nextDay = $afterDay;
            } else {
                $shiftKind = 'night';
                $day = $graph_date;
                $nextDay = $afterDay;
            }
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if (strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else {
        $main_table = $tblLive;
    }

    //$main_table = $tblAndon;

    $amount_field = "ZR_Assembly.Andon.stocktags.A&B";

    if ($endTime > $current) {
        $endTime = $current;
    }

    $dummy_break_times = array();

    //Planed Stop Time
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='a&b'  AND set_date = '{$graph_date}'";
    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if ($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else {
        $string = file_get_contents("../config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }

    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    array_push($dummy_break_times, [
        'start' => $dummy_start1,
        'end' => $dummy_end1
    ]);

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    array_push($dummy_break_times, [
        'start' => $dummy_start2,
        'end' => $dummy_end2
    ]);

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];

    array_push($dummy_break_times, [
        'start' => $dummy_start3,
        'end' => $dummy_end3
    ]);

    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    array_push($dummy_break_times, [
        'start' => $firstBreakStart,
        'end' => $firstBreakEnd
    ]);

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    array_push($dummy_break_times, [
        'start' => $secondBreakStart,
        'end' => $secondBreakEnd
    ]);

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    array_push($dummy_break_times, [
        'start' => $thirdBreakStart,
        'end' => $thirdBreakEnd
    ]);

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    array_push($dummy_break_times, [
        'start' => $fourthBreakStart,
        'end' => $fourthBreakEnd
    ]);

    $from_datetime = $startTime;

    $tmp_amount = 0;


    $time_array = array();

    while (strtotime($from_datetime) < strtotime($endTime)) {
        $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));
        if(strtotime($to_datetime) > strtotime($endTime))
            $to_datetime = $endTime;
        array_push($time_array, [
            "start" => $from_datetime,
            "end" => $to_datetime,
            "break" => 0
        ]);
        $from_datetime = $to_datetime;
    }


    $query_time = array();

    //Add Dummy and Break Times
    foreach($time_array as $index=>$time) {

        if( count($query_time) == 0 || strtotime($query_time[count($query_time)-1]['end']) <= strtotime($time['start']))
            array_push($query_time, $time);

        foreach($dummy_break_times as $break_time) {
            if(strtotime($break_time['start']) == strtotime($time['start']) && strtotime($break_time['end']) == strtotime($time['end'])){
                $query_time[count($query_time)-1]['break'] = 1;
            } else {
                if(strtotime($break_time['start']) > strtotime($time['start']) && strtotime($break_time['start']) < strtotime($time['end'])) {
                    if(strtotime($break_time['end']) == strtotime($time['end'])) {
                        $query_time[count($query_time)-1]['end'] = $break_time['start'];
                        array_push($query_time, array(
                            'start' => $break_time['start'],
                            'end' => $break_time['end'],
                            'break' => 1
                        ));
                    }

                    if(strtotime($break_time['end']) < strtotime($time['end'])) {
                        $query_time[count($query_time)-1]['end'] = $break_time['start'];
                        array_push($query_time, array(
                            'start' => $break_time['start'],
                            'end' => $break_time['end'],
                            'break' => 1
                        ));

                        array_push($query_time, array(
                            'start' => $break_time['end'],
                            'end' => $time['end'],
                            'break' => 0
                        ));
                    }

                    if (strtotime($break_time['end']) > strtotime($time['end'])) {
                        $query_time[count($query_time)-1]['end'] = $break_time['start'];

                        array_push($query_time, array(
                            'start' => $break_time['start'],
                            'end' => $break_time['end'],
                            'break' => 1
                        ));

                        array_push($query_time, array(
                            'start' => $break_time['end'],
                            'end' => $time_array[$index+1]['end'],
                            'break' => 0
                        ));
                    }
                }
            }
        }
    }

    $total_faults = 0;

    foreach ($query_time as $time) {

        if($time['break'] == 1) {
            if(count($data) > 0)
                $data[count($data)-1]['opr'] = 100;
            array_push($data, [
                'date_time' => date('H:i', strtotime($time['end'])),
                'opr' => 100,
                'faults' => $total_faults,
                'target' => 97
            ]);
        } else {
            $from_datetime = $time['start'];
            $to_datetime = $time['end'];

            //GET TOTAL RUNTIME
            $seconds = strtotime($time['end']) - strtotime($time['start']);
            $target_amount = floor($seconds / $opr_time) + 1;

            $query = "SELECT * FROM {$main_table} WHERE name='{$amount_field}' AND timestamp > '{$from_datetime}' AND timestamp < '{$to_datetime}' ORDER BY timestamp Desc limit 1 ";
            $result = $db->query($query);
            $row = mysqli_fetch_object($result);

            if ($row) {
                $amount = $row->value;
            } else {
                $amount = 0;
            }

            $build_amount = $amount - $tmp_amount;
            if ($build_amount < 0)
                $build_amount = 0;

            $tmp_amount = $amount;

            $opr = number_format($build_amount / $target_amount * 100, 1, '.', '');

            //Own Fault Time
            $query_own = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND fault_type ='man_fault' AND zone='a&b'";
            $result = $db->query($query_own);
            while ($row = mysqli_fetch_object($result)) {
                $total_faults += $row->stop_time;
            }

            //Get FW Faults
            $query_fw = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND fault_type = 'fw_fault' AND zone = 'a&b'";
            $result = $db->query($query_fw);
            while ($row = mysqli_fetch_object($result)) {
                $total_faults += $row->stop_time;
            }

            //NW + SPS
            $query_nw = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND fault_type ='nw_fault' AND zone = 'a&b'";
            $result = $db->query($query_nw);
            while ($row = mysqli_fetch_object($result)) {
                $total_faults += $row->stop_time;
            }

            array_push($data, [
                'date_time' => date('H:i', strtotime($to_datetime)),
                'opr' => $opr,
                'faults' => $total_faults,
                'target' => 97
            ]);

        }

    }

    if($history != null) {
        $g_data = json_encode($data, true);
        $query = "INSERT INTO {$tblReportingHistory} (graph_date, shift, section_no, g_data) VALUES ('{$graph_date}', '{$shift}', 6, '{$g_data}')";
        $db->query($query);
    }

    return $data;
}

function get_section9_all($graph_date, $shift, $history=null)
{
    global $db, $tblLive, $tblAndon, $opr_time, $tblAndonMachines, $tblReportingHistory;
    global $current, $g_andons_machines;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if (strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else {
        $main_table = $tblLive;
    }

    //$main_table = $tblAndon;
    $g_data = array();

    if($history != null) {
        $query = "SELECT * FROM {$tblReportingHistory} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND section_no = 9 limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);

        if($row){
            $g_data = json_decode($row->g_data, true);
            return $g_data;
        }
    }

    $andons = $g_andons_machines;

    //Make Query For Machine
    $where = " WHERE timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' AND ( ";
    $i = 1;

    foreach($andons as $andon){
        if($andon['name'] != '') {
            $tag_name = $andon['name'];
            if($i < count($andons))
                $where .= " name = '{$tag_name}' OR";
            else
                $where .= " name = '{$tag_name}')";
        }
        $i++;
    }

    $query = "SELECt * FROM {$main_table}".$where." ORDER BY timestamp ASC";
    $result = $db->query($query);

    $errors = array();
    while($row = mysqli_fetch_object($result)) {
        foreach ($andons as $andon){
            $tag_name = $andon['name'];
            $title = $andon['title'];
            $machine = $andon['machine'];
            if($row->name == $tag_name) {
                if(isset($errors[$title]) && count($errors[$title]) > 0) {
                    if(strtotime($row->timestamp) - strtotime($errors[$title][count($errors[$title])-1]['datetime']) > $opr_time){
                        $stop_time = $row->value - $errors[$title][count($errors[$title])-1]['value'];
                        array_push($errors[$title], [
                            "datetime" => $row->timestamp,
                            "stop_time" => $stop_time,
                            "value" => $row->value,
                            "machine" => $machine,
                            "title" => $title,
                            "color" => "#f00",
                            "img" => "fault1.png"
                        ]);
                    }
                } else {
                    $errors[$title] = array();
                    array_push($errors[$title], [
                        "datetime" => $row->timestamp,
                        "stop_time" => $row->value,
                        "value" => $row->value,
                        "machine" => $machine,
                        "title" => $title,
                        "color" => "#f00",
                        "img" => "fault1.png"
                    ]);
                }
            }
        }
    }

    //GET Link
    $links = array();

    $faults = array();

    foreach ($errors as $error){
        foreach ($error as $item) {
            array_push($faults, $item);
        }
    }

    usort($faults, function($a, $b) {
        return $a['datetime'] <=> $b['datetime'];
    });

    foreach ($faults as $index=>$fault) {
        if($fault['machine'] != '') {
            //GER andon assigned to machine
            $machine = $fault['machine'];
            $and_query = "SELECT * FROM {$tblAndonMachines} WHERE machines like '%{$machine}%'";
            $and_restult = $db->query($and_query);
            $and_row = mysqli_fetch_object($and_restult);
            if($and_row)
                $andon = $and_row->andon;
            else
                $andon = 0;

            for($key=$index+1; $key < count($faults); $key++) {
                $f_andon = str_replace("Andon", "", $faults[$key]['title']);
                if(isset($faults[$key]) && $faults[$key]['machine'] == '' && $f_andon == $andon){
                    $def = strtotime($faults[$key]['datetime']) - strtotime($fault['datetime']);
                    if($def < 44 && $def > 0) {
                        $link = array();
                        $color = "#".random_color();
                        $img = rand ( 1 , 20 );
                        $img = "fault".$img.".png";
                        $faults[$index]['color'] = $color;
                        $faults[$index]['img'] = $img;
                        $faults[$key]['color'] = $color;
                        $faults[$key]['img'] = $img;
                        array_push($link, $faults[$index]);
                        array_push($link, $faults[$key]);
                        array_push($links, $link);
                    } else {
                        break;
                    }
                }
            }
        }
    }

    $g_data['andons'] = $andons;
    $g_data['faults'] = $faults;
    $g_data['links'] = $links;

    if($history != null) {
        $graph_data = json_encode($g_data, true);
        $query = "INSERT INTO {$tblReportingHistory} (graph_date, shift, section_no, g_data) VALUES ('{$graph_date}', '{$shift}', 9, '{$graph_data}')";
        $db->query($query);
    }

    return $g_data;

}

function get_fault_grid_data($graph_date, $shift, $graph_zone, $history=null)
{

    global $tblAndon, $tblLive, $db, $tblMainGraphHistory, $tblAndonMachines, $current, $opr_time;
    global $global_andons, $global_machines;

    $g_data = array();

    $andons = $global_andons;

    $machines = $global_machines;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
    if (strtotime($startTime) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else {
        $main_table = $tblLive;
    }

    if($history != null) {
        $query = "SELECT * FROM {$tblMainGraphHistory} WHERE graph_date = '{$graph_date}' AND graph_shift = '{$shift}' AND graph_zone = '{$graph_zone}' AND data_type = 'fault_grid' limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if($row){
            $g_data = json_decode($row->graph_data, true);
            return $g_data;
        }
    }

    //Make Query
    $zone_andons = '(';
    $where = " WHERE timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' AND ( ";
    foreach($andons as $andon){
        if($andon['zone'] == $graph_zone) {
            $red_tag = $andon['red_tag'];
            $yellow_tag = $andon['yellow_tag'];
            $where .= " name = '{$red_tag}' OR";
            $where .= " name = '{$yellow_tag}' OR";

            $zone_andons .= "'".str_replace("Andon", "", $andon['title'])."', ";

        }
    }

    $zone_andons = substr($zone_andons,0,-2) . ")";
    $where = substr($where,0,-2);

    $query = "SELECt * FROM {$main_table}".$where.") ORDER BY timestamp ASC";
    $result = $db->query($query);

    //GET Andon Faults
    $errors = array();
    while($row = mysqli_fetch_object($result)) {

        $title = $row->name;

        if(strrpos($title, 'YELLOW') || strrpos($title, 'ZDY')) {
            $color = "#c2b816";
        } else {
            $color= "#ff0000";
        }

        if(isset($errors[$title]) && count($errors[$title]) > 0) {
            if(strtotime($row->timestamp) - strtotime($errors[$title][count($errors[$title])-1]['datetime']) > $opr_time){
                $stop_time = $row->value - $errors[$title][count($errors[$title])-1]['value'];
                array_push($errors[$title], [
                    "datetime" => $row->timestamp,
                    "stop_time" => $stop_time,
                    "value" => $row->value,
                    "name" => $title,
                    "color" => $color,
                    "machine" => 0
                ]);
            }
        } else {
            $errors[$title] = array();
            array_push($errors[$title], [
                "datetime" => $row->timestamp,
                "stop_time" => intval($row->value),
                "value" => $row->value,
                "name" => $title,
                "color" => $color,
                "machine" => 0
            ]);
        }
    }

    //Get Machine Fault
    $query = "SELECT * FROM {$tblAndonMachines} WHERE andon in {$zone_andons}";
    $result = $db->query($query);
    $zone_machines = array();
    while($row=mysqli_fetch_object($result)) {
        if($row->machines != "")
        {
            $ms = explode(",", $row->machines);
            $zone_machines = array_merge($zone_machines, $ms);
        }
    }


    $machine_count = 0;
    $where = " WHERE timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' AND ( ";
    foreach($machines as $machine){
        $machine_name = $machine['machine'];
        if(in_array($machine_name, $zone_machines)){
            $tag_name = $machine['name'];
            $where .= " name = '{$tag_name}' OR";
            $machine_count++;
        }
    }

    if($machine_count > 0)
        $where = substr($where,0,-2);
    else
        $where .= "1 > 1 ";

    $query = "SELECt * FROM {$main_table}".$where.") ORDER BY timestamp ASC";
    $result = $db->query($query);


    while($row = mysqli_fetch_object($result)) {

        $title = $row->name;

        if(isset($errors[$title]) && count($errors[$title]) > 0) {
            if(strtotime($row->timestamp) - strtotime($errors[$title][count($errors[$title])-1]['datetime']) > $opr_time){
                $stop_time = $row->value - $errors[$title][count($errors[$title])-1]['value'];
                array_push($errors[$title], [
                    "datetime" => $row->timestamp,
                    "stop_time" => $stop_time,
                    "value" => $row->value,
                    "name" => $title,
                    "color" => "#f00",
                    "machine" => 1
                ]);
            }
        } else {
            $errors[$title] = array();
            array_push($errors[$title], [
                "datetime" => $row->timestamp,
                "stop_time" => intval($row->value),
                "value" => $row->value,
                "name" => $title,
                "color" => "#f00",
                "machine" => 1
            ]);
        }
    }


    foreach($errors as $error) {
        foreach($error as $fault) {
            array_push($g_data, $fault);
        }
    }

    return $g_data;
}

function insert_andon_fault($data, $graph_zone, $andon_number, $graph_date, $shift, $machine = "")
{
    global $db, $tblAndonFaults, $current;

    $fault = $data['name'];
    $fault_datetime = $data['datetime'];
    $stop_time = $data['stop_time'];

    //Check to exist fault in db
    $query = "SELECT * FROM {$tblAndonFaults} WHERE andon_number = '{$andon_number}' AND g_date = '{$graph_date}' AND g_shift = '{$shift}' AND g_zone = '{$graph_zone}' AND fault_datetime = '{$fault_datetime}' AND fault = '{$fault}'";
    $result = $db->query($query);
    $check_num = mysqli_num_rows($result);
    if($check_num == 0) {
        if(strrpos($fault, 'YELLOW') || strrpos($fault, 'ZDY')) {
            $fault_type = "yellow";
        } else {
            $fault_type= "red";
        }

        $insert = "INSERT INTO {$tblAndonFaults} (andon_number, fault, fault_type, fault_datetime, stop_time, raised_by, comment, closed_by, g_date, g_shift, g_zone, status, machine, closed_at) 
                    VALUES ('{$andon_number}','{$fault}', '{$fault_type}', '{$fault_datetime}', {$stop_time}, 0,'',0,'{$graph_date}','{$shift}','{$graph_zone}','red', '{$machine}', '{$current}')";
        $db->query($insert);
    }
}

function random_color_part()
{
    return str_pad( dechex( mt_rand( 0, 255 ) ), 2, '0', STR_PAD_LEFT);
}

function random_color()
{
    return random_color_part() . random_color_part() . random_color_part();
}

function getStartAndEndDate($week, $year)
{
    $dto = new DateTime();
    $dto->setISODate($year, $week);
    $dto->modify('-1 days');
    $ret['week_start'] = $dto->format('Y-m-d');
    $dto->modify('+6 days');
    $ret['week_end'] = $dto->format('Y-m-d');
    return $ret;
}

function get_actions_take($date_range, $shift, $r_date, $tag_name, $show_minor_fault, $zone)
{
    global $db, $tblFaults, $tblSettings;
    $data = array();

    //get fault_amount
    $f_query = "SELECT * FROM {$tblSettings} WHERE set_type = 'machine_fault_amount' AND set_zone='{$zone}'";
    $f_result = $db->query($f_query);
    $f_obj = mysqli_fetch_object($f_result);
    if($f_obj) {
        $fault_amount = $f_obj->set_value;
    } else {
        $fault_amount = 10;
    }


    $query = "SELECT * FROM {$tblFaults} WHERE part_name = '{$tag_name}' AND ";
    if($date_range == "current_shift") {
        $query .= "graph_date = '{$r_date}' AND shift = '{$shift}'";
    } else{

        if($date_range == "day_report") {
            $query .= "graph_date = '{$r_date}'";
        } else {
            $date_string = explode("to", $r_date);
            $start_date = $date_string[0];
            $end_date = $date_string[1];

            $query .= "graph_date <= '{$end_date}' AND graph_date >= '{$start_date}'";

            if($shift == "shift1" || $shift == "shift2") {
                $query .= " AND shift = '{$shift}'";
            }
        }

    }

    if($show_minor_fault == 0) {
        $query .= " AND stop_time >= '{$fault_amount}'";
    }


    $result = $db->query($query);
    while($row=mysqli_fetch_object($result)) {
        $description = json_decode($row->description, true);
        if(isset($description['action_taken']) && $description['action_taken'] != "") {
            array_push($data, [
                "when" => $row->fault_datetime,
                "reason" => $row->reason,
                "time" => $row->stop_time,
                "description" => (isset($description['description']))?$description['description']:'',
                "action_take" => $description['action_taken']
            ]);
        } else {
            array_push($data, [
                "when" => $row->fault_datetime,
                "reason" => $row->reason,
                "time" => $row->stop_time,
                "description" => (isset($description['description']))?$description['description']:'',
                "action_take" => ""
            ]);
        }
    }

    return $data;
}

function read_faults_options($zone, $type, $selected = null)
{
    global $db, $tblSettings;
    $action_query = "SELECT * FROM {$tblSettings} WHERE set_type = '{$type}' AND set_zone = '{$zone}'";
    $action_result = $db->query($action_query);
    while($action = mysqli_fetch_object($action_result)){
        if($selected != null && $selected == $action->set_value)
            echo "<option selected value='".$action->set_value."'>".$action->set_value."</option>";
        else
            echo "<option value='".$action->set_value."'>".$action->set_value."</option>";
    }
}

function compareByCategory($a, $b)
{
    return $b['stop_time'] - $a['stop_time'];
}

function compareByStop($a, $b)
{
    return $b['stops'] - $a['stops'];
}

function get_zone_fault_report($zone, $shift, $date_range, $r_date)
{
    global $tblFaults, $db;
    $data = array();
    if($date_range == "current_shift") {
        $time_set = get_start_end_time($r_date, $shift);
        $startTime = $time_set['start'];
        $endTime = $time_set['end'];
        $from_datetime = $startTime;
        while (strtotime($from_datetime) < strtotime($endTime)) {
            $to_datetime = date("Y-m-d H:i:s", strtotime("+30 minutes", strtotime($from_datetime)));

            $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND shift = '{$shift}' AND zone = '{$zone}'";
            $res = $db->query($query);
            $row = mysqli_fetch_object($res);
            if($row && $row->stop_sum)
                $stop_time = $row->stop_sum;
            else
                $stop_time = 0;

            //get stop amount
            $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND shift = '{$shift}' AND zone = '{$zone}'";
            $res = $db->query($query);
            $amount = mysqli_num_rows($res);


            array_push($data, [
                "time" => date("H:i", strtotime($to_datetime)),
                "stop_time" => $stop_time,
                "faults" => $amount
            ]);

            $from_datetime = $to_datetime;
        }
    } else if($date_range == "day_report") {
        $time_set1 = get_start_end_time($r_date, "shift1");
        $time_set2 = get_start_end_time($r_date, "shift2");
        $startTime = $time_set1['start'];
        $endTime = $time_set2['end'];
        $from_datetime = $startTime;
        while (strtotime($from_datetime) < strtotime($endTime)) {
            $to_datetime = date("Y-m-d H:i:s", strtotime("+60 minutes", strtotime($from_datetime)));

            $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND zone = '{$zone}'";
            $res = $db->query($query);
            $row = mysqli_fetch_object($res);
            if($row && $row->stop_sum)
                $stop_time = $row->stop_sum;
            else
                $stop_time = 0;

            //get fault amount
            $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND zone = '{$zone}'";
            $res = $db->query($query);
            $amount = mysqli_num_rows($res);

            array_push($data, [
                "time" => date("H:i", strtotime($to_datetime)),
                "stop_time" => $stop_time,
                "faults" => $amount

            ]);

            $from_datetime = $to_datetime;
        }

    } else {

        $date_string = explode("to", $r_date);

        if($shift == "shift1" || $shift == "shift2") {
            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;

            while (strtotime($from_date) <= strtotime($end_date)) {
                $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                $time_set = get_start_end_time($from_date, $shift);
                $startTime = $time_set['start'];
                $endTime = $time_set['end'];

                $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone = '{$zone}'";
                $res = $db->query($query);
                $row = mysqli_fetch_object($res);
                if($row && $row->stop_sum)
                    $stop_time = $row->stop_sum;
                else
                    $stop_time = 0;

                //get fault amount
                $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND shift = '{$shift}' AND zone = '{$zone}'";
                $res = $db->query($query);
                $amount = mysqli_num_rows($res);

                if($date_range == "month_report") {
                    array_push($data, [
                        "time" => date('d', strtotime($from_date)),
                        "stop_time" => $stop_time,
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "time" => date('d-m-Y', strtotime($from_date)),
                        "stop_time" => $stop_time,
                        "faults" => $amount
                    ]);
                }
                $from_date = $to_date;
            }
        } else {

            $start_date = $date_string[0];
            $end_date = $date_string[1];
            $from_date = $start_date;

            while (strtotime($from_date) <= strtotime($end_date)) {

                //SHIFT 1
                $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date = '{$from_date}' AND shift = 'shift1' AND zone = '{$zone}'";
                $res = $db->query($query);
                $row = mysqli_fetch_object($res);
                if($row && $row->stop_sum)
                    $stop_time = $row->stop_sum;
                else
                    $stop_time = 0;

                //get fault amount
                $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date = '{$from_date}' AND shift = 'shift1' AND zone = '{$zone}'";
                $res = $db->query($query);
                $amount = mysqli_num_rows($res);

                if($date_range == "month_report") {
                    array_push($data, [
                        "time" => date('d', strtotime($from_date))." shift1",
                        "date" => date('d', strtotime($from_date)),
                        "stop_time" => $stop_time,
                        "name" => "zone-shift1",
                        "quarter" => "shift1",
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "time" => date('d-m-Y', strtotime($from_date))." shift1",
                        "date" => date('d-m-Y', strtotime($from_date)),
                        "stop_time" => $stop_time,
                        "name" => "zone-shift1",
                        "quarter" => "shift1",
                        "faults" => $amount
                    ]);
                }


                //SHIFT 2
                $query = "SELECT SUM(stop_time) AS stop_sum FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date = '{$from_date}' AND shift = 'shift2' AND zone = '{$zone}'";
                $res = $db->query($query);
                $row = mysqli_fetch_object($res);
                if($row && $row->stop_sum)
                    $stop_time = $row->stop_sum;
                else
                    $stop_time = 0;

                //get fault amount
                $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date = '{$from_date}' AND shift = 'shift2' AND zone = '{$zone}'";
                $res = $db->query($query);
                $amount = mysqli_num_rows($res);

                if($date_range == "month_report") {
                    array_push($data, [
                        "time" => date('d', strtotime($from_date))." shift2",
                        "stop_time" => $stop_time,
                        "name" => "zone-shift2",
                        "quarter" => "shift1",
                        "faults" => $amount
                    ]);
                } else {
                    array_push($data, [
                        "time" => date('d-m-Y', strtotime($from_date))." shift2",
                        "stop_time" => $stop_time,
                        "name" => "zone-shift2",
                        "quarter" => "shift2",
                        "faults" => $amount
                    ]);
                }

                $from_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));
            }
        }
    }

    return $data;

}

function get_zone_fault_list($zone, $shift, $date_range, $r_date)
{
    global $tblFaults, $db;

    if($date_range == "current_shift") {
        $time_set = get_start_end_time($r_date, $shift);
        $startTime = $time_set['start'];
        $endTime = $time_set['end'];
        $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND reason != '' AND shift = '{$shift}' AND zone = '{$zone}'";
    } else if($date_range == "day_report") {
        $time_set1 = get_start_end_time($r_date, "shift1");
        $time_set2 = get_start_end_time($r_date, "shift2");
        $startTime = $time_set1['start'];
        $endTime = $time_set2['end'];
        $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}' AND reason != '' AND zone = '{$zone}'";
    } else {
        $date_string = explode("to", $r_date);
        $start_date = $date_string[0];
        $end_date = $date_string[1];

        if($shift == "shift1" || $shift == "shift2") {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND reason != '' AND shift = '{$shift}' AND zone = '{$zone}'";
        } else {
            $query = "SELECT * FROM {$tblFaults} WHERE fault_type = 'man_fault' AND graph_date >= '{$start_date}' AND graph_date <= '{$end_date}' AND reason != '' AND zone = '{$zone}'";
        }
    }

    $result = $db->query($query);
    echo "<table class='table table-bordered table-striped'>";
    echo "<thead>";
    echo "<tr><th>DATE & TIME</th><th>FAULT</th><th>STOP TIME</th><th>REASON</th></tr>";
    echo "<thead>";
    echo "<tbody>";
    $i = 0;
    while($row = mysqli_fetch_object($result)) {
        echo "<tr>";
        echo "<td>".date("d/m/y H:i", strtotime($row->fault_datetime))."</td>";
        echo "<td>".$row->part_name."</td>";
        echo "<td>".$row->stop_time."s</td>";
        echo "<td>".$row->reason."</td>";
        echo "</tr>";
        $i++;
    }

    if($i == 0) {
        echo "<tr><td colspan='4'>No Fault Data</td></tr>";
    }
    echo "</tbody>";
    echo "</table>";
}

function sort_combo_machines($combo_machines, $date_range, $shift, $r_date)
{

    global $global_machines, $db, $tblFaults;
    $data = array();

    foreach ($combo_machines as $machine) {

        $items = array_filter($global_machines, function($ar) use ($machine) {
            return ($ar['machine'] == $machine);
        });

        $tag_name = "";

        foreach($items as $item) {
            $tag_name = $item['name'];
        }

        if($date_range == "current_shift") {
            $time_set = get_start_end_time($r_date, $shift);
            $startTime = $time_set['start'];
            $endTime = $time_set['end'];

            $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $fault = mysqli_fetch_object($result);
            if($fault->total)
                $num = intval($fault->total);
            else
                $num = 0;

            //Get fault amount
            $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $amount = mysqli_num_rows($result);

            array_push($data, [
                "category" => $machine,
                "stop_time" => $num,
                "faults" => $amount
            ]);

        } else if($date_range == "day_report") {
            $time_set1 = get_start_end_time($r_date, "shift1");
            $time_set2 = get_start_end_time($r_date, "shift2");
            $startTime = $time_set1['start'];
            $endTime = $time_set2['end'];

            $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $fault = mysqli_fetch_object($result);
            if($fault->total)
                $num = intval($fault->total);
            else
                $num = 0;

            //Get fault amount
            $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND fault_datetime >= '{$startTime}' AND fault_datetime <= '{$endTime}'";
            $result = $db->query($query);
            $amount = mysqli_num_rows($result);

        } else {
            $date_string = explode("to", $r_date);
            $num = 0;
            $amount = 0;

            if($shift == "shift1" || $shift == "shift2") {
                $start_date = $date_string[0];
                $end_date = $date_string[1];
                $from_date = $start_date;

                while (strtotime($from_date) <= strtotime($end_date)) {
                    $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));
                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = '{$shift}'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);
                    $from_date = $to_date;
                }

            } else if($shift == "both_shift") {

                $start_date = $date_string[0];
                $end_date = $date_string[1];
                $from_date = $start_date;

                while (strtotime($from_date) <= strtotime($end_date)) {
                    $to_date = date("Y-m-d", strtotime("+1 days", strtotime($from_date)));

                    //Shift1
                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift1'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift1'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);

                    //Shift 2
                    $query = "SELECT FORMAT(SUM(stop_time), 2) total FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift2'";
                    $result = $db->query($query);
                    $fault = mysqli_fetch_object($result);
                    if($fault->total)
                        $num += intval($fault->total);

                    //Get amount
                    $query = "SELECT * FROM {$tblFaults} WHERE part_name ='{$tag_name}' AND graph_date = '{$from_date}' AND shift = 'shift2'";
                    $result = $db->query($query);
                    $amount += mysqli_num_rows($result);

                    $from_date = $to_date;
                }
            }
        }

        array_push($data, [
            "category" => $machine,
            "stop_time" => $num,
            "faults" => $amount
        ]);
    }

    if(count($data) > 0)
        usort($data, 'compareByCategory');

    $machines = array();

    foreach ($data as $item){
        array_push($machines, $item['category']);
    }

    return $machines;
}

function get_red_machine_data($graph_date, $shift)
{
    global $tblAndon, $tblLive, $db, $current, $today, $tblRedAndon;

    $actionDate = get_start_end_time($graph_date, $shift);
    $startTime = $actionDate['start'];
    $endTime = $actionDate['end'];
    $history = "";
    if($graph_date != $today){
        $query = "SELECT * FROM {$tblRedAndon} WHERE andon_date = '{$graph_date}' AND shift = '{$shift}' AND andon_machine = 'machine' limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);
        if($row) {
            $data = json_decode($row->g_data, true);
            return $data;
        } else {
            $history = "empty";
        }
    }

    if($history == "empty" || $graph_date == $today) {
        $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($current)));
        if(strtotime($startTime) < strtotime($two_days_ago)) {
            $mainTable = $tblAndon;
        } else{
            $mainTable = $tblLive;
        }

        $data = array();

        $emzy0102count = 0;
        $emam0081count = 0;
        $emzy0054count = 0;
        $emam0078count = 0;
        $emzy0194count = 0;
        $emam0079count = 0;
        $emzk0096count = 0;
        $emts0069count = 0;
        $emzy0101count = 0;
        $emam0080count = 0;
        $emam0086count = 0;
        $emam0085count = 0;
        $emam0082count = 0;
        $emam0083count = 0;
        $cumzy28569count = 0;
        $emts0097count = 0;
        $emam0084count = 0;
        $emts0070count = 0;
        $emzy0103count = 0;
        $emts0067count = 0;
        $emts0093count = 0;
        //$emzk0098count = 0;


        $tags = [
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0082-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMZY0101-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMZY-0102-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMZY0194-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.EMZY0054-COUNT',
            'ZR_Assembly.Andon.A&B.MACHINE.CUMZY28569-COUNT',
            'ZR_Assembly.Andon.machines.EMTS0067COUNT',
            'ZR_Assembly.Andon.machines.EMTS0070COUNT',
            'ZR_Assembly.Andon.machines.EMAM0084COUNT',
            'ZR_Assembly.Andon.machines.EMTS0093COUNT',
            'ZR_Assembly.Andon.machines.EMTS0097COUNT',
            'ZR_Assembly.Andon.machines.EMZY0103COUNT'
        ];

        foreach ($tags as $tag) {
            $query = "SELECT * FROM {$mainTable} WHERE name = '{$tag}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp DESC limit 1";
            $result = $db->query($query);
            $row= mysqli_fetch_object($result);
            if($row){
                if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0067COUNT') {
                    $emts0067count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0070COUNT') {
                    $emts0070count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-COUNT') {
                    $emam0078count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-COUNT') {
                    $emam0079count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-COUNT') {
                    $emam0080count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-COUNT') {
                    $emam0081count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0082-COUNT') {
                    $emam0082count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-COUNT') {
                    $emam0083count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.machines.EMAM0084COUNT') {
                    $emam0084count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-COUNT') {
                    $emam0085count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-COUNT') {
                    $emam0086count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0093COUNT') {
                    $emts0093count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.machines.EMTS0097COUNT') {
                    $emts0097count += $row->value;
                }

                /*if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0098-COUNT') {
                    $emzk0098count += $row->value;
                }*/

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0101-COUNT') {
                    $emzy0101count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY-0102-COUNT') {
                    $emzy0102count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.machines.EMZY0103COUNT') {
                    $emzy0103count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0194-COUNT') {
                    $emzy0194count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.CUMZY28569-COUNT') {
                    $cumzy28569count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-COUNT') {
                    $emzk0096count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-COUNT') {
                    $emts0069count += $row->value;
                }

                if ($row->name == 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0054-COUNT') {
                    $emzy0054count += $row->value;
                }
            }

        }

        $data['ZY102']   = $emzy0102count;
        $data['AM81']    = $emam0081count;
        $data['ZY54']    = $emzy0054count;
        $data['AM78']    = $emam0078count;
        $data['ZY194']   = $emzy0194count;
        $data['AM79']    = $emam0079count;
        $data['ZK96']    = $emzk0096count;
        $data['TS69']    = $emts0069count;
        $data['ZY101']   = $emzy0101count;
        $data['AM80']    = $emam0080count;
        $data['AM86']    = $emam0086count;
        $data['AM85']    = $emam0085count;
        $data['AM82']    = $emam0082count;
        $data['AM83']    = $emam0083count;
        $data['CUMZY28569'] = $cumzy28569count;
        $data['TS97']    = $emts0097count;
        $data['AM84']    = $emam0084count;
        $data['TS70']    = $emts0070count;
        $data['ZY103']   = $emzy0103count;
        $data['TS67']    = $emts0067count;
        $data['TS93']    = $emts0093count;

        if($graph_date != $today && $graph_date < $today) {
            $andon_data = json_encode($data, true);
            $insert = "INSERT INTO {$tblRedAndon} (andon_date, shift, g_data, andon_machine) VALUES ('{$graph_date}', '{$shift}', '{$andon_data}', 'machine')";
            $db->query($insert);
        }

        return $data;
    }
}

function save_setting($set_value, $set_type, $zone, $activated=0, $set_shift=null, $set_date=null)
{
    global $db, $tblSettings, $today;
    if($set_date == null)
        $set_date = $today;

    $setting = get_setting($set_type, $zone, $set_shift, $set_date);
    if($setting != '') {
        $where = "";
        $query = "UPDATE {$tblSettings} SET set_value = '{$set_value}' WHERE set_type = '{$set_type}' AND set_zone = '{$zone}'";
        if($set_shift != null)
            $where .= " AND set_shift = '{$set_shift}'";
        if($set_date != null)
            $where .= " AND set_date = '{$set_date}'";
        $query .= $where;
    }
    else
        $query = "INSERT INTO {$tblSettings} (set_value, set_type, set_zone, activated, set_shift, set_date) VALUES ('{$set_value}', '{$set_type}', '{$zone}', {$activated}, '{$set_shift}', '{$set_date}')";
    return $db->query($query);
}

function get_setting($set_type, $zone, $set_shift=null, $set_date=null)
{
    global $db, $tblSettings;
    $query = "SELECT * FROM {$tblSettings} WHERE set_type = '{$set_type}' AND set_zone='{$zone}'";
    $where = "";
    if($set_shift != null)
        $where .= " AND set_shift = '{$set_shift}'";
    if($set_date != null)
        $where .= " AND set_date = '{$set_date}'";

    $query .= $where;
    $query .= " ORDER BY id DESC LIMIT 1";
    $result = $db->query($query);
    $setting =  mysqli_fetch_object($result);
    if($setting)
        return $setting->set_value;
    else
        return '';
}

function get_live_amount($tag,  $table, $startTime=null, $endTime=null)
{
    global $db;
    $where = "";
    if($startTime != null)
        $where .= " AND timestamp >= '{$startTime}'";
    if($endTime != null)
        $where .= " AND timestamp <= '{$endTime}'";

    $query = "SELECT * FROM {$table} WHERE name='{$tag}' {$where} ORDER BY timestamp DESC limit 1";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);

    if($row){
        return $row->value;
    } else {
        return 0;
    }
}

function array_sort_by_column(&$arr, $col, $dir = SORT_ASC) {
    $sort_col = array();
    foreach ($arr as $key=> $row) {
        $sort_col[$key] = $row[$col];
    }

    array_multisort($sort_col, $dir, $arr);
}

function get_live_opr($ct_opr, $amount_tag, $shift, $graph_date)
{
    global $today, $tomorrow;
    global $db, $tblSettings, $tblLive;
    global $shift_settings, $current;

    $graph_week = date('N', strtotime($graph_date));
    $main_table = $tblLive;

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
            } else {
                $shiftKind = 'night';
            }
            $day = $today;
            $nextDay = $tomorrow;
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
            } else {
                $shiftKind = 'night';
            }
            $day = $graph_date;
            $nextDay = $afterDay;
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    //Planed Stop Time
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}'";

    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else{
        $string = file_get_contents("./config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }

    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];


    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    $timeDif = ceil((strtotime($endTime) - strtotime($startTime)) / $ct_opr);

    $opr100 = 0;
    $chartData = array();
    $newDate = $startTime;
    for ($i = 0; $i <= $timeDif; $i++) {
        // each time we add 46s
        $newDate = date("Y-m-d H:i:s", (strtotime(date($newDate)) + $ct_opr));
        if ((strtotime($newDate) > strtotime($dummy_start1) && strtotime($newDate) < strtotime($dummy_end1)) ||
            (strtotime($newDate) > strtotime($dummy_start2) && strtotime($newDate) < strtotime($dummy_end2)) ||
            (strtotime($newDate) > strtotime($dummy_start3) && strtotime($newDate) < strtotime($dummy_end3)) ||
            (strtotime($newDate) > strtotime($firstBreakStart) && strtotime($newDate) < strtotime($firstBreakEnd)) ||
            (strtotime($newDate) > strtotime($secondBreakStart) && strtotime($newDate) < strtotime($secondBreakEnd)) ||
            (strtotime($newDate) > strtotime($thirdBreakStart) && strtotime($newDate) < strtotime($thirdBreakEnd)) ||
            (strtotime($newDate) > strtotime($fourthBreakStart) && strtotime($newDate) < strtotime($fourthBreakEnd))
        ) {
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100
            ]);
        } else {
            $opr100++;
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100
            ]);
        }
    }

    if($endTime > $current) {
        $endTime = $current;
    }

    $query = "SELECT * FROM {$main_table} WHERE name='{$amount_tag}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC ";
    $result = $db->query($query);
    while ($row = mysqli_fetch_array($result)) {
        $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $ct_opr);
        for ($i = 0; $i <= $index; $i++) {
            if (!isset($chartData[$i]['cy'])) {
                $chartData[$i]['cy'] = $row['value'];
            }
        }
    }

    $daily_opr = 0;
    $max_cy = 0;
    $max_key = 0;

    foreach ($chartData as $key => $chart) {
        foreach ($chart as $index => $value) {
            if ($index == "cy" && ($value > $max_cy)) {
                $max_cy = $value;
                $max_key = $key;
            }
        }
    }

    $ay = 0;

    if(isset($chartData[$max_key]['ay']))
        $ay = $chartData[$max_key]['ay'];
    else {
        for($i = $max_key; $i<count($chartData); $i++) {
            if(isset($chartData[$i]['ay'])){
                $chartData[$max_key]['ay'] = $chartData[$i]['ay'];
                $ay = $chartData[$max_key]['ay'];
                break;
            }
        }
    }

    if ($ay > 0 && $max_cy > 0)
        $daily_opr = number_format(($max_cy / $ay) * 100, 1, '.', '');

    return $daily_opr;
}

function get_target_from_output_ct($ct_opr, $amount_tag, $shift, $graph_date)
{
    global $today, $tomorrow;
    global $db, $tblSettings, $tblLive;
    global $shift_settings, $current;

    $graph_week = date('N', strtotime($graph_date));
    $main_table = $tblLive;

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
            } else {
                $shiftKind = 'night';
            }
            $day = $today;
            $nextDay = $tomorrow;
        }
    } else {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $graph_date;
            $nextDay = $graph_date;
        } else {
            $afterDay = date('Y-m-d', strtotime("+1 days", strtotime($graph_date)));
            if ($graph_week == 5) {
                $shiftKind = 'fnight';
            } else {
                $shiftKind = 'night';
            }
            $day = $graph_date;
            $nextDay = $afterDay;
        }
    }

    $startTime = $day . " " . $shift_settings[$shiftKind]['start'];
    $endTime = $nextDay . " " . $shift_settings[$shiftKind]['end'];

    //Planed Stop Time
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}'";

    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else{
        $string = file_get_contents("./config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }

    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    if ($graph_week == 5) {
        $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    } else {
        $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
        $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
    }

    $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
    $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];


    //Break Time
    $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
    $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];

    if ($graph_week == 5) {
        $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    } else {
        $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
        $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
    }

    $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
    $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];

    $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
    $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];

    $timeDif = ceil((strtotime($endTime) - strtotime($startTime)) / $ct_opr);

    $opr100 = 0;
    $chartData = array();
    $newDate = $startTime;
    for ($i = 0; $i <= $timeDif; $i++) {
        // each time we add 46s
        $newDate = date("Y-m-d H:i:s", (strtotime(date($newDate)) + $ct_opr));
        if ((strtotime($newDate) > strtotime($dummy_start1) && strtotime($newDate) < strtotime($dummy_end1)) ||
            (strtotime($newDate) > strtotime($dummy_start2) && strtotime($newDate) < strtotime($dummy_end2)) ||
            (strtotime($newDate) > strtotime($dummy_start3) && strtotime($newDate) < strtotime($dummy_end3)) ||
            (strtotime($newDate) > strtotime($firstBreakStart) && strtotime($newDate) < strtotime($firstBreakEnd)) ||
            (strtotime($newDate) > strtotime($secondBreakStart) && strtotime($newDate) < strtotime($secondBreakEnd)) ||
            (strtotime($newDate) > strtotime($thirdBreakStart) && strtotime($newDate) < strtotime($thirdBreakEnd)) ||
            (strtotime($newDate) > strtotime($fourthBreakStart) && strtotime($newDate) < strtotime($fourthBreakEnd))
        ) {
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100
            ]);
        } else {
            $opr100++;
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100
            ]);
        }
    }

    if($endTime > $current) {
        $endTime = $current;
    }

    $query = "SELECT * FROM {$main_table} WHERE name='{$amount_tag}' AND timestamp >= '{$startTime}' AND timestamp <= '{$endTime}' ORDER BY timestamp ASC ";
    $result = $db->query($query);
    while ($row = mysqli_fetch_array($result)) {
        $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $ct_opr);
        for ($i = 0; $i <= $index; $i++) {
            if (!isset($chartData[$i]['cy'])) {
                $chartData[$i]['cy'] = $row['value'];
            }
        }
    }

    $daily_opr = 0;
    $max_cy = 0;
    $max_key = 0;

    foreach ($chartData as $key => $chart) {
        foreach ($chart as $index => $value) {
            if ($index == "cy" && ($value > $max_cy)) {
                $max_cy = $value;
                $max_key = $key;
            }
        }
    }

    $ay = 0;

    if(isset($chartData[$max_key]['ay']))
        $ay = $chartData[$max_key]['ay'];
    else {
        for($i = $max_key; $i<count($chartData); $i++) {
            if(isset($chartData[$i]['ay'])){
                $chartData[$max_key]['ay'] = $chartData[$i]['ay'];
                $ay = $chartData[$max_key]['ay'];
                break;
            }
        }
    }

    if ($ay > 0 && $max_cy > 0)
        $daily_opr = number_format(($max_cy / $ay) * 100, 1, '.', '');

    $data['target'] = $ay;
    $data['opr'] = $daily_opr;
    return $data;

}

function get_opr_data_with_time($zone, $g_date, $start, $end)
{
    global $today, $tomorrow;
    global $tblAndon, $tblLive, $tblMainGraphHistory, $tblFaults, $tblStops, $db, $tblSettings;
    global $shift_settings, $opr_time, $current;

    $graph_week = date('N', strtotime($g_date));

    $two_days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($g_date)));
    if(strtotime($start) < strtotime($two_days_ago)) {
        $main_table = $tblAndon;
    } else{
        $main_table = $tblLive;
    }

    //GET Build Amount
    if ($zone == "d") {
        $amount_tag = "ZR_Assembly.Andon.R_Total_CountZR";
    } else if ($zone == 'c') {
        $amount_tag = "ZR_Assembly.Andon.stocktags.ZonecBuild";
    } else if ($zone == 'a&b') {
        $amount_tag = "ZR_Assembly.Andon.stocktags.A&B";
    } else { //Short Block
        $amount_tag = "Short block amount tag";
    }

    $query = "SELECT MAX(value) as value FROM {$main_table} WHERE name = '{$amount_tag}' AND TIMESTAMP >= '{$start}' AND TIMESTAMP <= '{$end}'";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if($row->value)
        $build_amount = $row->value;
    else
        $build_amount = 0;

    $opr_query = "SELECT * FROM {$tblSettings} WHERE set_type='opr' AND set_zone='{$zone}'";
    $opr_result = $db->query($opr_query);
    $opr_row = mysqli_fetch_object($opr_result);
    if($opr_row)
        $zone_opr_time = (int)$opr_row->set_value;
    else
        $zone_opr_time = 44;

    $pre_date = date("Y-m-d", strtotime("-1 days", strtotime($g_date)));
    if($graph_week == 5) {
        if ($start < $g_date . " " . $shift_settings['days']['start']) {
            $live_shift = "shift2";
            $live_date = $pre_date;
        } else if ($start >= $g_date . " " . $shift_settings['days']['start'] && $start < $g_date . " " . $shift_settings['fnight']['start']) {
            $live_shift = "shift1";
            $live_date = $g_date;
        } else {
            $live_shift = "shift2";
            $live_date = $g_date;
        }
    } else {
        if ($start < $g_date . " " . $shift_settings['days']['start']) {
            $live_shift = "shift2";
            $live_date = $pre_date;
        } else if ($start >= $g_date . " " . $shift_settings['days']['start'] && $start < $g_date . " " . $shift_settings['night']['start']) {
            $live_shift = "shift1";
            $live_date = $g_date;
        } else {
            $live_shift = "shift2";
            $live_date = $g_date;
        }
    }

    $shift_time = get_start_end_time($live_date, $live_shift);
    $shift_start = $shift_time['start'];
    $shift_end = $shift_time['end'];

    $total_time = strtotime($end) - strtotime($shift_start);

    $target = $total_time / $zone_opr_time;

    $opr = round($build_amount / $target * 100, 2);

    return $opr;
}