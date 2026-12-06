<?php
// Module 4 - manager approves, rejects or sends back an expense
$root = '../';
require '../includes/auth.php';
require 'budget_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];
require_manager($root);

$expense = get_expense($conn, isset($_GET['id']) ? (int)$_GET['id'] : 0, $pid);
if (!$expense) {
    set_flash('Expense not found.', 'error');
    header('Location: overview.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $decision = $_POST['decision'];
    $note = trim($_POST['manager_note']);

    if ($expense['status'] != 'pending') {
        set_flash('This expense has already been reviewed.', 'error');
    } elseif (!in_array($decision, ['approved', 'rejected', 'correction'])) {
        set_flash('Unknown decision.', 'error');
    } elseif ($decision != 'approved' && $note == '') {
        set_flash('Please write a note when you reject or send back an expense.', 'error');
        header('Location: expense_review.php?id=' . $expense['id']);
        exit;
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE expenses SET status = ?, manager_note = ?, decided_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ssi', $decision, $note, $expense['id']);
        mysqli_stmt_execute($stmt);
        set_flash('Expense marked as ' . strtolower($expense_status[$decision]) . '.');
    }
    header('Location: overview.php');
    exit;
}

// how this expense changes the category and the whole budget
$spent = category_spent($conn, $expense['category_id']);
$left_now = $expense['limit_amount'] - $spent;
$left_after = $left_now - $expense['amount'];

$stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE project_id = ? AND status = 'approved'");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$project_spent = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
$budget_after = $project['total_budget'] - $project_spent - $expense['amount'];

$page_title = 'Review Expense';
$active = 'budget';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>Review Expense</h2>
    <a href="overview.php" class="btn btn-outline">Back to budget</a>
</div>

<div class="detail-layout">
    <section class="card">
        <div class="card-head">
            <h3><?php echo money($expense['amount']); ?></h3>
            <?php echo status_badge($expense['status']); ?>
        </div>
        <ul class="meta">
            <li><strong>Submitted by:</strong> <?php echo e($expense['submitter']); ?></li>
            <li><strong>Date:</strong> <?php echo show_date($expense['expense_date']); ?></li>
            <li><strong>Category:</strong> <?php echo e($expense['category']); ?></li>
            <li><strong>Receipt:</strong>
                <?php if ($expense['receipt_path']) { ?>
                    <a href="receipt.php?id=<?php echo $expense['id']; ?>" target="_blank">open receipt</a>
                <?php } else { ?>
                    <span class="muted">no receipt</span>
                <?php } ?>
            </li>
        </ul>
        <p><strong>Reason:</strong> <?php echo nl2br(e($expense['reason'])); ?></p>

        <?php if ($expense['status'] == 'pending') { ?>
            <form method="post" class="review-form" id="expense-form">
                <div class="field">
                    <label for="manager_note">Note</label>
                    <textarea id="manager_note" name="manager_note" rows="3" placeholder="Required when rejecting or sending back"></textarea>
                </div>
                <button type="submit" name="decision" value="approved" class="btn">Approve</button>
                <button type="submit" name="decision" value="correction" class="btn btn-outline">Send back for correction</button>
                <button type="submit" name="decision" value="rejected" class="btn btn-outline">Reject</button>
            </form>
        <?php } elseif ($expense['manager_note']) { ?>
            <div class="decision"><strong>Note:</strong> <?php echo e($expense['manager_note']); ?></div>
        <?php } ?>
    </section>

    <section class="card">
        <h3>Effect on the budget</h3>
        <table>
            <tr>
                <td><?php echo e($expense['category']); ?> limit</td>
                <td class="nowrap"><?php echo money($expense['limit_amount']); ?></td>
            </tr>
            <tr>
                <td>Already approved</td>
                <td class="nowrap"><?php echo money($spent); ?></td>
            </tr>
            <tr>
                <td>Remaining now</td>
                <td class="nowrap"><?php echo money($left_now); ?></td>
            </tr>
            <tr>
                <td><strong>Remaining after approval</strong></td>
                <td class="nowrap"><strong><?php echo money($left_after); ?></strong></td>
            </tr>
            <tr>
                <td>Whole project after approval</td>
                <td class="nowrap"><?php echo money($budget_after); ?></td>
            </tr>
        </table>

        <?php if ($expense['status'] == 'pending' && $left_after < 0) { ?>
            <div class="warning-box limit-warning">
                <strong>Over the limit:</strong> approving this expense would exceed the
                <?php echo e($expense['category']); ?> limit by <strong><?php echo money(-$left_after); ?></strong>.
            </div>
        <?php } ?>
    </section>
</div>

<?php
$extra_js = 'budget.js';
include '../includes/footer.php';
?>
