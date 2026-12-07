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
   VALIDATE LOGGED-IN USER ID
   ========================================================= */

$userID = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if ($userID === false || $userID <= 0) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    http_response_code(500);
    exit("Unable to verify user role.");

}

$roleStmt->bind_param("i", $userID);

if (!$roleStmt->execute()) {

    $roleStmt->close();

    http_response_code(500);
    exit("Unable to verify user role.");

}

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows !== 1) {

    $roleStmt->close();

    http_response_code(403);
    exit("Access denied.");

}

$user = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   ADMIN-ONLY ACCESS
   ========================================================= */

if ($user["role"] !== "admin") {

    http_response_code(403);
    exit("Access denied. Administrator privileges are required.");

}


/* =========================================================
   GET REJECTED, CHECKED-OUT AND CANCELLED RESERVATIONS
   ========================================================= */

$sql = "SELECT
            reservations.reservation_id,
            reservations.check_in,
            reservations.check_out,
            reservations.total,
            reservations.status,
            guests.full_name,
            guests.email,
            rooms.room_number,
            rooms.type

        FROM reservations

        LEFT JOIN guests
        ON reservations.guest_id = guests.guest_id

        LEFT JOIN rooms
        ON reservations.room_id = rooms.room_id

        WHERE reservations.status IN (
            'Rejected',
            'Checked-Out',
            'Cancelled'
        )

        ORDER BY reservations.reservation_id DESC";


$result = $conn->query($sql);

if (!$result) {

    http_response_code(500);
    exit("Unable to load reservation records.");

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

    <title>Reservation Records - Online Hotel Reservation System</title>

    <link rel="stylesheet" href="css/style.css">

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
            font-family: "Bookman Old Style", Georgia, serif;
            background-color: #f4f7fb;
            color: #333333;
        }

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

        main {
            flex: 1;
            width: 94%;
            max-width: 1400px;
            margin: 35px auto;
        }

        .page-card {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.10);
        }

        .page-card h2 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #092A3D;
            text-align: center;
        }

        .description {
            text-align: center;
            color: #555555;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .reservation-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 25px;
        }

        .reservation-container table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
            background-color: #ffffff;
        }

        .reservation-container th,
        .reservation-container td {
            padding: 11px 10px;
            border: 1px solid #dddddd;
            text-align: center;
        }

        .reservation-container th {
            background-color: #092A3D;
            color: #ffffff;
            font-weight: bold;
        }

        .reservation-container tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .reservation-container tbody tr:hover {
            background-color: #eef5f8;
        }

        .status-rejected {
            color: #dc3545;
            font-weight: bold;
        }

        .status-checkedout {
            color: #198754;
            font-weight: bold;
        }

        .status-cancelled {
            color: #b36b00;
            font-weight: bold;
        }

        .delete-button {
            display: inline-block;
            background-color: #dc3545;
            color: #ffffff;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: 0.3s;
        }

        .delete-button:hover {
            background-color: #b02a37;
        }

        .back-button {
            display: inline-block;
            margin-top: 25px;
            background-color: #092A3D;
            color: #ffffff;
            padding: 11px 16px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: 0.3s;
        }

        .back-button:hover {
            background-color: #198754;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #555555;
            background-color: #f8fafc;
            border-radius: 6px;
        }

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

        @media (max-width: 800px) {

            header {
                flex-direction: column;
                text-align: center;
                padding: 18px 15px;
            }

            header h1 {
                font-size: 22px;
            }

            nav {
                justify-content: center;
            }

            nav a {
                padding: 8px 10px;
                font-size: 13px;
            }

            main {
                width: 96%;
                margin: 25px auto;
            }

            .page-card {
                padding: 20px 15px;
            }

        }

    </style>

</head>


<body class="admin-page">


<header>

    <h1>Online Hotel Reservation System</h1>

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

        <h2>Rejected, Checked-Out and Cancelled Reservations</h2>

        <p class="description">
            View and delete rejected, completed, and cancelled hotel reservations.
        </p>


        <div class="reservation-container">

            <?php if ($result->num_rows > 0) { ?>

                <table>

                    <thead>

                        <tr>

                            <th>Reservation ID</th>
                            <th>Guest Name</th>
                            <th>Email</th>
                            <th>Room Number</th>
                            <th>Room Type</th>
                            <th>Check-In</th>
                            <th>Check-Out</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php while ($row = $result->fetch_assoc()) { ?>

                            <?php

                            /* =====================================================
                               VALIDATE RESERVATION ID BEFORE USING IT IN URL
                               ===================================================== */

                            $reservationID = filter_var(
                                $row["reservation_id"],
                                FILTER_VALIDATE_INT
                            );

                            ?>

                            <tr>

                                <td>
                                    <?php echo e($row["reservation_id"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["full_name"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["email"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["room_number"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["type"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["check_in"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["check_out"]); ?>
                                </td>

                                <td>
                                    <?php echo e($row["total"]); ?>
                                </td>

                                <td>

                                    <?php if ($row["status"] === "Rejected") { ?>

                                        <span class="status-rejected">
                                            <?php echo e($row["status"]); ?>
                                        </span>

                                    <?php } elseif ($row["status"] === "Checked-Out") { ?>

                                        <span class="status-checkedout">
                                            <?php echo e($row["status"]); ?>
                                        </span>

                                    <?php } elseif ($row["status"] === "Cancelled") { ?>

                                        <span class="status-cancelled">
                                            <?php echo e($row["status"]); ?>
                                        </span>

                                    <?php } else { ?>

                                        <?php echo e($row["status"]); ?>

                                    <?php } ?>

                                </td>

                                <td>

                                    <?php if ($reservationID !== false && $reservationID > 0) { ?>

                                        <a
                                            href="admin_delete_rejected_reservation.php?id=<?php echo urlencode((string) $reservationID); ?>"
                                            class="delete-button"
                                            onclick="return confirm('Are you sure you want to permanently delete this reservation?');"
                                        >
                                            Delete
                                        </a>

                                    <?php } else { ?>

                                        <span>
                                            Invalid Reservation
                                        </span>

                                    <?php } ?>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            <?php } else { ?>

                <div class="empty-message">

                    There are no rejected, checked-out, or cancelled reservations.

                </div>

            <?php } ?>

        </div>


        <a
            href="admin_reservations.php"
            class="back-button"
        >
            Back to Reservation Management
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


</body>

</html>