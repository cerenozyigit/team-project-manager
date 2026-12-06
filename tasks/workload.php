<?php
// Module 2 - returns a person's weekly hours as JSON (used by tasks.js with $.getJSON)
$root = '../';
require '../includes/auth.php';
require 'task_functions.php';
$project = require_project($conn, $root);
$pid = $project['id'];

$user_id = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$date = isset($_GET['date']) ? $_GET['date'] : '';
$task_id = isset($_GET['task']) ? (int)$_GET['task'] : 0;

$data = ['ok' => false];

if ($user_id > 0 && $date != '') {
    $data['ok'] = true;
    $data['hours'] = week_hours($conn, $pid, $user_id, $date, $task_id);
    $data['capacity'] = get_capacity($conn, $pid, $user_id);
    $data['week'] = show_date(week_start($date));
}

header('Content-Type: application/json');
echo json_encode($data);
