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

$turfId = (int) ($_GET['turf_id'] ?? 0);
$date = $_GET['date'] ?? '';
$hours = (int) ($_GET['hours'] ?? 1);
$payment = $_GET['payment'] ?? '';

if ($turfId <= 0 || $date === '' || $hours <= 0 || !in_array($payment, ['Cash', 'UPI', 'Card', 'Online'], true)) {
    header('Location: search_turf.php');
    exit;
}

$turf = mongo_find_one('turfs', ['turf_id' => $turfId]);
if (!$turf) {
    die('Turf not found.');
}

$blockedDate = mongo_find_one('blocked_dates', ['turf_id' => $turfId, 'blocked_date' => $date]);
$slots = mongo_find('time_slots', ['turf_id' => $turfId, 'is_active' => 1], ['sort' => ['start_time' => 1]]);

$lastSlotEnd = 0;
foreach ($slots as $slot) {
    $lastSlotEnd = max($lastSlotEnd, timeToSeconds($slot['end_time']));
}

$bookings = mongo_find('bookings', [
    'turf_id' => $turfId,
    'booking_date' => $date,
    'status' => ['$in' => ['pending', 'approved', 'booked']],
]);

$timeSlotMap = [];
foreach (mongo_find('time_slots', ['turf_id' => $turfId]) as $slot) {
    $timeSlotMap[$slot['slot_id']] = $slot;
}

$blockedRanges = [];
foreach ($bookings as $booking) {
    if (!isset($timeSlotMap[$booking['time_slot_id']])) {
        continue;
    }

    $start = timeToSeconds($timeSlotMap[$booking['time_slot_id']]['start_time']);
    $blockedRanges[] = [
        'start' => $start,
        'end' => $start + (((int) $booking['hours']) * 3600),
    ];
}

$total = $hours * (float) $turf['price_per_hour'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Select Time Slot</title>
<style>
body { font-family: Arial, sans-serif; background: #e8f5e9; padding: 40px 20px; margin: 0; }
.wrap { max-width: 960px; margin: 0 auto; }
.info, .notice { background: white; padding: 18px; margin-bottom: 22px; border-radius: 10px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
.notice { border-left: 5px solid #c62828; }
.slots { display: flex; flex-wrap: wrap; gap: 12px; }
.slot { padding: 12px 18px; border-radius: 8px; text-decoration: none; color: white; font-weight: bold; display: inline-block; }
.free { background: #2e7d32; }
.booked { background: #9e9e9e; pointer-events: none; }
.back { display: inline-block; margin-top: 24px; color: #1b5e20; text-decoration: none; }
</style>
</head>
<body>
<div class="wrap">
    <h2>Select Time Slot</h2>
    <div class="info">
        <p><strong>Turf:</strong> <?= htmlspecialchars($turf['turf_name']) ?></p>
        <p><strong>Date:</strong> <?= htmlspecialchars($date) ?></p>
        <p><strong>Selected Hours:</strong> <?= $hours ?> hour<?= $hours > 1 ? 's' : '' ?></p>
        <p><strong>Payment:</strong> <?= htmlspecialchars($payment) ?></p>
        <p><strong>Total Price:</strong> Rs. <?= format_money($total) ?></p>
    </div>

    <?php if ($blockedDate): ?>
        <div class="notice">
            This date is blocked by the manager<?= !empty($blockedDate['reason']) ? ': ' . htmlspecialchars($blockedDate['reason']) : '.' ?>
        </div>
    <?php elseif (count($slots) === 0): ?>
        <div class="notice">No time slots are available. Please ask the manager to add slots.</div>
    <?php else: ?>
        <div class="slots">
            <?php foreach ($slots as $slot): ?>
                <?php
                $candidateStart = timeToSeconds($slot['start_time']);
                $candidateEnd = $candidateStart + ($hours * 3600);
                $isUnavailable = $candidateEnd > $lastSlotEnd;

                foreach ($blockedRanges as $range) {
                    if (overlaps($candidateStart, $candidateEnd, $range['start'], $range['end'])) {
                        $isUnavailable = true;
                        break;
                    }
                }
                ?>
                <?php if ($isUnavailable): ?>
                    <span class="slot booked"><?= htmlspecialchars(secondsToClock($candidateStart)) ?> - <?= htmlspecialchars(secondsToClock($candidateEnd)) ?> (Unavailable)</span>
                <?php else: ?>
                    <a class="slot free" href="book_turf.php?turf_id=<?= $turfId ?>&slot_id=<?= (int) $slot['slot_id'] ?>&date=<?= urlencode($date) ?>&hours=<?= $hours ?>&payment=<?= urlencode($payment) ?>">
                        <?= htmlspecialchars(secondsToClock($candidateStart)) ?> - <?= htmlspecialchars(secondsToClock($candidateEnd)) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <a class="back" href="search_turf.php">Back to turf list</a>
</div>
</body>
</html>
