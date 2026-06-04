<?php
session_start();

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'manager') {
        header('Location: manager/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Single Turf Booking System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(rgba(7, 33, 18, 0.72), rgba(7, 33, 18, 0.72)),
                url("https://images.unsplash.com/photo-1508098682722-e99c43a406b2");
            background-size: cover;
            background-position: center;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            width: min(480px, 100%);
            background: #ffffff;
            padding: 36px;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
        }

        h1 {
            color: #1b5e20;
            margin-bottom: 12px;
            font-size: 32px;
        }

        p {
            color: #4f4f4f;
            margin-bottom: 24px;
            line-height: 1.6;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            margin: 12px 0;
            text-decoration: none;
            font-size: 16px;
            font-weight: 700;
            border-radius: 10px;
            color: #fff;
            transition: background 0.2s ease-in-out, transform 0.2s ease-in-out;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .register {
            background: #2e7d32;
        }

        .register:hover {
            background: #1b5e20;
        }

        .login {
            background: #388e3c;
        }

        .login:hover {
            background: #2c6c30;
        }

        .footer-text {
            margin-top: 16px;
            font-size: 13px;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Smart Turf Booking</h1>
        <p>Book your turf online, see live slot availability, and let the owner manage schedules and payments in one place.</p>
        <a href="user/register.php" class="btn register">Register</a>
        <a href="user/login.php" class="btn login">Login</a>
        <div class="footer-text">Single turf booking system for players and managers</div>
    </div>
</body>
</html>
