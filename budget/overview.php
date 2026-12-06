<?php
// Module 4 - budget overview and expense history
$root = '../';
require '../includes/auth.php';
require 'budget_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

// spending per category
$sql = "SELECT c.*,
            COALESCE(SUM(CASE WHEN e.status = 'approved' THEN e.amount END), 0) AS spent,
            COALESCE(SUM(CASE WHEN e.status = 'pending' THEN e.amount END), 0) AS waiting
        FROM budget_categories c
        LEFT JOIN expenses e ON e.category_id = c.id
        WHERE c.project_id = ?
        GROUP BY c.id
        ORDER BY c.name";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$categories = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$total_spent = 0;
$total_waiting = 0;
foreach ($categories as $c) {
    $total_spent += $c['spent'];
    $total_waiting += $c['waiting'];
}
$remaining = $project['total_budget'] - $total_spent;
$percent = $project['total_budget'] > 0 ? round($total_spent / $project['total_budget'] * 100) : 0;

// expense history with filters
$filter_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$filter_status = isset($_GET['status']) && isset($expense_status[$_GET['status']]) ? $_GET['status'] : '';

$sql = "SELECT e.*, c.name AS category, u.name AS submitter
        FROM expenses e
        JOIN budget_categories c ON c.id = e.category_id
        JOIN users u ON u.id = e.user_id
        WHERE e.project_id = ?";
$types = 'i';
$params = [$pid];
if ($filter_category > 0) {
    $sql .= " AND e.category_id = ?";
    $types .= 'i';
    $params[] = $filter_category;
}
if ($filter_status != '') {
    $sql .= " AND e.status = ?";
    $types .= 's';
    $params[] = $filter_status;
}
$sql .= " ORDER BY e.status = 'pending' DESC, e.expense_date DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$expenses = mysqli_stmt_get_result($stmt);

$page_title = 'Budget';
$active = 'budget';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>Budget</h2>
    <div>
        <?php if (is_manager()) { ?>
            <a href="categories.php" class="btn btn-outline">Budget settings</a>
        <?php } ?>
        <a href="expense_form.php" class="btn">+ New expense</a>
    </div>
</div>

<div class="stats">
    <div class="card stat">
        <p class="muted">Total budget</p>
        <p class="big-number"><?php echo money($project['total_budget']); ?></p>
    </div>
    <div class="card stat">
        <p class="muted">Approved spending</p>
        <p class="big-number"><?php echo money($total_spent); ?></p>
        <div class="progress">
            <div class="progress-bar <?php echo $percent > 100 ? 'over' : ''; ?>" style="width: <?php echo min($percent, 100); ?>%"></div>
        </div>
        <p class="small muted"><?php echo $percent; ?>% of the budget</p>
    </div>
    <div class="card stat">
        <p class="muted">Remaining</p>
        <p class="big-number"><?php echo money($remaining); ?></p>
        <?php if ($total_waiting > 0) { ?>
            <p class="small muted"><?php echo money($total_waiting); ?> waiting for approval</p>
        <?php } ?>
    </div>
</div>

<section class="card section">
    <h3>Categories</h3>
    <?php if (count($categories) == 0) { ?>
        <p class="empty">No categories yet.<?php echo is_manager() ? ' Add them in Budget settings.' : ''; ?></p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Category</th>
                <th>Limit</th>
                <th>Approved</th>
                <th>Waiting</th>
                <th>Remaining</th>
                <th style="width: 25%"></th>
            </tr>
            <?php foreach ($categories as $c) { ?>
                <?php
                $left = $c['limit_amount'] - $c['spent'];
                $used = $c['limit_amount'] > 0 ? round($c['spent'] / $c['limit_amount'] * 100) : 0;
                ?>
                <tr>
                    <td><a href="overview.php?category=<?php echo $c['id']; ?>"><?php echo e($c['name']); ?></a></td>
                    <td><?php echo money($c['limit_amount']); ?></td>
                    <td><?php echo money($c['spent']); ?></td>
                    <td><?php echo $c['waiting'] > 0 ? money($c['waiting']) : '-'; ?></td>
                    <td>
                        <?php echo money($left); ?>
                        <?php if ($left < 0) { ?><span class="badge badge-warn">Over limit</span><?php } ?>
                    </td>
                    <td>
                        <div class="progress">
                            <div class="progress-bar <?php echo $used > 100 ? 'over' : ''; ?>" style="width: <?php echo min($used, 100); ?>%"></div>
                        </div>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</section>

<section class="card section">
    <div class="card-head">
        <h3>Expense history</h3>
    </div>

    <form method="get" class="filters">
        <label for="category">Category</label>
        <select id="category" name="category" onchange="this.form.submit()">
            <option value="0">All</option>
            <?php foreach ($categories as $c) { ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $filter_category == $c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
            <?php } ?>
        </select>
        <label for="status">Status</label>
        <select id="status" name="status" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach ($expense_status as $key => $label) { ?>
                <option value="<?php echo $key; ?>" <?php echo $filter_status == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
            <?php } ?>
        </select>
        <?php if ($filter_category > 0 || $filter_status != '') { ?>
            <a href="overview.php" class="small">Clear filters</a>
        <?php } ?>
    </form>

    <?php if (mysqli_num_rows($expenses) == 0) { ?>
        <p class="empty">No expenses found.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Date</th>
                <th>Reason</th>
                <th>Category</th>
                <th>Submitted by</th>
                <th>Amount</th>
                <th>Status</th>
                <th></th>
            </tr>
            <?php while ($ex = mysqli_fetch_assoc($expenses)) { ?>
                <tr>
                    <td><?php echo show_date($ex['expense_date']); ?></td>
                    <td>
                        <?php echo e($ex['reason']); ?>
                        <?php if ($ex['manager_note']) { ?>
                            <br><span class="small muted">Manager: <?php echo e($ex['manager_note']); ?></span>
                        <?php } ?>
                    </td>
                    <td><?php echo e($ex['category']); ?></td>
                    <td><?php echo e($ex['submitter']); ?></td>
                    <td class="nowrap"><?php echo money($ex['amount']); ?></td>
                    <td><?php echo status_badge($ex['status']); ?></td>
                    <td class="actions">
                        <?php if ($ex['receipt_path']) { ?>
                            <a href="receipt.php?id=<?php echo $ex['id']; ?>" class="small">Receipt</a>
                        <?php } ?>
                        <?php if ($ex['status'] == 'pending' && is_manager()) { ?>
                            <a href="expense_review.php?id=<?php echo $ex['id']; ?>" class="btn btn-small">Review</a>
                        <?php } ?>
                        <?php if ($ex['status'] == 'correction' && $ex['user_id'] == $_SESSION['user_id']) { ?>
                            <a href="expense_form.php?id=<?php echo $ex['id']; ?>" class="btn btn-small">Correct</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</section>

<?php include '../includes/footer.php'; ?>
