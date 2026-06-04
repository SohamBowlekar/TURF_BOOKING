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

if (isset($_POST['add'])) {
    $name = trim($_POST['turf_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $games = trim($_POST['games'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $imageName = 'ta.jpg';

    if ($name === '' || $location === '' || $games === '' || $price <= 0) {
        $message = 'Please fill all fields correctly.';
    } else {
        if (!empty($_FILES['photo']['name'])) {
            $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['photo']['name']));
            $targetPath = __DIR__ . '/uploads/' . $safeName;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                $imageName = $safeName;
            }
        }

        mongo_insert('turfs', [
            'turf_name' => $name,
            'location' => $location,
            'games_available' => $games,
            'price_per_hour' => $price,
            'photo' => $imageName,
            'manager_id' => $managerId,
        ], 'turf_id');

        $message = 'Turf added successfully.';
        $messageType = 'success';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Turf</title>
    <style>
        body { font-family: Arial, sans-serif; background:#e8f5e9; padding:30px; margin: 0; }
        .box { background:white; padding:25px; width:min(480px, 100%); border-radius:10px; margin: 0 auto; box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        input, textarea { width:100%; padding:10px; margin:8px 0 16px; border: 1px solid #ccc; border-radius: 6px; }
        button, .back { background:#2e7d32; color:white; padding:12px; border:none; width:100%; border-radius: 8px; text-decoration: none; display: block; text-align: center; }
        .back { background:#546e7a; margin-top: 10px; }
        .message { padding: 10px 12px; border-radius: 8px; margin-bottom: 14px; }
        .message.error { background:#ffebee; color:#c62828; }
        .message.success { background:#e8f5e9; color:#1b5e20; }
    </style>
</head>
<body>
<div class="box">
    <h3>Add Turf</h3>

    <?php if ($message !== ''): ?>
        <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        Turf Name
        <input type="text" name="turf_name" required>

        Location
        <textarea name="location" required></textarea>

        Games Available
        <input type="text" name="games" placeholder="Football, Cricket" required>

        Price per Hour
        <input type="number" name="price" min="1" step="0.01" required>

        Turf Image
        <input type="file" name="photo" accept="image/*">

        <button type="submit" name="add">Save Turf</button>
    </form>

    <a class="back" href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
