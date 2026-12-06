<?php
// Module 5 - archive of published weekly reports
$root = '../';
require '../includes/auth.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$sql = "SELECT r.*, u.name AS publisher,
            (SELECT COUNT(*) FROM report_items i WHERE i.report_id = r.id AND i.type = 'completed') AS completed_count,
            (SELECT COUNT(*) FROM report_items i WHERE i.report_id = r.id AND i.type = 'overdue') AS overdue_count
        FROM reports r
        JOIN users u ON u.id = r.published_by
        WHERE r.project_id = ?
        ORDER BY r.week_start DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $pid);
mysqli_stmt_execute($stmt);
$reports = mysqli_stmt_get_result($stmt);

$page_title = 'Weekly Reports';
$active = 'reports';
include '../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Weekly Reports</h2>
        <p class="muted">What was completed, what was delayed and how spending changed, week by week.</p>
    </div>
    <?php if (is_manager()) { ?>
        <a href="create.php" class="btn">+ Prepare report</a>
    <?php } ?>
</div>

<?php if (mysqli_num_rows($reports) == 0) { ?>
    <p class="empty">No reports have been published yet.</p>
<?php } else { ?>
    <section class="card">
        <table>
            <tr>
                <th>Week</th>
                <th>Completed</th>
                <th>Delayed</th>
                <th>Spent this week</th>
                <th>Spent so far</th>
                <th style="width: 18%">Budget used</th>
                <th></th>
            </tr>
            <?php while ($r = mysqli_fetch_assoc($reports)) { ?>
                <?php $used = $project['total_budget'] > 0 ? round($r['spent_to_date'] / $project['total_budget'] * 100) : 0; ?>
                <tr>
                    <td>
                        <strong><?php echo show_date($r['week_start']); ?> - <?php echo show_date($r['week_end']); ?></strong>
                        <br><span class="small muted">by <?php echo e($r['publisher']); ?></span>
                    </td>
                    <td><?php echo $r['completed_count']; ?></td>
                    <td>
                        <?php echo $r['overdue_count']; ?>
                        <?php if ($r['overdue_count'] > 0) { ?><span class="badge badge-warn">delayed</span><?php } ?>
                    </td>
                    <td class="nowrap"><?php echo money($r['total_expense']); ?></td>
                    <td class="nowrap"><?php echo money($r['spent_to_date']); ?></td>
                    <td>
                        <div class="progress">
                            <div class="progress-bar <?php echo $used > 100 ? 'over' : ''; ?>" style="width: <?php echo min($used, 100); ?>%"></div>
                        </div>
                        <span class="small muted"><?php echo $used; ?>%</span>
                    </td>
                    <td class="actions"><a href="view.php?id=<?php echo $r['id']; ?>" class="btn btn-small btn-outline">Open</a></td>
                </tr>
            <?php } ?>
        </table>
    </section>
<?php } ?>

<?php include '../includes/footer.php'; ?>
