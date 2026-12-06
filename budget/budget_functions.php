<?php
// Module 4 - helper functions for budget pages

$receipt_folder = __DIR__ . '/../uploads/receipts/';

$expense_status = [
    'pending' => 'Waiting',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'correction' => 'Sent back',
];

function status_badge($status)
{
    global $expense_status;
    $class = 'badge-warn';
    if ($status == 'approved') {
        $class = 'badge-dark';
    } elseif ($status == 'rejected') {
        $class = 'badge-grey';
    } elseif ($status == 'correction') {
        $class = '';
    }
    return '<span class="badge ' . $class . '">' . $expense_status[$status] . '</span>';
}

// Approved spending in one category
function category_spent($conn, $category_id)
{
    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE category_id = ? AND status = 'approved'");
    mysqli_stmt_bind_param($stmt, 'i', $category_id);
    mysqli_stmt_execute($stmt);
    return (float)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
}

// One expense of the selected project
function get_expense($conn, $expense_id, $pid)
{
    $sql = "SELECT e.*, c.name AS category, c.limit_amount, u.name AS submitter
            FROM expenses e
            JOIN budget_categories c ON c.id = e.category_id
            JOIN users u ON u.id = e.user_id
            WHERE e.id = ? AND e.project_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $expense_id, $pid);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

function get_categories($conn, $pid)
{
    $stmt = mysqli_prepare($conn, "SELECT * FROM budget_categories WHERE project_id = ? ORDER BY name");
    mysqli_stmt_bind_param($stmt, 'i', $pid);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

// Saves a receipt (pdf, jpg, png - max 5 MB).
// Returns the new file name, '' when no file was chosen, or an error starting with "ERROR:"
function save_receipt($file)
{
    global $receipt_folder;

    if (!isset($file) || $file['error'] == UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($file['error'] != UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        return 'ERROR: The receipt must be smaller than 5 MB.';
    }
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'])) {
        return 'ERROR: The receipt must be a PDF, JPG or PNG file.';
    }

    $new_name = 'receipt_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $receipt_folder . $new_name)) {
        return 'ERROR: The receipt could not be saved. Check that the uploads folder is writable.';
    }
    return $new_name;
}
