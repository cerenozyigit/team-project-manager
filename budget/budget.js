// Module 4 - expense review: reject / send back needs a note
$(document).ready(function () {

    $('#expense-form button').on('click', function () {
        $('#expense-form').data('clicked', $(this).val());
    });

    $('#expense-form').on('submit', function (event) {
        var decision = $(this).data('clicked');
        var note = $('#manager_note').val().trim();

        if (decision != 'approved' && note == '') {
            alert('Please write a note when you reject or send back an expense.');
            event.preventDefault();
        }
    });

});
