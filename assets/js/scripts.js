jQuery(document).ready(function ($) {
    //Add options of locations and date inside selects
    var locations = $("#locations_dates").data("locations");
    locations = locations.split(",");
    console.log(locations)
    var dates = $("#locations_dates").data("dates");
    dates = dates.split(",");
    var locationHtml = "<option value=''>Select Location</option>";
    var dateHtml = "<option value=''>Select Date</option>";
    if (locations.length > 1) {
        $.each(locations, function (i, d) {
            locationHtml += "<option value='" + d + "'>" + d + "</option>";
        });
    }
    $("#select_location").html(locationHtml);
    if (dates.length > 1) {
        $.each(dates, function (i, d) {
            dateHtml += "<option value='" + d + "'>" + d + "</option>";
        });
    }
    $("#select_dates").html(dateHtml);
    //apply ajax filter after date selection
    $("#select_location").on("change", function (e) {
        var location = $(this).val();
        var date = $("#select_dates").val();
        getEvents(location, date);
    });

    //apply ajax filter after location selection
    $("#select_dates").on("change", function (e) {
        var date = $(this).val();
        var location = $("#select_location").val();
        $("#loader").show();
        getEvents(location, date);

    });
    function getEvents(location, date) {
        $.ajax({
            url: eventManger.ajaxUrl, // WordPress AJAX URL
            data: {
                'action': eventManger.action,
                'nonce': eventManger.nonce,
                'date': date,
                'location': location
            },
            type: 'POST',
            success: function (response) {
                $('#events_all_post').html(response.html);
                $("#loader").hide();
            },
            error: function (xhr, status, error) {
                $("#loader").hide();
                console.log('Error:', xhr.responseText);
            }
        });
    }
});