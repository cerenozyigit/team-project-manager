<?php
// Small helpers used on every page

function e($text)
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function is_manager()
{
    return isset($_SESSION['role']) && $_SESSION['role'] == 'manager';
}

function money($amount)
{
    return number_format((float)$amount, 2) . ' ₺';
}

function show_date($date)
{
    if (!$date) {
        return '-';
    }
    return date('d M Y', strtotime($date));
}

function set_flash($message, $type = 'success')
{
    $_SESSION['flash'] = $message;
    $_SESSION['flash_type'] = $type;
}

// Returns the selected project if the user is a member of it, otherwise null
function current_project($conn)
{
    if (!isset($_SESSION['project_id'])) {
        return null;
    }
    $sql = "SELECT p.*, u.name AS manager_name
            FROM projects p
            JOIN project_members m ON m.project_id = p.id
            JOIN users u ON u.id = p.manager_id
            WHERE p.id = ? AND m.user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $_SESSION['project_id'], $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

// Module pages call this: no project selected -> back to My Projects
function require_project($conn, $root)
{
    $project = current_project($conn);
    if (!$project) {
        unset($_SESSION['project_id']);
        set_flash('Please choose a project first.', 'error');
        header('Location: ' . $root . 'index.php');
        exit;
    }
    return $project;
}

// Only managers can open some pages
function require_manager($root)
{
    if (!is_manager()) {
        set_flash('Only the project manager can do this.', 'error');
        header('Location: ' . $root . 'project.php');
        exit;
    }
}
