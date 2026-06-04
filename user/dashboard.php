<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Dashboard</title>
    <style>
        :root {
            --forest: #123524;
            --field: #2d8a45;
            --lime: #a3d96c;
            --cream: #f7f5eb;
            --ink: #173222;
            --mist: #e8f1e7;
            --shadow: 0 18px 40px rgba(18, 53, 36, 0.14);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at top right, rgba(163, 217, 108, 0.35), transparent 28%),
                linear-gradient(135deg, #eef7ea 0%, #f6fbf3 45%, #e1f0df 100%);
            min-height: 100vh;
        }

        .wrap {
            max-width: 1180px;
            margin: 0 auto;
            padding: 36px 20px 48px;
        }

        .hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(130deg, var(--forest), #215f3e 62%, #2d8a45 100%);
            color: #fff;
            border-radius: 28px;
            padding: 36px;
            box-shadow: var(--shadow);
        }

        .hero::after {
            content: "";
            position: absolute;
            inset: auto -70px -90px auto;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(163, 217, 108, 0.22);
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.78);
            margin-bottom: 10px;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(30px, 5vw, 48px);
            line-height: 1.05;
        }

        .hero p {
            max-width: 620px;
            margin: 14px 0 0;
            font-size: 17px;
            line-height: 1.65;
            color: rgba(255,255,255,0.88);
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 24px;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 180px;
            padding: 13px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 700;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }

        .hero-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(0,0,0,0.16);
        }

        .hero-btn.primary {
            background: #fff;
            color: var(--forest);
        }

        .hero-btn.secondary {
            background: rgba(255,255,255,0.14);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.18);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-top: 28px;
        }

        .stat {
            background: rgba(255,255,255,0.13);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 18px;
            padding: 18px;
            backdrop-filter: blur(6px);
        }

        .stat strong {
            display: block;
            font-size: 28px;
            margin-bottom: 6px;
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin: 34px 0 18px;
        }

        .section-title h2 {
            margin: 0;
            font-size: 28px;
            color: var(--forest);
        }

        .section-title p {
            margin: 6px 0 0;
            color: #5d6f62;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .card {
            background: rgba(255,255,255,0.92);
            border: 1px solid rgba(18,53,36,0.06);
            border-radius: 22px;
            padding: 24px;
            box-shadow: 0 16px 36px rgba(18, 53, 36, 0.08);
        }

        .icon {
            width: 54px;
            height: 54px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            margin-bottom: 18px;
            font-size: 24px;
            background: linear-gradient(145deg, rgba(163,217,108,0.22), rgba(45,138,69,0.16));
        }

        .card h3 {
            margin: 0 0 10px;
            color: var(--forest);
            font-size: 22px;
        }

        .card p {
            margin: 0;
            color: #637768;
            line-height: 1.6;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 18px;
            padding: 11px 18px;
            border-radius: 999px;
            background: var(--field);
            color: #fff;
            text-decoration: none;
            font-weight: 700;
        }

        .btn.secondary {
            background: #4a5d53;
        }

        .notice {
            margin-top: 28px;
            background: linear-gradient(145deg, #fff8df, #fff4cf);
            border: 1px solid #f0e0a4;
            border-radius: 18px;
            padding: 18px 20px;
            color: #755a08;
        }

        @media (max-width: 720px) {
            .hero { padding: 26px; }
            .hero-actions { flex-direction: column; }
            .hero-btn { width: 100%; }
            .section-title { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <section class="hero">
        <div class="eyebrow">Smart Turf Booking</div>
        <h1>Welcome back, <?= htmlspecialchars($_SESSION['name']) ?></h1>
        <p>Book your next game in minutes, check your request status, and keep every turf plan organized from one player panel.</p>

        <div class="hero-actions">
            <a class="hero-btn primary" href="search_turf.php">Book a Turf</a>
            <a class="hero-btn secondary" href="mybookings.php">Track My Bookings</a>
        </div>

        <div class="stats">
            <div class="stat">
                <strong>Live</strong>
                <span>Real-time booking request workflow</span>
            </div>
            <div class="stat">
                <strong>24/7</strong>
                <span>Access your bookings anytime</span>
            </div>
            <div class="stat">
                <strong>Fast</strong>
                <span>Simple booking with status tracking</span>
            </div>
        </div>
    </section>

    <div class="section-title">
        <div>
            <h2>Player Panel</h2>
            <p>Everything you need to reserve a slot and manage your game schedule.</p>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="icon">⚽</div>
            <h3>Book Turf</h3>
            <p>Choose a turf, select your playing date, preferred hours, and send a booking request with clear time slots.</p>
            <a class="btn" href="search_turf.php">Start Booking</a>
        </div>

        <div class="card">
            <div class="icon">📋</div>
            <h3>My Bookings</h3>
            <p>See pending, approved, cancelled, and rejected requests in one place with payment details and time ranges.</p>
            <a class="btn" href="mybookings.php">Open Bookings</a>
        </div>

        <div class="card">
            <div class="icon">🔐</div>
            <h3>Secure Logout</h3>
            <p>End your session safely when you are done, especially on shared devices or public systems.</p>
            <a class="btn secondary" href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="notice">
        Tip: After sending a booking request, watch your booking status. The manager must approve it before final confirmation.
    </div>
</div>
</body>
</html>