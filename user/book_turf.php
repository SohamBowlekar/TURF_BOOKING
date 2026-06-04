<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

function timeToSeconds(string $time): int
{
    [$hours, $minutes, $seconds] = array_map('intval', explode(':', $time));
    return ($hours * 3600) + ($minutes * 60) + $seconds;
}

function secondsToClock(int $seconds): string
{
    return date('h:i A', strtotime('today midnight') + $seconds);
}

function overlaps(int $startA, int $endA, int $startB, int $endB): bool
{
    return $startA < $endB && $endA > $startB;
}

$userId = (int) $_SESSION['user_id'];
$turfId = (int) ($_GET['turf_id'] ?? 0);
$slotId = (int) ($_GET['slot_id'] ?? 0);
$date = $_GET['date'] ?? '';
$hours = (int) ($_GET['hours'] ?? 1);
$payment = $_GET['payment'] ?? 'Cash';

if ($turfId <= 0 || $slotId <= 0 || $date === '' || $hours <= 0 || !in_array($payment, ['Cash', 'UPI', 'Card', 'Online'], true)) {
    header('Location: search_turf.php');
    exit;
}

$turf = mongo_find_one('turfs', ['turf_id' => $turfId]);
$slot = mongo_find_one('time_slots', ['slot_id' => $slotId, 'turf_id' => $turfId]);
if (!$turf || !$slot) {
    die('Invalid turf or slot selected.');
}

$startSeconds = timeToSeconds($slot['start_time']);
$endSeconds = $startSeconds + ($hours * 3600);
$lastSlots = mongo_find('time_slots', ['turf_id' => $turfId, 'is_active' => 1], ['sort' => ['end_time' => -1], 'limit' => 1]);
$lastSlotEnd = isset($lastSlots[0]) ? timeToSeconds($lastSlots[0]['end_time']) : 0;

if ($endSeconds > $lastSlotEnd) {
    die('Selected hours are outside available turf timing. Please choose an earlier start time.');
}

if (mongo_find_one('blocked_dates', ['turf_id' => $turfId, 'blocked_date' => $date])) {
    die('This date is blocked by the manager.');
}

$slotMap = [];
foreach (mongo_find('time_slots', ['turf_id' => $turfId]) as $row) {
    $slotMap[$row['slot_id']] = $row;
}

$existingBookings = mongo_find('bookings', [
    'turf_id' => $turfId,
    'booking_date' => $date,
    'status' => ['$in' => ['pending', 'approved', 'booked']],
]);

foreach ($existingBookings as $booking) {
    if (!isset($slotMap[$booking['time_slot_id']])) {
        continue;
    }

    $existingStart = timeToSeconds($slotMap[$booking['time_slot_id']]['start_time']);
    $existingEnd = $existingStart + (((int) $booking['hours']) * 3600);
    if (overlaps($startSeconds, $endSeconds, $existingStart, $existingEnd)) {
        die('This time range is already requested or approved. Please choose another slot.');
    }
}

$totalPrice = $hours * (float) $turf['price_per_hour'];
$error = '';

if (isset($_POST['confirm'])) {
    $currentBookings = mongo_find('bookings', [
        'turf_id' => $turfId,
        'booking_date' => $date,
        'status' => ['$in' => ['pending', 'approved', 'booked']],
    ]);

    foreach ($currentBookings as $booking) {
        if (!isset($slotMap[$booking['time_slot_id']])) {
            continue;
        }

        $existingStart = timeToSeconds($slotMap[$booking['time_slot_id']]['start_time']);
        $existingEnd = $existingStart + (((int) $booking['hours']) * 3600);
        if (overlaps($startSeconds, $endSeconds, $existingStart, $existingEnd)) {
            $error = 'This time range was just requested by someone else. Please choose another slot.';
            break;
        }
    }

    if ($error === '') {
        $booking = mongo_insert('bookings', [
            'user_id' => $userId,
            'turf_id' => $turfId,
            'booking_date' => $date,
            'time_slot_id' => $slotId,
            'hours' => $hours,
            'total_price' => $totalPrice,
            'payment_type' => $payment,
            'status' => 'pending',
        ], 'booking_id');

        mongo_insert('payments', [
            'booking_id' => $booking['booking_id'],
            'amount' => $totalPrice,
            'payment_method' => $payment,
            'payment_status' => 'pending',
            'paid_at' => date('c'),
        ], 'payment_id');

        header('Location: mybookings.php?request=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Confirm Booking Request</title>
<style>
body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #2e7d32, #66bb6a); display:flex; justify-content:center; align-items:center; min-height:100vh; margin:0; padding:20px; }
.box { background: white; padding: 30px; width: min(420px, 100%); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
h3 { text-align:center; color:#2e7d32; margin-top: 0; }
.info { background:#f1f8e9; padding:12px; border-radius:8px; margin-bottom:10px; }
.note { background:#fff8e1; color:#795548; padding:12px; border-radius:8px; margin-bottom:14px; }
button, .back { background:#2e7d32; color:white; padding:12px; width:100%; border:none; cursor:pointer; font-weight:bold; border-radius: 8px; text-decoration:none; display:block; text-align:center; }
.back { background:#455a64; margin-top:10px; }
.error { background:#ffebee; color:#c62828; padding:10px; border-radius:8px; margin-bottom:15px; }
</style>
</head>
<body>
<div class="box">
    <h3>Confirm Booking Request</h3>

    <?php if ($error !== ''): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="note">After you send this request, <?= htmlspecialchars(secondsToClock($startSeconds)) ?> - <?= htmlspecialchars(secondsToClock($endSeconds)) ?> will be blocked for other players until the manager accepts or rejects it.</div>
    <div class="info"><strong>Turf:</strong> <?= htmlspecialchars($turf['turf_name']) ?></div>
    <div class="info"><strong>Date:</strong> <?= htmlspecialchars($date) ?></div>
    <div class="info"><strong>Time:</strong> <?= htmlspecialchars(secondsToClock($startSeconds)) ?> - <?= htmlspecialchars(secondsToClock($endSeconds)) ?></div>
    <div class="info"><strong>Hours:</strong> <?= $hours ?></div>
    <div class="info"><strong>Payment Type:</strong> <?= htmlspecialchars($payment) ?></div>
    <div class="info"><strong>Total:</strong> Rs. <?= format_money($totalPrice) ?></div>

    <form method="post">
        <button type="submit" name="confirm">Send Booking Request</button>
    </form>

    <a class="back" href="viewslot.php?turf_id=<?= $turfId ?>&date=<?= urlencode($date) ?>&hours=<?= $hours ?>&payment=<?= urlencode($payment) ?>">Back to Slots</a>
</div>
</body>
</html>
