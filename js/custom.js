
$(document).ready(function(){

    startTime();

    $(document).on('click', "#opr_save", function () {
        var set_zone = $("#set_zone").val();
        var opr = $("#opr_setting").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {opr:opr, set_zone:set_zone, action:"opr_setting"}
        }).done(function (res) {
            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', "#output_value_save", function () {
        var output_value = $("#output_value").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {output_value:output_value, action:"output_live_setting"}
        }).done(function (res) {
            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', ".fault-amount", function () {
        var fault_type = $(this).data('kind');
        var set_zone = $("#set_zone").val();
        var amount = 10;

        if(fault_type == "own_fault_amount") {
            amount = $("#own_fault_amount").val();
        }

        if(fault_type == "fw_fault_amount") {
            amount = $("#fw_fault_amount").val();
        }

        if(fault_type == "nw_fault_amount") {
            amount = $("#nw_fault_amount").val();
        }

        if(fault_type == "machine_fault_amount") {
            amount = $("#machine_fault_amount").val();
        }

        $.ajax({
            url: "actions.php",
            method: "post",
            data: {set_zone:set_zone, kind:fault_type, amount:amount, action:"fault_amount_setting"}
        }).done(function (res) {

            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', "#time_trend_save", function () {
        var value = $("#time_trend").val();
        var set_zone = $("#set_zone").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {time_trend:value, kind:"andon", action:"time_trend_setting", set_zone:set_zone}
        }).done(function (res) {
            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', "#count_trend_save", function () {
        var value = $("#count_trend").val();
        var set_zone = $("#set_zone").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {count_trend:value, kind:"andon", action:"count_trend_setting", set_zone:set_zone}
        }).done(function (res) {
            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', ".save-reason", function () {
        var id = $(this).attr('id').replace('reason_save', '');
        var tr = $(this).closest('tr');
        var description = tr.find("input[name*='description']").val();

        if(typeof description === "undefined") {
            description = tr.find("select[name*='description']").val();
        }

        var action_taken = tr.find("select[name*='action_taken']").val();
        var axis = tr.find("select[name*='axis']").val();
        var engine_number = tr.find("input[name*='engine_number']").val();
        var other = tr.find("select[name*='other']").val();
        var reason = tr.find("select[id*='reason']").val();
        console.log(other);
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {
                id:id,
                reason:reason,
                description:description,
                axis: axis,
                engine_number: engine_number,
                other:other,
                action_taken:action_taken,
                action:"save_reason"}
        }).done(function (res) {
            //console.log(res);
            if(res=="ok"){
                tr.css('background-color', '#fff');
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });

            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', "#az_time_trend_save", function () {
        var value = $("#az_time_trend").val();
        var set_zone = $("#set_zone").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {time_trend:value, kind:'az', action:"time_trend_setting", set_zone:set_zone}
        }).done(function (res) {
            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });

    $(document).on('click', "#az_count_trend_save", function () {
        var value = $("#az_count_trend").val();
        var set_zone = $("#set_zone").val();
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {count_trend:value, kind:'az', action:"count_trend_setting", set_zone:set_zone}
        }).done(function (res) {
            if(res=="ok"){
                $("#success-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#success-alert").slideUp(500);
                });
            } else {
                $("#fault-alert").fadeTo(2000, 500).slideUp(500, function(){
                    $("#fault-alert").slideUp(500);
                });
            }
        });
    });


    $("#reason_save").on('click', function () {
        var id = $("#fault_id").val();
        var description = $("#f_description").val();
        var reason = $("#reason").val();
        var action_taken = $("#action_taken").val();
        if(!reason) {
            $("#reason").focus();
            return false;
        }
        $.ajax({
            url: "actions.php",
            method: "post",
            data: {id:id, reason:reason, description:description, action_taken:action_taken, action:"save_reason"}
        }).done(function (res) {
            location.reload();
        });
    });

});


function startTime() {

    var today = new Date();

    var h = today.getHours();
    var m = today.getMinutes();
    var s = today.getSeconds();

    m = checkTime(m);
    s = checkTime(s);

    var am_pm = today.getHours() >= 12 ? "PM" : "AM";

    $(document).find('#current_time').text(h + ":" + m + ":" + s + ' ' + am_pm);

    var t = setTimeout(startTime, 500);
}
function checkTime(i) {
    if (i < 10) {
        i = "0" + i
    }
    ;  // add zero in front of numbers < 10
    return i;
}

function compareValues(key, order='asc') {
    return function(a, b) {
        if(!a.hasOwnProperty(key) || !b.hasOwnProperty(key)) {
            return 0;
        }

        const varA = (typeof a[key] === 'string') ?
            a[key].toUpperCase() : a[key];
        const varB = (typeof b[key] === 'string') ?
            b[key].toUpperCase() : b[key];

        var comparison = 0;
        if (varA > varB) {
            comparison = 1;
        } else if (varA < varB) {
            comparison = -1;
        }
        return (
            (order == 'desc') ? (comparison * -1) : comparison
        );
    };
}