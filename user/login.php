<?php
include '../db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php'));
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $user = mongo_find_one('users', ['email' => $email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];

        header('Location: ' . ($user['role'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php'));
        exit;
    }

    $error = 'Invalid email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
<div class="login-box">
    <h2>Turf Booking Login</h2>
    <p class="sub">Use your registered account to continue.</p>

    <?php if (isset($_GET['registered'])): ?>
        <div class="message success">Registration successful. Please login with your new account.</div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit" name="login">Login</button>
    </form>

    <div class="links">
        <a href="register.php">Create account</a>
        <a href="../index.php">Back to Home</a>
    </div>
</div>
</body>
</html>
