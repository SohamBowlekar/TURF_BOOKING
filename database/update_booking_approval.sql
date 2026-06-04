USE turf_booking;

ALTER TABLE bookings
    MODIFY status ENUM('pending', 'approved', 'rejected', 'cancelled', 'booked') NOT NULL DEFAULT 'pending';

UPDATE bookings
SET status = 'approved'
WHERE status = 'booked';
