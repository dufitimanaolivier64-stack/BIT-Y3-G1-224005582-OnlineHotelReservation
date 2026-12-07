-- =========================================================
-- Online Hotel Reservation System - V6
-- Sample / Seed Data
-- =========================================================

USE online_hotel_management;


-- =========================================================
-- SAMPLE USERS
-- =========================================================

INSERT INTO users
(username, email, password_hash, role)
VALUES
(
    'Demo Guest',
    'guest@example.com',
    '$2y$10$vjcYIc7eVA.XyUn3ZBSlye3X14BD8zFJHXt5J.Wo.7KD2oL07j5.K',
    'guest'
),
(
    'Demo Admin',
    'admin@example.com',
    '$2y$10$vjcYIc7eVA.XyUn3ZBSlye3X14BD8zFJHXt5J.Wo.7KD2oL07j5.K',
    'admin'
);


-- =========================================================
-- SAMPLE GUEST
-- =========================================================

INSERT INTO guests
(user_id, full_name, email, phone)
VALUES
(
    1,
    'Demo Guest',
    'guest@example.com',
    '+250 780 000 001'
);


-- =========================================================
-- SAMPLE ROOMS
-- =========================================================

INSERT INTO rooms
(room_number, room_name, room_photo, type, price_per_night, status)
VALUES
(
    '101',
    'Standard Room',
    NULL,
    'Single Room',
    25000.00,
    'Available'
),
(
    '102',
    'Deluxe Room',
    NULL,
    'Single Room',
    40000.00,
    'Available'
),
(
    '201',
    'Family Room',
    NULL,
    'Hotel Suite',
    75000.00,
    'Available'
),
(
    '202',
    'Luxury Suite',
    NULL,
    'Hotel Suite',
    100000.00,
    'Maintenance'
);


-- =========================================================
-- SAMPLE RESERVATION
-- =========================================================

INSERT INTO reservations
(guest_id, room_id, check_in, check_out, status, total)
VALUES
(
    1,
    1,
    '2027-01-10',
    '2027-01-12',
    'Checked-Out',
    50000.00
);