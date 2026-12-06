<?php
$root = '';
require 'includes/auth.php';

// leaving a project
unset($_SESSION['project_id']);

$sql = "SELECT p.*, u.name AS manager_name,
            (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS member_count,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status <> 'completed') AS open_tasks
        FROM projects p
        JOIN project_members m ON m.project_id = p.id
        JOIN users u ON u.id = p.manager_id
        WHERE m.user_id = ?
        ORDER BY p.start_date DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$projects = mysqli_stmt_get_result($stmt);

$page_title = 'My Projects';
$active = 'projects';
include 'includes/header.php';
?>

<section class="hero">
    <h1>Welcome to <?php echo e($site_name); ?></h1>
    <p>Hello <?php echo e($_SESSION['name']); ?>. Choose a project to see its milestones, tasks, files, budget and reports.</p>
</section>

<div class="page-head">
    <h2>My Projects</h2>
    <?php if (is_manager()) { ?>
        <a href="project_new.php" class="btn">+ New project</a>
    <?php } ?>
</div>

<?php if (mysqli_num_rows($projects) == 0) { ?>
    <p class="empty">You are not a member of any project yet.</p>
<?php } else { ?>
    <div class="grid">
        <?php while ($p = mysqli_fetch_assoc($projects)) { ?>
            <a class="card project-card" href="project.php?id=<?php echo $p['id']; ?>">
                <h3><?php echo e($p['name']); ?></h3>
                <p class="muted"><?php echo e($p['description']); ?></p>
                <ul class="meta">
                    <li><strong>Manager:</strong> <?php echo e($p['manager_name']); ?></li>
                    <li><strong>Dates:</strong> <?php echo show_date($p['start_date']); ?> - <?php echo show_date($p['end_date']); ?></li>
                    <li><strong>Members:</strong> <?php echo $p['member_count']; ?> &middot; <strong>Open tasks:</strong> <?php echo $p['open_tasks']; ?></li>
                </ul>
            </a>
        <?php } ?>
    </div>
<?php } ?>

<?php include 'includes/footer.php'; ?>
