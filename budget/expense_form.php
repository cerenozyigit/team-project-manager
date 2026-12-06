<?php
// Module 4 - a team member submits an expense (or corrects one that was sent back)
$root = '../';
require '../includes/auth.php';
require 'budget_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

// correction mode: ?id=ID
$expense = null;
if (isset($_GET['id'])) {
    $expense = get_expense($conn, (int)$_GET['id'], $pid);
    if (!$expense || $expense['status'] != 'correction' || $expense['user_id'] != $_SESSION['user_id']) {
        set_flash('Only your expenses that were sent back can be corrected.', 'error');
        header('Location: overview.php');
        exit;
    }
}

$categories = get_categories($conn, $pid);

$amount = $expense ? $expense['amount'] : '';
$expense_date = $expense ? $expense['expense_date'] : date('Y-m-d');
$category_id = $expense ? $expense['category_id'] : 0;
$reason = $expense ? $expense['reason'] : '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $expense_date = $_POST['expense_date'];
    $category_id = (int)$_POST['category_id'];
    $reason = trim($_POST['reason']);

    if (!is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Amount must be more than 0.';
    }
    if ($expense_date == '') {
        $errors[] = 'Please enter the date of the purchase.';
    }
    if ($reason == '') {
        $errors[] = 'Please explain the reason for the purchase.';
    }

    $category_ok = false;
    foreach ($categories as $c) {
        if ($c['id'] == $category_id) {
            $category_ok = true;
        }
    }
    if (!$category_ok) {
        $errors[] = 'Please choose a category.';
    }

    $receipt = '';
    if (count($errors) == 0) {
        $receipt = save_receipt($_FILES['receipt']);
        if (substr($receipt, 0, 6) == 'ERROR:') {
            $errors[] = substr($receipt, 7);
        }
    }

    if (count($errors) == 0) {
        if ($expense) {
            // keep the old receipt if no new one was chosen
            if ($receipt == '') {
                $receipt = $expense['receipt_path'];
            }
            $sql = "UPDATE expenses SET amount = ?, expense_date = ?, category_id = ?, reason = ?, receipt_path = ?,
                        status = 'pending', decided_at = NULL
                    WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'dsissi', $amount, $expense_date, $category_id, $reason, $receipt, $expense['id']);
            mysqli_stmt_execute($stmt);
            set_flash('Expense corrected and sent again for approval.');
        } else {
            $receipt_value = $receipt != '' ? $receipt : null;
            $sql = "INSERT INTO expenses (project_id, category_id, user_id, amount, expense_date, reason, receipt_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'iiidsss', $pid, $category_id, $_SESSION['user_id'], $amount, $expense_date, $reason, $receipt_value);
            mysqli_stmt_execute($stmt);
            set_flash('Expense sent to the manager for approval.');
        }
        header('Location: overview.php');
        exit;
    }
}

$page_title = $expense ? 'Correct Expense' : 'New Expense';
$active = 'budget';
include '../includes/header.php';
?>

<div class="page-head">
    <h2><?php echo $page_title; ?></h2>
    <a href="overview.php" class="btn btn-outline">Back</a>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="flash flash-error">
        <?php foreach ($errors as $error) { echo e($error) . '<br>'; } ?>
    </div>
<?php } ?>

<form method="post" enctype="multipart/form-data" class="card form">
    <?php if ($expense) { ?>
        <div class="warning-box">
            <strong>Manager's note:</strong> <?php echo e($expense['manager_note']); ?>
        </div>
    <?php } ?>

    <div class="row">
        <div class="field">
            <label for="amount">Amount (₺)</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?php echo e($amount); ?>" required>
        </div>
        <div class="field">
            <label for="expense_date">Date</label>
            <input type="date" id="expense_date" name="expense_date" value="<?php echo e($expense_date); ?>" required>
        </div>
        <div class="field">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
                <option value="0">Choose</option>
                <?php foreach ($categories as $c) { ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $category_id == $c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
    <div class="field">
        <label for="reason">Reason for the purchase</label>
        <textarea id="reason" name="reason" rows="3" required><?php echo e($reason); ?></textarea>
    </div>
    <div class="field">
        <label for="receipt">Receipt (optional)</label>
        <input type="file" id="receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png">
        <p class="small muted">
            PDF, JPG or PNG, max 5 MB.
            <?php if ($expense && $expense['receipt_path']) { ?>
                A receipt is already attached: <a href="receipt.php?id=<?php echo $expense['id']; ?>">open</a>. Choose a file only to replace it.
            <?php } ?>
        </p>
    </div>
    <button type="submit" class="btn"><?php echo $expense ? 'Send again' : 'Submit expense'; ?></button>
</form>

<?php include '../includes/footer.php'; ?>
