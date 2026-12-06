<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

fwrite(STDOUT, 'Enter a new local password for the demo accounts: ');
$input = fgets(STDIN);
$password = $input === false ? '' : rtrim($input, "\r\n");
if ($password === '' || strlen($password) > 72 || strpos($password, "\0") !== false) {
    fwrite(STDERR, "Enter a password between 1 and 72 bytes with no NUL characters.\n");
    exit(1);
}

require __DIR__ . '/../includes/db.php';

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email IN (
    'ahmet@tandem.test', 'fatma@tandem.test', 'ceren@tandem.test',
    'rana@tandem.test', 'murat@tandem.test', 'deniz@tandem.test'
)");
mysqli_stmt_bind_param($stmt, 's', $hash);
mysqli_stmt_execute($stmt);

printf("Updated %d demo account(s).\n", mysqli_stmt_affected_rows($stmt));
