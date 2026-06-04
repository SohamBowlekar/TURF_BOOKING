<?php
include '../db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'manager' ? '../manager/dashboard.php' : 'dashboard.php'));
    exit;
}

$message = '';
$messageType = 'error';

if (isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '' || !in_array($role, ['user', 'manager'], true)) {
        $message = 'Please fill all fields correctly.';
    } elseif (strlen($password) < 6) {
        $message = 'Password must be at least 6 characters.';
    } elseif (mongo_find_one('users', ['email' => $email])) {
        $message = 'This email is already registered. Please login instead.';
    } else {
        try {
            mongo_insert('users', [
                'name' => $name,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
            ], 'id');

            header('Location: login.php?registered=1');
            exit;
        } catch (Throwable $exception) {
            $message = 'Registration failed. Check MongoDB connection and collection/index setup. Error: ' . $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="register.css">
</head>
<body>
<div class="card">
    <h2>Create Account</h2>
    <p class="sub">Register as a player or turf manager.</p>

    <?php if ($message !== ''): ?>
        <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Name</label>
        <input type="text" name="name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" minlength="6" required>

        <label>Role</label>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="user">Player</option>
            <option value="manager">Manager</option>
        </select>

        <button type="submit" name="register">Register</button>
    </form>

    <div class="links">
        <a href="login.php">Already have an account? Login</a>
        <a href="../index.php">Back to Home</a>
    </div>
</div>
</body>
</html>