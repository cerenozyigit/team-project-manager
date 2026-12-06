<?php
// Module 5 - manager picks a week, sees a draft made from the project records and publishes it
$root = '../';
require '../includes/auth.php';
$project = require_project($conn, $root);
$pid = $project['id'];
require_manager($root);

// all weeks from the project start until this week (Mondays)
$weeks = [];
$monday = date('Y-m-d', strtotime('monday this week', strtotime($project['start_date'])));
$this_monday = date('Y-m-d', strtotime('monday this week'));
while ($monday <= $this_monday) {
    $weeks[] = $monday;
    $monday = date('Y-m-d', strtotime($monday . ' +7 days'));
}

// weeks that already have a report
$stmt = mysqli_prepare($conn, "SELECT id, week_start FROM reports WHERE project_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$published = [];
while ($row = mysqli_fetch_assoc($result)) {
    $published[$row['week_start']] = $row['id'];
}

// default: last week
$week = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d', strtotime($this_monday . ' -7 days'));
if (!in_array($week, $weeks)) {
    $week = end($weeks);
}
$week_end = date('Y-m-d', strtotime($week . ' +6 days'));
$end_time = $week_end . ' 23:59:59';

// ---------- Draft from the project records ----------

// tasks completed during the week
$sql = "SELECT t.title, u.name AS assignee FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE t.project_id = ? AND t.status = 'completed' AND t.completed_at BETWEEN ? AND ?
        ORDER BY t.completed_at";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'iss', $pid, $week, $end_time);
mysqli_stmt_execute($stmt);
$completed = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// tasks that were overdue at the end of the week
$sql = "SELECT t.title, t.due_date, u.name AS assignee FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE t.project_id = ? AND t.due_date <= ? AND t.created_at <= ?
          AND (t.completed_at IS NULL OR t.completed_at > ?)
        ORDER BY t.due_date";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'isss', $pid, $week_end, $end_time, $end_time);
mysqli_stmt_execute($stmt);
$overdue = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// expenses approved during the week
$sql = "SELECT e.reason, e.amount, c.name AS category FROM expenses e
        JOIN budget_categories c ON c.id = e.category_id
        WHERE e.project_id = ? AND e.status = 'approved' AND e.decided_at BETWEEN ? AND ?
        ORDER BY e.decided_at";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'iss', $pid, $week, $end_time);
mysqli_stmt_execute($stmt);
$expenses = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$week_total = 0;
foreach ($expenses as $ex) {
    $week_total += $ex['amount'];
}

// all approved spending until the end of the week
$stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE project_id = ? AND status = 'approved' AND decided_at <= ?");
mysqli_stmt_bind_param($stmt, 'is', $pid, $end_time);
mysqli_stmt_execute($stmt);
$spent_to_date = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// ---------- Publish ----------
$problems = '';
$priorities = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $problems = trim($_POST['problems']);
    $priorities = trim($_POST['priorities']);

    if (isset($published[$week])) {
        $errors[] = 'A report for this week has already been published.';
    }
    if ($problems == '' && $priorities == '') {
        $errors[] = 'Please write a short note about problems or next priorities.';
    }

    if (count($errors) == 0) {
        $sql = "INSERT INTO reports (project_id, week_start, week_end, total_expense, spent_to_date, problems, priorities, published_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'issddssi', $pid, $week, $week_end, $week_total, $spent_to_date, $problems, $priorities, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $report_id = mysqli_insert_id($conn);

        // save the lists as text, so the report does not change later
        $stmt = mysqli_prepare($conn, "INSERT INTO report_items (report_id, type, text, amount) VALUES (?, ?, ?, ?)");
        $no_amount = null;

        $type = 'completed';
        foreach ($completed as $t) {
            $text = $t['title'] . ($t['assignee'] ? ' (' . $t['assignee'] . ')' : '');
            mysqli_stmt_bind_param($stmt, 'issd', $report_id, $type, $text, $no_amount);
            mysqli_stmt_execute($stmt);
        }

        $type = 'overdue';
        foreach ($overdue as $t) {
            $text = $t['title'] . ($t['assignee'] ? ' (' . $t['assignee'] . ')' : '') . ' - due ' . show_date($t['due_date']);
            mysqli_stmt_bind_param($stmt, 'issd', $report_id, $type, $text, $no_amount);
            mysqli_stmt_execute($stmt);
        }

        $type = 'expense';
        foreach ($expenses as $ex) {
            $text = $ex['reason'] . ' - ' . $ex['category'];
            mysqli_stmt_bind_param($stmt, 'issd', $report_id, $type, $text, $ex['amount']);
            mysqli_stmt_execute($stmt);
        }

        set_flash('Report published.');
        header('Location: view.php?id=' . $report_id);
        exit;
    }
}

$page_title = 'New Weekly Report';
$active = 'reports';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>New Weekly Report</h2>
    <a href="archive.php" class="btn btn-outline">Back to reports</a>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="flash flash-error">
        <?php foreach ($errors as $error) { echo e($error) . '<br>'; } ?>
    </div>
<?php } ?>

<form method="get" class="filters">
    <label for="week">Week</label>
    <select id="week" name="week" onchange="this.form.submit()">
        <?php foreach (array_reverse($weeks) as $w) { ?>
            <option value="<?php echo $w; ?>" <?php echo $w == $week ? 'selected' : ''; ?>>
                <?php echo show_date($w); ?> - <?php echo show_date(date('Y-m-d', strtotime($w . ' +6 days'))); ?>
                <?php echo isset($published[$w]) ? '(published)' : ''; ?>
            </option>
        <?php } ?>
    </select>
</form>

<?php if (isset($published[$week])) { ?>
    <div class="warning-box">
        This week already has a published report. Each week can have only one.
        <a href="view.php?id=<?php echo $published[$week]; ?>">Open the report</a>
    </div>
<?php } ?>

<p class="muted">Draft for <strong><?php echo show_date($week); ?> - <?php echo show_date($week_end); ?></strong>, prepared from the project records.</p>

<div class="report-grid">
    <section class="card">
        <h3>Completed this week (<?php echo count($completed); ?>)</h3>
        <?php if (count($completed) == 0) { ?>
            <p class="empty">No tasks were completed.</p>
        <?php } ?>
        <ul class="list">
            <?php foreach ($completed as $t) { ?>
                <li><?php echo e($t['title']); ?> <span class="muted small"><?php echo e($t['assignee']); ?></span></li>
            <?php } ?>
        </ul>
    </section>

    <section class="card">
        <h3>Overdue at the end of the week (<?php echo count($overdue); ?>)</h3>
        <?php if (count($overdue) == 0) { ?>
            <p class="empty">Nothing was overdue.</p>
        <?php } ?>
        <ul class="list">
            <?php foreach ($overdue as $t) { ?>
                <li>
                    <span><?php echo e($t['title']); ?> <span class="muted small"><?php echo e($t['assignee']); ?></span></span>
                    <span class="badge badge-warn">due <?php echo show_date($t['due_date']); ?></span>
                </li>
            <?php } ?>
        </ul>
    </section>

    <section class="card wide">
        <h3>Expenses approved this week</h3>
        <?php if (count($expenses) == 0) { ?>
            <p class="empty">No expenses were approved.</p>
        <?php } else { ?>
            <table>
                <?php foreach ($expenses as $ex) { ?>
                    <tr>
                        <td><?php echo e($ex['reason']); ?></td>
                        <td><?php echo e($ex['category']); ?></td>
                        <td class="nowrap"><?php echo money($ex['amount']); ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
        <p>
            <strong>This week:</strong> <?php echo money($week_total); ?> &middot;
            <strong>Spent so far:</strong> <?php echo money($spent_to_date); ?> of <?php echo money($project['total_budget']); ?>
        </p>
    </section>
</div>

<?php if (!isset($published[$week])) { ?>
    <form method="post" class="card form report-notes" action="create.php?week=<?php echo $week; ?>">
        <div class="field">
            <label for="problems">Problems the team ran into</label>
            <textarea id="problems" name="problems" rows="3"><?php echo e($problems); ?></textarea>
        </div>
        <div class="field">
            <label for="priorities">Priorities for next week</label>
            <textarea id="priorities" name="priorities" rows="3"><?php echo e($priorities); ?></textarea>
        </div>
        <p class="small muted">After publishing, the figures and notes are saved and will not change.</p>
        <button type="submit" class="btn confirm" data-message="Publish this report? It can not be changed later.">Publish report</button>
    </form>
<?php } ?>

<?php include '../includes/footer.php'; ?>
