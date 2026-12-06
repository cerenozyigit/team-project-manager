<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

// already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($email == '' || $password == '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Wrong email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo e($site_name); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">

<div class="login-box">
    <h1 class="login-logo"><?php echo e($site_name); ?></h1>
    <p class="muted">Plan, track and finish team projects together.</p>

    <?php if ($error != '') { ?>
        <div class="flash flash-error"><?php echo e($error); ?></div>
    <?php } ?>

    <form method="post" id="login-form">
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password">
        </div>
        <p class="form-error" id="login-error"></p>
        <button type="submit" class="btn btn-block">Log in</button>
    </form>

    <p class="small muted">Sample accounts: ahmet@tandem.test and ceren@tandem.test. Set a local demo password using the installation guide.</p>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    // simple check before sending the form
    $('#login-form').on('submit', function () {
        if ($('#email').val() == '' || $('#password').val() == '') {
            $('#login-error').text('Please fill in both fields.');
            return false;
        }
    });
</script>
</body>
</html>
