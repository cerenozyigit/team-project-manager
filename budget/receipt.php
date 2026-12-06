<?php
// Module 4 - shows a receipt to members of the project
$root = '../';
require '../includes/auth.php';
require 'budget_functions.php';
$project = require_project($conn, $root);

$expense = get_expense($conn, isset($_GET['id']) ? (int)$_GET['id'] : 0, $project['id']);
$path = ($expense && $expense['receipt_path']) ? $receipt_folder . basename($expense['receipt_path']) : '';

if ($path == '' || !file_exists($path)) {
    set_flash('Receipt not found.', 'error');
    header('Location: overview.php');
    exit;
}

// pictures and PDFs open in the browser
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

header('Content-Type: ' . $types[$extension]);
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
