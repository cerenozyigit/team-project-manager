<?php
// Module 2 - helper functions for task pages

// Monday of the week that contains $date
function week_start($date)
{
    return date('Y-m-d', strtotime('monday this week', strtotime($date)));
}

function week_end($date)
{
    return date('Y-m-d', strtotime(week_start($date) . ' +6 days'));
}

// Total estimated hours of a person's tasks due in the same week as $date
function week_hours($conn, $pid, $user_id, $date, $skip_task = 0)
{
    $start = week_start($date);
    $end = week_end($date);
    $sql = "SELECT COALESCE(SUM(est_hours), 0) AS hours FROM tasks
            WHERE project_id = ? AND assigned_to = ? AND due_date BETWEEN ? AND ? AND id <> ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iissi', $pid, $user_id, $start, $end, $skip_task);
    mysqli_stmt_execute($stmt);
    return (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['hours'];
}

function get_capacity($conn, $pid, $user_id)
{
    $stmt = mysqli_prepare($conn, "SELECT weekly_capacity FROM project_members WHERE project_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $pid, $user_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row ? (int)$row['weekly_capacity'] : 0;
}

// One task of the selected project, or null
function get_task($conn, $task_id, $pid)
{
    $sql = "SELECT t.*, u.name AS assignee, ph.name AS phase_name,
                (SELECT COUNT(*) FROM blockers b WHERE b.task_id = t.id AND b.is_open = 1) AS open_blockers
            FROM tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            LEFT JOIN phases ph ON ph.id = t.phase_id
            WHERE t.id = ? AND t.project_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $task_id, $pid);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// The manager or the person doing the task can move it
function can_update_task($task)
{
    return is_manager() || $task['assigned_to'] == $_SESSION['user_id'];
}

function set_task_status($conn, $task_id, $status)
{
    if ($status == 'completed') {
        $sql = "UPDATE tasks SET status = ?, completed_at = NOW() WHERE id = ?";
    } else {
        $sql = "UPDATE tasks SET status = ?, completed_at = NULL WHERE id = ?";
    }
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $status, $task_id);
    mysqli_stmt_execute($stmt);
}

$status_names = [
    'todo' => 'To Do',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
];
