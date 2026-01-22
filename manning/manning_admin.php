<?php
require_once("../config/config.php");
require_once("../functions.php");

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

//Take Time
$take_time = 1;
$query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'take_time'";
$result = $db->query($query);
$object = mysqli_fetch_object($result);
if($object) {
    $take_time = $object->set_value;
}

//Actual Take Time
$actual_take_time = 1;
$query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'actual_take_time'";
$result = $db->query($query);
$object = mysqli_fetch_object($result);
if($object) {
    $actual_take_time = $object->set_value;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Andon Settings</title>
    <!-- Fonts -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-timepicker.min.css" rel="stylesheet">
    <link href="../css/select2.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet"/>
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js')}}"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js')}}"></script>
    <![endif]-->
    <script src="../js/jquery-3.2.1.min.js"></script>
    <script src="../js/moment.min.js"></script>
    <script src="../js/amcharts/amcharts.js"></script>
    <script src="../js/amcharts/serial.js"></script>
    <script src="../js/amcharts/themes/light.js"></script>
    <script src="../js/amcharts/plugins/export/export.min.js"></script>
    <script src="../js/select2.min.js"></script>
    <link rel="stylesheet" href="../js/amcharts/plugins/export/export.css" type="text/css" media="all"/>

    <link rel="stylesheet" href="../css/font-awesome.css">
    <link rel="stylesheet" href="../assets/css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="../assets/css/custom-themes.css">
    <link rel="shortcut icon" type="image/png" href="../assets/img/favicon.png" />
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
</head>
<style>
    h4 {
        font-weight: bold;
    }
</style>
<body>
<div class="page-wrapper chiller-theme">
    <?php
    include ('menu.php');
    ?>
    <!-- sidebar-wrapper  -->
    <main class="page-content">
        <div class="container-fluid">
            <div class="row">
                <?php
                require_once ('header.php');
                ?>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <h3>Manning Admin</h3>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="take_time">Take Time</label>
                        <input type="number" step="1" min="0" class="form-control" id="take_time" name="take_time" value="<?php echo $take_time; ?>">
                    </div>
                    <button type="button" class="btn btn-primary time-save" data-kind="take_time">Save</button>

                    <div style="width: 100%; height: 30px;"></div>
                    <div class="form-group">
                        <label for="actual_take_time">Actual Take Time</label>
                        <input type="number" step="1" min="0" class="form-control" id="actual_take_time" name="actual_take_time" value="<?php echo $actual_take_time; ?>">
                    </div>
                    <button type="button" class="btn btn-primary time-save" data-kind="actual_take_time">Save</button>
                </div>

                <div class="col-md-3">
                    <div style="padding: 10px;">
                        <h4 style="display: inline-block">Team Leader Box</h4>&nbsp;&nbsp;&nbsp;
                        <button class="btn btn-primary add-new" id="tl_box" data-label="New TL Box">New</button>
                    </div>
                    <table class="table table-bordered table-striped">
                        <?php
                        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'tl_box'";
                        $result = $db->query($query);
                        $num = mysqli_num_rows($result);
                        if($num > 0) {
                            while ($row = mysqli_fetch_array($result)) {
                                echo "<tr data-value='" . $row['set_value'] . "' id='set_" . $row['id'] . "' style='cursor: pointer;'>";
                                echo "<td class='setting' data-label='TL Box'>" . $row['set_value'] . "</td>";
                                echo "<td><a class='set_del' style='cursor: pointer;' data-setid='" . $row['id'] . "'>Delete</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='2'>No TL BOX!</td></tr>";
                        }

                        ?>
                    </table>
                </div>

                <div class="col-md-3">
                    <div style="padding: 10px;">
                        <h4 style="display: inline-block">Processes</h4>&nbsp;&nbsp;&nbsp;
                        <button class="btn btn-primary add-new" id="process" data-label="New Process">New</button>
                    </div>
                    <table class="table table-bordered table-striped">
                        <?php
                        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'process'";
                        $result = $db->query($query);
                        $num = mysqli_num_rows($result);
                        if($num > 0) {
                            while ($row = mysqli_fetch_array($result)) {
                                echo "<tr data-value='" . $row['set_value'] . "' id='set_" . $row['id'] . "' style='cursor: pointer;'>";
                                echo "<td class='setting' data-label='Process'>" . $row['set_value'] . "</td>";
                                echo "<td><a class='set_del' style='cursor: pointer;' data-setid='" . $row['id'] . "'>Delete</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='2'>No Processes!</td></tr>";
                        }

                        ?>
                    </table>
                </div>
                <div class="col-md-3">
                    <div style="padding: 10px;">
                        <h4 style="display: inline-block">Other Processes</h4>&nbsp;&nbsp;&nbsp;
                        <button class="btn btn-primary add-new" id="other_process" data-label="New Other Process">New</button>
                    </div>
                    <table class="table table-bordered table-striped">
                        <?php
                        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'other_process'";
                        $result = $db->query($query);
                        $num = mysqli_num_rows($result);
                        if($num > 0) {
                            while ($row = mysqli_fetch_array($result)) {
                                echo "<tr data-value='" . $row['set_value'] . "' id='set_" . $row['id'] . "' style='cursor: pointer;'>";
                                echo "<td class='setting' data-label='Other Process'>" . $row['set_value'] . "</td>";
                                echo "<td><a class='set_del' style='cursor: pointer;' data-setid='" . $row['id'] . "'>Delete</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='2'>No Other Processes!</td></tr>";
                        }

                        ?>
                    </table>
                </div>
                <div class="col-md-3">
                    <div style="padding: 10px;">
                        <h4 style="text-align: left">Map Layout Select</h4>
                    </div>
                    To Be Confirmed
                </div>
                <div class="col-md-12" style="height: 30px;border-bottom: 1px solid #e2e2e2;margin-bottom: 20px;"></div>

                <div class="col-md-4">
                    <div style="padding: 10px;">
                        <h4 style="display: inline-block">Group Leaders (GL)</h4>&nbsp;&nbsp;&nbsp;
                        <button class="btn btn-primary add-new" id="group_leader" data-label="New Group Leader">New</button>
                    </div>
                    <table class="table table-bordered table-striped">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Red</th>
                            <th>Image</th>
                            <th></th>
                        </tr>
                        </thead>
                        <?php
                        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'group_leader'";
                        $result = $db->query($query);
                        $num = mysqli_num_rows($result);
                        if($num > 0) {
                            while ($row = mysqli_fetch_array($result)) {
                                echo "<tr data-value='" . $row['set_value'] . "' id='set_" . $row['id'] . "' style='cursor: pointer;'>";
                                echo "<td class='setting' data-label='Group Leader'>" . $row['set_value'] . "</td>";
                                echo "<td class='item-shift-type' data-set='" . $row['shift_type'] . "' style='text-transform: uppercase'>" . $row['shift_type'] . "</td>";
                                echo "<td></td>";
                                echo "<td><a class='set_del' style='cursor: pointer;' data-setid='" . $row['id'] . "'>Delete</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4'>No Group Leader!</td></tr>";
                        }

                        ?>
                    </table>
                </div>

                <div class="col-md-4">
                    <div style="padding: 10px;">
                        <h4 style="display: inline-block">Team Leaders (TL)</h4>&nbsp;&nbsp;&nbsp;
                        <button class="btn btn-primary add-new" id="team_leader" data-label="New Team Leader">New</button>
                    </div>
                    <table class="table table-bordered table-striped">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Red</th>
                            <th>Image</th>
                            <th></th>
                        </tr>
                        </thead>
                        <?php
                        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'team_leader'";
                        $result = $db->query($query);
                        $num = mysqli_num_rows($result);
                        if($num > 0){
                            while ($row = mysqli_fetch_array($result)) {
                                echo "<tr data-value='" . $row['set_value'] . "' id='set_" . $row['id'] . "' style='cursor: pointer;'>";
                                echo "<td class='setting' data-label='Team Leader'>" . $row['set_value'] . "</td>";
                                echo "<td class='item-shift-type' data-set='" . $row['shift_type'] . "' style='text-transform: uppercase'>" . $row['shift_type'] . "</td>";
                                echo "<td></td>";
                                echo "<td><a class='set_del' style='cursor: pointer;' data-setid='" . $row['id'] . "'>Delete</a></td>";
                                echo "</tr>";
                            }
                        } else{
                            echo "<tr><td colspan='4'>No Team Leader!</td></tr>";
                        }

                        ?>
                    </table>
                </div>

                <div class="col-md-4">
                    <div style="padding: 10px;">
                        <h4 style="display: inline-block">Members</h4>&nbsp;&nbsp;&nbsp;
                        <button class="btn btn-primary add-new" id="member" data-label="New Member">New</button>
                    </div>
                    <table class="table table-bordered table-striped">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Red</th>
                            <th>Image</th>
                            <th>Type</th>
                            <th></th>
                        </tr>
                        </thead>
                        <?php
                        $query = "SELECT * FROM {$tblManningSetting} WHERE set_type = 'member'";
                        $result = $db->query($query);
                        $num = mysqli_num_rows($result);
                        if($num > 0){
                            while ($row = mysqli_fetch_array($result)) {
                                echo "<tr data-value='" . $row['set_value'] . "' id='set_" . $row['id'] . "' style='cursor: pointer;'>";
                                echo "<td class='setting' data-label='Member'>" . $row['set_value'] . "</td>";
                                echo "<td class='item-shift-type' data-set='" . $row['shift_type'] . "' style='text-transform: uppercase'>" . $row['shift_type'] . "</td>";
                                echo "<td></td>";
                                echo "<td class='item-member-type'data-set='" . $row['member_type'] . "' style='text-transform: uppercase'>" . str_replace("_", " ", $row['member_type']) . "</td>";
                                echo "<td><a class='set_del' style='cursor: pointer;' data-setid='" . $row['id'] . "'>Delete</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5'>No Members!</td></tr>";
                        }

                        ?>
                    </table>
                </div>
                <div class="col-md-12" style="height: 50px;"></div>
            </div>
        </div>
    </main>
</div>


<div class="modal fade" id="reason_modal" tabindex="-1" role="dialog" aria-labelledby="reasonModalLabel"
     aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reasonModalLabel">Modal title</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="control-label item-label" for="machine">Item:</label>
                    <input type="text" class="form-control" id="set_value" name="set_value">
                </div>
                <div class="form-group" id="select_shift_type">
                    <label class="control-label shift-type" for="shift_type">Select Shift</label>
                    <select class="form-control" id="shift_type" name="shift_type">
                        <option></option>
                        <option value="red">Red</option>
                        <option value="blue">Blue</option>
                    </select>
                </div>
                <div class="form-group" id="select_member_type">
                    <label class="control-label member-kind" for="member_type">Select Type</label>
                    <select class="form-control" id="member_type" name="member_type">
                        <option></option>
                        <option value="dark_blue">Rark Blue</option>
                        <option value="blue">Blue</option>
                        <option value="light_blue">Light Blue</option>
                    </select>
                </div>
                <input type="hidden" id="item_id" name="item_id" value="0">
                <input type="hidden" id="set_type" name="set_type" value="">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="save_tool">Save</button>
            </div>
        </div>
    </div>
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
<?php
if (isset($_SESSION['setting_password'])) {
    echo '<input type="hidden" id="setting_password" name="setting_password" value="' . $_SESSION['setting_password'] . '">';
} else {
    echo '<input type="hidden" id="setting_password" name="setting_password" value="">';
}
?>

</body>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/bootstrap-timepicker.min.js"></script>
<script src="../js/custom.js"></script>
<script src="../assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="../assets/js/custom.js"></script>
<script>
    $(document).ready(function () {

        var password = $("#setting_password").val();
        if (password == "") {
            $("#password_modal").modal({backdrop: 'static', keyboard: false});
        }


        $("#check_password").on('click', function () {
            var password = $("#unlock_password").val();
            if (password == "") {
                $("#unlock_password").focus();
                return false;
            }

            $.ajax({
                url: "../actions.php",
                method: "post",
                data: {password: password, action: 'check_admin_password'}
            }).done(function (res) {
                if (res == "fail") {
                    $("#password_alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#password_alert").slideUp(500);
                    });

                    return false;
                } else {
                    $("#password_modal").modal('hide');
                }
            });
        });

        $(".time-save").on('click', function () {
            var ele_id = $(this).data('kind');
            var time_val = $("#"+ele_id).val();

            if(time_val == "") {
                $("#"+ele_id).focus();
                return false;
            }

            $.ajax({
                url: "manning_actions.php",
                method: "post",
                data: {set_value:time_val, set_type:ele_id, action:'take_time_save'}
            }).done(function (res) {
                if (res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#success-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#success-alert").slideUp(500);
                    });
                }
            });

        });


        $(document).on('click', '.add-new', function () {
            var modal_title = $(this).data('label');
            var id = $(this).attr('id');
            $("#reasonModalLabel").text(modal_title);
            $(".item-label").text(modal_title);
            $("#item_id").val('0');
            $("#set_value").val('');
            $("#set_type").val(id);

            if (id == "process" || id == "other_process" || id == "tl_box") {
                $("#select_shift_type").hide();
                $("#select_member_type").hide();
            } else {
                if(id == "member") {
                    $("#select_shift_type").show();
                    $("#select_member_type").show();
                } else{
                    $("#select_shift_type").show();
                    $("#select_member_type").hide();
                }
            }

            $("#reason_modal").modal('show');
        });

        $(document).on('click', '#save_tool', function () {
            var item_id = $("#item_id").val();
            var set_value = $("#set_value").val();
            var set_type = $("#set_type").val();
            var shift_type = $("#shift_type").val();
            var member_type = $("#member_type").val();

            if (set_value == "") {
                $("#set_value").focus();
                return;
            }
            $.ajax({
                url: "manning_actions.php",
                method: "post",
                data: {
                    action: "update_set_value",
                    set_id: item_id,
                    set_type: set_type,
                    set_value: set_value,
                    shift_type: shift_type,
                    member_type: member_type
                }
            }).done(function (res) {
                if (res == "fail") {
                    $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                        $("#fault-alert").slideUp(500);
                    });
                } else {
                    $("#reason_modal").modal('hide');
                    location.reload();
                }
            });
        });

        $(document).on('click', '.setting', function () {
            var tr = $(this).closest('tr');
            var id = tr.attr('id').replace('set_', '');
            var set_value = tr.data('value');

            var shift_type = tr.find('td.item-shift-type').data('set');
            var member_type = tr.find('td.item-member-type').data('set');

            var label = $(this).data('label');
            $("#reasonModalLabel").text("Edit: " + set_value);

            $("#item_id").val(id);
            $(".item-label").text(label + ': ');
            $("#set_value").val(set_value);
            $("#reason_modal").modal('show');


            if (label == "Process" || label == "Other Process" || label == "TL Box") {
                $("#shift_type").val('');
                $("#select_shift_type").hide();
                $("#member_type").val('');
                $("#select_member_type").hide();
            } else {
                if(label == "Member") {
                    $("#shift_type").val(shift_type);
                    $("#select_shift_type").show();
                    $("#member_type").val(member_type);
                    $("#select_member_type").show();
                } else{
                    $("#shift_type").val(shift_type);
                    $("#select_shift_type").show();
                    $("#member_type").val('');
                    $("#select_member_type").hide();
                }
            }
        });



        $(document).on('click', '.set_del', function () {
            var id = $(this).data('setid');
            if (confirm("Are you sure?")) {
                $.ajax({
                    url: "manning_actions.php",
                    method: "post",
                    data: {
                        action: "delete_item",
                        set_id: id
                    },
                }).done(function (res) {
                    if (res == "fail") {
                        $("#fault-message").text('Delete failed.');
                        $("#fault-alert").fadeTo(2000, 500).slideUp(500, function () {
                            $("#fault-alert").slideUp(500);
                        });
                    } else {
                        $("#reason_modal").modal('hide');
                        location.reload();
                    }
                });
            }
        });



    });
</script>
</html>

