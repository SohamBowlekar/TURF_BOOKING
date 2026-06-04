<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../user/login.php');
    exit;
}

$managerId = (int) $_SESSION['user_id'];
$turfs = mongo_find('turfs', ['manager_id' => $managerId]);
$turfMap = [];
foreach ($turfs as $turf) {
    $turfMap[$turf['turf_id']] = $turf;
}
$turfIds = array_keys($turfMap);

$users = [];
foreach (mongo_find('users') as $user) {
    $users[$user['id']] = $user;
}

$bookings = [];
foreach (($turfIds ? mongo_find('bookings', ['turf_id' => ['$in' => $turfIds]]) : []) as $booking) {
    $bookings[$booking['booking_id']] = $booking;
}

$paymentRows = [];
$total = 0.0;
$today = 0.0;
$cash = 0.0;
$online = 0.0;
$todayDate = date('Y-m-d');

foreach (mongo_find('payments') as $payment) {
    $booking = $bookings[$payment['booking_id']] ?? null;
    if (!$booking) {
        continue;
    }

    $paymentRows[] = $payment;

    if (in_array($booking['status'], ['approved', 'booked'], true)) {
        $amount = (float) $payment['amount'];
        $total += $amount;
        if (($booking['booking_date'] ?? '') === $todayDate) {
            $today += $amount;
        }
        if (($payment['payment_method'] ?? '') === 'Cash') {
            $cash += $amount;
        } else {
            $online += $amount;
        }
    }
}

usort($paymentRows, static fn(array $a, array $b): int => strcmp($b['paid_at'] ?? '', $a['paid_at'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>Payments</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body { font-family: Arial, sans-serif; background:#f1f8e9; padding:40px; margin:0; }
.cards { display:flex; flex-wrap:wrap; gap:16px; margin-bottom:24px; }
.card { background:white; padding:25px; border-radius:10px; width:220px; text-align:center; box-shadow:0 5px 10px rgba(0,0,0,0.1); }
h2 { color:#2e7d32; }
table { width:100%; background:white; border-collapse:collapse; border-radius:10px; overflow:hidden; }
th, td { padding:10px; border:1px solid #ddd; text-align:center; }
th { background:#2e7d32; color:white; }
</style>
</head>
<body>
<h2>Earnings Dashboard</h2>
<div class="cards">
    <div class="card"><h3>Total Earnings</h3><h1>Rs. <?= format_money($total) ?></h1></div>
    <div class="card"><h3>Today's Earnings</h3><h1>Rs. <?= format_money($today) ?></h1></div>
    <div class="card"><h3>Cash</h3><h1>Rs. <?= format_money($cash) ?></h1></div>
    <div class="card"><h3>Online</h3><h1>Rs. <?= format_money($online) ?></h1></div>
</div>

<table>
<tr>
    <th>Player</th>
    <th>Turf</th>
    <th>Booking Date</th>
    <th>Amount</th>
    <th>Method</th>
    <th>Status</th>
    <th>Recorded At</th>
</tr>
<?php foreach ($paymentRows as $row): ?>
    <?php $booking = $bookings[$row['booking_id']] ?? null; ?>
    <tr>
        <td><?= htmlspecialchars($users[$booking['user_id']]['name'] ?? 'Unknown Player') ?></td>
        <td><?= htmlspecialchars($turfMap[$booking['turf_id']]['turf_name'] ?? 'Unknown Turf') ?></td>
        <td><?= htmlspecialchars($booking['booking_date'] ?? '-') ?></td>
        <td>Rs. <?= format_money((float) $row['amount']) ?></td>
        <td><?= htmlspecialchars($row['payment_method']) ?></td>
        <td><?= htmlspecialchars(ucfirst($row['payment_status'])) ?></td>
        <td><?= htmlspecialchars($row['paid_at'] ?? '-') ?></td>
    </tr>
<?php endforeach; ?>
</table>

<br>
<a href="dashboard.php">Back</a>
</body>
</html>
