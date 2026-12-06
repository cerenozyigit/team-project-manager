<?php
$root = '';
require 'includes/auth.php';
require_manager($root);

$errors = [];
$name = '';
$description = '';
$start_date = '';
$end_date = '';
$total_budget = '';
$selected = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $total_budget = $_POST['total_budget'];
    $selected = isset($_POST['members']) ? $_POST['members'] : [];

    if ($name == '') {
        $errors[] = 'Project name is required.';
    }
    if ($start_date == '' || $end_date == '') {
        $errors[] = 'Start and end dates are required.';
    } elseif ($end_date < $start_date) {
        $errors[] = 'End date must be after the start date.';
    }
    if (!is_numeric($total_budget) || $total_budget < 0) {
        $errors[] = 'Total budget must be a positive number.';
    }

    if (count($errors) == 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO projects (name, description, start_date, end_date, manager_id, total_budget) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssssid', $name, $description, $start_date, $end_date, $_SESSION['user_id'], $total_budget);
        mysqli_stmt_execute($stmt);
        $project_id = mysqli_insert_id($conn);

        // the manager is always a member of their own project
        $selected[] = $_SESSION['user_id'];
        $selected = array_unique($selected);

        $stmt = mysqli_prepare($conn, "INSERT INTO project_members (project_id, user_id) VALUES (?, ?)");
        foreach ($selected as $user_id) {
            $user_id = (int)$user_id;
            mysqli_stmt_bind_param($stmt, 'ii', $project_id, $user_id);
            mysqli_stmt_execute($stmt);
        }

        set_flash('Project created.');
        header('Location: project.php?id=' . $project_id);
        exit;
    }
}

$users = mysqli_query($conn, "SELECT id, name, role FROM users WHERE id <> " . (int)$_SESSION['user_id'] . " ORDER BY name");

$page_title = 'New Project';
$active = 'projects';
include 'includes/header.php';
?>

<div class="page-head">
    <h2>New Project</h2>
    <a href="index.php" class="btn btn-outline">Back</a>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="flash flash-error">
        <?php foreach ($errors as $error) { echo e($error) . '<br>'; } ?>
    </div>
<?php } ?>

<form method="post" class="card form">
    <div class="field">
        <label for="name">Project name</label>
        <input type="text" id="name" name="name" value="<?php echo e($name); ?>" required>
    </div>
    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3"><?php echo e($description); ?></textarea>
    </div>
    <div class="row">
        <div class="field">
            <label for="start_date">Start date</label>
            <input type="date" id="start_date" name="start_date" value="<?php echo e($start_date); ?>" required>
        </div>
        <div class="field">
            <label for="end_date">End date</label>
            <input type="date" id="end_date" name="end_date" value="<?php echo e($end_date); ?>" required>
        </div>
        <div class="field">
            <label for="total_budget">Total budget (₺)</label>
            <input type="number" id="total_budget" name="total_budget" step="0.01" min="0" value="<?php echo e($total_budget); ?>" required>
        </div>
    </div>
    <div class="field">
        <label>Team members</label>
        <div class="checkbox-list">
            <?php while ($u = mysqli_fetch_assoc($users)) { ?>
                <label class="checkbox">
                    <input type="checkbox" name="members[]" value="<?php echo $u['id']; ?>" <?php echo in_array($u['id'], $selected) ? 'checked' : ''; ?>>
                    <?php echo e($u['name']); ?> <span class="muted">(<?php echo $u['role']; ?>)</span>
                </label>
            <?php } ?>
        </div>
    </div>
    <button type="submit" class="btn">Create project</button>
</form>

<?php include 'includes/footer.php'; ?>
