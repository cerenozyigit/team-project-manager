<?php
// Module 4 - manager sets the total budget and category limits
$root = '../';
require '../includes/auth.php';
require 'budget_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];
require_manager($root);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'total') {
        $total = $_POST['total_budget'];
        if (is_numeric($total) && $total >= 0) {
            $stmt = mysqli_prepare($conn, "UPDATE projects SET total_budget = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'di', $total, $pid);
            mysqli_stmt_execute($stmt);
            set_flash('Total budget saved.');
        } else {
            set_flash('Total budget must be a positive number.', 'error');
        }
    }

    if ($action == 'add' || $action == 'save') {
        $name = trim($_POST['name']);
        $limit = $_POST['limit_amount'];

        if ($name == '' || !is_numeric($limit) || $limit < 0) {
            set_flash('Please enter a category name and a positive limit.', 'error');
        } elseif ($action == 'add') {
            $stmt = mysqli_prepare($conn, "INSERT INTO budget_categories (project_id, name, limit_amount) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'isd', $pid, $name, $limit);
            mysqli_stmt_execute($stmt);
            set_flash('Category added.');
        } else {
            $category_id = (int)$_POST['category_id'];
            $stmt = mysqli_prepare($conn, "UPDATE budget_categories SET name = ?, limit_amount = ? WHERE id = ? AND project_id = ?");
            mysqli_stmt_bind_param($stmt, 'sdii', $name, $limit, $category_id, $pid);
            mysqli_stmt_execute($stmt);
            set_flash('Category saved.');
        }
    }

    if ($action == 'delete') {
        $category_id = (int)$_POST['category_id'];

        // a category with expenses can not be deleted
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM expenses WHERE category_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $category_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] > 0) {
            set_flash('This category has expenses, so it can not be deleted.', 'error');
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM budget_categories WHERE id = ? AND project_id = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $category_id, $pid);
            mysqli_stmt_execute($stmt);
            set_flash('Category deleted.');
        }
    }

    header('Location: categories.php');
    exit;
}

$categories = get_categories($conn, $pid);
$limits_total = 0;
foreach ($categories as $c) {
    $limits_total += $c['limit_amount'];
}

$page_title = 'Budget Settings';
$active = 'budget';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>Budget Settings</h2>
    <a href="overview.php" class="btn btn-outline">Back to budget</a>
</div>

<section class="card section form">
    <h3>Total budget</h3>
    <form method="post" class="filters">
        <input type="hidden" name="action" value="total">
        <input type="number" name="total_budget" step="0.01" min="0" value="<?php echo $project['total_budget']; ?>" class="number-medium">
        <span>₺</span>
        <button type="submit" class="btn btn-small">Save</button>
    </form>
</section>

<section class="card section form">
    <h3>Category limits</h3>

    <?php if ($limits_total > $project['total_budget']) { ?>
        <div class="warning-box">
            The category limits add up to <?php echo money($limits_total); ?>, which is
            <?php echo money($limits_total - $project['total_budget']); ?> more than the total budget.
        </div>
    <?php } else { ?>
        <p class="small muted">Category limits add up to <?php echo money($limits_total); ?> of <?php echo money($project['total_budget']); ?>.</p>
    <?php } ?>

    <table>
        <tr>
            <th>Category</th>
            <th>Limit (₺)</th>
            <th></th>
        </tr>
        <?php foreach ($categories as $c) { ?>
            <tr>
                <td colspan="3">
                    <form method="post" class="category-row">
                        <input type="hidden" name="category_id" value="<?php echo $c['id']; ?>">
                        <input type="text" name="name" value="<?php echo e($c['name']); ?>">
                        <input type="number" name="limit_amount" step="0.01" min="0" value="<?php echo $c['limit_amount']; ?>">
                        <button type="submit" name="action" value="save" class="btn btn-small btn-outline">Save</button>
                        <button type="submit" name="action" value="delete" class="btn btn-small btn-outline confirm" data-message="Delete this category?">Delete</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
        <tr>
            <td colspan="3">
                <form method="post" class="category-row">
                    <input type="hidden" name="action" value="add">
                    <input type="text" name="name" placeholder="New category, e.g. Hosting">
                    <input type="number" name="limit_amount" step="0.01" min="0" placeholder="Limit">
                    <button type="submit" class="btn btn-small">Add</button>
                </form>
            </td>
        </tr>
    </table>
</section>

<?php include '../includes/footer.php'; ?>
