# Online Hotel Reservation System

## Project Overview

The Online Hotel Reservation System is a web-based hotel reservation application developed using HTML5, CSS3, JavaScript, PHP, and MySQL.

The system allows guests to view available hotel rooms, make reservations, view their reservations, cancel eligible reservations, and manage their accounts.

Administrators can manage rooms, manage reservations, check guests in and out, and monitor hotel operations.

The project was developed as part of the Business Information Technology web development project requirements.

---

## Technologies Used

### Frontend

- HTML5
- CSS3
- JavaScript
- DOM manipulation
- Fetch API
- AJAX
- JSON

### Backend

- PHP 8.2.12
- PHP Sessions
- MySQLi
- PDO
- Prepared Statements

### Database

- MySQL / MariaDB
- phpMyAdmin
- InnoDB
- UTF-8 / utf8mb4

### Additional Tools

- XAMPP
- Apache
- PHPMailer
- jsPDF

---

## Main Features

### Guest Features

- Guest registration
- Guest login and logout
- Password hashing
- Password reset through email
- View hotel rooms
- View room details
- Make reservations
- Server-side reservation validation
- View personal reservations
- Cancel eligible reservations
- Delete cancelled reservations
- Generate reservation documents

### Administrator Features

- Administrator login
- Admin dashboard
- Add rooms
- View rooms
- Edit rooms
- Delete rooms where permitted
- Manage reservations
- Confirm reservations
- Reject reservations
- Check guests in
- Check guests out
- Manage room availability
- View rejected reservations
- Delete eligible reservations

### Technical Features

- Session-based authentication
- Prepared SQL statements
- Database transactions
- Server-side validation
- CSRF protection
- Output escaping
- Password hashing
- AJAX requests
- JSON API
- PDO prepared statement support
- Responsive web design

---

## Project Structure

```text
mine_version_6/
│
├── admin_dashboard.php
├── admin_reservations.php
├── admin_rejected_reservations.php
├── admin_rooms.php
│
├── add_room.php
├── add_room_process.php
├── edit_room.php
├── update_room_process.php
│
├── reservation.php
├── reservation_process.php
├── my_reservations.php
├── cancel_reservation.php
├── cancel_reservation_process.php
├── delete_reservation.php
├── guest_delete_reservation_process.php
│
├── rooms.php
├── api_rooms.php
│
├── login.php
├── register.php
├── register.html
├── logout.php
│
├── forgotpassword.php
├── resetpassword.php
├── updatepassword.php
│
├── db.php
├── db_connect.php
├── db_pdo.php
├── csrf.php
├── csrf_token.php
│
├── includes/
│   └── security.php
│
├── css/
├── js/
├── images/
├── PHPMailer/
│
├── schema.sql
├── seed.sql
├── .gitignore
└── README.md