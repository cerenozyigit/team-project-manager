$(document).ready(function () {

    // hide success messages after a few seconds
    $('.flash').not('.flash-error').delay(4000).fadeOut();

    // mobile menu
    $('.menu-toggle').on('click', function () {
        $('.nav-links, .nav-user').toggleClass('open');
    });

    // show / hide add forms
    $('.toggle-form').on('click', function () {
        $($(this).data('target')).slideToggle(200);
    });

    // ask before actions like reject / delete
    $('.confirm').on('click', function () {
        var message = $(this).data('message') || 'Are you sure?';
        return confirm(message);
    });

});
