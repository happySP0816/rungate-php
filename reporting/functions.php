<?php
function get_live_d_data($graph_date, $shift, $history = null)
{
    global $today, $tomorrow, $todayWeek;
    global $tblAndon, $tblLive, $tblMainGraphHistory, $tblFaults, $tblStops, $db, $tblSettings;
    global $shift_settings, $opr_time, $current;

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($todayWeek == 5) {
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
            $day_of_the_week = date('N', strtotime($graph_date));

            if ($day_of_the_week == 5) {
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


    //Planed Stop Time
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}' AND set_shift = '{$shift}'";
    $dummy_result = $db->query($dummy_query);
    $dummy_row = mysqli_fetch_object($dummy_result);
    if ($dummy_row)
        $dummy_settings = json_decode($dummy_row->set_value, true);
    else {
        $string = file_get_contents("./config/dummy.json");
        $dummy_settings = json_decode($string, true);
    }

    //Planed Line Stop
    $dummy_start1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start1'];
    $dummy_end1 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end1'];

    if ($todayWeek == 5) {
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

    if ($todayWeek == 5) {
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
            ]);
        } else {
            $opr100++;
            array_push($chartData, [
                "date" => $newDate,
                "ay" => $opr100,
            ]);
        }
    }

    //Get real data for cy
    $amount_field = "ZR_Assembly.Andon.R_Total_CountZR";

    if ($endTime > $current) {
        $endTime = $current;
    }

    $query = "SELECT * FROM {$main_table} WHERE name='{$amount_field}' AND timestamp > '{$startTime}' AND timestamp < '{$endTime}' ORDER BY timestamp ASC ";
    $result = $db->query($query);
    while ($row = mysqli_fetch_array($result)) {
        $index = floor((strtotime($row['timestamp']) - strtotime($startTime)) / $opr_time);
        for ($i = 0; $i <= $index; $i++) {
            if (!isset($chartData[$i]['cy'])) {
                $chartData[$i]['cy'] = $row['value'];
            }
        }
    }

    $index = 0;
    $errors = array();

    for ($i = 21; $i < 27; $i++) {
        $tag_name = "ZR_Assembly.Andon.zdstoptime" . $i;
        $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";
        $result = $db->query($query);
        $last_time = 0;
        $tmp_timestamp = $startTime;
        while ($row = mysqli_fetch_object($result)) {
            if (strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time) {
                $index++;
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


    // Make FW Fault List
    $tag_name = 'ZR_Assembly.Andon.ZoneD_fullwork_time';
    $query = "SELECT * FROM {$main_table} WHERE name = '{$tag_name}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";

    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while ($row = mysqli_fetch_object($result)) {
        if (strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time) {
            $index++;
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
    $query = "SELECT * FROM {$main_table} WHERE name = 'ZR_Assembly.Andon.ZoneD_nowork_time' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}' ORDER BY timestamp ASC";

    $result = $db->query($query);
    $last_time = 0;
    $tmp_timestamp = $startTime;
    while ($row = mysqli_fetch_object($result)) {
        if (strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time) {
            $index++;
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
    $tmp_timestamp = $startTime;
    while ($row = mysqli_fetch_object($result)) {
        if (strtotime($row->timestamp) - strtotime($tmp_timestamp) > $opr_time) {
            $index++;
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


    //Insert errors in Chart Data
    foreach ($errors as $key => $error) {
        if ($key > 0) {
            $errorDatetime = $error['date'];
            $errorTotalTime = 0;
            $errorText = "";
            $errorType = $error['type'];

            foreach ($error as $k => $value) {
                if ($k != "date" && $k != "type") {
                    $errorTotalTime += $value;
                    $errorText .= $k;

                    $sql = "SELECT * FROM {$tblFaults} WHERE fault_datetime = '{$error['date']}' AND zone='d' AND part_name='{$k}' limit 1";
                    $res = $db->query($sql);
                    $count = mysqli_num_rows($res);
                    if ($count == 0) {
                        if ($value > 0) {
                            $insert = "INSERT INTO {$tblFaults} (fault_datetime, part_name, stop_time, reason, description, graph_date, shift, fault_type, zone) 
                                        VALUES ('{$error['date']}', '{$k}', '{$value}', '', '', '{$graph_date}', '{$shift}', '{$errorType}', 'd')";
                            $db->query($insert);
                        }
                    } else {
                        $row = mysqli_fetch_object($res);
                        if ($value > 0) {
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

    $daily_opr = 100;
    $last15_opr = 100;
    $max_cy = 0;
    $max_key = 0;

    //If Stop time
    $query = "SELECT * FROM {$tblStops} WHERE graph_date='{$graph_date}' AND graph_shift='{$shift}' AND graph_zone='d'";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row) {
        $stop_time = $row->stop_time;
        if (strtotime($stop_time) > strtotime($startTime)) {
            //$index = floor((strtotime($stop_time) - strtotime($startTime)) / $opr_time);
            $index = 0;
            foreach ($chartData as $key => $chart) {
                if ($chart['date'] > $stop_time) {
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

    if (isset($chartData[$max_key]['ay']))
        $ay = $chartData[$max_key]['ay'];
    else {
        for ($i = $max_key; $i < count($chartData); $i++) {
            if (isset($chartData[$i]['ay'])) {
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
        if (!isset($chartData[$last15_opr_index]['ay'])) {
            for ($i = $last15_opr_index; $i > 0; $i--) {
                if (isset($chartData[$i]['ay'])) {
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


    //GET Build Amount
    $amount_tag = "ZR_Assembly.Andon.R_Total_CountZR";
    $query = "SELECT MAX(value) as value FROM {$main_table} WHERE name = '{$amount_tag}' AND TIMESTAMP > '{$startTime}' AND TIMESTAMP < '{$endTime}'";
    $result = $db->query($query);
    $row = mysqli_fetch_object($result);
    if ($row->value)
        $graph_data['build_amount'] = $row->value;
    else
        $graph_data['build_amount'] = 0;

    $g_data = json_encode($graph_data, true);

    //if we get history data from Andon table, we save graph data into history table and delete data from live table
    if ($history != null) {
        $insert = "INSERT INTO {$tblMainGraphHistory} (graph_date, graph_shift, graph_zone, graph_data, data_type) 
                                        VALUES ('{$graph_date}', '{$shift}', 'd', '{$g_data}', 'graph')";
        $result = $db->query($insert);
        if ($result) {
            //Delete from live table
            $query = "DELETE FROM {$tblLive} WHERE timestamp > '{$startTime}' AND timestamp < '{$endTime}'";
            $db->query($query);
        }
    }
    return $g_data;
}

function get_line_stop_reasons($graph_date, $shift, $history=null)
{
    global $today, $tomorrow, $todayWeek;
    global $tblAndon, $tblLive, $tblFaults, $db, $tblSettings, $tblReportingHistory;
    global $shift_settings, $opr_time, $current;

    $data = array();

    if($history != null) {
        $query = "SELECT * FROM {$tblReportingHistory} WHERE graph_date = '{$graph_date}' AND shift = '{$shift}' AND section_no = 1 limit 1";
        $result = $db->query($query);
        $row = mysqli_fetch_object($result);

        if($row){
            $data = json_decode($row->g_data, true);
            return $data;
        }
    }


    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($todayWeek == 5) {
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
            $day_of_the_week = date('N', strtotime($graph_date));

            if ($day_of_the_week == 5) {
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

    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='d'  AND set_date = '{$graph_date}' AND set_shift = '{$shift}'";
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

    if ($todayWeek == 5) {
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

    if ($todayWeek == 5) {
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

        $ay_array[$i]['val'] = 0;
        $ay_array[$i]['date'] = $time['end'];

        $auto_array[$i]['val'] = 0;
        $auto_array[$i]['date'] = $time['end'];

        $cold_array[$i]['val'] = 0;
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

        $ay_array[$i]['val'] = 0;
        $ay_array[$i]['date'] = $time['end'];

        $ab_array[$i]['val'] = 0;
        $ab_array[$i]['date'] = $time['end'];

        $c_array[$i]['val'] = 0;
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

    global $today, $tomorrow, $todayWeek;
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

    if ($graph_date == $today) {
        if ($shift == "shift1") {
            $shiftKind = 'days';
            $day = $today;
            $nextDay = $today;
        } else {
            if ($todayWeek == 5) {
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
            $day_of_the_week = date('N', strtotime($graph_date));

            if ($day_of_the_week == 5) {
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
    $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='a&b'  AND set_date = '{$graph_date}' AND set_shift = '{$shift}'";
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

    if ($todayWeek == 5) {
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

    if ($todayWeek == 5) {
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

            //Machine Faults
            /*$query_nw = "SELECT * FROM {$tblFaults} WHERE fault_datetime >= '{$from_datetime}' AND fault_datetime <= '{$to_datetime}' AND fault_type ='machine_fault' AND zone = 'a&b'";
            $result = $db->query($query_nw);
            while ($row = mysqli_fetch_object($result)) {
                $total_faults += $row->stop_time;
            }*/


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

    $andons = [
        [
            'title' => 'NW C/T',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'NW S/B',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'Andon1',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-1-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon2',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-2-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon3',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-3-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'NW to A&B',
            'name' => '',
            'background' => '#f00',
            'machine' => '',
            'zone' => ''
        ],
        [
            'title' => 'NW AGVs',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'Andon4',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-4-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM81',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0081-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0081'
        ],
        [
            'title' => 'ZY102',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0102-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMZY0102'
        ],
        [
            'title' => 'Andon5',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-5-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon6',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-6-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon7',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-7-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon8',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-8-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM78',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0078-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0078'
        ],
        [
            'title' => 'ZY194',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZY0194-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMZY0194'
        ],
        [
            'title' => 'NW SUBS',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'Andon9',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-9-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM79',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0079-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0079'
        ],
        [
            'title' => 'Andon10',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-10-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'ZK96',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZK0096-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMZK0096'
        ],
        [
            'title' => 'TS69',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMTS0069-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMTS0069'
        ],
        [
            'title' => 'Andon11',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-11-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon12',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-12-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon13',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-13-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM80',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0080-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0080'
        ],
        [
            'title' => 'ZY101',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMZY01013-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMZY01013'
        ],
        [
            'title' => 'Andon14',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-14-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM86',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0086-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0086'
        ],
        [
            'title' => 'Andon15',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-15-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon16',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-16-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM85',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0085-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0085'
        ],
        [
            'title' => 'Andon17',
            'name' => 'ZR_Assembly.Andon.A&B.ANDON.ANDON-17-RED-TIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM82',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM00823-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM00823'
        ],
        [
            'title' => 'AM83',
            'name' => 'ZR_Assembly.Andon.A&B.MACHINE.EMAM0083-TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0083'
        ],
        [
            'title' => 'FW',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'FW SPS',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'CK-2',
            'name' => '',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'Loader',
            'name' => '',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'Dummy Bracket',
            'name' => '',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'NW',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'Andon18',
            'name' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON18REDTIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon19',
            'name' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon20',
            'name' => 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON20REDTIME',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon20a',
            'name' => '',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon20b',
            'name' => '',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'FW',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'TS97',
            'name' => 'ZR_Assembly.Andon.machines.EMTS0097TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMTS0097'
        ],
        [
            'title' => 'AM84',
            'name' => 'ZR_Assembly.Andon.machines.EMAM0084COUNT',
            'background' => '#d0d0d3',
            'machine' => 'EMAM0084'
        ],
        [
            'title' => 'TS70',
            'name' => 'ZR_Assembly.Andon.machines.EMTS0070TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMTS0070'
        ],
        [
            'title' => 'ZY103',
            'name' => 'ZR_Assembly.Andon.machines.EMZY0103COUNT',
            'background' => '#d0d0d3',
            'machine' => 'EMZY0103'
        ],
        [
            'title' => 'TS67',
            'name' => 'ZR_Assembly.Andon.machines.EMTS0067TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMTS0067'
        ], [
            'title' => 'TS93',
            'name' => 'ZR_Assembly.Andon.machines.EMTS0093TIME',
            'background' => '#d0d0d3',
            'machine' => 'EMTS0093'
        ],
        [
            'title' => 'NW',
            'name' => '',
            'background' => '#f00',
            'machine' => '',
            'zone' => ''
        ],
        [
            'title' => 'NW Tower',
            'name' => '',
            'background' => '#f00',
            'machine' => '',
            'zone' => ''
        ],
        [
            'title' => 'Andon21',
            'name' => 'ZR_Assembly.Andon.ZDYSTOPTIME21',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon22',
            'name' => 'ZR_Assembly.Andon.ZDYSTOPTIME22',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon23',
            'name' => 'ZR_Assembly.Andon.ZDYSTOPTIME23',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon24',
            'name' => 'ZR_Assembly.Andon.ZDYSTOPTIME24',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon25',
            'name' => 'ZR_Assembly.Andon.ZDYSTOPTIME25',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'Andon26',
            'name' => 'ZR_Assembly.Andon.ZDYSTOPTIME26',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'FW Tower',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'FW',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'Dress',
            'name' => '',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'TS18',
            'name' => '',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'Undress',
            'name' => '',
            'background' => '#fff',
            'machine' => ''

        ],
        [
            'title' => 'Quality Gate',
            'name' => '',
            'background' => '#fff',
            'machine' => ''
        ],
        [
            'title' => 'AM36',
            'name' => '',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'CK-4',
            'name' => '',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'FW',
            'name' => '',
            'background' => '#f00',
            'machine' => ''
        ],
        [
            'title' => 'Robot',
            'name' => 'Robert',
            'background' => '#d0d0d3',
            'machine' => ''
        ],
        [
            'title' => 'FW AGVs',
            'name' => 'TEST',
            'background' => '#f00',
            'machine' => ''
        ]
    ];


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
                            "color" => "#f00"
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
                        "color" => "#f00"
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
                    if($def < 44 && $def > 0){
                        $link = array();
                        $color = "#".random_color();
                        $faults[$index]['color'] = $color;
                        $faults[$key]['color'] = $color;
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

function random_color_part() {
    return str_pad( dechex( mt_rand( 0, 255 ) ), 2, '0', STR_PAD_LEFT);
}

function random_color() {
    return random_color_part() . random_color_part() . random_color_part();
}
