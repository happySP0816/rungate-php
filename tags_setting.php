<?php
require_once("./config/config.php");
require_once("functions.php");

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

$page_name = "Zone Output Actual Tag Setting";


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Andon Settings</title>
    <!-- Fonts -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-timepicker.min.css" rel="stylesheet">
    <link href="css/select2.min.css" rel="stylesheet">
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
    <script src="js/select2.min.js"></script>
    <link rel="stylesheet" href="js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="css/font-awesome.css">
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>
<style>
    h4{
        font-weight: bold;
        text-align: left;
    }

</style>
<body>
<div class="page-wrapper chiller-theme">
    <?php
    include ('menu.php');
    ?>
    <!-- sidebar-wrapper  -->
    <main class="page-content">
        <div class="container-fluid" style="margin-bottom: 20px;">
            <div class="row">
                <?php
                require_once ('header.php');
                ?>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <h2 style="color: #2b669a"><?php echo $page_name;?></h2>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Zone Name</th>
                            <th>Output Actual Tag Name</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        foreach ($output_zones as $zone){
                            echo '<tr>';
                            echo '<td>'.$zone.'</td>';
                            $output_tag = get_setting('output_actual_tag', $zone);
                            echo '<td><input type="text" class="form-control tag-name" value="'.$output_tag.'"></td>';
                            echo '<td><button type="button" class="btn btn-success save-output_tag" data-set_type="output_actual_tag" value="'.$zone.'">Save</button></td>';
                            echo '</tr>';
                        }
                        ?>
                        </tbody>

                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <h2 style="color: #2b669a">Zone Output CT color setting</h2>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th></th>
                            <th>Color Value</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php

                        foreach ($output_zones as $zone){
                            echo '<tr>';
                            echo '<td>'.$zone.'</td>';
                            $value = get_setting('output_ct_color', $zone);
                            echo '<td><input type="text" class="form-control tag-name" value="'.$value.'"></td>';
                            echo '<td><button type="button" class="btn btn-success save-output_tag" data-set_type="output_ct_color" value="'.$zone.'">Save</button></td>';
                            echo '</tr>';
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <h2 style="color: #2b669a">ALL Live Graph Short Block and Head Sub Line Tag Setting</h2>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th></th>
                            <th>Tag Name</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        echo '<tr>';
                        echo '<td>Short Block</td>';
                        $output_tag = get_setting('all_live_graph_100', 'global');
                        echo '<td><input type="text" class="form-control tag-name" value="'.$output_tag.'"></td>';
                        echo '<td><button type="button" class="btn btn-success save-output_tag" data-set_type="all_live_graph_100" value="global">Save</button></td>';
                        echo '</tr>';

                        echo '<tr>';
                        echo '<td>Head Sub</td>';
                        $output_tag = get_setting('all_live_graph_97', 'global');
                        echo '<td><input type="text" class="form-control tag-name" value="'.$output_tag.'"></td>';
                        echo '<td><button type="button" class="btn btn-success save-output_tag" data-set_type="all_live_graph_97" value="global">Save</button></td>';
                        echo '</tr>';
                        ?>
                        </tbody>

                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <h2 style="color: #2b669a">Overview Area Actual Tag and OPR Color Value Setting</h2>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Area Name</th>
                            <th>Tag Name</th>
                            <th>Color value</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $areas = array(
                            'Zone D',
                            'Zone AB',
                            'Zone C',
                            'Auto Zone',
                            'SPS',
                            'Cold Test',
                            'Short Block',
                            'Head Sub',
                        );
                        foreach ($areas as $area){
                            echo '<tr>';
                            echo '<td>'.$area.'</td>';
                            $tag = get_setting('overview_tag', $area);
                            echo '<td>';
                            echo '<input type="text" class="form-control tag-name" value="'.$tag.'" style="display:inline; width:90%;">';
                            echo '<button type="button" class="btn btn-success save-output_tag" data-set_type="overview_tag" value="'.$area.'">Save</button>';
                            echo '</td>';

                            $value = get_setting('overview_color_value', $area);
                            echo '<td>';
                            echo '<input type="number" class="form-control overview_color_value" value="'.$value.'" style="display:inline; width:90%;">';
                            echo '<button type="button" class="btn btn-success save-output_tag" data-set_type="overview_color_value" value="'.$area.'">Save</button>';
                            echo '</td>';

                            echo '</tr>';
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <h2 style="color: #2b669a">Overview Section3 Buffer Tag and Color Value Setting</h2>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Area Name</th>
                            <th>Tag Name</th>
                            <th>Color value</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $areas = array(
                            'Zone C',
                            'Auto Zone',
                            'Zone A',
                            'Cam Housing',
                            'Head Sub',
                            'Short Block',
                        );
                        foreach ($areas as $area){
                            echo '<tr>';
                            echo '<td style="vertical-align: middle">'.$area.'</td>';
                            $tag = get_setting('overview_buffer_tag', $area);
                            echo '<td>';
                            echo '<input type="text" class="form-control tag-name" value="'.$tag.'" style="display:inline; width:90%;">';
                            echo '<button type="button" class="btn btn-success save-output_tag" data-set_type="overview_buffer_tag" value="'.$area.'">Save</button>';
                            echo '</td>';

                            $value = get_setting('overview_buffer_color_value', $area);
                            echo '<td>';
                            echo '<input type="number" class="form-control overview_buffer_color_value" value="'.$value.'" style="display:inline; width:90%;">';
                            echo '<button type="button" class="btn btn-success save-output_tag" data-set_type="overview_buffer_color_value" value="'.$area.'">Save</button>';
                            echo '</td>';
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12" style="padding-top: 30px;">
                    <h2 style="color: #2b669a; display: inline;">Short Block Category, Graph and Tag Settings</h2>&nbsp;&nbsp;
                    <button class="btn btn-primary" id="add_short_block_category">Add New Category</button>
                    <button class="btn btn-primary" id="add_short_block">Add New Machine</button>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3" style="padding-top: 20px">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th colspan="2">Categories</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block_category' ORDER BY set_value ASC";
                        $result = $db->query($query);
                        $sb_categories = array();
                        while($category =  mysqli_fetch_object($result)) {
                            echo '<tr>';
                            echo '<td><input type="text" class="form-control set_value" value="'.$category->set_value.'"></td>';
                            echo '<td>
                                    <button type="button" class="btn btn-success btn-xs save_short_block_category" data-set_zone="'.$category->set_value.'" value="'.$category->id.'"><i class="fa fa-save"></i></button>
                                    <button type="button" class="btn btn-danger btn-xs delete_short_block" value="'.$category->id.'"><i class="fa fa-remove"></i></button>
                                </td>';
                            echo '</tr>';
                            array_push($sb_categories, $category);
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-md-9" style="padding-top: 20px">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Graph Name</th>
                            <th>Red Tag Name</th>
                            <th>Yellow Tag Name</th>
                            <th>Time Tag Name</th>
                            <th>Categories</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $query = "SELECT * FROM {$tblSettings} WHERE set_type = 'short_block' ORDER BY set_zone ASC";
                        $result = $db->query($query);
                        while($short_block =  mysqli_fetch_object($result)) {
                            echo '<tr>';
                            echo '<td><input type="text" class="form-control set_zone" value="'.$short_block->set_zone.'"></td>';
                            $tag_str = $short_block->set_value;
                            if(!empty($tag_str)) {
                                $tags = json_decode($tag_str, true);
                                echo '<td><input type="text" class="form-control red_tag" value="'.$tags['red_tag'].'"></td>';
                                echo '<td><input type="text" class="form-control yellow_tag" value="'.$tags['yellow_tag'].'"></td>';
                                echo '<td><input type="text" class="form-control time_tag" value="'.$tags['time_tag'].'"></td>';
                            } else {
                                echo '<td><input type="text" class="form-control red_tag" value=""></td>';
                                echo '<td><input type="text" class="form-control yellow_tag" value=""></td>';
                                echo '<td><input type="text" class="form-control time_tag" value=""></td>';
                            }

                            echo '<td>';
                            $selected_categories = explode(",", $short_block->set_shift);
                            echo '<select class="form-control set_shift" name="set_shift[]" multiple>';
                                foreach ($sb_categories as $category) {
                                    if(in_array($category->set_value, $selected_categories))
                                        echo '<option value="'.$category->set_value.'" selected>'.$category->set_value.'</option>';
                                    else
                                        echo '<option value="'.$category->set_value.'">'.$category->set_value.'</option>';
                                }
                            echo '</select>';
                            echo '</td>';

                            echo '<td>
                                    <button type="button" class="btn btn-success btn-xs save_short_block" data-set_zone="'.$short_block->set_zone.'" value="'.$short_block->id.'"><i class="fa fa-save"></i></button>
                                    <button type="button" class="btn btn-danger btn-xs delete_short_block" value="'.$short_block->id.'"><i class="fa fa-remove"></i></button>
                                </td>';
                            echo '</tr>';
                        }
                        ?>
                        </tbody>

                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="my-alert alert alert-success" id="success-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="alert_title">Success! </strong>
    <span id="alert_message">Saved successfully.</span>
</div>

<div class="my-alert alert alert-danger" id="fault-alert" style="display: none">
    <button type="button" class="close" data-dismiss="alert">x</button>
    <strong id="fault_title">Fail! </strong>
    <span id="fault_message">Saved failed.</span>
</div>

<div id="password_modal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Password</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" id="password_alert" style="display: none">
                    <strong>Warning!</strong> Password is incorrect.
                </div>
                <input class="form-control" name="unlock_password" id="unlock_password" placeholder="Enter Password">
            </div>
            <div class="modal-footer">

                <button type="button" class="btn btn-primary" id="check_password">Confirm</button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="short_block_modal" tabindex="-1" role="dialog" aria-labelledby="reasonModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reasonModalLabel">Short Block</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="form-horizontal" action="" id="short_block_form">
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Graph Name:</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="set_zone" name="set_zone" placeholder="Graph Name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Red Tag Name:</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="red_tag" name="red_tag" placeholder="Red Tag Name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Yellow Tag Name:</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="yellow_tag" name="yellow_tag" placeholder="Yellow Tag Name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Time Tag Name:</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="time_tag" name="time_tag" placeholder="Time Tag Name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Categories:</label>
                        <div class="col-sm-9">
                            <select class="form-control" id="set_shift" name="set_shift[]" multiple>
                                <?php
                                foreach ($sb_categories as $category) {
                                    echo '<option value="'.$category->set_value.'">'.$category->set_value.'</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" name="action" value="save_short_block">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="save_short_block">Save</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="short_block_category_modal" tabindex="-1" role="dialog" aria-labelledby="reasonModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reasonModalLabel">Short Block Category</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="form-horizontal" action="" id="short_block_category_form">
                    <div class="form-group">
                        <label class="control-label col-sm-3 fault-label" for="machine">Category Name:</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="set_value" name="set_value" placeholder="Category Name">
                        </div>
                    </div>
                    <input type="hidden" name="action" value="save_short_block_category">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="save_short_block_category">Save</button>
            </div>
        </div>
    </div>
</div>
<?php
if(isset($_SESSION['setting_password'])){
    echo '<input type="hidden" id="setting_password" name="setting_password" value="'.$_SESSION['setting_password'].'">';
} else{
    echo '<input type="hidden" id="setting_password" name="setting_password" value="">';
}
?>

</body>
<script src="js/bootstrap.min.js"></script>
<script src="js/bootstrap-timepicker.min.js"></script>
<script src="js/custom.js"></script>
<script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(document).ready(function(){

        var password = $("#setting_password").val();
        if(password == "") {
            $("#password_modal").modal({backdrop: 'static', keyboard: false});
        }


        $("#check_password").on('click', function () {
            var password = $("#unlock_password").val();
            if(password == "") {
                $("#unlock_password").focus();
                return false;
            }

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {password:password, action:'check_admin_password'}
            }).done(function (res) {
                if(res == "fail") {
                    $("#password_alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#password_alert").slideUp(500);
                    });

                    return false;
                } else {
                    $("#password_modal").modal('hide');
                }
            });
        });

        $(".save-output_tag").on('click', function () {
            var zone = $(this).val();
            var set_type = $(this).data('set_type');
            if(set_type == 'overview_color_value')
                var set_value = $(this).closest('tr').find('.overview_color_value').val();
            else if(set_type == 'overview_buffer_color_value')
                var set_value = $(this).closest('tr').find('.overview_buffer_color_value').val();
            else
                var set_value = $(this).closest('tr').find('.tag-name').val();

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {zone:zone, set_value:set_value, set_type:set_type, action:'save_output_setting'},
            }).done(function (res) {
                if(res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                }
            });
        });

        $("#add_short_block").on('click', function () {
            $("#short_block_modal").modal()
        });

        $("#save_short_block").on('click', function () {
            var set_zone = $("#set_zone").val()
            if(set_zone == "") {
                $("#set_zone").focus();
                return false;
            }
            var form = $("#short_block_form")
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize(),
            }).done(function (res) {
                if(res == "ok") {
                    $("#short_block_modal").modal('hide')
                    location.reload()
                } else {
                    alert(res);
                }
            });
        });

        $(".save_short_block").on('click', function () {
            var set_id = $(this).val();
            var old_value = $(this).data('set_zone');
            var tr = $(this).closest('tr');
            var set_zone = tr.find('.set_zone').val();
            if(set_zone == "") {
                tr.find('.set_zone').focus();
                return false;
            }
            var red_tag = tr.find('.red_tag').val();
            var yellow_tag = tr.find('.yellow_tag').val();
            var time_tag = tr.find('.time_tag').val();
            var set_shift = tr.find('.set_shift').val();
            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    set_id:set_id,
                    red_tag:red_tag,
                    yellow_tag:yellow_tag,
                    time_tag:time_tag,
                    set_zone:set_zone,
                    set_shift:set_shift,
                    action:'save_short_block',
                },
            }).done(function (res) {
                if(res == "ok") {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                } else {
                    alert(res);
                    tr.find('.set_zone').val(old_value);
                }
            });
        });

        $(".delete_short_block").on('click', function () {
            var set_id = $(this).val()
            if(confirm("Are you sure?")) {
                $.ajax({
                    url: "actions.php",
                    method: "post",
                    data: {action:'delete_custom_opr_tags', set_id:set_id}
                }).done(function (res) {
                    if(res == "fail") {
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                            $("#fault-alert").slideUp(500);
                        });
                    } else {
                        $("#short_block_modal").modal('hide')
                        location.reload()
                    }
                });
            }

        });


        $("#add_short_block_category").on('click', function () {
            $("#short_block_category_modal").modal()
        });

        $("#save_short_block_category").on('click', function () {
            var set_value = $("#set_value").val()
            if(set_value == "") {
                $("#set_value").focus();
                return false;
            }
            var form = $("#short_block_category_form")
            $.ajax({
                url: "actions.php",
                method: "post",
                data: form.serialize(),
            }).done(function (res) {
                if(res == "ok") {
                    $("#short_block_category_modal").modal('hide')
                    location.reload()
                } else {
                    alert(res);
                }
            });
        });

        $(".save_short_block_category").on('click', function () {
            var set_id = $(this).val()
            var tr = $(this).closest('tr');
            var old_value = $(this).data('set_zone');
            var set_value = tr.find('.set_value').val();
            if(set_value == "") {
                tr.find('.set_value').focus();
                return false;
            }

            $.ajax({
                url: "actions.php",
                method: "post",
                data: {
                    set_value:set_value,
                    set_id:set_id,
                    action:'save_short_block_category',
                },
            }).done(function (res) {
                if(res == "ok") {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                        $("#success-alert").slideUp(500);
                    });
                } else {
                    alert(res);
                    set_value = tr.find('.set_value').val(old_value);
                }
            });
        });
    });
</script>
</html>

