<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

$turfs = mongo_find('turfs', [], ['sort' => ['turf_id' => -1]]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Available Turf</title>
<style>
:root {
    --forest: #123524;
    --field: #2d8a45;
    --grass: #8dcf63;
    --cream: #fbfaf3;
    --mist: #eef5eb;
    --ink: #193126;
    --muted: #67796d;
}
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: "Segoe UI", Arial, sans-serif;
    color: var(--ink);
    background:
        radial-gradient(circle at top left, rgba(141, 207, 99, 0.22), transparent 24%),
        linear-gradient(135deg, #eff8ec 0%, #f8fcf5 45%, #e4f1e1 100%);
}
.page {
    max-width: 1320px;
    margin: 0 auto;
    padding: 32px 20px 48px;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}
.badge {
    display: inline-block;
    font-size: 12px;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--field);
    margin-bottom: 10px;
    font-weight: 700;
}
.header h2 {
    margin: 0;
    font-size: clamp(28px, 4vw, 42px);
    color: var(--forest);
}
.header p {
    margin: 10px 0 0;
    max-width: 640px;
    color: var(--muted);
    line-height: 1.6;
}
.link-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 18px;
    border-radius: 999px;
    background: #fff;
    color: var(--forest);
    text-decoration: none;
    font-weight: 700;
    border: 1px solid rgba(18,53,36,0.08);
    box-shadow: 0 10px 24px rgba(18,53,36,0.08);
}
.container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 22px;
}
.card {
    background: rgba(255,255,255,0.94);
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid rgba(18,53,36,0.06);
    box-shadow: 0 18px 40px rgba(18,53,36,0.08);
}
.card img {
    width: 100%;
    height: 220px;
    object-fit: cover;
    background: #edf3eb;
}
.card-body {
    padding: 24px;
}
.card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 16px;
}
.card-top h3 {
    margin: 0;
    color: var(--forest);
    font-size: 30px;
}
.pill {
    white-space: nowrap;
    background: rgba(141, 207, 99, 0.2);
    color: var(--forest);
    padding: 8px 12px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 13px;
}
.meta {
    display: grid;
    gap: 8px;
    margin-bottom: 18px;
    color: var(--muted);
}
.meta strong { color: var(--ink); }
.form-grid {
    display: grid;
    gap: 14px;
}
label {
    display: block;
    font-weight: 700;
    color: var(--forest);
    margin-bottom: 6px;
}
select, input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #d5dfd3;
    border-radius: 14px;
    background: #fff;
    font-size: 15px;
}
select:focus, input:focus {
    outline: none;
    border-color: var(--field);
    box-shadow: 0 0 0 4px rgba(45,138,69,0.12);
}
.summary {
    margin-top: 18px;
    padding: 16px;
    border-radius: 16px;
    background: linear-gradient(135deg, #f1f8ea, #fbfff6);
    border: 1px solid #d9eacb;
}
.summary-title {
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    color: var(--muted);
    margin-bottom: 8px;
}
.price-box {
    font-size: 28px;
    font-weight: 800;
    color: var(--field);
}
button {
    margin-top: 18px;
    width: 100%;
    border: none;
    border-radius: 16px;
    padding: 14px 16px;
    background: linear-gradient(135deg, var(--field), #246f37);
    color: #fff;
    font-size: 17px;
    font-weight: 800;
    cursor: pointer;
}
button:hover { filter: brightness(1.03); }
.empty {
    background: #fff;
    padding: 28px;
    border-radius: 20px;
    border: 1px dashed #c4d7c2;
}
@media (max-width: 720px) {
    .card-top { flex-direction: column; }
    .link-btn { width: 100%; }
}
</style>
</head>
<body>
<div class="page">
    <div class="header">
        <div>
            <span class="badge">Player Booking Area</span>
            <h2>Choose Your Turf Experience</h2>
            <p>Compare prices, choose your date, select the number of hours, and send a booking request with a cleaner, faster flow.</p>
        </div>
        <div>
            <a class="link-btn" href="dashboard.php">Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
    <?php if (count($turfs) === 0): ?>
        <div class="empty">No turf has been added yet. Please ask the manager to add the turf first.</div>
    <?php endif; ?>

    <?php foreach ($turfs as $row): ?>
        <div class="card">
            <img src="../manager/uploads/<?= htmlspecialchars($row['photo'] ?: 'ta.jpg') ?>" alt="Turf photo">
            <div class="card-body">
                <div class="card-top">
                    <h3><?= htmlspecialchars($row['turf_name']) ?></h3>
                    <span class="pill">Rs. <?= format_money((float) $row['price_per_hour']) ?>/hour</span>
                </div>

                <div class="meta">
                    <div><strong>Location:</strong> <?= htmlspecialchars($row['location']) ?></div>
                    <div><strong>Games:</strong> <?= htmlspecialchars($row['games_available']) ?></div>
                </div>

                <form action="viewslot.php" method="get">
                    <input type="hidden" name="turf_id" value="<?= (int) $row['turf_id'] ?>">

                    <div class="form-grid">
                        <div>
                            <label>Select Date</label>
                            <input type="date" name="date" required min="<?= date('Y-m-d') ?>">
                        </div>

                        <div>
                            <label>Select Hours</label>
                            <select name="hours" class="hours" data-price="<?= (float) $row['price_per_hour'] ?>" required>
                                <option value="1">1 Hour</option>
                                <option value="2">2 Hours</option>
                                <option value="3">3 Hours</option>
                                <option value="4">4 Hours</option>
                            </select>
                        </div>

                        <div>
                            <label>Payment Method</label>
                            <select name="payment" required>
                                <option value="">Choose Payment</option>
                                <option value="Cash">Cash</option>
                                <option value="UPI">UPI</option>
                                <option value="Card">Card</option>
                                <option value="Online">Online</option>
                            </select>
                        </div>
                    </div>

                    <div class="summary">
                        <div class="summary-title">Estimated Total</div>
                        <div class="price-box">Rs. <span class="total"><?= format_money((float) $row['price_per_hour']) ?></span></div>
                    </div>

                    <button type="submit">Book Turf</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<script>
document.querySelectorAll('.hours').forEach(function(select) {
    select.addEventListener('change', function() {
        var price = parseFloat(this.dataset.price || '0');
        var hours = parseInt(this.value || '1', 10);
        this.closest('.card-body').querySelector('.total').textContent = (price * hours).toFixed(2);
    });
});
</script>
</body>
</html>
