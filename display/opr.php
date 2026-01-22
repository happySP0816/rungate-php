<style>
    .box {
        padding: 10px;
        height : 120px;
        cursor: pointer;

    }

    .inside {
        border: 1px solid #cacaca;
        padding: 5px 10px;
        margin-left: 0;
        margin-right: 0;
        height : 100px;
        text-align: center;
    }

    .div-back1{
        background-color: #7ed321;

    }

    .div-back2 {
        background-color: #d0021b;
        color: #fff;
    }

    .highlight {
        border: 5px solid #6779fd;
    }
</style>

<?php

$oprSetAB = 100;
$oprSetC = 100;
$oprSetD = 100;
$oprSetSPS = 100;
$oprSetAUTO = 100;
$oprSetCT = 100;
$oprSetCHSA = 100;
$oprSetHSA = 100;
$oprSetSB = 100;


$query = "SELECT * FROM {$tblOprSettings} WHERE shift= '{$live_shift}'";
$result = $db->query($query);
while($row=mysqli_fetch_object($result)) {
    switch ($row->opr_zone)
    {
        case 'a_b' : $oprSetAB = $row->opr_value; break;
        case 'c' : $oprSetC = $row->opr_value; break;
        case 'd' : $oprSetD = $row->opr_value; break;
        case 'sps' : $oprSetSPS = $row->opr_value; break;
        case 'auto' : $oprSetAUTO = $row->opr_value; break;
        case 'ct' : $oprSetCT = $row->opr_value; break;
        case 'c_hsa' : $oprSetCHSA = $row->opr_value; break;
        case 'hsa' : $oprSetHSA = $row->opr_value; break;
        case 'sb' : $oprSetSB = $row->opr_value; break;
    }
}

//Get OPR value

$graph_data = json_decode(get_stock_data($live_date, $live_shift), true);

$classAB = "div-back1";
$classAuto = "div-back1";
$classC = "div-back1";
$classD = "div-back1";
$classSPS = "div-back1";
$classCT = "div-back1";
$classCHSA = "div-back1";
$classHSA = "div-back1";
$classSB = "div-back1";

//Get OPR

$times = get_start_end_time($live_date, $live_shift);

$startTime = $times['start'];
$endTime = $times['end'];
if ($live_shift == "shift1") {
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

$opr_times = get_opr_setting();

foreach($graph_data as $key=>$data) {

    if(strpos($key, "_end") === false && $key != "trendVal") {
        if($key == "zoneD") {
            $key = "d";
        }
        if($key == "ab") {
            $key = "a&b";
        }

        $stop = 0;
        $endTime = $graph_data[$key.'_end'];
        $total_seconds = strtotime($endTime) - strtotime($startTime);

        //Break Time
        $firstBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start1'];
        $firstBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end1'];
        if ($endTime > $firstBreakStart) {
            $stop = strtotime($firstBreakEnd)-strtotime($firstBreakStart);
        }

        if ($todayWeek == 5) {
            $secondBreakStart = $day . " " . $shift_settings[$shiftKind]['breaks']['start2'];
            $secondBreakEnd = $day . " " . $shift_settings[$shiftKind]['breaks']['end2'];
        } else {
            $secondBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start2'];
            $secondBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end2'];
        }
        if ($endTime > $secondBreakStart) {
            $stop += strtotime($secondBreakEnd) - strtotime($secondBreakStart);
        }

        $thirdBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start3'];
        $thirdBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end3'];
        if ($endTime > $thirdBreakStart) {
            $stop += strtotime($thirdBreakEnd) - strtotime($thirdBreakStart);
        }

        $fourthBreakStart = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['start4'];
        $fourthBreakEnd = $nextDay . " " . $shift_settings[$shiftKind]['breaks']['end4'];
        if ($endTime > $fourthBreakStart) {
            $stop += strtotime($fourthBreakEnd) - strtotime($fourthBreakStart);
        }

        //Dummy data
        //Planed Stop Time
        $dummy_query = "SELECT * FROM {$tblSettings} WHERE set_type='dummy' AND set_zone='{$key}'  AND set_date = '{$live_date}' AND set_shift = '{$live_shift}'";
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
        if ($endTime > $dummy_end1) {
            $stop += strtotime($dummy_end1)-strtotime($dummy_start1);
        }

        if ($todayWeek == 5) {
            $dummy_start2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
            $dummy_end2 = $day . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
        } else {
            $dummy_start2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start2'];
            $dummy_end2 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end2'];
        }

        if ($endTime > $dummy_end2) {
            $stop += strtotime($dummy_end2)-strtotime($dummy_start2);
        }

        $dummy_start3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['start3'];
        $dummy_end3 = $nextDay . " " . $dummy_settings[$shiftKind]['dummy']['end3'];

        if ($endTime > $dummy_end3) {
            $stop += strtotime($dummy_end3)-strtotime($dummy_start3);
        }

        //GET TOTAL RUNTIME
        $seconds = $total_seconds - $stop;

        //opr time
        if(isset($opr_times[$key]))
            $opr_time = $opr_times[$key];
        else
            $opr_time = 44;

        $targetOpr = floor($seconds / $opr_time) + 1;

        $opr[$key] = number_format($data / $targetOpr * 100, 1, '.', '');
    }
}


if($oprSetAB > $opr['a&b']){
    $classAB = "div-back2";
}

if($oprSetAUTO > $opr['auto']){
    $classAuto = "div-back2";
}

if($oprSetC > $opr['c']){
    $classC = "div-back2";
}

if($oprSetD > $opr['d']){
    $classD = "div-back2";
}

if($oprSetCT > $opr['cold']){
    $classCT = "div-back2";
}

if($oprSetCHSA > $opr['chg']){
    $classCHSA = "div-back2";
}

if($oprSetHSA > $opr['hsa']){
    $classHSA = "div-back2";
}

if($oprSetSB > $opr['sb']){
    $classSB = "div-back2";
}

?>


<div class="col-md-12" style="text-align: right">
    <label>Priority</label> :
    <select class="form-control" style="display: inline-block;width: 150px;" id="select_zone">
        <option value="a_b" selected>Zone A&B</option>
        <option value="c">Zone C</option>
        <option value="d">Zone D</option>
        <option value="sps">SPS</option>
        <option value="auto">AUTO</option>
        <option value="ct">CT</option>
        <option value="c_hsa">C/HSA</option>
        <option value="hsa">HSA</option>
        <option value="sb">SB</option>
    </select>
</div>

<div class="col-md-12" style="margin-top: 20px; padding-right: 30px;">
    <div class="row">
        <div class="col-md-3 box">
            <div data-opr="sps" class="inside sps <?php echo $classSPS; ?>" data-oprvalue="98">
                <h5>SPS</h5>
                <div class="sps-opr"><?php echo $oprSetSPS; ?></div>
            </div>
        </div>
        <div class="col-md-2 box">
            <div data-opr="c" class="inside c <?php echo $classC; ?>" data-oprvalue="<?php echo $opr['c']; ?>">
                <h5>C</h5>
                <div><?php echo $opr['c'] ."<br/><span class='c-opr'>".$oprSetC; ?></span></div>
            </div>
        </div>
        <div id="sps" class="col-md-2 box">
            <div data-opr="auto" class="inside auto <?php echo $classAuto; ?>" data-oprvalue="<?php echo $opr['auto']; ?>" style="border: 5px solid #f8652f">
                <h5>auto</h5>
                <div><?php echo $opr['auto'] ."<br/><span class='auto-opr'>".$oprSetAUTO; ?></span></div>
            </div>
        </div>
        <div id="sps" class="col-md-2 box">
            <div data-opr="d" class="inside d <?php echo $classD; ?>" data-oprvalue="<?php echo $opr['d']; ?>">
                <h5>D</h5>
                <div><?php echo $opr['d'] ."<br/><span class='d-opr'>".$oprSetD; ?></span></div>
            </div>
        </div>
        <div class="col-md-3"></div>
    </div>

    <div class="row">
        <div class="col-md-3 box">
            <div data-opr="sps" class="inside sps <?php echo $classSPS; ?>" data-oprvalue="98">
                <h5>SPS</h5>
                <div class="sps-opr"><?php echo $oprSetSPS; ?></div>
            </div>
        </div>
        <div class="col-md-6 box">
            <div data-opr="a_b" class="inside a_b <?php echo $classAB; ?>" data-oprvalue="<?php echo $opr['a&b']; ?>">
                <h5>A&B</h5>
                <div><?php echo $opr['a&b'] ."<br/><span class='a_b-opr'>". $oprSetAB; ?></span></div>
            </div>
        </div>
        <div class="col-md-3 box">
            <div data-opr="ct" class="inside ct <?php echo $classCT; ?>" data-oprvalue="<?php echo $opr['cold']; ?>">
                <h5>CT</h5>
                <div><?php echo $opr['cold'] ."<br/><span class='ct-opr'>".$oprSetCT; ?></span></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-offset-3 col-md-3 box">
            <div data-opr="c_hsa" class="inside c_hsa <?php echo $classCHSA; ?>" data-oprvalue="<?php echo $opr['chg']; ?>">
                <h5>C/HSA</h5>
                <div><?php echo $opr['chg'] ."<br/><span class='c_hsa-opr'>".$oprSetCHSA; ?></span></div>
            </div>
        </div>
        <div class="col-md-3 box">
            <div data-opr="hsa" class="inside hsa <?php echo $classHSA; ?>" data-oprvalue="<?php echo $opr['hsa']; ?>">
                <h5>HSA</h5>
                <div><?php echo $opr['hsa'] ."<br/><span class='hsa-opr'>".$oprSetHSA; ?></span></div>
            </div>
        </div>
        <div class="col-md-3 box">
            <div data-opr="sb" class="inside sb <?php echo $classSB; ?>" data-oprvalue="<?php echo $opr['sb']; ?>">
                <h5>SB</h5>
                <div><?php echo $opr['sb'] ."<br/><span class='sb-opr'>".$oprSetSB; ?></span></div>
            </div>
        </div>
    </div>
</div>


<div id="oprModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">OPR</h4>
            </div>
            <div class="modal-body" style="height: 480px">
                <div class="col-md-12" style="text-align: right">
                    <label>Priority</label> :
                    <select class="form-control" style="display: inline-block;width: 150px;" id="select_zone2">
                        <option value="a_b" selected>Zone A&B</option>
                        <option value="c">Zone C</option>
                        <option value="d">Zone D</option>
                        <option value="sps">SPS</option>
                        <option value="auto">AUTO</option>
                        <option value="ct">CT</option>
                        <option value="c_hsa">C/HSA</option>
                        <option value="hsa">HSA</option>
                        <option value="sb">SB</option>
                    </select>
                </div>
                <div class="col-md-12" style="margin-top: 20px; padding-right: 30px;">
                    <div class="row">
                        <div class="col-md-3 box">
                            <div data-opr="sps" class="inside sps <?php echo $classSPS; ?>" data-oprvalue="98">
                                <h5>SPS</h5>
                                <div class="sps-opr"><?php echo $oprSetSPS; ?></div>
                            </div>
                        </div>
                        <div class="col-md-2 box">
                            <div data-opr="c" class="inside c <?php echo $classC; ?>" data-oprvalue="<?php echo $opr['c']; ?>">
                                <h5>C</h5>
                                <div><?php echo $opr['c'] ."<br/><span class='c-opr'>".$oprSetC; ?></span></div>
                            </div>
                        </div>
                        <div id="sps" class="col-md-2 box">
                            <div data-opr="auto" class="inside auto <?php echo $classAuto; ?>" data-oprvalue="<?php echo $opr['auto']; ?>" style="border: 5px solid #f8652f">
                                <h5>auto</h5>
                                <div><?php echo $opr['c'] ."<br/><span class='auto-opr'>".$oprSetAUTO; ?></span></div>
                            </div>
                        </div>
                        <div id="sps" class="col-md-2 box">
                            <div data-opr="d" class="inside d <?php echo $classD; ?>" data-oprvalue="<?php echo $opr['d']; ?>">
                                <h5>D</h5>
                                <div><?php echo $opr['d'] ."<br/><span class='d-opr'>".$oprSetD; ?></span></div>
                            </div>
                        </div>
                        <div class="col-md-3"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 box">
                            <div data-opr="sps" class="inside sps <?php echo $classSPS; ?>" data-oprvalue="98">
                                <h5>SPS</h5>
                                <div class="sps-opr"><?php echo $oprSetSPS; ?></div>
                            </div>
                        </div>
                        <div class="col-md-6 box">
                            <div data-opr="a_b" class="inside a_b <?php echo $classAB; ?>" data-oprvalue="<?php echo $opr['a&b']; ?>">
                                <h5>A&B</h5>
                                <div><?php echo $opr['a&b'] ."<br/><span class='a_b-opr'>". $oprSetAB; ?></span></div>
                            </div>
                        </div>
                        <div class="col-md-3 box">
                            <div data-opr="ct" class="inside ct <?php echo $classCT; ?>" data-oprvalue="<?php echo $opr['cold']; ?>">
                                <h5>CT</h5>
                                <div><?php echo $opr['cold'] ."<br/><span class='ct-opr'>".$oprSetCT; ?></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-offset-3 col-md-3 box">
                            <div data-opr="c_hsa" class="inside c_hsa <?php echo $classCHSA; ?>" data-oprvalue="<?php echo $opr['chg']; ?>">
                                <h5>C/HSA</h5>
                                <div><?php echo $opr['chg'] ."<br/><span class='c_hsa-opr'>".$oprSetCHSA; ?></span></div>
                            </div>
                        </div>
                        <div class="col-md-3 box">
                            <div data-opr="hsa" class="inside hsa <?php echo $classHSA; ?>" data-oprvalue="<?php echo $opr['hsa']; ?>">
                                <h5>HSA</h5>
                                <div><?php echo $opr['hsa'] ."<br/><span class='hsa-opr'>".$oprSetHSA; ?></span></div>
                            </div>
                        </div>
                        <div class="col-md-3 box">
                            <div data-opr="sb" class="inside sb <?php echo $classSB; ?>" data-oprvalue="<?php echo $opr['sb']; ?>">
                                <h5>SB</h5>
                                <div><?php echo $opr['sb'] ."<br/><span class='sb-opr'>".$oprSetSB; ?></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>

    </div>
</div>


<div id="oprSetModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">OPR Value</h4>
            </div>
            <div class="modal-body">
                <form id="opr_setting_form">
                    <input type="number" class="form-control" id="opr_value" name="opr_value" step="0.01" min="0" placeholder="Enter OPR">
                    <input type="hidden" name="opr_zone" id="opr_zone">
                    <input type="hidden" name="shift" id="shift" value="<?php echo $live_shift; ?>">
                    <input type="hidden" name="action" id="action" value="opr_setting_save">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="opr_save_button">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {

        var select_zone = $("#select_zone").val();

        $(".inside").each(function () {
            $(this).removeClass('highlight');

        });

        $("."+select_zone).addClass('highlight');

        $(".inside").on('click', function () {
            var id = $(this).data('opr');
            $("#opr_zone").val(id);
            $("#oprSetModal").modal();


        });

        $("#opr_save_button").on('click', function () {
            var form = $("#opr_setting_form");
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize()
            }).done(function (res) {
                if (res == "ok") {
                    var select_zone = $("#opr_zone").val();
                    var opr_value = $("."+select_zone).data('oprvalue');
                    var opr_set = $("#opr_value").val();
                    var opr_set_value = parseFloat(opr_set).toFixed(2);
                    $("."+select_zone+'-opr').text(opr_set_value);

                    if(parseFloat(opr_set) > parseFloat(opr_value)) {
                        $("."+select_zone).removeClass('div-back1');
                        $("."+select_zone).addClass('div-back2')
                    } else {
                        $("."+select_zone).removeClass('div-back2');
                        $("."+select_zone).addClass('div-back1');

                    }

                    $("#opr_value").val('');
                    $("#oprSetModal").modal('hide');
                }
            });
        });



    });
</script>