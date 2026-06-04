<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../user/login.php');
    exit;
}

$managerId = (int) $_SESSION['user_id'];
$message = '';
$messageType = 'error';
$turfOptions = mongo_find('turfs', ['manager_id' => $managerId], ['sort' => ['turf_name' => 1]]);

if (isset($_POST['block_date'])) {
    $turfId = (int) ($_POST['turf_id'] ?? 0);
    $blockedDate = $_POST['blocked_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($turfId <= 0 || $blockedDate === '') {
        $message = 'Please select a turf and date.';
    } elseif (mongo_find_one('blocked_dates', ['turf_id' => $turfId, 'blocked_date' => $blockedDate])) {
        $message = 'This date is already blocked.';
    } else {
        mongo_insert('blocked_dates', [
            'turf_id' => $turfId,
            'blocked_date' => $blockedDate,
            'reason' => $reason,
        ], 'block_id');

        $message = 'Date blocked successfully.';
        $messageType = 'success';
    }
}

if (isset($_GET['delete'])) {
    $blockId = (int) $_GET['delete'];
    mongo_delete('blocked_dates', ['block_id' => $blockId], ['limit' => 1]);
    header('Location: block_dates.php');
    exit;
}

$blockedDates = mongo_find('blocked_dates');
$turfMap = [];
foreach ($turfOptions as $turf) {
    $turfMap[$turf['turf_id']] = $turf;
}
$blockedDates = array_values(array_filter($blockedDates, static fn(array $row): bool => isset($turfMap[$row['turf_id']])));
mongo_sort_by_field($blockedDates, 'blocked_date', -1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Block Dates</title>
<style>
body { font-family: Arial, sans-serif; background:#f1f8e9; padding:30px; margin:0; }
.wrap { max-width: 960px; margin: 0 auto; }
.box, table { background:white; border-radius:10px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
.box { padding:25px; margin-bottom:20px; }
input, select, textarea { width:100%; padding:10px; margin:8px 0 16px; border:1px solid #ccc; border-radius:6px; }
button { background:#2e7d32; color:white; padding:12px 18px; border:none; border-radius:8px; cursor:pointer; }
table { width:100%; border-collapse: collapse; overflow: hidden; }
th, td { padding:12px; border:1px solid #ddd; text-align:center; }
th { background:#2e7d32; color:white; }
.message { padding:10px 12px; border-radius:8px; margin-bottom:14px; }
.message.error { background:#ffebee; color:#c62828; }
.message.success { background:#e8f5e9; color:#1b5e20; }
.link { color:#1b5e20; text-decoration:none; }
</style>
</head>
<body>
<div class="wrap">
    <div class="box">
        <h2>Block Dates</h2>
        <?php if ($message !== ''): ?>
            <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (count($turfOptions) === 0): ?>
            <p>Add a turf first before blocking dates.</p>
        <?php else: ?>
            <form method="post">
                <label>Turf</label>
                <select name="turf_id" required>
                    <option value="">Select Turf</option>
                    <?php foreach ($turfOptions as $option): ?>
                        <option value="<?= (int) $option['turf_id'] ?>"><?= htmlspecialchars($option['turf_name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Date</label>
                <input type="date" name="blocked_date" min="<?= date('Y-m-d') ?>" required>

                <label>Reason</label>
                <textarea name="reason" placeholder="Maintenance or private event"></textarea>

                <button type="submit" name="block_date">Block Date</button>
            </form>
        <?php endif; ?>
    </div>

    <table>
        <tr>
            <th>Turf</th>
            <th>Date</th>
            <th>Reason</th>
            <th>Action</th>
        </tr>
        <?php foreach ($blockedDates as $row): ?>
            <tr>
                <td><?= htmlspecialchars($turfMap[$row['turf_id']]['turf_name']) ?></td>
                <td><?= htmlspecialchars($row['blocked_date']) ?></td>
                <td><?= htmlspecialchars($row['reason'] ?? '') ?></td>
                <td><a class="link" href="block_dates.php?delete=<?= (int) $row['block_id'] ?>" onclick="return confirm('Remove this blocked date?');">Remove</a></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p><a class="link" href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>
