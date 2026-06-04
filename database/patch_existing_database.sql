USE turf_booking;

CREATE TABLE IF NOT EXISTS blocked_dates (
    block_id INT AUTO_INCREMENT PRIMARY KEY,
    turf_id INT NOT NULL,
    blocked_date DATE NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_blocked_date (turf_id, blocked_date)
);

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
    payment_status ENUM('pending', 'paid', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE time_slots
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS time_slot_id INT NULL,
    ADD COLUMN IF NOT EXISTS hours INT NULL,
    ADD COLUMN IF NOT EXISTS total_price DECIMAL(10,2) NULL;

UPDATE bookings
SET time_slot_id = slot_id
WHERE time_slot_id IS NULL AND slot_id IS NOT NULL;

ALTER TABLE bookings
    MODIFY status ENUM('pending', 'approved', 'rejected', 'cancelled', 'booked') NOT NULL DEFAULT 'pending';

INSERT INTO payments (booking_id, amount, payment_method, payment_status)
SELECT b.booking_id,
       COALESCE(b.total_price, 0),
       COALESCE(NULLIF(b.payment_type, ''), 'Cash'),
       'pending'
FROM bookings b
LEFT JOIN payments p ON p.booking_id = b.booking_id
WHERE p.booking_id IS NULL;
