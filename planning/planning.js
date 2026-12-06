// Module 1 - Planning page scripts
$(document).ready(function () {

    // request form: show how many days the milestone would move
    $('#new_date').on('change', function () {
        var current = new Date($(this).data('current'));
        var chosen = new Date($(this).val());
        var days = Math.round((chosen - current) / 86400000);

        if (isNaN(days) || days == 0) {
            $('#date-diff').text('');
        } else if (days > 0) {
            $('#date-diff').text('This moves the milestone ' + days + ' day(s) later.');
        } else {
            $('#date-diff').text('This moves the milestone ' + (-days) + ' day(s) earlier.');
        }
    });

    // requests page: remember which button was clicked, reject needs a note
    $('.decision-form button').on('click', function () {
        $(this).closest('form').data('clicked', $(this).val());
    });

    $('.decision-form').on('submit', function (event) {
        var button = $(this).data('clicked');
        var note = $(this).find('textarea').val().trim();
        if (button == 'rejected' && note == '') {
            alert('Please write a note when you reject a request.');
            event.preventDefault();
        }
    });

});
