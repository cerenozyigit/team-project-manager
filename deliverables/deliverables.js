// Module 3 - Deliverables page scripts
$(document).ready(function () {

    // filter the deliverables table by status
    $('.status-filter button').on('click', function () {
        var status = $(this).data('status');

        $('.status-filter button').addClass('btn-outline');
        $(this).removeClass('btn-outline');

        $('#deliverables-table tr[data-status]').each(function () {
            if (status == 'all' || $(this).data('status') == status) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // check the file before uploading
    $('#file').on('change', function () {
        var allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'zip', 'txt'];
        var file = this.files[0];
        var message = '';

        if (file) {
            var extension = file.name.split('.').pop().toLowerCase();
            if (allowed.indexOf(extension) == -1) {
                message = 'This file type is not allowed.';
            } else if (file.size > 10 * 1024 * 1024) {
                message = 'The file must be smaller than 10 MB.';
            }
        }
        $('#file-error').text(message);
    });

    $('#submit-form').on('submit', function () {
        if ($('#file-error').text() != '') {
            return false;
        }
    });

    // review page: returning a file needs feedback
    $('.review-form button').on('click', function () {
        $(this).closest('form').data('clicked', $(this).val());
    });

    $('.review-form').on('submit', function (event) {
        var feedback = $(this).find('textarea').val().trim();
        if ($(this).data('clicked') == 'returned' && feedback == '') {
            alert('Please explain what needs to change.');
            event.preventDefault();
        }
    });

});
