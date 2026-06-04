<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

$bookingId = (int) ($_GET['id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

if ($bookingId > 0) {
    $booking = mongo_find_one('bookings', ['booking_id' => $bookingId, 'user_id' => $userId]);
    if ($booking && in_array($booking['status'], ['pending', 'approved', 'booked'], true)) {
        mongo_update('bookings', ['booking_id' => $bookingId], ['status' => 'cancelled'], ['multi' => false]);

        $payment = mongo_find_one('payments', ['booking_id' => $bookingId]);
        if ($payment) {
            $nextStatus = ($payment['payment_method'] ?? 'Cash') === 'Cash' ? 'pending' : 'refunded';
            mongo_update('payments', ['booking_id' => $bookingId], ['payment_status' => $nextStatus], ['multi' => false]);
        }
    }
}

header('Location: mybookings.php');
exit;
?>
