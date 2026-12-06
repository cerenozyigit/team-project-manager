<?php
// Module 2 - task board with To Do / In Progress / Completed columns
$root = '../';
require '../includes/auth.php';
require 'task_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];
$today = date('Y-m-d');

// ---------- Move a task / change capacity ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['action'] == 'move') {
        $task = get_task($conn, (int)$_POST['task_id'], $pid);
        $status = $_POST['status'];
        if ($task && can_update_task($task) && isset($status_names[$status])) {
            set_task_status($conn, $task['id'], $status);
            set_flash('"' . $task['title'] . '" moved to ' . $status_names[$status] . '.');
        } else {
            set_flash('You can only move your own tasks.', 'error');
        }
    }

    if ($_POST['action'] == 'capacity') {
        require_manager($root);
        $user_id = (int)$_POST['user_id'];
        $capacity = (int)$_POST['weekly_capacity'];
        if ($capacity > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE project_members SET weekly_capacity = ? WHERE project_id = ? AND user_id = ?");
            mysqli_stmt_bind_param($stmt, 'iii', $capacity, $pid, $user_id);
            mysqli_stmt_execute($stmt);
            set_flash('Weekly capacity updated.');
        }
    }

    // keep the same filters after the action
    header('Location: board.php?' . $_SERVER['QUERY_STRING']);
    exit;
}

// ---------- Filters ----------
$filter_user = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$filter_phase = isset($_GET['phase']) ? (int)$_GET['phase'] : 0;
$week = isset($_GET['week']) && $_GET['week'] != '' ? week_start($_GET['week']) : week_start($today);
$week_end = date('Y-m-d', strtotime($week . ' +6 days'));

$sql = "SELECT t.*, u.name AS assignee, ph.name AS phase_name,
            (SELECT COUNT(*) FROM blockers b WHERE b.task_id = t.id AND b.is_open = 1) AS open_blockers
        FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        LEFT JOIN phases ph ON ph.id = t.phase_id
        WHERE t.project_id = ?";
$types = 'i';
$params = [$pid];
if ($filter_user > 0) {
    $sql .= " AND t.assigned_to = ?";
    $types .= 'i';
    $params[] = $filter_user;
}
if ($filter_phase > 0) {
    $sql .= " AND t.phase_id = ?";
    $types .= 'i';
    $params[] = $filter_phase;
}
$sql .= " ORDER BY t.due_date";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$tasks = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// lists for the filter boxes
$stmt = mysqli_prepare($conn, "SELECT u.id, u.name FROM project_members pm JOIN users u ON u.id = pm.user_id WHERE pm.project_id = ? ORDER BY u.name");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$members = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$stmt = mysqli_prepare($conn, "SELECT id, name FROM phases WHERE project_id = ? ORDER BY id");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$phases = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// workload of each member for the chosen week
$sql = "SELECT u.id, u.name, pm.weekly_capacity, COALESCE(SUM(t.est_hours), 0) AS hours
        FROM project_members pm
        JOIN users u ON u.id = pm.user_id
        LEFT JOIN tasks t ON t.assigned_to = u.id AND t.project_id = pm.project_id AND t.due_date BETWEEN ? AND ?
        WHERE pm.project_id = ?
        GROUP BY u.id, u.name, pm.weekly_capacity
        ORDER BY u.name";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ssi', $week, $week_end, $pid);
mysqli_stmt_execute($stmt);
$workload = mysqli_stmt_get_result($stmt);

$prev_week = date('Y-m-d', strtotime($week . ' -7 days'));
$next_week = date('Y-m-d', strtotime($week . ' +7 days'));

$page_title = 'Task Board';
$active = 'tasks';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>Task Board</h2>
    <?php if (is_manager()) { ?>
        <a href="task_form.php" class="btn">+ New task</a>
    <?php } ?>
</div>

<form method="get" class="filters">
    <label for="user">Member</label>
    <select id="user" name="user" onchange="this.form.submit()">
        <option value="0">Everyone</option>
        <?php foreach ($members as $m) { ?>
            <option value="<?php echo $m['id']; ?>" <?php echo $filter_user == $m['id'] ? 'selected' : ''; ?>><?php echo e($m['name']); ?></option>
        <?php } ?>
    </select>
    <label for="phase">Phase</label>
    <select id="phase" name="phase" onchange="this.form.submit()">
        <option value="0">All phases</option>
        <?php foreach ($phases as $ph) { ?>
            <option value="<?php echo $ph['id']; ?>" <?php echo $filter_phase == $ph['id'] ? 'selected' : ''; ?>><?php echo e($ph['name']); ?></option>
        <?php } ?>
    </select>
    <input type="hidden" name="week" value="<?php echo $week; ?>">
    <?php if ($filter_user > 0 || $filter_phase > 0) { ?>
        <a href="board.php" class="small">Clear filters</a>
    <?php } ?>
</form>

<div class="board">
    <?php foreach ($status_names as $status => $status_label) { ?>
        <div class="column">
            <?php
            $count = 0;
            foreach ($tasks as $t) {
                if ($t['status'] == $status) {
                    $count++;
                }
            }
            ?>
            <h3><?php echo $status_label; ?> <span class="muted">(<?php echo $count; ?>)</span></h3>

            <?php foreach ($tasks as $t) { ?>
                <?php if ($t['status'] != $status) { continue; } ?>
                <?php $overdue = $t['status'] != 'completed' && $t['due_date'] && $t['due_date'] < $today; ?>
                <div class="task-card <?php echo $t['open_blockers'] > 0 ? 'blocked' : ''; ?>">
                    <a href="task_detail.php?id=<?php echo $t['id']; ?>" class="task-title"><?php echo e($t['title']); ?></a>
                    <p class="small muted">
                        <?php echo $t['assignee'] ? e($t['assignee']) : 'Not assigned'; ?>
                        <?php if ($t['phase_name']) { ?> &middot; <?php echo e($t['phase_name']); ?><?php } ?>
                    </p>
                    <p class="small">
                        Due <?php echo show_date($t['due_date']); ?> &middot; <?php echo $t['est_hours']; ?> h
                    </p>
                    <div>
                        <?php if ($t['open_blockers'] > 0) { ?><span class="badge badge-warn">Blocked</span><?php } ?>
                        <?php if ($overdue) { ?><span class="badge badge-warn">Overdue</span><?php } ?>
                    </div>

                    <?php if (can_update_task($t)) { ?>
                        <form method="post" class="move-buttons">
                            <input type="hidden" name="action" value="move">
                            <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                            <?php if ($status == 'todo') { ?>
                                <button type="submit" name="status" value="in_progress" class="btn btn-small btn-outline">Start &rarr;</button>
                            <?php } elseif ($status == 'in_progress') { ?>
                                <button type="submit" name="status" value="todo" class="btn btn-small btn-outline">&larr; To Do</button>
                                <button type="submit" name="status" value="completed" class="btn btn-small btn-outline">Done &rarr;</button>
                            <?php } else { ?>
                                <button type="submit" name="status" value="in_progress" class="btn btn-small btn-outline">&larr; Reopen</button>
                            <?php } ?>
                        </form>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<section class="card workload">
    <div class="card-head">
        <h3>Weekly workload</h3>
        <div class="small">
            <a href="board.php?user=<?php echo $filter_user; ?>&phase=<?php echo $filter_phase; ?>&week=<?php echo $prev_week; ?>">&larr; Previous</a>
            &nbsp; <strong><?php echo show_date($week); ?> - <?php echo show_date($week_end); ?></strong> &nbsp;
            <a href="board.php?user=<?php echo $filter_user; ?>&phase=<?php echo $filter_phase; ?>&week=<?php echo $next_week; ?>">Next &rarr;</a>
        </div>
    </div>
    <p class="small muted">Estimated hours of tasks due in this week, compared with each person's weekly capacity.</p>
    <table>
        <tr>
            <th>Member</th>
            <th>Hours this week</th>
            <th>Capacity</th>
            <th style="width: 35%"></th>
        </tr>
        <?php while ($w = mysqli_fetch_assoc($workload)) { ?>
            <?php
            $percent = $w['weekly_capacity'] > 0 ? round($w['hours'] / $w['weekly_capacity'] * 100) : 0;
            $over = $w['hours'] > $w['weekly_capacity'];
            ?>
            <tr>
                <td><?php echo e($w['name']); ?></td>
                <td>
                    <?php echo $w['hours']; ?> h
                    <?php if ($over) { ?><span class="badge badge-warn">Over by <?php echo $w['hours'] - $w['weekly_capacity']; ?> h</span><?php } ?>
                </td>
                <td>
                    <?php if (is_manager()) { ?>
                        <form method="post" class="inline">
                            <input type="hidden" name="action" value="capacity">
                            <input type="hidden" name="user_id" value="<?php echo $w['id']; ?>">
                            <input type="number" name="weekly_capacity" value="<?php echo $w['weekly_capacity']; ?>" min="1" max="80" class="number-small">
                            <button type="submit" class="btn btn-small btn-outline">Save</button>
                        </form>
                    <?php } else { ?>
                        <?php echo $w['weekly_capacity']; ?> h
                    <?php } ?>
                </td>
                <td>
                    <div class="progress">
                        <div class="progress-bar <?php echo $over ? 'over' : ''; ?>" style="width: <?php echo min($percent, 100); ?>%"></div>
                    </div>
                </td>
            </tr>
        <?php } ?>
    </table>
</section>

<?php include '../includes/footer.php'; ?>
