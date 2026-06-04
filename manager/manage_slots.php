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
$selectedTurfId = 0;
$turfOptions = mongo_find('turfs', ['manager_id' => $managerId], ['sort' => ['turf_name' => 1]]);

if (isset($_POST['add_slot'])) {
    $selectedTurfId = (int) ($_POST['turf_id'] ?? 0);
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';

    if ($selectedTurfId <= 0 || $startTime === '' || $endTime === '' || $startTime >= $endTime) {
        $message = 'Please choose a turf and enter a valid time range.';
    } elseif (mongo_find_one('time_slots', ['turf_id' => $selectedTurfId, 'start_time' => $startTime . ':00', 'end_time' => $endTime . ':00'])) {
        $message = 'This slot already exists.';
    } else {
        mongo_insert('time_slots', [
            'turf_id' => $selectedTurfId,
            'start_time' => $startTime . ':00',
            'end_time' => $endTime . ':00',
            'is_active' => 1,
        ], 'slot_id');

        $message = 'Time slot added successfully.';
        $messageType = 'success';
    }
}

if (isset($_GET['delete'])) {
    $slotId = (int) $_GET['delete'];
    mongo_delete('time_slots', ['slot_id' => $slotId], ['limit' => 1]);
    header('Location: manage_slots.php');
    exit;
}

$slotResult = mongo_find('time_slots');
$turfMap = [];
foreach ($turfOptions as $turf) {
    $turfMap[$turf['turf_id']] = $turf;
}
$slotResult = array_values(array_filter($slotResult, static fn(array $slot): bool => isset($turfMap[$slot['turf_id']])));
usort($slotResult, static function (array $a, array $b) use ($turfMap): int {
    $left = $turfMap[$a['turf_id']]['turf_name'] . $a['start_time'];
    $right = $turfMap[$b['turf_id']]['turf_name'] . $b['start_time'];
    return $left <=> $right;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Slots</title>
<style>
body { font-family: Arial, sans-serif; background:#f1f8e9; padding:30px; margin: 0; }
.wrap { max-width: 960px; margin: 0 auto; }
.box, table { background:white; border-radius:10px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
.box { padding:25px; margin-bottom:20px; }
input, select { width:100%; padding:10px; margin:8px 0 16px; border:1px solid #ccc; border-radius:6px; }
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
        <h2>Manage Time Slots</h2>
        <?php if ($message !== ''): ?>
            <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (count($turfOptions) === 0): ?>
            <p>Add a turf first before creating time slots.</p>
        <?php else: ?>
            <form method="post">
                <label>Turf</label>
                <select name="turf_id" required>
                    <option value="">Select Turf</option>
                    <?php foreach ($turfOptions as $option): ?>
                        <option value="<?= (int) $option['turf_id'] ?>" <?= $selectedTurfId === (int) $option['turf_id'] ? 'selected' : '' ?>><?= htmlspecialchars($option['turf_name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Start Time</label>
                <input type="time" name="start_time" required>

                <label>End Time</label>
                <input type="time" name="end_time" required>

                <button type="submit" name="add_slot">Add Slot</button>
            </form>
        <?php endif; ?>
    </div>

    <table>
        <tr>
            <th>Turf</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php foreach ($slotResult as $row): ?>
            <tr>
                <td><?= htmlspecialchars($turfMap[$row['turf_id']]['turf_name']) ?></td>
                <td><?= htmlspecialchars(date('h:i A', strtotime($row['start_time']))) ?></td>
                <td><?= htmlspecialchars(date('h:i A', strtotime($row['end_time']))) ?></td>
                <td><?= !empty($row['is_active']) ? 'Active' : 'Inactive' ?></td>
                <td><a class="link" href="manage_slots.php?delete=<?= (int) $row['slot_id'] ?>" onclick="return confirm('Delete this slot?');">Delete</a></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p><a class="link" href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>
