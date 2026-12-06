<?php
// Module 1 - date change requests and schedule history
$root = '../';
require '../includes/auth.php';
$project = require_project($conn, $root);
$pid = $project['id'];

// ---------- Manager decision ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_manager($root);
    $request_id = (int)$_POST['request_id'];
    $decision = $_POST['decision'];
    $note = trim($_POST['manager_note']);

    $sql = "SELECT r.* FROM date_requests r
            JOIN milestones m ON m.id = r.milestone_id
            JOIN phases ph ON ph.id = m.phase_id
            WHERE r.id = ? AND ph.project_id = ? AND r.status = 'pending'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $request_id, $pid);
    mysqli_stmt_execute($stmt);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$request || ($decision != 'approved' && $decision != 'rejected')) {
        set_flash('This request can not be changed.', 'error');
    } elseif ($decision == 'rejected' && $note == '') {
        set_flash('Please write a note when you reject a request.', 'error');
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE date_requests SET status = ?, manager_note = ?, decided_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ssi', $decision, $note, $request_id);
        mysqli_stmt_execute($stmt);

        // approval moves the milestone to the new date
        if ($decision == 'approved') {
            $stmt = mysqli_prepare($conn, "UPDATE milestones SET target_date = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $request['new_date'], $request['milestone_id']);
            mysqli_stmt_execute($stmt);
            set_flash('Request approved. The milestone date was updated.');
        } else {
            set_flash('Request rejected.');
        }
    }

    header('Location: requests.php');
    exit;
}

// ---------- Filters ----------
$status = isset($_GET['status']) ? $_GET['status'] : '';
$milestone_id = isset($_GET['milestone']) ? (int)$_GET['milestone'] : 0;

$sql = "SELECT r.*, m.title AS milestone, m.original_date, ph.name AS phase_name, u.name AS requester
        FROM date_requests r
        JOIN milestones m ON m.id = r.milestone_id
        JOIN phases ph ON ph.id = m.phase_id
        JOIN users u ON u.id = r.user_id
        WHERE ph.project_id = ?";
$types = 'i';
$params = [$pid];

if ($status == 'pending' || $status == 'approved' || $status == 'rejected') {
    $sql .= " AND r.status = ?";
    $types .= 's';
    $params[] = $status;
}
if ($milestone_id > 0) {
    $sql .= " AND r.milestone_id = ?";
    $types .= 'i';
    $params[] = $milestone_id;
}
$sql .= " ORDER BY r.status = 'pending' DESC, r.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$requests = mysqli_stmt_get_result($stmt);

$page_title = 'Date Requests';
$active = 'planning';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Date Change Requests</h2>
        <p class="muted">Every requested change stays here, so the team can see how the schedule moved.</p>
    </div>
    <a href="milestones.php" class="btn btn-outline">Back to plan</a>
</div>

<form method="get" class="filters">
    <label for="status">Status</label>
    <select id="status" name="status" onchange="this.form.submit()">
        <option value="">All</option>
        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
        <option value="approved" <?php echo $status == 'approved' ? 'selected' : ''; ?>>Approved</option>
        <option value="rejected" <?php echo $status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
    </select>
    <?php if ($milestone_id > 0) { ?>
        <input type="hidden" name="milestone" value="<?php echo $milestone_id; ?>">
        <a href="requests.php" class="small">Show all milestones</a>
    <?php } ?>
</form>

<?php if (mysqli_num_rows($requests) == 0) { ?>
    <p class="empty">No requests found.</p>
<?php } ?>

<?php while ($r = mysqli_fetch_assoc($requests)) { ?>
    <div class="card request">
        <div class="card-head">
            <div>
                <strong><?php echo e($r['milestone']); ?></strong>
                <span class="muted small">(<?php echo e($r['phase_name']); ?>)</span>
            </div>
            <?php if ($r['status'] == 'pending') { ?>
                <span class="badge badge-warn">Pending</span>
            <?php } elseif ($r['status'] == 'approved') { ?>
                <span class="badge">Approved</span>
            <?php } else { ?>
                <span class="badge badge-grey">Rejected</span>
            <?php } ?>
        </div>

        <p class="dates">
            <?php echo show_date($r['old_date']); ?> &rarr; <strong><?php echo show_date($r['new_date']); ?></strong>
            <span class="muted small">(original plan: <?php echo show_date($r['original_date']); ?>)</span>
        </p>
        <p><strong>Reason:</strong> <?php echo e($r['reason']); ?></p>
        <p class="small muted">Requested by <?php echo e($r['requester']); ?> on <?php echo show_date($r['created_at']); ?></p>

        <?php if ($r['status'] != 'pending') { ?>
            <p class="decision">
                <strong>Manager's decision</strong> (<?php echo show_date($r['decided_at']); ?>):
                <?php echo $r['manager_note'] ? e($r['manager_note']) : '<span class="muted">no note</span>'; ?>
            </p>
        <?php } elseif (is_manager()) { ?>
            <form method="post" class="decision-form">
                <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                <div class="field">
                    <label for="note-<?php echo $r['id']; ?>">Note to the team</label>
                    <textarea id="note-<?php echo $r['id']; ?>" name="manager_note" rows="2" placeholder="Required when rejecting"></textarea>
                </div>
                <button type="submit" name="decision" value="approved" class="btn">Approve</button>
                <button type="submit" name="decision" value="rejected" class="btn btn-outline">Reject</button>
            </form>
        <?php } ?>
    </div>
<?php } ?>

<?php
$extra_js = 'planning.js';
include '../includes/footer.php';
?>
