<?php
$root = '';
require 'includes/auth.php';

// opening a project from My Projects
if (isset($_GET['id'])) {
    $_SESSION['project_id'] = (int)$_GET['id'];
}
$project = require_project($conn, $root);
$pid = $project['id'];
$today = date('Y-m-d');

// upcoming milestones
$sql = "SELECT m.*, ph.name AS phase_name
        FROM milestones m
        JOIN phases ph ON ph.id = m.phase_id
        WHERE ph.project_id = ? AND m.is_done = 0
        ORDER BY m.target_date
        LIMIT 4";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$milestones = mysqli_stmt_get_result($stmt);

// tasks that are overdue or have an open blocker
$sql = "SELECT t.*, u.name AS assignee,
            (SELECT COUNT(*) FROM blockers b WHERE b.task_id = t.id AND b.is_open = 1) AS open_blockers
        FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE t.project_id = ? AND t.status <> 'completed'
        HAVING t.due_date < ? OR open_blockers > 0
        ORDER BY t.due_date";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'is', $pid, $today);
mysqli_stmt_execute($stmt);
$problem_tasks = mysqli_stmt_get_result($stmt);

// files waiting for review
$sql = "SELECT v.*, s.title, u.name AS uploader
        FROM submission_versions v
        JOIN submissions s ON s.id = v.submission_id
        JOIN tasks t ON t.id = s.task_id
        JOIN users u ON u.id = v.uploaded_by
        WHERE t.project_id = ? AND v.decision = 'pending'
        ORDER BY v.uploaded_at";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$pending_files = mysqli_stmt_get_result($stmt);

// approved spending
$stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS spent FROM expenses WHERE project_id = ? AND status = 'approved'");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$spent = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['spent'];
$remaining = $project['total_budget'] - $spent;
$percent = $project['total_budget'] > 0 ? round($spent / $project['total_budget'] * 100) : 0;

// latest report
$stmt = mysqli_prepare($conn, "SELECT * FROM reports WHERE project_id = ? ORDER BY week_start DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$report = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$page_title = $project['name'];
$active = 'home';
include 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h2><?php echo e($project['name']); ?></h2>
        <p class="muted">
            Manager: <?php echo e($project['manager_name']); ?> &middot;
            <?php echo show_date($project['start_date']); ?> - <?php echo show_date($project['end_date']); ?>
        </p>
    </div>
</div>

<div class="dashboard">

    <section class="card">
        <div class="card-head">
            <h3>Upcoming milestones</h3>
            <a href="planning/milestones.php">Planning &rarr;</a>
        </div>
        <?php if (mysqli_num_rows($milestones) == 0) { ?>
            <p class="empty">No upcoming milestones.</p>
        <?php } else { ?>
            <ul class="list">
                <?php while ($m = mysqli_fetch_assoc($milestones)) { ?>
                    <li>
                        <div>
                            <strong><?php echo e($m['title']); ?></strong>
                            <span class="muted small"><?php echo e($m['phase_name']); ?></span>
                        </div>
                        <div class="right">
                            <?php echo show_date($m['target_date']); ?>
                            <?php if ($m['original_date'] && $m['original_date'] != $m['target_date']) { ?>
                                <span class="muted small">was <?php echo show_date($m['original_date']); ?></span>
                            <?php } ?>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>Overdue or blocked tasks</h3>
            <a href="tasks/board.php">Task board &rarr;</a>
        </div>
        <?php if (mysqli_num_rows($problem_tasks) == 0) { ?>
            <p class="empty">Nothing is overdue or blocked.</p>
        <?php } else { ?>
            <ul class="list">
                <?php while ($t = mysqli_fetch_assoc($problem_tasks)) { ?>
                    <li>
                        <div>
                            <a href="tasks/task_detail.php?id=<?php echo $t['id']; ?>"><strong><?php echo e($t['title']); ?></strong></a>
                            <span class="muted small"><?php echo e($t['assignee']); ?></span>
                        </div>
                        <div class="right">
                            <?php if ($t['open_blockers'] > 0) { ?>
                                <span class="badge badge-warn">Blocked</span>
                            <?php } ?>
                            <?php if ($t['due_date'] < $today) { ?>
                                <span class="badge badge-warn">Overdue</span>
                            <?php } ?>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>Files awaiting review</h3>
            <a href="deliverables/pending.php">Deliverables &rarr;</a>
        </div>
        <?php if (mysqli_num_rows($pending_files) == 0) { ?>
            <p class="empty">No files are waiting.</p>
        <?php } else { ?>
            <ul class="list">
                <?php while ($f = mysqli_fetch_assoc($pending_files)) { ?>
                    <li>
                        <div>
                            <a href="deliverables/review.php?id=<?php echo $f['id']; ?>"><strong><?php echo e($f['title']); ?></strong></a>
                            <span class="muted small">v<?php echo $f['version_no']; ?> by <?php echo e($f['uploader']); ?></span>
                        </div>
                        <div class="right small"><?php echo show_date($f['uploaded_at']); ?></div>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>Budget</h3>
            <a href="budget/overview.php">Budget &rarr;</a>
        </div>
        <p class="big-number"><?php echo money($remaining); ?></p>
        <p class="muted">remaining of <?php echo money($project['total_budget']); ?></p>
        <div class="progress">
            <div class="progress-bar <?php echo $percent > 100 ? 'over' : ''; ?>" style="width: <?php echo min($percent, 100); ?>%"></div>
        </div>
        <p class="small muted"><?php echo money($spent); ?> approved spending (<?php echo $percent; ?>%)</p>
    </section>

    <section class="card wide">
        <div class="card-head">
            <h3>Latest weekly report</h3>
            <a href="reports/archive.php">All reports &rarr;</a>
        </div>
        <?php if (!$report) { ?>
            <p class="empty">No report has been published yet.</p>
        <?php } else { ?>
            <p>
                <a href="reports/view.php?id=<?php echo $report['id']; ?>">
                    <strong>Week of <?php echo show_date($report['week_start']); ?> - <?php echo show_date($report['week_end']); ?></strong>
                </a>
            </p>
            <p><strong>Problems:</strong> <?php echo e($report['problems']); ?></p>
            <p><strong>Next priorities:</strong> <?php echo e($report['priorities']); ?></p>
        <?php } ?>
    </section>

</div>

<?php include 'includes/footer.php'; ?>
