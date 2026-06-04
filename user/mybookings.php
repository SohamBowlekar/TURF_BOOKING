<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

function formatClock(?string $time): string
{
    return $time ? date('h:i A', strtotime($time)) : '-';
}

$userId = (int) $_SESSION['user_id'];
$bookings = mongo_find('bookings', ['user_id' => $userId]);
mongo_sort_by_field($bookings, 'booking_date', -1);

$turfs = [];
foreach (mongo_find('turfs') as $turf) {
    $turfs[$turf['turf_id']] = $turf;
}

$slots = [];
foreach (mongo_find('time_slots') as $slot) {
    $slots[$slot['slot_id']] = $slot;
}

$payments = [];
foreach (mongo_find('payments') as $payment) {
    $payments[$payment['booking_id']] = $payment;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings</title>
    <style>
        :root {
            --forest: #123524;
            --field: #2d8a45;
            --cream: #fbfaf3;
            --mist: #eef5eb;
            --ink: #1c3024;
            --muted: #697a6e;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at top right, rgba(45, 138, 69, 0.12), transparent 25%),
                linear-gradient(135deg, #eff7ec 0%, #fafdf8 48%, #e5f1e2 100%);
        }

        .page {
            max-width: 1280px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }

        .hero {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .hero h2 {
            margin: 0;
            font-size: clamp(28px, 4vw, 40px);
            color: var(--forest);
        }

        .hero p {
            margin: 10px 0 0;
            max-width: 700px;
            color: var(--muted);
            line-height: 1.6;
        }

        .back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            border-radius: 999px;
            background: #fff;
            color: var(--forest);
            text-decoration: none;
            font-weight: 700;
            box-shadow: 0 12px 24px rgba(18,53,36,0.08);
        }

        .message {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 16px;
            background: linear-gradient(135deg, #eef9e7, #f9fff3);
            border: 1px solid #d6e9c5;
            color: #215530;
        }

        .panel {
            background: rgba(255,255,255,0.96);
            border-radius: 24px;
            border: 1px solid rgba(18,53,36,0.06);
            box-shadow: 0 18px 38px rgba(18,53,36,0.08);
            overflow: hidden;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px;
        }

        th, td {
            padding: 16px 14px;
            border-bottom: 1px solid #edf0ea;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background: linear-gradient(135deg, var(--forest), #1f5d39);
            color: #fff;
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        tr:hover td { background: #fbfdf9; }

        .turf-name {
            font-weight: 700;
            color: var(--forest);
        }

        .time-chip, .amount-chip, .payment-chip, .status-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 13px;
            white-space: nowrap;
        }

        .time-chip { background: #eef5ea; color: var(--forest); }
        .amount-chip { background: #eaf8ec; color: #1f6a35; }
        .payment-chip { background: #f6f3e7; color: #725f16; }
        .status-pending { background: #fff0dd; color: #c96a00; }
        .status-approved, .status-booked { background: #e6f8eb; color: #1c7f3d; }
        .status-rejected, .status-cancelled { background: #ffe7e7; color: #c03131; }

        .cancel {
            background: #c03d3d;
            color: #fff;
            padding: 10px 14px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 700;
        }

        .muted { color: var(--muted); }

        .empty {
            padding: 30px;
            color: var(--muted);
        }
    </style>
</head>
<body>
<div class="page">
    <div class="hero">
        <div>
            <h2>My Bookings</h2>
            <p>Track every request in one place, including time range, payment method, amount, and current approval status from the manager.</p>
        </div>
        <a class="back" href="dashboard.php">Back to Dashboard</a>
    </div>

    <?php if (isset($_GET['request'])): ?>
        <div class="message">Booking request sent successfully. The selected time range is now blocked until the manager accepts or rejects it.</div>
    <?php endif; ?>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <tr>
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

                <?php if (count($bookings) === 0): ?>
                    <tr>
                        <td colspan="9" class="empty">No bookings yet. Once you send a turf request, it will appear here.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($bookings as $row): ?>
                    <?php
                    $turf = $turfs[$row['turf_id']] ?? null;
                    $slot = $slots[$row['time_slot_id']] ?? null;
                    $payment = $payments[$row['booking_id']] ?? null;
                    $endTime = $slot ? date('H:i:s', strtotime($slot['start_time'] . ' +' . ((int) $row['hours']) . ' hours')) : null;
                    ?>
                <tr>
                    <td><span class="turf-name"><?= htmlspecialchars($turf['turf_name'] ?? 'Unknown Turf') ?></span></td>
                    <td><?= htmlspecialchars($row['booking_date']) ?></td>
                    <td><span class="time-chip"><?= htmlspecialchars(formatClock($slot['start_time'] ?? null)) ?> - <?= htmlspecialchars(formatClock($endTime)) ?></span></td>
                    <td><?= (int) $row['hours'] ?></td>
                    <td><span class="payment-chip"><?= htmlspecialchars($row['payment_type']) ?></span></td>
                    <td class="muted"><?= htmlspecialchars(ucfirst($payment['payment_status'] ?? 'pending')) ?></td>
                    <td><span class="amount-chip">Rs. <?= format_money((float) $row['total_price']) ?></span></td>
                    <td><span class="status-chip status-<?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span></td>
                    <td>
                        <?php if (in_array($row['status'], ['pending', 'approved', 'booked'], true)): ?>
                            <a class="cancel" href="cancelbooking.php?id=<?= (int) $row['booking_id'] ?>" onclick="return confirm('Cancel this booking request?');">Cancel</a>
                        <?php else: ?>
                            <span class="muted">--</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</div>
</body>
</html>
