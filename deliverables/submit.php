<?php
// Module 3 - send a file for review (new deliverable or a revised version)
$root = '../';
require '../includes/auth.php';
require 'deliverable_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

// revision mode: ?submission=ID
$submission = null;
if (isset($_GET['submission'])) {
    $submission = get_submission($conn, (int)$_GET['submission'], $pid);
    if (!$submission) {
        set_flash('Deliverable not found.', 'error');
        header('Location: pending.php');
        exit;
    }

    // a new version is only possible after the last one was returned
    $stmt = mysqli_prepare($conn, "SELECT decision FROM submission_versions WHERE submission_id = ? AND version_no = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $submission['id'], $submission['last_version']);
    mysqli_stmt_execute($stmt);
    $last_decision = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['decision'];

    if ($last_decision != 'returned' || $submission['created_by'] != $_SESSION['user_id']) {
        set_flash('You can upload a new version only when your file was returned.', 'error');
        header('Location: history.php?id=' . $submission['id']);
        exit;
    }
}

$errors = [];
$task_id = isset($_GET['task']) ? (int)$_GET['task'] : 0;
$title = '';
$note = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $note = trim($_POST['note']);

    if (!$submission) {
        $task_id = (int)$_POST['task_id'];
        $title = trim($_POST['title']);

        // task must be in this project
        $stmt = mysqli_prepare($conn, "SELECT id FROM tasks WHERE id = ? AND project_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $task_id, $pid);
        mysqli_stmt_execute($stmt);
        if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors[] = 'Please choose a task.';
        }
        if ($title == '') {
            $errors[] = 'Please give the file a title.';
        }
    }
    if ($note == '') {
        $errors[] = 'Please write a short note for the reviewer.';
    }

    if (count($errors) == 0) {
        $saved = save_upload($_FILES['file']);
        if (substr($saved, 0, 6) == 'ERROR:') {
            $errors[] = substr($saved, 7);
        }
    }

    if (count($errors) == 0) {
        if ($submission) {
            $submission_id = $submission['id'];
            $version_no = $submission['last_version'] + 1;
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO submissions (task_id, title, created_by) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'isi', $task_id, $title, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            $submission_id = mysqli_insert_id($conn);
            $version_no = 1;
        }

        $original_name = basename($_FILES['file']['name']);
        $sql = "INSERT INTO submission_versions (submission_id, version_no, file_path, original_name, note, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iisssi', $submission_id, $version_no, $saved, $original_name, $note, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);

        set_flash('Version ' . $version_no . ' was sent for review.');
        header('Location: history.php?id=' . $submission_id);
        exit;
    }
}

// tasks for the select box (my tasks first)
$sql = "SELECT t.id, t.title, u.name AS assignee FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE t.project_id = ?
        ORDER BY t.assigned_to = ? DESC, t.title";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $pid, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$tasks = mysqli_stmt_get_result($stmt);

$page_title = $submission ? 'Upload Revision' : 'Submit a File';
$active = 'deliverables';
include '../includes/header.php';
?>

<div class="page-head">
    <h2><?php echo $page_title; ?></h2>
    <a href="<?php echo $submission ? 'history.php?id=' . $submission['id'] : 'pending.php'; ?>" class="btn btn-outline">Back</a>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="flash flash-error">
        <?php foreach ($errors as $error) { echo e($error) . '<br>'; } ?>
    </div>
<?php } ?>

<form method="post" enctype="multipart/form-data" class="card form" id="submit-form">
    <?php if ($submission) { ?>
        <p>
            <strong><?php echo e($submission['title']); ?></strong>
            <span class="muted">(task: <?php echo e($submission['task_title']); ?>)</span>
        </p>
        <p class="muted">This will be saved as <strong>version <?php echo $submission['last_version'] + 1; ?></strong>. Earlier versions and feedback stay in the history.</p>
    <?php } else { ?>
        <div class="field">
            <label for="task_id">Task</label>
            <select id="task_id" name="task_id">
                <option value="0">Choose a task</option>
                <?php while ($t = mysqli_fetch_assoc($tasks)) { ?>
                    <option value="<?php echo $t['id']; ?>" <?php echo $task_id == $t['id'] ? 'selected' : ''; ?>>
                        <?php echo e($t['title']); ?><?php echo $t['assignee'] ? ' - ' . e($t['assignee']) : ''; ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?php echo e($title); ?>" placeholder="e.g. Homepage mockup">
        </div>
    <?php } ?>

    <div class="field">
        <label for="file">File</label>
        <input type="file" id="file" name="file">
        <p class="small muted">Max 10 MB. Allowed: <?php echo implode(', ', $allowed_types); ?></p>
        <p class="form-error" id="file-error"></p>
    </div>
    <div class="field">
        <label for="note">Note for the reviewer</label>
        <textarea id="note" name="note" rows="3" placeholder="What is in this file? What did you change?"><?php echo e($note); ?></textarea>
    </div>
    <button type="submit" class="btn">Send for review</button>
</form>

<?php
$extra_js = 'deliverables.js';
include '../includes/footer.php';
?>
