<?php
// Module 3 - helper functions for deliverables

$upload_folder = __DIR__ . '/../uploads/files/';
$allowed_types = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'zip', 'txt'];
$max_size = 10 * 1024 * 1024; // 10 MB

$decision_names = [
    'pending' => 'Waiting for review',
    'approved' => 'Approved',
    'returned' => 'Returned',
];

// One submission of the selected project, with its latest version
function get_submission($conn, $submission_id, $pid)
{
    $sql = "SELECT s.*, t.title AS task_title, t.id AS task_id, u.name AS creator,
                (SELECT MAX(version_no) FROM submission_versions WHERE submission_id = s.id) AS last_version
            FROM submissions s
            JOIN tasks t ON t.id = s.task_id
            JOIN users u ON u.id = s.created_by
            WHERE s.id = ? AND t.project_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $submission_id, $pid);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// One version of a submission of the selected project
function get_version($conn, $version_id, $pid)
{
    $sql = "SELECT v.*, s.title, s.task_id, s.created_by, t.title AS task_title,
                u.name AS uploader, r.name AS reviewer
            FROM submission_versions v
            JOIN submissions s ON s.id = v.submission_id
            JOIN tasks t ON t.id = s.task_id
            JOIN users u ON u.id = v.uploaded_by
            LEFT JOIN users r ON r.id = v.reviewed_by
            WHERE v.id = ? AND t.project_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $version_id, $pid);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Checks the uploaded file and moves it into uploads/files.
// Returns the new file name, or an error message starting with "ERROR:"
function save_upload($file)
{
    global $upload_folder, $allowed_types, $max_size;

    if (!isset($file) || $file['error'] == UPLOAD_ERR_NO_FILE) {
        return 'ERROR: Please choose a file.';
    }
    if ($file['error'] != UPLOAD_ERR_OK) {
        return 'ERROR: The file could not be uploaded. It may be too big.';
    }
    if ($file['size'] > $max_size) {
        return 'ERROR: The file must be smaller than 10 MB.';
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_types)) {
        return 'ERROR: This file type is not allowed. Allowed: ' . implode(', ', $allowed_types);
    }

    // new name so files never overwrite each other
    $new_name = 'file_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $upload_folder . $new_name)) {
        return 'ERROR: The file could not be saved. Check that the uploads folder is writable.';
    }
    return $new_name;
}

function decision_badge($decision)
{
    global $decision_names;
    $class = 'badge-warn';
    if ($decision == 'approved') {
        $class = 'badge-dark';
    } elseif ($decision == 'returned') {
        $class = 'badge-grey';
    }
    return '<span class="badge ' . $class . '">' . $decision_names[$decision] . '</span>';
}
