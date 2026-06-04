CREATE DATABASE IF NOT EXISTS turf_booking;
USE turf_booking;

DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS blocked_dates;
DROP TABLE IF EXISTS time_slots;
DROP TABLE IF EXISTS turfs;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'manager') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE turfs (
    turf_id INT AUTO_INCREMENT PRIMARY KEY,
    turf_name VARCHAR(120) NOT NULL,
    location TEXT NOT NULL,
    games_available VARCHAR(255) NOT NULL,
    price_per_hour DECIMAL(10,2) NOT NULL,
    photo VARCHAR(255) NOT NULL DEFAULT 'ta.jpg',
    manager_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_turfs_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE time_slots (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    turf_id INT NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_slots_turf FOREIGN KEY (turf_id) REFERENCES turfs(turf_id) ON DELETE CASCADE,
    UNIQUE KEY unique_slot (turf_id, start_time, end_time)
);

CREATE TABLE blocked_dates (
    block_id INT AUTO_INCREMENT PRIMARY KEY,
    turf_id INT NOT NULL,
    blocked_date DATE NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_blocked_turf FOREIGN KEY (turf_id) REFERENCES turfs(turf_id) ON DELETE CASCADE,
    UNIQUE KEY unique_blocked_date (turf_id, blocked_date)
);

CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    turf_id INT NOT NULL,
    booking_date DATE NOT NULL,
    time_slot_id INT NOT NULL,
    hours INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    payment_type ENUM('Cash', 'UPI', 'Card', 'Online') NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled', 'booked') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_turf FOREIGN KEY (turf_id) REFERENCES turfs(turf_id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_slot FOREIGN KEY (time_slot_id) REFERENCES time_slots(slot_id) ON DELETE CASCADE
);

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'UPI', 'Card', 'Online') NOT NULL,
    payment_status ENUM('pending', 'paid', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

INSERT INTO users (name, email, password, role) VALUES
('Manager Demo', 'manager@turf.com', '$2y$10$VJ.j6Ed4jA9zfW4AHtRD3eTvjrM1bOW7C7s0nO5OVwOB1p5MNDoAu', 'manager'),
('Player Demo', 'player@turf.com', '$2y$10$VJ.j6Ed4jA9zfW4AHtRD3eTvjrM1bOW7C7s0nO5OVwOB1p5MNDoAu', 'user');

INSERT INTO turfs (turf_name, location, games_available, price_per_hour, photo, manager_id) VALUES
('Green Arena', 'Main Road, Near Stadium', 'Football, Cricket', 1200.00, 'ta.jpg', 1);

INSERT INTO time_slots (turf_id, start_time, end_time) VALUES
(1, '06:00:00', '07:00:00'),
(1, '07:00:00', '08:00:00'),
(1, '08:00:00', '09:00:00'),
(1, '17:00:00', '18:00:00'),
(1, '18:00:00', '19:00:00'),
(1, '19:00:00', '20:00:00');
