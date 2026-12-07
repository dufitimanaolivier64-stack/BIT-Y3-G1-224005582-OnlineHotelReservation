-- =========================================================
-- Online Hotel Reservation System - V6
-- Database Schema
-- =========================================================

CREATE DATABASE IF NOT EXISTS online_hotel_management
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE online_hotel_management;


-- =========================================================
-- TABLE: users
-- =========================================================

CREATE TABLE users (
    user_id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'guest',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),
    UNIQUE KEY username (username),
    UNIQUE KEY email (email)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- TABLE: guests
-- =========================================================

CREATE TABLE guests (
    guest_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,

    PRIMARY KEY (guest_id),

    CONSTRAINT guests_ibfk_1
        FOREIGN KEY (user_id)
        REFERENCES users (user_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- TABLE: rooms
-- =========================================================

CREATE TABLE rooms (
    room_id INT(11) NOT NULL AUTO_INCREMENT,
    room_number VARCHAR(20) NOT NULL,
    room_name VARCHAR(100) DEFAULT NULL,
    room_photo VARCHAR(255) DEFAULT NULL,
    type VARCHAR(50) NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) DEFAULT 'Available',

    PRIMARY KEY (room_id),
    UNIQUE KEY room_number (room_number)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- TABLE: reservations
-- =========================================================

CREATE TABLE reservations (
    reservation_id INT(11) NOT NULL AUTO_INCREMENT,
    guest_id INT(11) NOT NULL,
    room_id INT(11) NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    total DECIMAL(10,2) NOT NULL,

    PRIMARY KEY (reservation_id),

    KEY guest_id (guest_id),
    KEY room_id (room_id),

    CONSTRAINT reservations_ibfk_1
        FOREIGN KEY (guest_id)
        REFERENCES guests (guest_id),

    CONSTRAINT reservations_ibfk_2
        FOREIGN KEY (room_id)
        REFERENCES rooms (room_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- TABLE: password_resets
-- =========================================================

CREATE TABLE password_resets (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY token (token),
    KEY user_id (user_id),
    KEY email (email),
    KEY expires_at (expires_at)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;