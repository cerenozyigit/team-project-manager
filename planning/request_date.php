<?php
// Module 1 - a team member proposes a new date for a milestone
$root = '../';
require '../includes/auth.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$milestone_id = isset($_GET['milestone']) ? (int)$_GET['milestone'] : 0;

// milestone must belong to the selected project
$sql = "SELECT m.*, ph.name AS phase_name
        FROM milestones m
        JOIN phases ph ON ph.id = m.phase_id
        WHERE m.id = ? AND ph.project_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $milestone_id, $pid);
mysqli_stmt_execute($stmt);
$milestone = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$milestone) {
    set_flash('Milestone not found.', 'error');
    header('Location: milestones.php');
    exit;
}

// only one open request per milestone
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM date_requests WHERE milestone_id = ? AND status = 'pending'");
mysqli_stmt_bind_param($stmt, 'i', $milestone_id);
mysqli_stmt_execute($stmt);
$has_pending = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] > 0;

if ($has_pending || $project['plan_approved'] == 0) {
    set_flash('A new request can not be sent for this milestone right now.', 'error');
    header('Location: milestones.php');
    exit;
}

$errors = [];
$new_date = '';
$reason = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_date = $_POST['new_date'];
    $reason = trim($_POST['reason']);

    if ($new_date == '') {
        $errors[] = 'Please choose a new date.';
    } elseif ($new_date == $milestone['target_date']) {
        $errors[] = 'The new date is the same as the current date.';
    }
    if (strlen($reason) < 10) {
        $errors[] = 'Please explain the reason (at least 10 characters).';
    }

    if (count($errors) == 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO date_requests (milestone_id, user_id, old_date, new_date, reason) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iisss', $milestone_id, $_SESSION['user_id'], $milestone['target_date'], $new_date, $reason);
        mysqli_stmt_execute($stmt);

        set_flash('Your request was sent to the project manager.');
        header('Location: requests.php');
        exit;
    }
}

$page_title = 'Request New Date';
$active = 'planning';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>Request a New Date</h2>
    <a href="milestones.php" class="btn btn-outline">Back to plan</a>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="flash flash-error">
        <?php foreach ($errors as $error) { echo e($error) . '<br>'; } ?>
    </div>
<?php } ?>

<form method="post" class="card form" id="request-form">
    <p>
        <strong><?php echo e($milestone['title']); ?></strong>
        <span class="muted">(<?php echo e($milestone['phase_name']); ?>)</span>
    </p>
    <p class="muted">
        Original date: <?php echo show_date($milestone['original_date']); ?> &middot;
        Current date: <strong><?php echo show_date($milestone['target_date']); ?></strong>
    </p>

    <div class="field">
        <label for="new_date">New date</label>
        <input type="date" id="new_date" name="new_date" value="<?php echo e($new_date); ?>" data-current="<?php echo $milestone['target_date']; ?>">
        <p class="small muted" id="date-diff"></p>
    </div>
    <div class="field">
        <label for="reason">Reason for the change</label>
        <textarea id="reason" name="reason" rows="4"><?php echo e($reason); ?></textarea>
    </div>
    <button type="submit" class="btn">Send request</button>
</form>

<?php
$extra_js = 'planning.js';
include '../includes/footer.php';
?>
