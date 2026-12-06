<?php
// Module 2 - task detail: status, blockers and discussion
$root = '../';
require '../includes/auth.php';
require 'task_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$task = get_task($conn, $task_id, $pid);
if (!$task) {
    set_flash('Task not found.', 'error');
    header('Location: board.php');
    exit;
}

// the task owner closes blockers (the manager does it if nobody is assigned)
$is_owner = $task['assigned_to'] == $_SESSION['user_id'] || (!$task['assigned_to'] && is_manager());

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'status' && can_update_task($task) && isset($status_names[$_POST['status']])) {
        set_task_status($conn, $task_id, $_POST['status']);
        set_flash('Status changed to ' . $status_names[$_POST['status']] . '.');
    }

    if ($action == 'report_blocker') {
        $description = trim($_POST['description']);
        if ($description == '') {
            set_flash('Please describe the blocker.', 'error');
        } elseif ($task['open_blockers'] > 0) {
            set_flash('This task already has an open blocker.', 'error');
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO blockers (task_id, reported_by, description) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iis', $task_id, $_SESSION['user_id'], $description);
            mysqli_stmt_execute($stmt);
            set_flash('Blocker reported. The task is marked as blocked.');
        }
    }

    if ($action == 'close_blocker' && $is_owner) {
        $blocker_id = (int)$_POST['blocker_id'];
        $solution = trim($_POST['solution']);
        if ($solution == '') {
            set_flash('Please write what solved the problem.', 'error');
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE blockers SET is_open = 0, solution = ?, closed_at = NOW() WHERE id = ? AND task_id = ?");
            mysqli_stmt_bind_param($stmt, 'sii', $solution, $blocker_id, $task_id);
            mysqli_stmt_execute($stmt);
            set_flash('Blocker closed. Work can continue.');
        }
    }

    if ($action == 'comment') {
        $comment = trim($_POST['comment']);
        if ($comment != '') {
            $stmt = mysqli_prepare($conn, "INSERT INTO task_comments (task_id, user_id, comment) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iis', $task_id, $_SESSION['user_id'], $comment);
            mysqli_stmt_execute($stmt);
        }
    }

    header('Location: task_detail.php?id=' . $task_id);
    exit;
}

// ---------- Read blockers and comments ----------
$sql = "SELECT b.*, u.name AS reporter FROM blockers b JOIN users u ON u.id = b.reported_by
        WHERE b.task_id = ? ORDER BY b.is_open DESC, b.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $task_id);
mysqli_stmt_execute($stmt);
$blockers = mysqli_stmt_get_result($stmt);

$sql = "SELECT c.*, u.name FROM task_comments c JOIN users u ON u.id = c.user_id
        WHERE c.task_id = ? ORDER BY c.created_at";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $task_id);
mysqli_stmt_execute($stmt);
$comments = mysqli_stmt_get_result($stmt);

// files sent for this task (Module 3), with the latest version
$sql = "SELECT s.id, s.title, v.version_no, v.decision
        FROM submissions s
        JOIN submission_versions v ON v.submission_id = s.id
        WHERE s.task_id = ?
          AND v.version_no = (SELECT MAX(version_no) FROM submission_versions WHERE submission_id = s.id)
        ORDER BY s.created_at";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $task_id);
mysqli_stmt_execute($stmt);
$files = mysqli_stmt_get_result($stmt);

$today = date('Y-m-d');
$overdue = $task['status'] != 'completed' && $task['due_date'] < $today;

$page_title = $task['title'];
$active = 'tasks';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2><?php echo e($task['title']); ?></h2>
        <p>
            <span class="badge badge-dark"><?php echo $status_names[$task['status']]; ?></span>
            <?php if ($task['open_blockers'] > 0) { ?><span class="badge badge-warn">Blocked</span><?php } ?>
            <?php if ($overdue) { ?><span class="badge badge-warn">Overdue</span><?php } ?>
        </p>
    </div>
    <div>
        <?php if (is_manager()) { ?>
            <a href="task_form.php?id=<?php echo $task_id; ?>" class="btn btn-outline">Edit</a>
        <?php } ?>
        <a href="board.php" class="btn btn-outline">Back to board</a>
    </div>
</div>

<div class="detail-layout">
    <div>
        <section class="card">
            <h3>Details</h3>
            <p><?php echo $task['description'] ? nl2br(e($task['description'])) : '<span class="muted">No description.</span>'; ?></p>
            <ul class="meta">
                <li><strong>Assignee:</strong> <?php echo $task['assignee'] ? e($task['assignee']) : 'Not assigned'; ?></li>
                <li><strong>Phase:</strong> <?php echo $task['phase_name'] ? e($task['phase_name']) : '-'; ?></li>
                <li><strong>Due date:</strong> <?php echo show_date($task['due_date']); ?></li>
                <li><strong>Estimated hours:</strong> <?php echo $task['est_hours']; ?> h</li>
                <?php if ($task['completed_at']) { ?>
                    <li><strong>Completed:</strong> <?php echo show_date($task['completed_at']); ?></li>
                <?php } ?>
            </ul>

            <?php if (can_update_task($task)) { ?>
                <form method="post" class="status-form">
                    <input type="hidden" name="action" value="status">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach ($status_names as $key => $label) { ?>
                            <option value="<?php echo $key; ?>" <?php echo $task['status'] == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php } ?>
                    </select>
                    <button type="submit" class="btn btn-small">Update</button>
                </form>
            <?php } ?>
        </section>

        <section class="card">
            <h3>Discussion</h3>
            <?php if (mysqli_num_rows($comments) == 0) { ?>
                <p class="empty">No comments yet. Use this space to discuss solutions.</p>
            <?php } ?>
            <?php while ($c = mysqli_fetch_assoc($comments)) { ?>
                <div class="comment">
                    <p class="small"><strong><?php echo e($c['name']); ?></strong> <span class="muted"><?php echo date('d M Y H:i', strtotime($c['created_at'])); ?></span></p>
                    <p><?php echo nl2br(e($c['comment'])); ?></p>
                </div>
            <?php } ?>
            <form method="post" class="comment-form">
                <input type="hidden" name="action" value="comment">
                <textarea name="comment" rows="2" placeholder="Write a comment..." required></textarea>
                <button type="submit" class="btn btn-small">Add comment</button>
            </form>
        </section>
    </div>

    <div>
        <section class="card">
            <div class="card-head">
                <h3>Files</h3>
                <a href="../deliverables/submit.php?task=<?php echo $task_id; ?>">Submit a file &rarr;</a>
            </div>
            <?php if (mysqli_num_rows($files) == 0) { ?>
                <p class="empty">No files for this task yet.</p>
            <?php } ?>
            <ul class="list">
                <?php while ($f = mysqli_fetch_assoc($files)) { ?>
                    <li>
                        <a href="../deliverables/history.php?id=<?php echo $f['id']; ?>"><?php echo e($f['title']); ?></a>
                        <span class="small">
                            v<?php echo $f['version_no']; ?>
                            <?php if ($f['decision'] == 'approved') { ?>
                                <span class="badge badge-dark">Approved</span>
                            <?php } elseif ($f['decision'] == 'returned') { ?>
                                <span class="badge badge-grey">Returned</span>
                            <?php } else { ?>
                                <span class="badge badge-warn">Waiting</span>
                            <?php } ?>
                        </span>
                    </li>
                <?php } ?>
            </ul>
        </section>

        <section class="card">
            <h3>Blockers</h3>

            <?php if ($task['open_blockers'] == 0 && $task['status'] != 'completed') { ?>
                <button type="button" class="btn btn-outline btn-small toggle-form" data-target="#blocker-form">Report a blocker</button>
                <form method="post" id="blocker-form" class="hidden-form">
                    <input type="hidden" name="action" value="report_blocker">
                    <div class="field">
                        <label for="blocker-description">What is stopping the work?</label>
                        <textarea id="blocker-description" name="description" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-small">Report</button>
                </form>
            <?php } ?>

            <?php if (mysqli_num_rows($blockers) == 0) { ?>
                <p class="empty">No blockers reported.</p>
            <?php } ?>

            <?php while ($b = mysqli_fetch_assoc($blockers)) { ?>
                <div class="blocker <?php echo $b['is_open'] ? 'open' : ''; ?>">
                    <p>
                        <?php if ($b['is_open']) { ?>
                            <span class="badge badge-warn">Open</span>
                        <?php } else { ?>
                            <span class="badge">Solved</span>
                        <?php } ?>
                        <span class="small muted"><?php echo e($b['reporter']); ?>, <?php echo show_date($b['created_at']); ?></span>
                    </p>
                    <p><?php echo nl2br(e($b['description'])); ?></p>

                    <?php if (!$b['is_open']) { ?>
                        <p class="small"><strong>Solution</strong> (<?php echo show_date($b['closed_at']); ?>): <?php echo e($b['solution']); ?></p>
                    <?php } elseif ($is_owner) { ?>
                        <form method="post">
                            <input type="hidden" name="action" value="close_blocker">
                            <input type="hidden" name="blocker_id" value="<?php echo $b['id']; ?>">
                            <div class="field">
                                <label for="solution-<?php echo $b['id']; ?>">What solved the problem?</label>
                                <textarea id="solution-<?php echo $b['id']; ?>" name="solution" rows="2" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-small">Work can continue</button>
                        </form>
                    <?php } else { ?>
                        <p class="small muted">The task owner will close this blocker when work can continue.</p>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
