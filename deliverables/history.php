<?php
// Module 3 - every version of one deliverable with who, when and the decision
$root = '../';
require '../includes/auth.php';
require 'deliverable_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$submission = get_submission($conn, isset($_GET['id']) ? (int)$_GET['id'] : 0, $pid);
if (!$submission) {
    set_flash('Deliverable not found.', 'error');
    header('Location: pending.php');
    exit;
}

$sql = "SELECT v.*, u.name AS uploader, r.name AS reviewer
        FROM submission_versions v
        JOIN users u ON u.id = v.uploaded_by
        LEFT JOIN users r ON r.id = v.reviewed_by
        WHERE v.submission_id = ?
        ORDER BY v.version_no DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $submission['id']);
mysqli_stmt_execute($stmt);
$versions = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// the newest version decides what can be done next
$latest = $versions[0];

$page_title = $submission['title'] . ' history';
$active = 'deliverables';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2><?php echo e($submission['title']); ?></h2>
        <p class="muted">
            Task: <a href="../tasks/task_detail.php?id=<?php echo $submission['task_id']; ?>"><?php echo e($submission['task_title']); ?></a>
            &middot; started by <?php echo e($submission['creator']); ?>
        </p>
    </div>
    <div>
        <?php if ($latest['decision'] == 'returned' && $submission['created_by'] == $_SESSION['user_id']) { ?>
            <a href="submit.php?submission=<?php echo $submission['id']; ?>" class="btn">Upload revision</a>
        <?php } ?>
        <a href="pending.php" class="btn btn-outline">Back</a>
    </div>
</div>

<div class="timeline">
    <?php foreach ($versions as $v) { ?>
        <div class="card version <?php echo $v['decision'] == 'approved' ? 'final' : ''; ?>">
            <div class="card-head">
                <h3>
                    Version <?php echo $v['version_no']; ?>
                    <?php if ($v['decision'] == 'approved') { ?><span class="badge badge-dark">Final file</span><?php } ?>
                </h3>
                <?php echo decision_badge($v['decision']); ?>
            </div>
            <p class="small muted">
                Uploaded by <?php echo e($v['uploader']); ?> on <?php echo date('d M Y H:i', strtotime($v['uploaded_at'])); ?>
                &middot; <a href="download.php?id=<?php echo $v['id']; ?>"><?php echo e($v['original_name']); ?></a>
            </p>
            <p><strong>Note:</strong> <?php echo e($v['note']); ?></p>

            <?php if ($v['decision'] != 'pending') { ?>
                <div class="decision">
                    <strong>Review by <?php echo e($v['reviewer']); ?></strong>
                    (<?php echo show_date($v['reviewed_at']); ?>):
                    <?php echo $v['feedback'] ? e($v['feedback']) : '<span class="muted">no comment</span>'; ?>
                </div>
            <?php } else { ?>
                <a href="review.php?id=<?php echo $v['id']; ?>" class="btn btn-small"><?php echo is_manager() ? 'Review this version' : 'Open'; ?></a>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php include '../includes/footer.php'; ?>
