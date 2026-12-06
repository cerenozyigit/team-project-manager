<?php
// Module 3 - files waiting for review + list of all deliverables
$root = '../';
require '../includes/auth.php';
require 'deliverable_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

// versions waiting for a decision
$sql = "SELECT v.*, s.title, t.title AS task_title, u.name AS uploader
        FROM submission_versions v
        JOIN submissions s ON s.id = v.submission_id
        JOIN tasks t ON t.id = s.task_id
        JOIN users u ON u.id = v.uploaded_by
        WHERE t.project_id = ? AND v.decision = 'pending'
        ORDER BY v.uploaded_at";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$pending = mysqli_stmt_get_result($stmt);

// every deliverable with its latest version
$sql = "SELECT s.*, t.title AS task_title, u.name AS creator,
            v.id AS version_id, v.version_no, v.decision, v.uploaded_at
        FROM submissions s
        JOIN tasks t ON t.id = s.task_id
        JOIN users u ON u.id = s.created_by
        JOIN submission_versions v ON v.submission_id = s.id
        WHERE t.project_id = ?
          AND v.version_no = (SELECT MAX(version_no) FROM submission_versions WHERE submission_id = s.id)
        ORDER BY v.uploaded_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$all = mysqli_stmt_get_result($stmt);

$page_title = 'Deliverables';
$active = 'deliverables';
include '../includes/header.php';
?>

<div class="page-head">
    <h2>Deliverables</h2>
    <a href="submit.php" class="btn">+ Submit a file</a>
</div>

<section class="card section">
    <h3>Waiting for review (<?php echo mysqli_num_rows($pending); ?>)</h3>
    <?php if (mysqli_num_rows($pending) == 0) { ?>
        <p class="empty">No files are waiting for review.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>File</th>
                <th>Task</th>
                <th>Version</th>
                <th>Submitted by</th>
                <th>Date</th>
                <th></th>
            </tr>
            <?php while ($p = mysqli_fetch_assoc($pending)) { ?>
                <tr>
                    <td><strong><?php echo e($p['title']); ?></strong></td>
                    <td><?php echo e($p['task_title']); ?></td>
                    <td>v<?php echo $p['version_no']; ?></td>
                    <td><?php echo e($p['uploader']); ?></td>
                    <td><?php echo show_date($p['uploaded_at']); ?></td>
                    <td class="actions">
                        <a href="review.php?id=<?php echo $p['id']; ?>" class="btn btn-small"><?php echo is_manager() ? 'Review' : 'Open'; ?></a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</section>

<section class="card section">
    <div class="card-head">
        <h3>All deliverables</h3>
        <div class="status-filter">
            <button type="button" class="btn btn-small" data-status="all">All</button>
            <button type="button" class="btn btn-small btn-outline" data-status="pending">Waiting</button>
            <button type="button" class="btn btn-small btn-outline" data-status="returned">Returned</button>
            <button type="button" class="btn btn-small btn-outline" data-status="approved">Approved</button>
        </div>
    </div>
    <?php if (mysqli_num_rows($all) == 0) { ?>
        <p class="empty">Nothing has been submitted yet.</p>
    <?php } else { ?>
        <table id="deliverables-table">
            <tr>
                <th>File</th>
                <th>Task</th>
                <th>Created by</th>
                <th>Latest version</th>
                <th>Status</th>
                <th></th>
            </tr>
            <?php while ($s = mysqli_fetch_assoc($all)) { ?>
                <tr data-status="<?php echo $s['decision']; ?>">
                    <td><strong><?php echo e($s['title']); ?></strong></td>
                    <td><?php echo e($s['task_title']); ?></td>
                    <td><?php echo e($s['creator']); ?></td>
                    <td>v<?php echo $s['version_no']; ?> &middot; <?php echo show_date($s['uploaded_at']); ?></td>
                    <td><?php echo decision_badge($s['decision']); ?></td>
                    <td class="actions">
                        <a href="history.php?id=<?php echo $s['id']; ?>" class="btn btn-small btn-outline">History</a>
                        <?php if ($s['decision'] == 'returned' && $s['created_by'] == $_SESSION['user_id']) { ?>
                            <a href="submit.php?submission=<?php echo $s['id']; ?>" class="btn btn-small">Upload revision</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</section>

<?php
$extra_js = 'deliverables.js';
include '../includes/footer.php';
?>
