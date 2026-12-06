<?php
// Module 3 - sends a file to the browser (only to members of the project)
$root = '../';
require '../includes/auth.php';
require 'deliverable_functions.php';
$project = require_project($conn, $root);

$version = get_version($conn, isset($_GET['id']) ? (int)$_GET['id'] : 0, $project['id']);
$path = $version ? $upload_folder . basename($version['file_path']) : '';

if (!$version || !file_exists($path)) {
    set_flash('File not found.', 'error');
    header('Location: pending.php');
    exit;
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', basename($version['original_name'])) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
