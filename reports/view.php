<?php
// Module 5 - a published weekly report, exactly as it was saved
$root = '../';
require '../includes/auth.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sql = "SELECT r.*, u.name AS publisher FROM reports r
        JOIN users u ON u.id = r.published_by
        WHERE r.id = ? AND r.project_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $report_id, $pid);
mysqli_stmt_execute($stmt);
$report = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$report) {
    set_flash('Report not found.', 'error');
    header('Location: archive.php');
    exit;
}

// put the saved items into three lists
$items = ['completed' => [], 'overdue' => [], 'expense' => []];
$stmt = mysqli_prepare($conn, "SELECT * FROM report_items WHERE report_id = ? ORDER BY id");
mysqli_stmt_bind_param($stmt, 'i', $report_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($item = mysqli_fetch_assoc($result)) {
    $items[$item['type']][] = $item;
}

// previous and next report for easy browsing
$stmt = mysqli_prepare($conn, "SELECT id FROM reports WHERE project_id = ? AND week_start < ? ORDER BY week_start DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, 'is', $pid, $report['week_start']);
mysqli_stmt_execute($stmt);
$previous = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$stmt = mysqli_prepare($conn, "SELECT id FROM reports WHERE project_id = ? AND week_start > ? ORDER BY week_start LIMIT 1");
mysqli_stmt_bind_param($stmt, 'is', $pid, $report['week_start']);
mysqli_stmt_execute($stmt);
$next = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$page_title = 'Weekly Report';
$active = 'reports';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Week of <?php echo show_date($report['week_start']); ?> - <?php echo show_date($report['week_end']); ?></h2>
        <p class="muted">Published by <?php echo e($report['publisher']); ?> on <?php echo show_date($report['published_at']); ?></p>
    </div>
    <div>
        <?php if ($previous) { ?><a href="view.php?id=<?php echo $previous['id']; ?>" class="btn btn-outline">&larr; Previous week</a><?php } ?>
        <?php if ($next) { ?><a href="view.php?id=<?php echo $next['id']; ?>" class="btn btn-outline">Next week &rarr;</a><?php } ?>
        <a href="archive.php" class="btn btn-outline">All reports</a>
    </div>
</div>

<div class="stats">
    <div class="card stat">
        <p class="muted">Tasks completed</p>
        <p class="big-number"><?php echo count($items['completed']); ?></p>
    </div>
    <div class="card stat">
        <p class="muted">Overdue at week end</p>
        <p class="big-number"><?php echo count($items['overdue']); ?></p>
    </div>
    <div class="card stat">
        <p class="muted">Spent this week</p>
        <p class="big-number"><?php echo money($report['total_expense']); ?></p>
        <p class="small muted"><?php echo money($report['spent_to_date']); ?> spent so far</p>
    </div>
</div>

<div class="report-grid">
    <section class="card">
        <h3>Completed</h3>
        <?php if (count($items['completed']) == 0) { ?><p class="empty">No tasks were completed.</p><?php } ?>
        <ul class="list">
            <?php foreach ($items['completed'] as $item) { ?>
                <li><?php echo e($item['text']); ?></li>
            <?php } ?>
        </ul>
    </section>

    <section class="card">
        <h3>Delayed</h3>
        <?php if (count($items['overdue']) == 0) { ?><p class="empty">Nothing was overdue.</p><?php } ?>
        <ul class="list">
            <?php foreach ($items['overdue'] as $item) { ?>
                <li><?php echo e($item['text']); ?></li>
            <?php } ?>
        </ul>
    </section>

    <section class="card">
        <h3>Approved expenses</h3>
        <?php if (count($items['expense']) == 0) { ?><p class="empty">No expenses were approved.</p><?php } ?>
        <ul class="list">
            <?php foreach ($items['expense'] as $item) { ?>
                <li><span><?php echo e($item['text']); ?></span> <span class="nowrap"><?php echo money($item['amount']); ?></span></li>
            <?php } ?>
        </ul>
    </section>

    <section class="card">
        <h3>Manager's notes</h3>
        <p><strong>Problems:</strong><br><?php echo $report['problems'] ? nl2br(e($report['problems'])) : '<span class="muted">-</span>'; ?></p>
        <p><strong>Priorities for next week:</strong><br><?php echo $report['priorities'] ? nl2br(e($report['priorities'])) : '<span class="muted">-</span>'; ?></p>
    </section>
</div>

<?php include '../includes/footer.php'; ?>
