// Module 2 - task form: show the assignee's workload while the manager fills the form
$(document).ready(function () {

    function checkWorkload() {
        var user = $('#assigned_to').val();
        var date = $('#due_date').val();
        var hours = parseInt($('#est_hours').val()) || 0;
        var info = $('#workload-info');

        if (user == '0' || date == '') {
            info.text('').removeClass('warning-box');
            return;
        }

        $.getJSON('workload.php', { user: user, date: date, task: info.data('task') }, function (data) {
            if (!data.ok) {
                return;
            }
            var total = data.hours + hours;
            var text = 'Week of ' + data.week + ': ' + data.hours + ' h already planned, '
                + total + ' h with this task (capacity ' + data.capacity + ' h).';

            if (total > data.capacity) {
                text += ' This is ' + (total - data.capacity) + ' h over capacity!';
                info.addClass('warning-box');
            } else {
                info.removeClass('warning-box');
            }
            info.text(text);
        });
    }

    $('#assigned_to, #due_date, #est_hours').on('change', checkWorkload);
    checkWorkload();

});
