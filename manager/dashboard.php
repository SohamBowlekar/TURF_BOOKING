<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../user/login.php');
    exit;
}

$managerId = (int) $_SESSION['user_id'];
$managerTurfs = mongo_find('turfs', ['manager_id' => $managerId]);
$turfIds = array_map(static fn(array $turf): int => (int) $turf['turf_id'], $managerTurfs);

$totalTurfs = count($managerTurfs);
$totalSlots = $turfIds ? count(mongo_find('time_slots', ['turf_id' => ['$in' => $turfIds]])) : 0;
$bookings = $turfIds ? mongo_find('bookings', ['turf_id' => ['$in' => $turfIds]]) : [];
$totalBookings = count($bookings);

$totalEarnings = 0.0;
foreach ($bookings as $booking) {
    if (in_array($booking['status'], ['approved', 'booked'], true)) {
        $totalEarnings += (float) $booking['total_price'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="manager.css">
</head>
<body>
<div class="container">
    <div class="sidebar">
        <h2 class="logo">Turf Booking</h2>
        <ul>
            <li class="active">Dashboard</li>
            <li><a href="add_turf.php">Add Turf</a></li>
            <li><a href="manage_slots.php">Manage Slots</a></li>
            <li><a href="block_dates.php">Block Dates</a></li>
            <li><a href="view_bookings.php">View Bookings</a></li>
            <li><a href="payments.php">Payments</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Welcome, <?= htmlspecialchars($_SESSION['name']) ?></h1>
        <p class="sub">Manage your single turf, slots, bookings, and payments.</p>

        <div class="cards">
            <div class="card green">
                <h3>Total Turfs</h3>
                <p><?= $totalTurfs ?></p>
            </div>
            <div class="card">
                <h3>Total Slots</h3>
                <p><?= $totalSlots ?></p>
            </div>
            <div class="card">
                <h3>Total Bookings</h3>
                <p><?= $totalBookings ?></p>
            </div>
            <div class="card">
                <h3>Total Earnings</h3>
                <p>Rs. <?= format_money($totalEarnings) ?></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
