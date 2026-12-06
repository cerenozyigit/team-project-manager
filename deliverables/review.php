<?php
// Module 3 - open one version of a file and approve it or return it with comments
$root = '../';
require '../includes/auth.php';
require 'deliverable_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$version_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$version = get_version($conn, $version_id, $pid);
if (!$version) {
    set_flash('File not found.', 'error');
    header('Location: pending.php');
    exit;
}

// ---------- Decision (manager) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_manager($root);
    $decision = $_POST['decision'];
    $feedback = trim($_POST['feedback']);

    if ($version['decision'] != 'pending') {
        set_flash('This version has already been reviewed.', 'error');
    } elseif ($decision != 'approved' && $decision != 'returned') {
        set_flash('Unknown decision.', 'error');
    } elseif ($decision == 'returned' && $feedback == '') {
        set_flash('Please explain what needs to change.', 'error');
    } else {
        $sql = "UPDATE submission_versions SET decision = ?, feedback = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssii', $decision, $feedback, $_SESSION['user_id'], $version_id);
        mysqli_stmt_execute($stmt);
        set_flash($decision == 'approved' ? 'Version approved.' : 'File returned with comments.');
        header('Location: history.php?id=' . $version['submission_id']);
        exit;
    }
    header('Location: review.php?id=' . $version_id);
    exit;
}

// earlier versions of the same file
$sql = "SELECT v.*, r.name AS reviewer FROM submission_versions v
        LEFT JOIN users r ON r.id = v.reviewed_by
        WHERE v.submission_id = ? AND v.version_no < ?
        ORDER BY v.version_no DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $version['submission_id'], $version['version_no']);
mysqli_stmt_execute($stmt);
$earlier = mysqli_stmt_get_result($stmt);

$page_title = 'Review ' . $version['title'];
$active = 'deliverables';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2><?php echo e($version['title']); ?> <span class="muted">v<?php echo $version['version_no']; ?></span></h2>
        <p class="muted">Task: <a href="../tasks/task_detail.php?id=<?php echo $version['task_id']; ?>"><?php echo e($version['task_title']); ?></a></p>
    </div>
    <a href="history.php?id=<?php echo $version['submission_id']; ?>" class="btn btn-outline">Full history</a>
</div>

<div class="detail-layout">
    <div>
        <section class="card">
            <div class="card-head">
                <h3>Submitted file</h3>
                <?php echo decision_badge($version['decision']); ?>
            </div>
            <p>
                <a href="download.php?id=<?php echo $version['id']; ?>" class="btn btn-outline">Download <?php echo e($version['original_name']); ?></a>
            </p>
            <ul class="meta">
                <li><strong>Submitted by:</strong> <?php echo e($version['uploader']); ?></li>
                <li><strong>Uploaded:</strong> <?php echo date('d M Y H:i', strtotime($version['uploaded_at'])); ?></li>
            </ul>
            <p><strong>Note:</strong> <?php echo nl2br(e($version['note'])); ?></p>

            <?php if ($version['decision'] != 'pending') { ?>
                <div class="decision">
                    <strong><?php echo $decision_names[$version['decision']]; ?></strong>
                    by <?php echo e($version['reviewer']); ?> on <?php echo show_date($version['reviewed_at']); ?>
                    <?php if ($version['feedback']) { ?>
                        <p><?php echo nl2br(e($version['feedback'])); ?></p>
                    <?php } ?>
                </div>
            <?php } elseif (is_manager()) { ?>
                <form method="post" class="review-form">
                    <div class="field">
                        <label for="feedback">Feedback</label>
                        <textarea id="feedback" name="feedback" rows="4" placeholder="Required when returning the file"></textarea>
                    </div>
                    <button type="submit" name="decision" value="approved" class="btn">Approve this version</button>
                    <button type="submit" name="decision" value="returned" class="btn btn-outline">Return with comments</button>
                </form>
            <?php } else { ?>
                <p class="small muted">The project manager will review this file.</p>
            <?php } ?>
        </section>
    </div>

    <div>
        <section class="card">
            <h3>Earlier versions</h3>
            <?php if (mysqli_num_rows($earlier) == 0) { ?>
                <p class="empty">This is the first version.</p>
            <?php } ?>
            <?php while ($old = mysqli_fetch_assoc($earlier)) { ?>
                <div class="blocker">
                    <p>
                        <strong>v<?php echo $old['version_no']; ?></strong>
                        <?php echo decision_badge($old['decision']); ?>
                        <a class="small" href="download.php?id=<?php echo $old['id']; ?>">Download</a>
                    </p>
                    <?php if ($old['feedback']) { ?>
                        <p class="small"><strong><?php echo e($old['reviewer']); ?>:</strong> <?php echo e($old['feedback']); ?></p>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    </div>
</div>

<?php
$extra_js = 'deliverables.js';
include '../includes/footer.php';
?>
