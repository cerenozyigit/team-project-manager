<?php
// Include this at the top of every page that needs login.
// Set $root before including it ('' for main folder, '../' for module folders).
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $root . 'login.php');
    exit;
}
