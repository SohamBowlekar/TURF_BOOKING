<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../user/login.php');
    exit;
}

function formatClock(?string $time): string
{
    return $time ? date('h:i A', strtotime($time)) : '-';
}

$managerId = (int) $_SESSION['user_id'];
$managerTurfs = mongo_find('turfs', ['manager_id' => $managerId]);
$turfMap = [];
foreach ($managerTurfs as $turf) {
    $turfMap[$turf['turf_id']] = $turf;
}
$turfIds = array_keys($turfMap);

if (isset($_GET['booking'], $_GET['status'])) {
    $bookingId = (int) $_GET['booking'];
    $requestedStatus = $_GET['status'];

    if (in_array($requestedStatus, ['approved', 'rejected', 'cancelled'], true)) {
        $booking = mongo_find_one('bookings', ['booking_id' => $bookingId]);
        if ($booking && in_array($booking['turf_id'], $turfIds, true)) {
            mongo_update('bookings', ['booking_id' => $bookingId], ['status' => $requestedStatus], ['multi' => false]);

            $payment = mongo_find_one('payments', ['booking_id' => $bookingId]);
            if ($payment) {
                if ($requestedStatus === 'approved') {
                    $nextStatus = ($booking['payment_type'] ?? 'Cash') === 'Cash' ? 'pending' : 'paid';
                } else {
                    $nextStatus = ($payment['payment_method'] ?? 'Cash') === 'Cash' ? 'pending' : 'refunded';
                }

                mongo_update('payments', ['booking_id' => $bookingId], ['payment_status' => $nextStatus], ['multi' => false]);
            }
        }
    }

    header('Location: view_bookings.php');
    exit;
}

$users = [];
foreach (mongo_find('users') as $user) {
    $users[$user['id']] = $user;
}

$slots = [];
foreach (mongo_find('time_slots') as $slot) {
    $slots[$slot['slot_id']] = $slot;
}

$payments = [];
foreach (mongo_find('payments') as $payment) {
    $payments[$payment['booking_id']] = $payment;
}

$bookings = $turfIds ? mongo_find('bookings', ['turf_id' => ['$in' => $turfIds]]) : [];
usort($bookings, static function (array $a, array $b): int {
    $order = ['pending' => 0, 'approved' => 1, 'booked' => 2, 'rejected' => 3, 'cancelled' => 4];
    $left = $order[$a['status']] ?? 99;
    $right = $order[$b['status']] ?? 99;
    if ($left !== $right) {
        return $left <=> $right;
    }
    return strcmp($b['booking_date'], $a['booking_date']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>View Bookings</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body { font-family: Arial, sans-serif; background:#f1f8e9; padding:30px; margin:0; }
table { width:100%; background:white; border-collapse:collapse; border-radius: 10px; overflow: hidden; }
th, td { padding:10px; border:1px solid #ccc; text-align:center; }
th { background:#2e7d32; color:white; }
.pending { color:#ef6c00; font-weight:bold; }
.approved, .booked { color:green; font-weight:bold; }
.rejected, .cancelled { color:red; font-weight:bold; }
.action { color:#1b5e20; text-decoration:none; margin: 0 4px; font-weight: bold; }
.reject { color:#c62828; }
.small { color:#666; font-size: 12px; display: block; margin-top: 4px; }
</style>
</head>
<body>
<h2>Booking Requests</h2>
<table>
<tr>
    <th>Player</th>
    <th>Turf</th>
    <th>Date</th>
    <th>Time</th>
    <th>Hours</th>
    <th>Payment</th>
    <th>Payment Status</th>
    <th>Total</th>
    <th>Booking Status</th>
    <th>Action</th>
</tr>

<?php foreach ($bookings as $row): ?>
    <?php
    $user = $users[$row['user_id']] ?? null;
    $slot = $slots[$row['time_slot_id']] ?? null;
    $payment = $payments[$row['booking_id']] ?? null;
    $endTime = $slot ? date('H:i:s', strtotime($slot['start_time'] . ' +' . ((int) $row['hours']) . ' hours')) : null;
    ?>
<tr>
    <td><?= htmlspecialchars($user['name'] ?? 'Unknown Player') ?><span class="small"><?= htmlspecialchars($user['email'] ?? '') ?></span></td>
    <td><?= htmlspecialchars($turfMap[$row['turf_id']]['turf_name'] ?? 'Unknown Turf') ?></td>
    <td><?= htmlspecialchars($row['booking_date']) ?></td>
    <td><?= htmlspecialchars(formatClock($slot['start_time'] ?? null)) ?> - <?= htmlspecialchars(formatClock($endTime)) ?></td>
    <td><?= (int) $row['hours'] ?></td>
    <td><?= htmlspecialchars($row['payment_type']) ?></td>
    <td><?= htmlspecialchars(ucfirst($payment['payment_status'] ?? 'pending')) ?></td>
    <td><strong>Rs. <?= format_money((float) $row['total_price']) ?></strong></td>
    <td class="<?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></td>
    <td>
        <?php if ($row['status'] === 'pending'): ?>
            <a class="action" href="view_bookings.php?booking=<?= (int) $row['booking_id'] ?>&status=approved" onclick="return confirm('Accept this booking request?');">Accept</a>
            <a class="action reject" href="view_bookings.php?booking=<?= (int) $row['booking_id'] ?>&status=rejected" onclick="return confirm('Reject this booking request? This slot will become available again.');">Reject</a>
        <?php elseif (in_array($row['status'], ['approved', 'booked'], true)): ?>
            <a class="action reject" href="view_bookings.php?booking=<?= (int) $row['booking_id'] ?>&status=cancelled" onclick="return confirm('Cancel this approved booking?');">Cancel</a>
        <?php else: ?>
            --
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>

<br>
<a href="dashboard.php">Back</a>
</body>
</html>
