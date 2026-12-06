<?php
// Module 2 - manager creates or edits a task
$root = '../';
require '../includes/auth.php';
require 'task_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];
require_manager($root);

// edit mode when an id is given
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$task = null;
if ($task_id > 0) {
    $task = get_task($conn, $task_id, $pid);
    if (!$task) {
        set_flash('Task not found.', 'error');
        header('Location: board.php');
        exit;
    }
}

$title = $task ? $task['title'] : '';
$description = $task ? $task['description'] : '';
$phase_id = $task ? $task['phase_id'] : 0;
$assigned_to = $task ? $task['assigned_to'] : 0;
$due_date = $task ? $task['due_date'] : '';
$est_hours = $task ? $task['est_hours'] : '';

$errors = [];
$capacity_warning = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['delete']) && $task) {
        $stmt = mysqli_prepare($conn, "DELETE FROM tasks WHERE id = ? AND project_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $task_id, $pid);
        mysqli_stmt_execute($stmt);
        set_flash('Task deleted.');
        header('Location: board.php');
        exit;
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $phase_id = (int)$_POST['phase_id'];
    $assigned_to = (int)$_POST['assigned_to'];
    $due_date = $_POST['due_date'];
    $est_hours = $_POST['est_hours'];

    if ($title == '') {
        $errors[] = 'Task title is required.';
    }
    if ($due_date == '') {
        $errors[] = 'Due date is required.';
    }
    if (!is_numeric($est_hours) || $est_hours < 0) {
        $errors[] = 'Estimated hours must be a positive number.';
    }
    if ($assigned_to > 0 && get_capacity($conn, $pid, $assigned_to) == 0) {
        $errors[] = 'The assignee must be a member of this project.';
    }

    // check the weekly capacity of the assignee
    if (count($errors) == 0 && $assigned_to > 0) {
        $hours = week_hours($conn, $pid, $assigned_to, $due_date, $task_id);
        $capacity = get_capacity($conn, $pid, $assigned_to);
        $total = $hours + (int)$est_hours;

        if ($total > $capacity && !isset($_POST['confirm_over'])) {
            $capacity_warning = 'This person already has ' . $hours . ' h of tasks in the week of '
                . show_date(week_start($due_date)) . '. With this task it will be ' . $total
                . ' h, which is ' . ($total - $capacity) . ' h over their weekly capacity of ' . $capacity . ' h.';
        }
    }

    if (count($errors) == 0 && $capacity_warning == '') {
        // 0 means "no phase" / "nobody"
        $phase_value = $phase_id > 0 ? $phase_id : null;
        $user_value = $assigned_to > 0 ? $assigned_to : null;

        if ($task) {
            $sql = "UPDATE tasks SET title = ?, description = ?, phase_id = ?, assigned_to = ?, due_date = ?, est_hours = ?
                    WHERE id = ? AND project_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssiisiii', $title, $description, $phase_value, $user_value, $due_date, $est_hours, $task_id, $pid);
            mysqli_stmt_execute($stmt);
            set_flash('Task updated.');
            header('Location: task_detail.php?id=' . $task_id);
        } else {
            $sql = "INSERT INTO tasks (project_id, phase_id, title, description, assigned_to, due_date, est_hours)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'iissisi', $pid, $phase_value, $title, $description, $user_value, $due_date, $est_hours);
            mysqli_stmt_execute($stmt);
            set_flash('Task created.');
            header('Location: board.php');
        }
        exit;
    }
}

// lists for the select boxes
$stmt = mysqli_prepare($conn, "SELECT id, name FROM phases WHERE project_id = ? ORDER BY id");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$phases = mysqli_stmt_get_result($stmt);

$stmt = mysqli_prepare($conn, "SELECT u.id, u.name, pm.weekly_capacity FROM project_members pm JOIN users u ON u.id = pm.user_id WHERE pm.project_id = ? ORDER BY u.name");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$members = mysqli_stmt_get_result($stmt);

$page_title = $task ? 'Edit Task' : 'New Task';
$active = 'tasks';
include '../includes/header.php';
?>

<div class="page-head">
    <h2><?php echo $page_title; ?></h2>
    <a href="<?php echo $task ? 'task_detail.php?id=' . $task_id : 'board.php'; ?>" class="btn btn-outline">Back</a>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="flash flash-error">
        <?php foreach ($errors as $error) { echo e($error) . '<br>'; } ?>
    </div>
<?php } ?>

<form method="post" class="card form" id="task-form">
    <?php if ($capacity_warning != '') { ?>
        <div class="warning-box">
            <strong>Capacity warning:</strong> <?php echo e($capacity_warning); ?>
            <label class="checkbox">
                <input type="checkbox" name="confirm_over" value="1"> Assign anyway
            </label>
            <p class="small muted">Or change the assignee, due date or hours below.</p>
        </div>
    <?php } ?>

    <div class="field">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" value="<?php echo e($title); ?>" required>
    </div>
    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3"><?php echo e($description); ?></textarea>
    </div>
    <div class="row">
        <div class="field">
            <label for="phase_id">Phase</label>
            <select id="phase_id" name="phase_id">
                <option value="0">No phase</option>
                <?php while ($ph = mysqli_fetch_assoc($phases)) { ?>
                    <option value="<?php echo $ph['id']; ?>" <?php echo $phase_id == $ph['id'] ? 'selected' : ''; ?>><?php echo e($ph['name']); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="field">
            <label for="assigned_to">Assignee</label>
            <select id="assigned_to" name="assigned_to">
                <option value="0">Not assigned</option>
                <?php while ($m = mysqli_fetch_assoc($members)) { ?>
                    <option value="<?php echo $m['id']; ?>" <?php echo $assigned_to == $m['id'] ? 'selected' : ''; ?>>
                        <?php echo e($m['name']); ?> (<?php echo $m['weekly_capacity']; ?> h/week)
                    </option>
                <?php } ?>
            </select>
        </div>
    </div>
    <div class="row">
        <div class="field">
            <label for="due_date">Due date</label>
            <input type="date" id="due_date" name="due_date" value="<?php echo e($due_date); ?>" required>
        </div>
        <div class="field">
            <label for="est_hours">Estimated hours</label>
            <input type="number" id="est_hours" name="est_hours" min="0" value="<?php echo e($est_hours); ?>" required>
        </div>
    </div>

    <p id="workload-info" class="small" data-task="<?php echo $task_id; ?>"></p>

    <button type="submit" class="btn"><?php echo $task ? 'Save changes' : 'Create task'; ?></button>
    <?php if ($task) { ?>
        <button type="submit" name="delete" value="1" class="btn btn-outline confirm" data-message="Delete this task and everything linked to it?">Delete task</button>
    <?php } ?>
</form>

<?php
$extra_js = 'tasks.js';
include '../includes/footer.php';
?>
