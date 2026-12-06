<?php
// Module 1 - Project planning: phases and milestones
$root = '../';
require '../includes/auth.php';
$project = require_project($conn, $root);
$pid = $project['id'];
$plan_approved = $project['plan_approved'] == 1;

// ---------- Manager actions ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_manager($root);
    $action = $_POST['action'];

    if ($action == 'add_phase') {
        $name = trim($_POST['name']);
        if ($name == '') {
            set_flash('Phase name is required.', 'error');
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO phases (project_id, name) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'is', $pid, $name);
            mysqli_stmt_execute($stmt);
            set_flash('Phase added.');
        }
    }

    if ($action == 'add_milestone') {
        $phase_id = (int)$_POST['phase_id'];
        $title = trim($_POST['title']);
        $target_date = $_POST['target_date'];

        // make sure the phase belongs to this project
        $stmt = mysqli_prepare($conn, "SELECT id FROM phases WHERE id = ? AND project_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $phase_id, $pid);
        mysqli_stmt_execute($stmt);
        $phase = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$phase || $title == '' || $target_date == '') {
            set_flash('Please fill in all milestone fields.', 'error');
        } else {
            // after the plan is approved, a new milestone keeps its first date as original date
            $original = $plan_approved ? $target_date : null;
            $stmt = mysqli_prepare($conn, "INSERT INTO milestones (phase_id, title, original_date, target_date) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'isss', $phase_id, $title, $original, $target_date);
            mysqli_stmt_execute($stmt);
            set_flash('Milestone added.');
        }
    }

    // the queries below check the milestone through its phase, so other projects can't be changed
    if ($action == 'update_date' && !$plan_approved) {
        $milestone_id = (int)$_POST['milestone_id'];
        $target_date = $_POST['target_date'];
        if ($target_date != '') {
            $stmt = mysqli_prepare($conn, "UPDATE milestones m JOIN phases ph ON ph.id = m.phase_id
                                           SET m.target_date = ? WHERE m.id = ? AND ph.project_id = ?");
            mysqli_stmt_bind_param($stmt, 'sii', $target_date, $milestone_id, $pid);
            mysqli_stmt_execute($stmt);
            set_flash('Date updated.');
        }
    }

    if ($action == 'delete_milestone' && !$plan_approved) {
        $milestone_id = (int)$_POST['milestone_id'];
        $stmt = mysqli_prepare($conn, "DELETE m FROM milestones m JOIN phases ph ON ph.id = m.phase_id
                                       WHERE m.id = ? AND ph.project_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $milestone_id, $pid);
        mysqli_stmt_execute($stmt);
        set_flash('Milestone deleted.');
    }

    if ($action == 'toggle_done') {
        $milestone_id = (int)$_POST['milestone_id'];
        $stmt = mysqli_prepare($conn, "UPDATE milestones m JOIN phases ph ON ph.id = m.phase_id
                                       SET m.is_done = 1 - m.is_done WHERE m.id = ? AND ph.project_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $milestone_id, $pid);
        mysqli_stmt_execute($stmt);
        set_flash('Milestone status changed.');
    }

    if ($action == 'approve_plan' && !$plan_approved) {
        // save the first dates as original dates
        $stmt = mysqli_prepare($conn, "UPDATE milestones m JOIN phases ph ON ph.id = m.phase_id
                                       SET m.original_date = m.target_date WHERE ph.project_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $pid);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE projects SET plan_approved = 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $pid);
        mysqli_stmt_execute($stmt);
        set_flash('Plan approved. Original dates are saved.');
    }

    header('Location: milestones.php');
    exit;
}

// ---------- Read phases and milestones ----------
$stmt = mysqli_prepare($conn, "SELECT * FROM phases WHERE project_id = ? ORDER BY id");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$phases = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$milestone_sql = "SELECT m.*,
                    (SELECT COUNT(*) FROM date_requests r WHERE r.milestone_id = m.id AND r.status = 'pending') AS pending_requests,
                    (SELECT COUNT(*) FROM date_requests r WHERE r.milestone_id = m.id AND r.status = 'approved') AS changes
                  FROM milestones m
                  WHERE m.phase_id = ?
                  ORDER BY m.target_date";

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM date_requests r JOIN milestones m ON m.id = r.milestone_id
                               JOIN phases ph ON ph.id = m.phase_id WHERE ph.project_id = ? AND r.status = 'pending'");
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$pending_total = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$today = date('Y-m-d');

$page_title = 'Planning';
$active = 'planning';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Project Plan</h2>
        <p class="muted">
            <?php if ($plan_approved) { ?>
                <span class="badge">Plan approved</span> Date changes go through requests.
            <?php } else { ?>
                <span class="badge badge-warn">Draft plan</span> Dates can still be edited until the manager approves the plan.
            <?php } ?>
        </p>
    </div>
    <div>
        <a href="requests.php" class="btn btn-outline">Date change requests
            <?php if ($pending_total > 0) { ?><span class="badge badge-warn"><?php echo $pending_total; ?></span><?php } ?>
        </a>
    </div>
</div>

<?php if (is_manager()) { ?>
    <div class="toolbar">
        <button type="button" class="btn btn-outline toggle-form" data-target="#phase-form">+ Phase</button>
        <button type="button" class="btn btn-outline toggle-form" data-target="#milestone-form">+ Milestone</button>
        <?php if (!$plan_approved) { ?>
            <form method="post" class="inline">
                <input type="hidden" name="action" value="approve_plan">
                <button type="submit" class="btn confirm" data-message="Approve the plan? The current dates will be saved as original dates.">Approve plan</button>
            </form>
        <?php } ?>
    </div>

    <form method="post" id="phase-form" class="card form hidden-form">
        <input type="hidden" name="action" value="add_phase">
        <div class="row">
            <div class="field">
                <label for="phase-name">Phase name</label>
                <input type="text" id="phase-name" name="name" placeholder="e.g. Design">
            </div>
        </div>
        <button type="submit" class="btn">Add phase</button>
    </form>

    <form method="post" id="milestone-form" class="card form hidden-form">
        <input type="hidden" name="action" value="add_milestone">
        <div class="row">
            <div class="field">
                <label for="phase_id">Phase</label>
                <select id="phase_id" name="phase_id">
                    <?php foreach ($phases as $phase) { ?>
                        <option value="<?php echo $phase['id']; ?>"><?php echo e($phase['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="field">
                <label for="title">Milestone</label>
                <input type="text" id="title" name="title" placeholder="e.g. Site published">
            </div>
            <div class="field">
                <label for="target_date">Target date</label>
                <input type="date" id="target_date" name="target_date">
            </div>
        </div>
        <button type="submit" class="btn">Add milestone</button>
    </form>
<?php } ?>

<?php if (count($phases) == 0) { ?>
    <p class="empty">No phases yet.<?php echo is_manager() ? ' Start by adding a phase.' : ''; ?></p>
<?php } ?>

<?php foreach ($phases as $phase) { ?>
    <section class="card phase">
        <h3><?php echo e($phase['name']); ?></h3>
        <?php
        $stmt = mysqli_prepare($conn, $milestone_sql);
        mysqli_stmt_bind_param($stmt, 'i', $phase['id']);
        mysqli_stmt_execute($stmt);
        $milestones = mysqli_stmt_get_result($stmt);
        ?>

        <?php if (mysqli_num_rows($milestones) == 0) { ?>
            <p class="empty">No milestones in this phase.</p>
        <?php } else { ?>
            <table>
                <tr>
                    <th>Milestone</th>
                    <th>Original date</th>
                    <th>Current date</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                <?php while ($m = mysqli_fetch_assoc($milestones)) { ?>
                    <?php
                    // how many days the milestone moved
                    $shift = 0;
                    if ($m['original_date']) {
                        $shift = (strtotime($m['target_date']) - strtotime($m['original_date'])) / 86400;
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo e($m['title']); ?></strong>
                            <?php if ($m['changes'] > 0) { ?>
                                <br><a class="small" href="requests.php?milestone=<?php echo $m['id']; ?>">Changed <?php echo $m['changes']; ?> time(s)</a>
                            <?php } ?>
                        </td>
                        <td><?php echo show_date($m['original_date']); ?></td>
                        <td>
                            <?php if (is_manager() && !$plan_approved) { ?>
                                <form method="post" class="inline">
                                    <input type="hidden" name="action" value="update_date">
                                    <input type="hidden" name="milestone_id" value="<?php echo $m['id']; ?>">
                                    <input type="date" name="target_date" value="<?php echo $m['target_date']; ?>" class="date-small">
                                    <button type="submit" class="btn btn-small btn-outline">Save</button>
                                </form>
                            <?php } else { ?>
                                <?php echo show_date($m['target_date']); ?>
                                <?php if ($shift > 0) { ?>
                                    <span class="badge badge-warn">+<?php echo $shift; ?> days</span>
                                <?php } elseif ($shift < 0) { ?>
                                    <span class="badge"><?php echo $shift; ?> days</span>
                                <?php } ?>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($m['is_done']) { ?>
                                <span class="badge badge-dark">Done</span>
                            <?php } elseif ($m['target_date'] < $today) { ?>
                                <span class="badge badge-warn">Late</span>
                            <?php } else { ?>
                                <span class="badge">Open</span>
                            <?php } ?>
                            <?php if ($m['pending_requests'] > 0) { ?>
                                <span class="badge badge-warn">Change requested</span>
                            <?php } ?>
                        </td>
                        <td class="actions">
                            <?php if ($plan_approved && !$m['is_done'] && $m['pending_requests'] == 0) { ?>
                                <a href="request_date.php?milestone=<?php echo $m['id']; ?>" class="btn btn-small btn-outline">Request new date</a>
                            <?php } ?>
                            <?php if (is_manager()) { ?>
                                <form method="post" class="inline">
                                    <input type="hidden" name="action" value="toggle_done">
                                    <input type="hidden" name="milestone_id" value="<?php echo $m['id']; ?>">
                                    <button type="submit" class="btn btn-small btn-outline"><?php echo $m['is_done'] ? 'Reopen' : 'Mark done'; ?></button>
                                </form>
                                <?php if (!$plan_approved) { ?>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="action" value="delete_milestone">
                                        <input type="hidden" name="milestone_id" value="<?php echo $m['id']; ?>">
                                        <button type="submit" class="btn btn-small btn-outline confirm" data-message="Delete this milestone?">Delete</button>
                                    </form>
                                <?php } ?>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </section>
<?php } ?>

<?php
$extra_js = 'planning.js';
include '../includes/footer.php';
?>
