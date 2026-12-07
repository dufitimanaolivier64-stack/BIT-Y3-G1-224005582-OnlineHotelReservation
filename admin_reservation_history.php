<?php

session_start();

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

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?
            LIMIT 1";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    http_response_code(500);

    die("Unable to verify user role.");

}

$roleStmt->bind_param(
    "i",
    $userID
);

if (!$roleStmt->execute()) {

    $roleStmt->close();

    http_response_code(500);

    die("Unable to verify user role.");

}

$roleResult = $roleStmt->get_result();


if ($roleResult->num_rows === 0) {

    $roleStmt->close();

    $conn->close();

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

    $conn->close();

    http_response_code(403);

    die(
        "Access denied. Administrator privileges are required."
    );

}


/* =========================================================
   GET RESERVATION HISTORY
   ========================================================= */

$sql = "SELECT

            reservations.reservation_id,
            reservations.check_in,
            reservations.check_out,
            reservations.total,
            reservations.status,

            guests.full_name,
            guests.email,
            guests.phone,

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

        WHERE reservations.status IN
        ('Checked-Out', 'Cancelled', 'Rejected')

        ORDER BY reservations.reservation_id DESC";


$result = $conn->query($sql);


if (!$result) {

    http_response_code(500);

    die("Unable to load reservation history.");

}


/* =========================================================
   SAFE HTML OUTPUT FUNCTION
   ========================================================= */

function e($value)
{

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );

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
        Reservation History - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
        }

        body {

            min-height: 100vh;

            display: flex;

            flex-direction: column;

            margin: 0;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background-color: #f4f7fb;

            color: #333333;

        }


        /* ==========================================
           HEADER
           ========================================== */

        header {

            background-color: #092A3D;

            color: #ffffff;

            padding: 18px 30px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            flex-wrap: wrap;

        }


        header h1 {

            margin: 0;

            font-size: 26px;

        }


        nav {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            flex-wrap: wrap;

            gap: 8px;

        }


        nav a {

            color: #ffffff;

            text-decoration: none;

            padding: 10px 14px;

            border-radius: 5px;

            font-weight: bold;

            transition: 0.3s;

        }


        nav a:hover {

            background-color: #198754;

            color: #ffffff;

        }


        nav a.active {

            background-color: #198754;

            color: #ffffff;

        }


        /* ==========================================
           MAIN
           ========================================== */

        main {

            flex: 1;

            width: 100%;

            max-width: 1600px;

            margin: 0 auto;

            padding: 35px 25px;

        }


        .page-card {

            background-color: #ffffff;

            padding: 30px;

            border-radius: 10px;

            box-shadow:
                0 3px 12px
                rgba(0, 0, 0, 0.10);

        }


        main h2 {

            color: #092A3D;

            text-align: center;

            margin-top: 0;

            margin-bottom: 10px;

        }


        .page-description {

            text-align: center;

            color: #555555;

            margin-bottom: 25px;

            line-height: 1.6;

        }


        /* ==========================================
           SEARCH
           ========================================== */

        .search-box {

            width: 100%;

            max-width: 700px;

            margin: 25px auto;

        }


        .search-box input {

            width: 100%;

            padding: 13px 15px;

            border: 1px solid #cccccc;

            border-radius: 6px;

            font-size: 15px;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background-color: #ffffff;

        }


        .search-box input:focus {

            outline: none;

            border-color: #092A3D;

            box-shadow:
                0 0 4px
                rgba(9, 42, 61, 0.25);

        }


        /* ==========================================
           TABLE CONTAINER
           ========================================== */

        .reservation-container {

            width: 100%;

            margin-top: 20px;

            background-color: #ffffff;

            border-radius: 8px;

            overflow-x: auto;

            box-shadow:
                0 2px 8px
                rgba(0, 0, 0, 0.08);

        }


        /* ==========================================
           TABLE
           ========================================== */

        .reservation-container table {

            width: 100%;

            min-width: 1200px;

            table-layout: fixed;

            border-collapse: collapse;

        }


        .reservation-container th,
        .reservation-container td {

            padding: 8px 6px;

            border: 1px solid #dddddd;

            text-align: center;

            vertical-align: middle;

            word-wrap: break-word;

            overflow-wrap: anywhere;

        }


        .reservation-container th {

            background-color: #092A3D;

            color: #ffffff;

            font-size: 11px;

            line-height: 1.2;

        }


        .reservation-container td {

            font-size: 11px;

            line-height: 1.3;

        }


        .reservation-container tbody tr:nth-child(even) {

            background-color: #f8fafc;

        }


        .reservation-container tbody tr:hover {

            background-color: #eef5f8;

        }


        /* ==========================================
           TABLE COLUMN WIDTHS
           ========================================== */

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
            width: 7%;
        }

        .reservation-container th:nth-child(5),
        .reservation-container td:nth-child(5) {
            width: 7%;
        }

        .reservation-container th:nth-child(6),
        .reservation-container td:nth-child(6) {
            width: 7%;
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
            width: 12%;
        }


        /* ==========================================
           ROOM PHOTO
           ========================================== */

        .room-photo {

            width: 55px;

            height: 45px;

            object-fit: cover;

            border-radius: 5px;

            border: 1px solid #dddddd;

            display: block;

            margin: auto;

        }


        .no-photo {

            color: #777777;

            font-size: 9px;

        }


        /* ==========================================
           ROOM INFORMATION
           ========================================== */

        .room-name {

            font-weight: bold;

            color: #092A3D;

        }


        .room-number {

            font-weight: bold;

        }


        /* ==========================================
           TOTAL
           ========================================== */

        .total-amount {

            font-weight: bold;

            color: #092A3D;

        }


        /* ==========================================
           STATUS
           ========================================== */

        .status {

            display: inline-block;

            padding: 5px 6px;

            border-radius: 5px;

            font-weight: bold;

            font-size: 10px;

            line-height: 1.2;

        }


        .status-checked-out {

            background-color: #d1e7dd;

            color: #0f5132;

        }


        .status-cancelled {

            background-color: #e2e3e5;

            color: #41464b;

        }


        .status-rejected {

            background-color: #f8d7da;

            color: #842029;

        }


        /* ==========================================
           ACTION BUTTON
           ========================================== */

        .action-button {

            display: inline-block;

            padding: 6px 7px;

            margin: 2px;

            color: #ffffff;

            text-decoration: none;

            border-radius: 4px;

            font-size: 9px;

            font-weight: bold;

            line-height: 1.2;

        }


        .document-button {

            background-color: #092A3D;

        }


        .document-button:hover {

            background-color: #198754;

        }


        .no-action {

            color: #777777;

            font-size: 9px;

        }


        /* ==========================================
           BACK BUTTON
           ========================================== */

        .back-button {

            display: inline-block;

            margin-top: 25px;

            background-color: #092A3D;

            color: #ffffff;

            padding: 11px 18px;

            text-decoration: none;

            border-radius: 6px;

            font-weight: bold;

            transition: 0.3s;

        }


        .back-button:hover {

            background-color: #198754;

        }


        /* ==========================================
           EMPTY MESSAGE
           ========================================== */

        .empty-message {

            text-align: center;

            padding: 30px;

            color: #555555;

        }


        /* ==========================================
           FOOTER
           ========================================== */

        footer {

            margin-top: 40px;

            background-color: #092A3D;

            color: #ffffff;

            text-align: center;

            padding: 15px;

        }


        .footer-bottom p {

            margin: 0;

        }


        /* ==========================================
           TABLET
           ========================================== */

        @media (max-width: 1100px) {

            header {

                padding: 18px 20px;

            }


            header h1 {

                font-size: 22px;

            }


            main {

                padding: 25px 15px;

            }


            .page-card {

                padding: 20px 15px;

            }


            .reservation-container th {

                font-size: 9px;

            }


            .reservation-container td {

                font-size: 9px;

            }


            .room-photo {

                width: 45px;

                height: 38px;

            }


            .status {

                font-size: 8px;

                padding: 4px 5px;

            }


            .action-button {

                font-size: 8px;

                padding: 4px 5px;

            }

        }


        /* ==========================================
           MOBILE
           ========================================== */

        @media (max-width: 700px) {

            header {

                flex-direction: column;

                text-align: center;

                padding: 18px 12px;

            }


            header h1 {

                font-size: 20px;

            }


            nav {

                justify-content: center;

            }


            nav a {

                padding: 8px 10px;

                font-size: 12px;

            }


            main {

                width: 100%;

                padding: 15px 8px;

            }


            .page-card {

                padding: 18px 10px;

            }


            main h2 {

                font-size: 20px;

            }


            .page-description {

                font-size: 14px;

            }


            .reservation-container {

                overflow-x: auto;

            }


            .reservation-container table {

                min-width: 1100px;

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

                width: 35px;

                height: 30px;

            }


            .status {

                font-size: 7px;

                padding: 3px 4px;

            }


            .action-button {

                font-size: 7px;

                padding: 3px;

            }


            .no-action {

                font-size: 7px;

            }

        }


        /* ==========================================
           VERY SMALL MOBILE
           ========================================== */

        @media (max-width: 450px) {

            .reservation-container th {

                font-size: 6px;

                padding: 3px 1px;

            }


            .reservation-container td {

                font-size: 6px;

                padding: 3px 1px;

            }


            .room-photo {

                width: 28px;

                height: 25px;

            }


            .action-button {

                font-size: 6px;

                padding: 2px;

            }

        }

    </style>

</head>


<body class="admin-page">


<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>

        <a href="admin_dashboard.php">
            ADMIN DASHBOARD
        </a>


        <a href="admin_reservations.php">
            RESERVATIONS
        </a>


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="page-card">

        <h2>
            Reservation History
        </h2>


        <p class="page-description">
            View previous hotel reservations and their final status.
        </p>


        <!-- ==========================================
             SEARCH
             ========================================== -->

        <div class="search-box">

            <input
                type="text"
                id="historySearch"
                placeholder="Search by guest name, room number, room name, reservation ID, or status..."
                onkeyup="searchHistory()"
            >

        </div>


        <!-- ==========================================
             RESERVATION HISTORY
             ========================================== -->

        <div class="reservation-container">


            <?php if ($result->num_rows > 0) { ?>


                <table id="historyTable">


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

                            $reservationID =
                                filter_var(
                                    $row["reservation_id"],
                                    FILTER_VALIDATE_INT
                                );


                            $status =
                                trim(
                                    (string) (
                                        $row["status"] ?? ""
                                    )
                                );

                            ?>


                            <tr>


                                <td>

                                    <?php
                                    echo e($reservationID);
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo e(
                                        $row["full_name"] ?? ""
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo e(
                                        $row["email"] ?? ""
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo e(
                                        $row["phone"] ?? ""
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php

                                    $roomPhoto =
                                        trim(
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

                                        if (
                                            file_exists($roomPhoto)
                                        ) {

                                            $hasRoomPhoto = true;

                                        }

                                    }


                                    if ($hasRoomPhoto) {

                                    ?>

                                        <img
                                            src="<?php
                                                echo e($roomPhoto);
                                            ?>"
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


                                <td>

                                    <span class="room-number">

                                        <?php
                                        echo e(
                                            $row["room_number"] ?? ""
                                        );
                                        ?>

                                    </span>

                                </td>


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


                                <td>

                                    <?php
                                    echo e(
                                        $row["type"] ?? ""
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo e(
                                        $row["check_in"] ?? ""
                                    );
                                    ?>

                                </td>


                                <td>

                                    <?php
                                    echo e(
                                        $row["check_out"] ?? ""
                                    );
                                    ?>

                                </td>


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


                                <td>

                                    <?php

                                    if (
                                        $status === "Checked-Out"
                                    ) {

                                    ?>

                                        <span
                                            class="status status-checked-out"
                                        >
                                            Checked-Out
                                        </span>

                                    <?php

                                    } elseif (
                                        $status === "Cancelled"
                                    ) {

                                    ?>

                                        <span
                                            class="status status-cancelled"
                                        >
                                            Cancelled
                                        </span>

                                    <?php

                                    } elseif (
                                        $status === "Rejected"
                                    ) {

                                    ?>

                                        <span
                                            class="status status-rejected"
                                        >
                                            Rejected
                                        </span>

                                    <?php

                                    } else {

                                        echo e($status);

                                    }

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    /*
                                     * Only Checked-Out reservations
                                     * have a reservation document.
                                     */

                                    if (

                                        $status === "Checked-Out" &&

                                        $reservationID !== false &&

                                        $reservationID > 0

                                    ) {

                                    ?>

                                        <a
                                            href="reservation_document.php?id=<?php
                                                echo e($reservationID);
                                            ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="action-button document-button"
                                        >

                                            VIEW / PRINT DOCUMENT

                                        </a>

                                    <?php

                                    } else {

                                    ?>

                                        <span class="no-action">

                                            No Document

                                        </span>

                                    <?php

                                    }

                                    ?>

                                </td>


                            </tr>


                        <?php } ?>


                    </tbody>


                </table>


            <?php } else { ?>


                <div class="empty-message">

                    <p>
                        There is no reservation history yet.
                    </p>

                </div>


            <?php } ?>


        </div>


        <!-- ==========================================
             BACK TO RESERVATION MANAGEMENT
             ========================================== -->

        <a
            href="admin_reservations.php"
            class="back-button"
        >

            BACK TO RESERVATION MANAGEMENT

        </a>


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

function searchHistory() {

    let input =
        document
        .getElementById("historySearch")
        .value
        .toLowerCase();


    let table =
        document
        .getElementById("historyTable");


    if (!table) {

        return;

    }


    let tbody =
        table
        .getElementsByTagName("tbody")[0];


    let rows =
        tbody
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