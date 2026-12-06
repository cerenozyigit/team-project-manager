<?php
// Needs: $root, $page_title. Optional: $project (shows module menu), $active (menu item to highlight)
if (!isset($active)) {
    $active = '';
}
$menu = [
    'home'         => ['Overview', 'project.php'],
    'planning'     => ['Planning', 'planning/milestones.php'],
    'tasks'        => ['Tasks', 'tasks/board.php'],
    'deliverables' => ['Deliverables', 'deliverables/pending.php'],
    'budget'       => ['Budget', 'budget/overview.php'],
    'reports'      => ['Reports', 'reports/archive.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> - <?php echo e($site_name); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $root; ?>css/style.css">
</head>
<body>

<header class="navbar">
    <div class="nav-inner">
        <a class="logo" href="<?php echo $root; ?>index.php"><?php echo e($site_name); ?></a>
        <button class="menu-toggle" type="button">Menu</button>

        <nav class="nav-links">
            <a href="<?php echo $root; ?>index.php" class="<?php echo $active == 'projects' ? 'active' : ''; ?>">My Projects</a>
            <?php if (isset($project)) { ?>
                <span class="nav-project"><?php echo e($project['name']); ?></span>
                <?php foreach ($menu as $key => $item) { ?>
                    <a href="<?php echo $root . $item[1]; ?>" class="<?php echo $active == $key ? 'active' : ''; ?>"><?php echo $item[0]; ?></a>
                <?php } ?>
            <?php } ?>
        </nav>

        <div class="nav-user">
            <span><?php echo e($_SESSION['name']); ?></span>
            <span class="role"><?php echo is_manager() ? 'Manager' : 'Member'; ?></span>
            <a href="<?php echo $root; ?>logout.php">Logout</a>
        </div>
    </div>
</header>

<main class="container">
<?php if (isset($_SESSION['flash'])) { ?>
    <div class="flash flash-<?php echo $_SESSION['flash_type']; ?>"><?php echo e($_SESSION['flash']); ?></div>
    <?php unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
<?php } ?>
