<?php

require_once "includes/security.php";

include "db_connect.php";


/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}


/* =========================================================
   VALIDATE USER ID
   ========================================================= */

$user_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if (!$user_id) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK ADMIN ROLE
   ========================================================= */

$role_sql = "
    SELECT user_id, username, role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$role_stmt = $conn->prepare($role_sql);

if (!$role_stmt) {

    die("Database error.");

}

$role_stmt->bind_param("i", $user_id);

$role_stmt->execute();

$role_result = $role_stmt->get_result();

if ($role_result->num_rows !== 1) {

    $role_stmt->close();

    session_destroy();

    header("Location: login.html");
    exit();

}

$current_user = $role_result->fetch_assoc();

$role_stmt->close();


/* =========================================================
   ADMIN ONLY
   ========================================================= */

if ($current_user["role"] !== "admin") {

    header("Location: guest_dashboard.php");
    exit();

}


/* =========================================================
   AUTOMATIC CHECK-OUT
   =========================================================

   This runs automatically whenever the Admin Dashboard
   is opened.

   It finds:

   Confirmed reservations
   +
   checkout date has arrived

   Then:

   Confirmed -> Checked-Out
   Occupied room -> Available

   No manual CHECK-IN or CHECK-OUT is required.
   ========================================================= */

include_once "auto_checkout.php";


/* =========================================================
   RESERVATION STATISTICS
   ========================================================= */

$total_reservations = 0;
$pending_reservations = 0;
$confirmed_reservations = 0;
$checked_in_reservations = 0;
$checked_out_reservations = 0;
$cancelled_reservations = 0;
$rejected_reservations = 0;


$reservation_stats_sql = "
    SELECT
        COUNT(*) AS total_reservations,
        SUM(status = 'Pending') AS pending_reservations,
        SUM(status = 'Confirmed') AS confirmed_reservations,
        SUM(status = 'Checked-In') AS checked_in_reservations,
        SUM(status = 'Checked-Out') AS checked_out_reservations,
        SUM(status = 'Cancelled') AS cancelled_reservations,
        SUM(status = 'Rejected') AS rejected_reservations
    FROM reservations
";


$reservation_stats_result =
    $conn->query($reservation_stats_sql);


if ($reservation_stats_result) {

    $reservation_stats =
        $reservation_stats_result->fetch_assoc();


    $total_reservations =
        (int)($reservation_stats["total_reservations"] ?? 0);

    $pending_reservations =
        (int)($reservation_stats["pending_reservations"] ?? 0);

    $confirmed_reservations =
        (int)($reservation_stats["confirmed_reservations"] ?? 0);

    $checked_in_reservations =
        (int)($reservation_stats["checked_in_reservations"] ?? 0);

    $checked_out_reservations =
        (int)($reservation_stats["checked_out_reservations"] ?? 0);

    $cancelled_reservations =
        (int)($reservation_stats["cancelled_reservations"] ?? 0);

    $rejected_reservations =
        (int)($reservation_stats["rejected_reservations"] ?? 0);

}


/* =========================================================
   GUEST STATISTICS
   ========================================================= */

$total_guests = 0;


$guest_count_result = $conn->query("
    SELECT COUNT(*) AS total_guests
    FROM guests
");


if ($guest_count_result) {

    $guest_count =
        $guest_count_result->fetch_assoc();

    $total_guests =
        (int)($guest_count["total_guests"] ?? 0);

}


/* =========================================================
   ROOM STATISTICS
   ========================================================= */

$total_rooms = 0;
$available_rooms = 0;
$occupied_rooms = 0;


$room_stats_result = $conn->query("
    SELECT
        COUNT(*) AS total_rooms,
        SUM(status = 'Available') AS available_rooms,
        SUM(status = 'Occupied') AS occupied_rooms
    FROM rooms
");


if ($room_stats_result) {

    $room_stats =
        $room_stats_result->fetch_assoc();

    $total_rooms =
        (int)($room_stats["total_rooms"] ?? 0);

    $available_rooms =
        (int)($room_stats["available_rooms"] ?? 0);

    $occupied_rooms =
        (int)($room_stats["occupied_rooms"] ?? 0);

}


/* =========================================================
   ADMIN STATISTICS
   ========================================================= */

$total_admins = 0;


$admin_count_result = $conn->query("
    SELECT COUNT(*) AS total_admins
    FROM users
    WHERE role = 'admin'
");


if ($admin_count_result) {

    $admin_count =
        $admin_count_result->fetch_assoc();

    $total_admins =
        (int)($admin_count["total_admins"] ?? 0);

}


/* =========================================================
   RECENT RESERVATIONS
   ========================================================= */

$recent_reservations = [];


$recent_sql = "
    SELECT
        r.reservation_id,
        g.full_name,
        rm.room_number,
        r.check_in,
        r.check_out,
        r.total,
        r.status
    FROM reservations r
    INNER JOIN guests g
        ON r.guest_id = g.guest_id
    INNER JOIN rooms rm
        ON r.room_id = rm.room_id
    ORDER BY r.reservation_id DESC
    LIMIT 10
";


$recent_result = $conn->query($recent_sql);


if ($recent_result) {

    while ($row = $recent_result->fetch_assoc()) {

        $recent_reservations[] = $row;

    }

}


/* =========================================================
   STATUS CLASS
   ========================================================= */

function statusClass($status)
{

    switch ($status) {

        case "Pending":
            return "pending";

        case "Confirmed":
            return "confirmed";

        case "Checked-In":
            return "checked-in";

        case "Checked-Out":
            return "checked-out";

        case "Cancelled":
            return "cancelled";

        case "Rejected":
            return "rejected";

        default:
            return "";

    }

}

?>


<!DOCTYPE html>
<html lang="en">


<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Admin Dashboard - Online Hotel Reservation System
    </title>


    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =====================================================
           GENERAL
           ===================================================== */

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {

            margin: 0;
            padding: 0;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background: #f4f7fb;

            color: #092A3D;

        }


        /* =====================================================
           HEADER
           ===================================================== */

        .site-header {

            width: 100%;

            background: #092A3D;

            color: white;

            box-shadow:
                0 3px 10px
                rgba(0, 0, 0, 0.15);

        }


        .header-container {

            max-width: 1500px;

            margin: 0 auto;

            padding: 18px 30px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 30px;

        }


        .header-container h1 {

            margin: 0;

            color: white;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            font-size: 28px;

            line-height: 1.2;

            white-space: nowrap;

        }


        /* =====================================================
           NAVIGATION
           ===================================================== */

        .main-nav {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 5px;

            flex-wrap: wrap;

        }


        .main-nav a {

            color: white;

            text-decoration: none;

            padding: 10px 13px;

            border-radius: 5px;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            font-weight: bold;

            font-size: 13px;

            transition:
                background 0.3s ease,
                color 0.3s ease;

        }


        .main-nav a:hover {

            background: #198754;

            color: white;

        }


        .main-nav a.active {

            background: #198754;

            color: white;

        }


        .main-nav a:focus {

            outline:
                3px solid
                rgba(255,255,255,0.5);

            outline-offset: 2px;

        }


        /* =====================================================
           DASHBOARD CONTAINER
           ===================================================== */

        .dashboard-container {

            width: 100%;

            max-width: 1400px;

            margin: 0 auto;

            padding:
                30px 25px 50px;

        }


        /* =====================================================
           WELCOME
           ===================================================== */

        .welcome-section {

            width: 100%;

            max-width: 950px;

            margin:
                0 auto 35px;

            padding: 28px;

            background: white;

            border-radius: 12px;

            text-align: center;

            border-top:
                5px solid #198754;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.08);

        }


        .welcome-section h2 {

            margin:
                0 0 12px;

            color: #092A3D;

            font-size: 27px;

        }


        .welcome-section p {

            margin: 7px 0;

            color: #555;

            line-height: 1.6;

        }


        .welcome-section strong {

            color: #198754;

        }


        /* =====================================================
           SECTION TITLES
           ===================================================== */

        .section-title {

            margin:
                35px 0 20px;

            text-align: center;

            color: #092A3D;

            font-size: 25px;

            font-weight: bold;

        }


        /* =====================================================
           RESERVATION STATISTICS
           ===================================================== */

        .stats-section {

            width: 100%;

            max-width: 1200px;

            margin:
                0 auto 40px;

        }


        .stats-grid {

            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 18px;

            padding: 25px;

            background: white;

            border-radius: 12px;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.08);

        }


        .stat-card {

            min-height: 125px;

            padding: 20px 12px;

            display: flex;

            flex-direction: column;

            align-items: center;

            justify-content: center;

            text-align: center;

            background: white;

            border:
                1px solid #e1e6ea;

            border-top:
                4px solid #092A3D;

            border-radius: 9px;

            box-shadow:
                0 4px 10px
                rgba(0, 0, 0, 0.07);

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;

        }


        .stat-card:hover {

            transform:
                translateY(-3px);

            box-shadow:
                0 8px 16px
                rgba(0, 0, 0, 0.12);

        }


        .stat-card h3 {

            margin:
                0 0 10px;

            font-size: 15px;

            line-height: 1.3;

            color: #092A3D;

        }


        .stat-card .number {

            margin: 0;

            font-size: 30px;

            font-weight: bold;

            color: #198754;

        }


        /* =====================================================
           ROOM INFORMATION
           ===================================================== */

        .room-section {

            width: 100%;

            max-width: 950px;

            margin:
                0 auto 40px;

        }


        .room-grid {

            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 18px;

            padding: 25px;

            background: white;

            border-radius: 12px;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.08);

        }


        .room-card {

            min-height: 125px;

            padding: 20px;

            display: flex;

            flex-direction: column;

            align-items: center;

            justify-content: center;

            text-align: center;

            background: white;

            border:
                1px solid #e1e6ea;

            border-top:
                4px solid #198754;

            border-radius: 9px;

            box-shadow:
                0 4px 10px
                rgba(0, 0, 0, 0.07);

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;

        }


        .room-card:hover {

            transform:
                translateY(-3px);

            box-shadow:
                0 8px 16px
                rgba(0, 0, 0, 0.12);

        }


        .room-card h3 {

            margin:
                0 0 10px;

            font-size: 16px;

            color: #092A3D;

        }


        .room-card .number {

            margin: 0;

            font-size: 30px;

            font-weight: bold;

            color: #198754;

        }


        /* =====================================================
           SYSTEM MANAGEMENT
           ===================================================== */

        .management-section {

            width: 100%;

            max-width: 1200px;

            margin:
                0 auto 45px;

        }


        .management-grid {

            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 22px;

        }


        .management-card {

            width: 100%;

            min-height: 205px;

            padding: 25px 20px;

            display: flex;

            flex-direction: column;

            align-items: center;

            justify-content: flex-start;

            text-align: center;

            background: white;

            border:
                1px solid #e1e6ea;

            border-top:
                4px solid #092A3D;

            border-radius: 10px;

            box-shadow:
                0 5px 14px
                rgba(0, 0, 0, 0.08);

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;

        }


        .management-card:hover {

            transform:
                translateY(-4px);

            box-shadow:
                0 8px 18px
                rgba(0, 0, 0, 0.13);

        }


        .management-card h3 {

            width: 100%;

            margin:
                0 0 20px;

            color: #092A3D;

            font-size: 18px;

            line-height: 1.35;

        }


        .management-buttons {

            width: 100%;

            display: flex;

            flex-direction: column;

            align-items: center;

            gap: 10px;

        }


        .management-buttons a {

            width: 100%;

            max-width: 230px;

            min-height: 42px;

            padding: 10px 15px;

            display: flex;

            align-items: center;

            justify-content: center;

            text-align: center;

            border-radius: 6px;

            background: #092A3D;

            color: white;

            text-decoration: none;

            font-size: 13px;

            font-weight: bold;

            transition:
                background 0.2s ease,
                transform 0.2s ease;

        }


        .management-buttons a:hover {

            background: #198754;

            transform:
                translateY(-1px);

        }


        .management-buttons a.green {

            background: #198754;

        }


        .management-buttons a.green:hover {

            background: #157347;

        }


        /* =====================================================
           AUTOMATIC CHECK-OUT INFORMATION
           ===================================================== */

        .automatic-checkout-card {

            border-top:
                4px solid #198754;

        }


        .automatic-checkout-message {

            width: 100%;

            max-width: 300px;

            padding: 14px;

            background: #d1e7dd;

            color: #0f5132;

            border-radius: 7px;

            font-size: 13px;

            line-height: 1.5;

        }


        .automatic-checkout-message strong {

            display: block;

            margin-bottom: 5px;

        }


        /* =====================================================
           RECENT RESERVATIONS
           ===================================================== */

        .recent-section {

            width: 100%;

            max-width: 1200px;

            margin:
                0 auto 40px;

        }


        .recent-table-container {

            width: 100%;

            overflow-x: auto;

            background: white;

            padding: 20px;

            border-radius: 12px;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.08);

        }


        .recent-table {

            width: 100%;

            min-width: 850px;

            border-collapse: collapse;

            text-align: center;

        }


        .recent-table th {

            padding:
                13px 10px;

            background: #092A3D;

            color: white;

            text-align: center;

            font-size: 13px;

        }


        .recent-table td {

            padding:
                12px 10px;

            border-bottom:
                1px solid #e5e5e5;

            text-align: center;

            font-size: 13px;

        }


        .recent-table tbody tr:hover td {

            background: #f4f7fb;

        }


        /* =====================================================
           STATUS BADGES
           ===================================================== */

        .status {

            display: inline-block;

            padding:
                5px 10px;

            border-radius: 5px;

            font-size: 12px;

            font-weight: bold;

            white-space: nowrap;

        }


        .status.pending {

            background: #fff3cd;

            color: #856404;

        }


        .status.confirmed {

            background: #cfe2ff;

            color: #084298;

        }


        .status.checked-in {

            background: #d1e7dd;

            color: #0f5132;

        }


        .status.checked-out {

            background: #cfe2ff;

            color: #084298;

        }


        .status.cancelled {

            background: #f8d7da;

            color: #842029;

        }


        .status.rejected {

            background: #e2e3e5;

            color: #41464b;

        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {

            width: 100%;

            margin-top: 20px;

            padding: 20px;

            background: #092A3D;

            color: white;

            text-align: center;

            font-size: 14px;

        }


        /* =====================================================
           TABLET
           ===================================================== */

        @media (max-width: 1100px) {

            .header-container {

                flex-direction: column;

                justify-content: center;

                text-align: center;

            }


            .header-container h1 {

                white-space: normal;

            }


            .main-nav {

                justify-content: center;

            }


            .stats-grid {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

            }


            .management-grid {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

            }

        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 650px) {

            .header-container {

                padding:
                    15px 10px;

            }


            .header-container h1 {

                font-size: 21px;

            }


            .main-nav {

                width: 100%;

                justify-content: center;

                gap: 3px;

            }


            .main-nav a {

                padding:
                    8px 8px;

                font-size: 11px;

            }


            .dashboard-container {

                padding:
                    20px 12px 35px;

            }


            .welcome-section {

                padding:
                    20px 15px;

            }


            .welcome-section h2 {

                font-size: 23px;

            }


            .section-title {

                font-size: 22px;

            }


            .stats-grid {

                grid-template-columns: 1fr;

                padding: 18px;

            }


            .room-grid {

                grid-template-columns: 1fr;

                padding: 18px;

            }


            .management-grid {

                grid-template-columns: 1fr;

            }


            .management-card {

                min-height: 175px;

            }


            .recent-table th,
            .recent-table td {

                font-size: 11px;

                padding:
                    9px 7px;

            }

        }


        @media (max-width: 400px) {

            .header-container h1 {

                font-size: 19px;

            }


            .main-nav a {

                padding:
                    7px 6px;

                font-size: 10px;

            }

        }

    </style>

</head>


<body class="admin-page">


<!-- =========================================================
     HEADER
     ========================================================= -->

<header class="site-header">

    <div class="header-container">

        <h1>
            Online Hotel Reservation System
        </h1>


        <nav class="main-nav">

            <a
                href="admin_dashboard.php"
                class="active"
            >
                ADMIN DASHBOARD
            </a>


            <a href="admin_reservations.php">
                RESERVATIONS
            </a>


            <a href="admin_add_admin.php">
                ADD ADMIN
            </a>


            <a href="admin_manage_admins.php">
                MANAGE ADMIN
            </a>


            <a href="logout.php">
                LOGOUT
            </a>

        </nav>

    </div>

</header>


<!-- =========================================================
     MAIN DASHBOARD
     ========================================================= -->

<main class="dashboard-container">


    <!-- =====================================================
         WELCOME
         ===================================================== -->

    <section class="welcome-section">

        <h2>

            Welcome,
            <?php echo e($current_user["username"]); ?>

        </h2>


        <p>

            You are logged in as

            <strong>
                Administrator
            </strong>.

        </p>


        <p>

            Use the management sections below to manage
            reservations, rooms, guests, automatic checkout,
            and administrators.

        </p>

    </section>


    <!-- =====================================================
         RESERVATION STATISTICS
         ===================================================== -->

    <section class="stats-section">

        <h2 class="section-title">
            Reservation Statistics
        </h2>


        <div class="stats-grid">


            <div class="stat-card">

                <h3>
                    Total Reservations
                </h3>

                <p class="number">
                    <?php echo $total_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Pending
                </h3>

                <p class="number">
                    <?php echo $pending_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Confirmed
                </h3>

                <p class="number">
                    <?php echo $confirmed_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Checked-In
                </h3>

                <p class="number">
                    <?php echo $checked_in_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Checked-Out
                </h3>

                <p class="number">
                    <?php echo $checked_out_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Cancelled
                </h3>

                <p class="number">
                    <?php echo $cancelled_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Rejected
                </h3>

                <p class="number">
                    <?php echo $rejected_reservations; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>
                    Total Guests
                </h3>

                <p class="number">
                    <?php echo $total_guests; ?>
                </p>

            </div>


        </div>

    </section>


    <!-- =====================================================
         ROOM INFORMATION
         ===================================================== -->

    <section class="room-section">

        <h2 class="section-title">
            Room Information
        </h2>


        <div class="room-grid">


            <div class="room-card">

                <h3>
                    Total Rooms
                </h3>

                <p class="number">
                    <?php echo $total_rooms; ?>
                </p>

            </div>


            <div class="room-card">

                <h3>
                    Available Rooms
                </h3>

                <p class="number">
                    <?php echo $available_rooms; ?>
                </p>

            </div>


            <div class="room-card">

                <h3>
                    Occupied Rooms
                </h3>

                <p class="number">
                    <?php echo $occupied_rooms; ?>
                </p>

            </div>


        </div>

    </section>


    <!-- =====================================================
         SYSTEM MANAGEMENT
         ===================================================== -->

    <section class="management-section">

        <h2 class="section-title">
            System Management
        </h2>


        <div class="management-grid">


            <!-- RESERVATION MANAGEMENT -->

            <div class="management-card">

                <h3>
                    Reservation Management
                </h3>


                <div class="management-buttons">

                    <a href="admin_reservations.php">
                        Manage Reservations
                    </a>


                    <a
                        href="admin_reservation_history.php"
                        class="green"
                    >
                        Reservation History
                    </a>

                </div>

            </div>


            <!-- ROOM MANAGEMENT -->

            <div class="management-card">

                <h3>
                    Room Management
                </h3>


                <div class="management-buttons">

                    <a href="admin_rooms.php">
                        Manage Rooms
                    </a>

                </div>

            </div>


            <!-- GUEST MANAGEMENT -->

            <div class="management-card">

                <h3>
                    Guest Management
                </h3>


                <div class="management-buttons">

                    <a href="admin_guests.php">
                        Manage Guests
                    </a>

                </div>

            </div>


            <!-- AUTOMATIC CHECK-OUT -->

            <div class="management-card automatic-checkout-card">

                <h3>
                    Automatic Check-Out
                </h3>


                <div class="automatic-checkout-message">

                    <strong>
                        System Controlled
                    </strong>

                    Confirmed reservations are
                    automatically checked out when
                    their checkout date arrives.

                </div>

            </div>


            <!-- RESERVATION DOCUMENTS -->

            <div class="management-card">

                <h3>
                    Reservation Documents
                </h3>


                <div class="management-buttons">

                    <a href="admin_reservations.php">
                        Guest Documents
                    </a>


                    <a
                        href="admin_reservation_history.php"
                        class="green"
                    >
                        View History
                    </a>

                </div>

            </div>


            <!-- ADMINISTRATOR MANAGEMENT -->

            <div class="management-card">

                <h3>
                    Administrator Management
                </h3>


                <div class="management-buttons">

                    <a
                        href="admin_add_admin.php"
                        class="green"
                    >
                        Add New Admin
                    </a>


                    <a href="admin_manage_admins.php">
                        Manage Administrators
                    </a>

                </div>

            </div>


        </div>

    </section>


    <!-- =====================================================
         RECENT RESERVATIONS
         ===================================================== -->

    <section class="recent-section">

        <h2 class="section-title">
            Recent Reservations
        </h2>


        <div class="recent-table-container">

            <table class="recent-table">


                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Guest
                        </th>

                        <th>
                            Room
                        </th>

                        <th>
                            Check-In
                        </th>

                        <th>
                            Check-Out
                        </th>

                        <th>
                            Total
                        </th>

                        <th>
                            Status
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <?php if (empty($recent_reservations)): ?>


                        <tr>

                            <td colspan="7">

                                No reservations found.

                            </td>

                        </tr>


                    <?php else: ?>


                        <?php foreach (
                            $recent_reservations
                            as $reservation
                        ): ?>


                            <tr>


                                <td>

                                    <?php

                                    echo e(
                                        $reservation["reservation_id"]
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo e(
                                        $reservation["full_name"]
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo e(
                                        $reservation["room_number"]
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo e(
                                        $reservation["check_in"]
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo e(
                                        $reservation["check_out"]
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo number_format(
                                        (float)$reservation["total"]
                                    );

                                    ?>

                                    RWF

                                </td>


                                <td>


                                    <span
                                        class="status <?php

                                        echo e(
                                            statusClass(
                                                $reservation["status"]
                                            )
                                        );

                                        ?>"
                                    >

                                        <?php

                                        echo e(
                                            $reservation["status"]
                                        );

                                        ?>

                                    </span>


                                </td>


                            </tr>


                        <?php endforeach; ?>


                    <?php endif; ?>


                </tbody>

            </table>

        </div>

    </section>


</main>


<!-- =========================================================
     FOOTER
     ========================================================= -->

<footer>

    © 2026 Online Hotel Reservation System

</footer>


</body>

</html>