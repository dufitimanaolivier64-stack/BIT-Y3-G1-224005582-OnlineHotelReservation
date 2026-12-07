<?php

require_once "includes/security.php";

include "db_connect.php";


/* =========================================================
   STEP 9 — SECURITY AND VALIDATION
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}


/* =========================================================
   VALIDATE LOGGED-IN USER ID
   ========================================================= */

$userID = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if ($userID === false || $userID <= 0) {

    session_destroy();

    http_response_code(401);

    die("Invalid user session.");

}


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    http_response_code(500);
    die("Unable to verify user role.");

}

$roleStmt->bind_param("i", $userID);

if (!$roleStmt->execute()) {

    $roleStmt->close();

    http_response_code(500);
    die("Unable to verify user role.");

}

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows === 0) {

    $roleStmt->close();

    http_response_code(403);
    die("User account not found.");

}

$userData = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   ADMIN-ONLY ACCESS
   ========================================================= */

if (
    !isset($userData["role"]) ||
    strtolower(trim($userData["role"])) !== "admin"
) {

    http_response_code(403);

    die("Access denied. Administrator privileges are required.");

}


/* =========================================================
   GET ALL RESERVATIONS
   ========================================================= */

$sql = "
    SELECT

        reservations.reservation_id,
        reservations.check_in,
        reservations.check_out,
        reservations.status,
        reservations.total,

        guests.full_name,
        guests.email,
        guests.phone,

        rooms.room_id,
        rooms.room_number,
        rooms.room_name,
        rooms.room_photo,
        rooms.type,
        rooms.price_per_night

    FROM reservations

    LEFT JOIN guests
        ON reservations.guest_id = guests.guest_id

    LEFT JOIN rooms
        ON reservations.room_id = rooms.room_id

    ORDER BY reservations.reservation_id DESC
";

$result = $conn->query($sql);

if (!$result) {

    http_response_code(500);
    die("Unable to load reservations.");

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
        Reservation Management - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =====================================================
           PAGE
           ===================================================== */

        body {
            margin: 0;
            background: #f4f7fb;
            font-family: "Bookman Old Style", Georgia, serif;
            color: #222;
        }


        /* =====================================================
           ADMIN HEADER
           ===================================================== */

        .site-header {
            width: 100%;
            background: #092A3D;
            color: white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
        }

        .header-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 18px 30px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 30px;
            box-sizing: border-box;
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
            font-size: 14px;

            transition:
                background 0.3s ease,
                color 0.3s ease;
        }

        .main-nav a:hover {
            background: #198754;
            color: white;
        }

        .main-nav a:focus {
            outline: 3px solid rgba(255, 255, 255, 0.5);
            outline-offset: 2px;
        }

        .main-nav .active {
            background: #198754;
            color: white;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            width: 100%;
            max-width: 1600px;

            margin: 0 auto;
            padding: 30px;

            box-sizing: border-box;
        }

        main > h2 {
            text-align: center;

            color: #092A3D;

            margin: 10px 0;
            font-size: 28px;
        }

        main > p {
            text-align: center;

            color: #555;

            margin: 0 0 25px;
            line-height: 1.6;
        }


        /* =====================================================
           BACK TO DASHBOARD
           ===================================================== */

        .back-dashboard-button {
            display: inline-block;

            background: #092A3D;
            color: white;

            text-decoration: none;

            padding: 10px 18px;
            border-radius: 6px;

            font-weight: bold;
            font-size: 14px;

            margin-bottom: 20px;

            transition: background 0.3s ease;
        }

        .back-dashboard-button:hover {
            background: #198754;
        }


        /* =====================================================
           RESERVATION OPTIONS
           ===================================================== */

        .reservation-links {
            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;

            width: 100%;
            max-width: 900px;

            margin: 25px auto;
        }

        .reservation-option {
            background: white;

            padding: 22px;

            border-radius: 10px;

            text-align: center;

            box-shadow:
                0 4px 12px
                rgba(0, 0, 0, 0.10);

            box-sizing: border-box;

            border-top: 5px solid #092A3D;
        }

        .reservation-option h3 {
            color: #092A3D;
            margin: 0 0 10px;
        }

        .reservation-option p {
            min-height: 45px;

            line-height: 1.5;

            color: #555;
        }

        .reservation-option a {
            display: inline-block;

            width: 100%;

            box-sizing: border-box;

            padding: 11px 15px;

            color: white;

            text-decoration: none;

            border-radius: 6px;

            font-weight: bold;

            margin-top: 10px;

            transition: background 0.3s ease;
        }

        .rejected-option {
            border-top-color: #dc3545;
        }

        .rejected-option a {
            background: #dc3545;
        }

        .rejected-option a:hover {
            background: #b02a37;
        }

        .history-option {
            border-top-color: #0d6efd;
        }

        .history-option a {
            background: #0d6efd;
        }

        .history-option a:hover {
            background: #0a58ca;
        }


        /* =====================================================
           SEARCH
           ===================================================== */

        .search-box {
            width: 100%;
            max-width: 700px;

            margin: 30px auto;

            text-align: center;
        }

        .search-box input {
            width: 100%;

            box-sizing: border-box;

            padding: 14px 16px;

            border: 1px solid #ccc;
            border-radius: 7px;

            font-size: 15px;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background: white;
        }

        .search-box input:focus {
            outline: none;

            border-color: #198754;

            box-shadow:
                0 0 0 3px
                rgba(25, 135, 84, 0.15);
        }


        /* =====================================================
           RESERVATION TABLE
           ===================================================== */

        .reservation-container {
            width: 100%;

            margin-top: 20px;

            background: white;

            border-radius: 10px;

            box-shadow:
                0 3px 12px
                rgba(0, 0, 0, 0.10);

            box-sizing: border-box;

            overflow-x: auto;
        }

        .reservation-container table {
            width: 100%;

            min-width: 1200px;

            border-collapse: collapse;
            table-layout: fixed;
        }

        .reservation-container th,
        .reservation-container td {
            padding: 8px 5px;

            border: 1px solid #ddd;

            text-align: center;
            vertical-align: middle;

            word-wrap: break-word;
            overflow-wrap: anywhere;

            box-sizing: border-box;
        }

        .reservation-container th {
            background: #092A3D;
            color: white;

            font-size: 11px;
            line-height: 1.2;
        }

        .reservation-container td {
            font-size: 11px;
            line-height: 1.3;
        }

        .reservation-container tbody tr:nth-child(even) {
            background: #f8fafb;
        }

        .reservation-container tbody tr:hover {
            background: #eef6f2;
        }


        /* =====================================================
           COLUMN WIDTHS
           ===================================================== */

        .reservation-container th:nth-child(1),
        .reservation-container td:nth-child(1) {
            width: 6%;
        }

        .reservation-container th:nth-child(2),
        .reservation-container td:nth-child(2) {
            width: 9%;
        }

        .reservation-container th:nth-child(3),
        .reservation-container td:nth-child(3) {
            width: 10%;
        }

        .reservation-container th:nth-child(4),
        .reservation-container td:nth-child(4) {
            width: 8%;
        }

        .reservation-container th:nth-child(5),
        .reservation-container td:nth-child(5) {
            width: 7%;
        }

        .reservation-container th:nth-child(6),
        .reservation-container td:nth-child(6) {
            width: 6%;
        }

        .reservation-container th:nth-child(7),
        .reservation-container td:nth-child(7) {
            width: 8%;
        }

        .reservation-container th:nth-child(8),
        .reservation-container td:nth-child(8) {
            width: 7%;
        }

        .reservation-container th:nth-child(9),
        .reservation-container td:nth-child(9) {
            width: 8%;
        }

        .reservation-container th:nth-child(10),
        .reservation-container td:nth-child(10) {
            width: 8%;
        }

        .reservation-container th:nth-child(11),
        .reservation-container td:nth-child(11) {
            width: 7%;
        }

        .reservation-container th:nth-child(12),
        .reservation-container td:nth-child(12) {
            width: 7%;
        }

        .reservation-container th:nth-child(13),
        .reservation-container td:nth-child(13) {
            width: 13%;
        }


        /* =====================================================
           ROOM PHOTO
           ===================================================== */

        .room-photo {
            width: 55px;
            height: 45px;

            object-fit: cover;

            border-radius: 5px;

            border: 1px solid #ddd;

            display: block;

            margin: auto;
        }

        .no-photo {
            color: #777;
            font-size: 10px;
        }

        .room-name {
            font-weight: bold;
            color: #092A3D;
        }

        .room-number {
            font-weight: bold;
        }

        .total-amount {
            font-weight: bold;
            color: #092A3D;
        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status {
            display: inline-block;

            padding: 5px 6px;

            border-radius: 5px;

            font-weight: bold;

            font-size: 10px;

            line-height: 1.2;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #cfe2ff;
            color: #084298;
        }

        .status-checked-in {
            background: #ffe5d0;
            color: #9a3412;
        }

        .status-checked-out {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-cancelled {
            background: #e2e3e5;
            color: #41464b;
        }

        .status-rejected {
            background: #f8d7da;
            color: #842029;
        }


        /* =====================================================
           ACTION BUTTONS
           ===================================================== */

        .action-cell {
            width: 13%;
        }

        .action-button {
            display: inline-block;

            padding: 5px 6px;

            margin: 2px;

            color: white;

            text-decoration: none;

            border-radius: 4px;

            font-size: 10px;

            font-weight: bold;

            line-height: 1.2;

            box-sizing: border-box;

            transition: background 0.2s ease;
        }

        .confirm-button {
            background: #198754;
        }

        .confirm-button:hover {
            background: #146c43;
        }

        .reject-button {
            background: #dc3545;
        }

        .reject-button:hover {
            background: #b02a37;
        }

        .cancel-button {
            background: #fd7e14;
        }

        .cancel-button:hover {
            background: #ca6510;
        }

        .document-button {
            background: #092A3D;
        }

        .document-button:hover {
            background: #198754;
        }

        .not-available {
            color: #777;
            font-size: 10px;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 1000px) {

            .header-container {
                flex-direction: column;
                justify-content: center;

                text-align: center;

                padding: 18px 20px;
            }

            .header-container h1 {
                white-space: normal;
                font-size: 25px;
            }

            .main-nav {
                justify-content: center;
            }

            main {
                padding: 20px;
            }

        }


        @media (max-width: 700px) {

            .header-container {
                padding: 15px 10px;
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
                padding: 8px 9px;
                font-size: 12px;
            }

            main {
                width: 100%;
                padding: 10px;
            }

            main > h2 {
                font-size: 23px;
            }

            .back-dashboard-button {
                font-size: 12px;
                padding: 8px 12px;
            }

            .reservation-links {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .reservation-option {
                padding: 18px;
            }

            .reservation-container {
                overflow-x: auto;
            }

            .reservation-container th {
                font-size: 8px;
                padding: 5px 3px;
            }

            .reservation-container td {
                font-size: 8px;
                padding: 5px 3px;
            }

            .room-photo {
                width: 40px;
                height: 34px;
            }

            .status {
                font-size: 8px;
                padding: 4px;
            }

            .action-button {
                font-size: 8px;
                padding: 4px;
            }

        }


        @media (max-width: 450px) {

            .header-container h1 {
                font-size: 19px;
            }

            .main-nav a {
                padding: 7px 6px;
                font-size: 10px;
            }

            main > h2 {
                font-size: 21px;
            }

            .reservation-container th {
                font-size: 7px;
                padding: 4px 2px;
            }

            .reservation-container td {
                font-size: 7px;
                padding: 4px 2px;
            }

            .room-photo {
                width: 32px;
                height: 28px;
            }

            .action-button {
                font-size: 7px;
                padding: 3px;
            }

        }

    </style>

</head>


<body class="admin-page">


<header class="site-header">

    <div class="header-container">

        <h1>
            Online Hotel Reservation System
        </h1>

        <nav class="main-nav">

            <a href="admin_dashboard.php">
                ADMIN DASHBOARD
            </a>

            <a
                href="admin_reservations.php"
                class="active"
            >
                RESERVATIONS
            </a>

            <a href="logout.php">
                LOGOUT
            </a>

        </nav>

    </div>

</header>


<main>


    <!-- =====================================================
         BACK TO DASHBOARD
         ===================================================== -->

    <a
        href="admin_dashboard.php"
        class="back-dashboard-button"
    >
        ← BACK TO DASHBOARD
    </a>


    <h2>
        Reservation Management
    </h2>

    <p>
        Manage hotel reservations from one place.
    </p>


    <!-- =====================================================
         RESERVATION HISTORY OPTIONS
         ===================================================== -->

    <section class="reservation-links">

        <div class="reservation-option rejected-option">

            <h3>
                Rejected Reservations
            </h3>

            <p>
                View and manage reservations
                that were rejected.
            </p>

            <a href="admin_rejected_reservations.php">
                VIEW REJECTED RESERVATIONS
            </a>

        </div>


        <div class="reservation-option history-option">

            <h3>
                Reservation History
            </h3>

            <p>
                View previous completed,
                cancelled, and rejected reservations.
            </p>

            <a href="admin_reservation_history.php">
                VIEW RESERVATION HISTORY
            </a>

        </div>

    </section>


    <!-- =====================================================
         SEARCH
         ===================================================== -->

    <div class="search-box">

        <input
            type="text"
            id="reservationSearch"
            placeholder="Search by guest name, room number, room name, reservation ID, or status..."
            onkeyup="searchReservations()"
        >

    </div>


    <!-- =====================================================
         RESERVATION TABLE
         ===================================================== -->

    <div class="reservation-container">

        <table id="reservationTable">

            <thead>

                <tr>

                    <th>
                        Reservation ID
                    </th>

                    <th>
                        Guest Name
                    </th>

                    <th>
                        Email
                    </th>

                    <th>
                        Phone
                    </th>

                    <th>
                        Room Photo
                    </th>

                    <th>
                        Room Number
                    </th>

                    <th>
                        Room Name
                    </th>

                    <th>
                        Room Type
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

                    <th>
                        Action
                    </th>

                </tr>

            </thead>


            <tbody>


                <?php while ($row = $result->fetch_assoc()) { ?>


                    <?php

                    $reservationID = filter_var(
                        $row["reservation_id"],
                        FILTER_VALIDATE_INT
                    );

                    $status = trim(
                        (string) (
                            $row["status"] ?? ""
                        )
                    );

                    ?>


                    <tr>


                        <!-- RESERVATION ID -->

                        <td>

                            <?php
                            echo e($reservationID);
                            ?>

                        </td>


                        <!-- GUEST NAME -->

                        <td>

                            <?php
                            echo e(
                                $row["full_name"] ?? ""
                            );
                            ?>

                        </td>


                        <!-- EMAIL -->

                        <td>

                            <?php
                            echo e(
                                $row["email"] ?? ""
                            );
                            ?>

                        </td>


                        <!-- PHONE -->

                        <td>

                            <?php
                            echo e(
                                $row["phone"] ?? ""
                            );
                            ?>

                        </td>


                        <!-- ROOM PHOTO -->

                        <td>

                            <?php

                            $roomPhoto = trim(
                                (string) (
                                    $row["room_photo"] ?? ""
                                )
                            );

                            $hasRoomPhoto = false;

                            if (
                                $roomPhoto !== "" &&
                                !preg_match(
                                    '/^(https?:\/\/|data:|javascript:)/i',
                                    $roomPhoto
                                )
                            ) {

                                if (file_exists($roomPhoto)) {

                                    $hasRoomPhoto = true;

                                }

                            }

                            if ($hasRoomPhoto) {

                            ?>

                                <img
                                    src="<?php echo e($roomPhoto); ?>"
                                    class="room-photo"
                                    alt="Room Photo"
                                >

                            <?php

                            } else {

                            ?>

                                <span class="no-photo">
                                    No Photo
                                </span>

                            <?php

                            }

                            ?>

                        </td>


                        <!-- ROOM NUMBER -->

                        <td>

                            <span class="room-number">

                                <?php
                                echo e(
                                    $row["room_number"] ?? ""
                                );
                                ?>

                            </span>

                        </td>


                        <!-- ROOM NAME -->

                        <td>

                            <span class="room-name">

                                <?php

                                if (
                                    !empty(
                                        $row["room_name"]
                                    )
                                ) {

                                    echo e(
                                        $row["room_name"]
                                    );

                                } else {

                                    echo "No Room Name";

                                }

                                ?>

                            </span>

                        </td>


                        <!-- ROOM TYPE -->

                        <td>

                            <?php
                            echo e(
                                $row["type"] ?? ""
                            );
                            ?>

                        </td>


                        <!-- CHECK-IN -->

                        <td>

                            <?php
                            echo e(
                                $row["check_in"] ?? ""
                            );
                            ?>

                        </td>


                        <!-- CHECK-OUT -->

                        <td>

                            <?php
                            echo e(
                                $row["check_out"] ?? ""
                            );
                            ?>

                        </td>


                        <!-- TOTAL -->

                        <td>

                            <span class="total-amount">

                                <?php
                                echo e(
                                    $row["total"] ?? "0"
                                );
                                ?>

                                RWF

                            </span>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <?php

                            if ($status === "Pending") {

                            ?>

                                <span class="status status-pending">
                                    Pending
                                </span>

                            <?php

                            } elseif ($status === "Confirmed") {

                            ?>

                                <span class="status status-confirmed">
                                    Confirmed
                                </span>

                            <?php

                            } elseif ($status === "Checked-In") {

                            ?>

                                <span class="status status-checked-in">
                                    Checked-In
                                </span>

                            <?php

                            } elseif ($status === "Checked-Out") {

                            ?>

                                <span class="status status-checked-out">
                                    Checked-Out
                                </span>

                            <?php

                            } elseif ($status === "Cancelled") {

                            ?>

                                <span class="status status-cancelled">
                                    Cancelled
                                </span>

                            <?php

                            } elseif ($status === "Rejected") {

                            ?>

                                <span class="status status-rejected">
                                    Rejected
                                </span>

                            <?php

                            } else {

                                echo e($status);

                            }

                            ?>

                        </td>


                        <!-- ACTIONS -->

                        <td class="action-cell">


                            <?php

                            /* =================================================
                               CONFIRM AND REJECT
                               ================================================= */

                            if (
                                $status === "Pending" &&
                                $reservationID !== false &&
                                $reservationID > 0
                            ) {

                            ?>

                                <a
                                    href="update_reservation.php?id=<?php echo e($reservationID); ?>&status=Confirmed"
                                    class="action-button confirm-button"
                                    onclick="return confirm('Are you sure you want to confirm this reservation?');"
                                >
                                    CONFIRM
                                </a>


                                <a
                                    href="update_reservation.php?id=<?php echo e($reservationID); ?>&status=Rejected"
                                    class="action-button reject-button"
                                    onclick="return confirm('Are you sure you want to reject this reservation?');"
                                >
                                    REJECT
                                </a>

                            <?php

                            }


                            /* =================================================
                               CANCEL
                               ================================================= */

                            if (
                                (
                                    $status === "Pending" ||
                                    $status === "Confirmed"
                                ) &&
                                $reservationID !== false &&
                                $reservationID > 0
                            ) {

                            ?>

                                <a
                                    href="admin_cancel_reservation_process.php?id=<?php echo e($reservationID); ?>"
                                    class="action-button cancel-button"
                                    onclick="return confirm('Are you sure you want to cancel this reservation?');"
                                >
                                    CANCEL
                                </a>

                            <?php

                            }


                            /* =================================================
                               ADMIN CHECK-IN
                               ================================================= */

                            if (
                                $status === "Confirmed" &&
                                $reservationID !== false &&
                                $reservationID > 0
                            ) {

                            ?>

                                <a
                                    href="admin_checkin_reservation.php?id=<?php echo e($reservationID); ?>"
                                    class="action-button document-button"
                                    onclick="return confirm('Are you sure you want to check in this guest?');"
                                >
                                    CHECK-IN
                                </a>

                            <?php

                            }


                            /* =================================================
                               VIEW / PRINT DOCUMENT
                               Available only after check-in/check-out
                               ================================================= */

                            if (
                                (
                                    $status === "Checked-In" ||
                                    $status === "Checked-Out"
                                ) &&
                                $reservationID !== false &&
                                $reservationID > 0
                            ) {

                            ?>

                                <a
                                    href="reservation_document.php?id=<?php echo e($reservationID); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="action-button document-button"
                                >
                                    VIEW / PRINT DOCUMENT
                                </a>

                            <?php

                            }


                            /* =================================================
                               NO ACTION
                               ================================================= */

                            if (
                                $status === "Rejected" ||
                                $status === "Cancelled"
                            ) {

                            ?>

                                <span class="not-available">
                                    No Actions Available
                                </span>

                            <?php

                            }

                            ?>


                        </td>


                    </tr>


                <?php } ?>


            </tbody>

        </table>

    </div>


</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


<script>

function searchReservations() {

    let input =
        document
        .getElementById("reservationSearch")
        .value
        .toLowerCase();


    let table =
        document
        .getElementById("reservationTable");


    let rows =
        table
        .getElementsByTagName("tbody")[0]
        .getElementsByTagName("tr");


    for (
        let i = 0;
        i < rows.length;
        i++
    ) {

        let rowText =
            rows[i]
            .textContent
            .toLowerCase();


        if (
            rowText.includes(input)
        ) {

            rows[i].style.display = "";

        } else {

            rows[i].style.display = "none";

        }

    }

}

</script>


</body>

</html>


<?php

$conn->close();

?>