<?php

session_start();

include "db_connect.php";


/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}

$userID = (int) $_SESSION["user_id"];


/* =========================================================
   CHECK RESERVATION ID
   ========================================================= */

if (!isset($_GET["reservation_id"])) {

    die("Reservation ID is missing.");

}

$reservationID = filter_var(
    $_GET["reservation_id"],
    FILTER_VALIDATE_INT
);

if ($reservationID === false || $reservationID <= 0) {

    die("Invalid reservation ID.");

}


/* =========================================================
   FIND GUEST CONNECTED TO LOGGED-IN USER
   ========================================================= */

$guestSQL = "SELECT
                guest_id,
                full_name,
                email,
                phone
             FROM guests
             WHERE user_id = ?";

$guestStmt = $conn->prepare($guestSQL);

if (!$guestStmt) {

    die("Database error.");

}

$guestStmt->bind_param("i", $userID);
$guestStmt->execute();

$guestResult = $guestStmt->get_result();

if ($guestResult->num_rows == 0) {

    die("Guest account not found.");

}

$guest = $guestResult->fetch_assoc();

$guestID = (int) $guest["guest_id"];


/* =========================================================
   GET RESERVATION
   ========================================================= */

$reservationSQL = "SELECT
                    reservations.reservation_id,
                    reservations.check_in,
                    reservations.check_out,
                    reservations.status,
                    reservations.total,

                    rooms.room_id,
                    rooms.room_number,
                    rooms.room_name,
                    rooms.room_photo,
                    rooms.type,
                    rooms.price_per_night

                   FROM reservations

                   INNER JOIN rooms
                   ON reservations.room_id = rooms.room_id

                   WHERE reservations.reservation_id = ?
                   AND reservations.guest_id = ?";

$reservationStmt = $conn->prepare($reservationSQL);

if (!$reservationStmt) {

    die("Database error.");

}

$reservationStmt->bind_param(
    "ii",
    $reservationID,
    $guestID
);

$reservationStmt->execute();

$reservationResult = $reservationStmt->get_result();


/* =========================================================
   CHECK RESERVATION EXISTS
   ========================================================= */

if ($reservationResult->num_rows == 0) {

    die("Reservation not found or you do not have permission to cancel it.");

}

$reservation = $reservationResult->fetch_assoc();

$roomID = (int) $reservation["room_id"];

$currentStatus = $reservation["status"];


/* =========================================================
   ONLY PENDING AND CONFIRMED CAN BE CANCELLED
   ========================================================= */

if (
    $currentStatus !== "Pending" &&
    $currentStatus !== "Confirmed"
) {

    die(
        "This reservation cannot be cancelled because its current status is " .
        htmlspecialchars($currentStatus) .
        "."
    );

}


/* =========================================================
   CALCULATE NUMBER OF NIGHTS
   ========================================================= */

$checkInDate = new DateTime($reservation["check_in"]);
$checkOutDate = new DateTime($reservation["check_out"]);

$nights = $checkInDate->diff($checkOutDate)->days;

if ($nights < 1) {

    $nights = 1;

}


/* =========================================================
   START DATABASE TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       CANCEL RESERVATION
       ===================================================== */

    $updateSQL = "UPDATE reservations
                  SET status = 'Cancelled'
                  WHERE reservation_id = ?
                  AND guest_id = ?
                  AND status IN ('Pending', 'Confirmed')";

    $updateStmt = $conn->prepare($updateSQL);

    if (!$updateStmt) {

        throw new Exception("Unable to prepare reservation update.");

    }

    $updateStmt->bind_param(
        "ii",
        $reservationID,
        $guestID
    );

    if (!$updateStmt->execute()) {

        throw new Exception(
            "Unable to cancel the reservation."
        );

    }


    /* =====================================================
       CHECK RESERVATION WAS ACTUALLY UPDATED
       ===================================================== */

    if ($updateStmt->affected_rows !== 1) {

        throw new Exception(
            "The reservation could not be cancelled because its status may have changed."
        );

    }


    /* =====================================================
       MAKE ROOM AVAILABLE AGAIN
       ===================================================== */

    $roomSQL = "UPDATE rooms
                SET status = 'Available'
                WHERE room_id = ?";

    $roomStmt = $conn->prepare($roomSQL);

    if (!$roomStmt) {

        throw new Exception(
            "Unable to prepare room update."
        );

    }

    $roomStmt->bind_param(
        "i",
        $roomID
    );

    if (!$roomStmt->execute()) {

        throw new Exception(
            "Unable to update room status."
        );

    }


    /* =====================================================
       CHECK ROOM WAS UPDATED
       ===================================================== */

    if ($roomStmt->affected_rows !== 1) {

        throw new Exception(
            "The room status could not be updated."
        );

    }


    /* =====================================================
       COMMIT BOTH CHANGES
       ===================================================== */

    $conn->commit();


} catch (Exception $e) {


    /* =====================================================
       ROLLBACK IF ANYTHING FAILED
       ===================================================== */

    $conn->rollback();

    die(
        "Cancellation failed. No changes were made. Please try again."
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
        Reservation Cancelled - Online Hotel Reservation System
    </title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: "Bookman Old Style", Georgia, serif;
            background: #f4f7f9;
            color: #222;
        }

        header {
            background: #092A3D;
            color: white;
            padding: 20px 40px;
        }

        header h1 {
            margin: 0 0 15px;
            font-size: 28px;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        nav a {
            color: white;
            text-decoration: none;
            padding: 9px 15px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
        }

        nav a:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        main {
            flex: 1;
            width: 95%;
            max-width: 850px;
            margin: 35px auto;
        }

        .success-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.10);
        }

        .success-title {
            text-align: center;
            color: #198754;
            margin-top: 0;
            margin-bottom: 12px;
        }

        .success-message {
            text-align: center;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .reservation-summary {
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }

        .room-section {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .room-photo {
            width: 100%;
            height: 160px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .no-photo {
            width: 100%;
            height: 160px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9ecef;
            border-radius: 8px;
            color: #666;
            text-align: center;
            padding: 10px;
        }

        .room-info h3 {
            margin-top: 0;
            color: #092A3D;
        }

        .room-info p {
            margin: 7px 0;
        }

        .details {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 12px 15px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 6px;
        }

        .detail-label {
            font-weight: bold;
            color: #333;
        }

        .detail-value {
            text-align: right;
            color: #333;
            word-break: break-word;
        }

        .cancelled-status {
            color: #dc3545;
            font-weight: bold;
        }

        .button-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .button {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-weight: bold;
        }

        .reservations-button {
            background: #092A3D;
        }

        .reservations-button:hover {
            background: #061d2b;
        }

        .dashboard-button {
            background: #198754;
        }

        .dashboard-button:hover {
            background: #146c43;
        }

        footer {
            background: #092A3D;
            color: white;
            text-align: center;
            margin-top: 30px;
        }

        .footer-bottom {
            padding: 15px;
        }

        .footer-bottom p {
            margin: 0;
            font-size: 14px;
        }

        @media (max-width: 700px) {

            header {
                padding: 18px 20px;
            }

            header h1 {
                font-size: 22px;
            }

            main {
                width: 92%;
                margin: 25px auto;
            }

            .success-card {
                padding: 20px 15px;
            }

            .room-section {
                grid-template-columns: 1fr;
            }

            .room-photo,
            .no-photo {
                height: 210px;
            }

            .detail-row {
                flex-direction: column;
                gap: 5px;
            }

            .detail-value {
                text-align: left;
            }

            .button-container {
                flex-direction: column;
            }

            .button {
                width: 100%;
                text-align: center;
            }

        }

    </style>

</head>


<body class="guest-page">


<header>

    <h1>Online Hotel Reservation System</h1>

    <nav>

        <a href="dashboard.html">DASHBOARD</a>

        <a href="index.php">HOME</a>

        <a href="rooms.php">ROOMS</a>

        <a href="my_reservations.php">MY RESERVATIONS</a>

        <a href="logout.php">LOGOUT</a>

    </nav>

</header>


<main>

    <div class="success-card">

        <h2 class="success-title">
            Reservation Cancelled Successfully
        </h2>


        <p class="success-message">

            Your reservation has been cancelled successfully.
            The reservation remains in the system as part of your
            reservation history, and the room is now available.

        </p>


        <div class="reservation-summary">


            <div class="room-section">


                <div>

                    <?php

                    if (
                        !empty($reservation["room_photo"]) &&
                        file_exists($reservation["room_photo"])
                    ):

                    ?>

                        <img
                            src="<?php
                                echo htmlspecialchars(
                                    $reservation["room_photo"]
                                );
                            ?>"
                            alt="Room Photo"
                            class="room-photo"
                        >

                    <?php else: ?>

                        <div class="no-photo">

                            No Room Photo Available

                        </div>

                    <?php endif; ?>

                </div>


                <div class="room-info">

                    <h3>

                        <?php

                        if (!empty($reservation["room_name"])) {

                            echo htmlspecialchars(
                                $reservation["room_name"]
                            );

                        } else {

                            echo "Hotel Room";

                        }

                        ?>

                    </h3>


                    <p>

                        <strong>Room Number:</strong>

                        <?php

                        echo htmlspecialchars(
                            $reservation["room_number"]
                        );

                        ?>

                    </p>


                    <p>

                        <strong>Room Type:</strong>

                        <?php

                        echo htmlspecialchars(
                            $reservation["type"]
                        );

                        ?>

                    </p>


                    <p>

                        <strong>Price Per Night:</strong>

                        <?php

                        echo number_format(
                            (float) $reservation["price_per_night"]
                        );

                        ?>

                        RWF

                    </p>

                </div>


            </div>


            <div class="details">


                <div class="detail-row">

                    <span class="detail-label">
                        Guest Name
                    </span>

                    <span class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $guest["full_name"]
                        );

                        ?>

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Reservation ID
                    </span>

                    <span class="detail-value">

                        <?php

                        echo $reservationID;

                        ?>

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Check-In
                    </span>

                    <span class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $reservation["check_in"]
                        );

                        ?>

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Check-Out
                    </span>

                    <span class="detail-value">

                        <?php

                        echo htmlspecialchars(
                            $reservation["check_out"]
                        );

                        ?>

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Number of Nights
                    </span>

                    <span class="detail-value">

                        <?php echo $nights; ?>

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Total Amount
                    </span>

                    <span class="detail-value">

                        <?php

                        echo number_format(
                            (float) $reservation["total"]
                        );

                        ?>

                        RWF

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Reservation Status
                    </span>

                    <span class="detail-value cancelled-status">

                        Cancelled

                    </span>

                </div>


                <div class="detail-row">

                    <span class="detail-label">
                        Room Status
                    </span>

                    <span class="detail-value">

                        Available

                    </span>

                </div>


            </div>


        </div>


        <div class="button-container">

            <a
                href="my_reservations.php"
                class="button reservations-button"
            >
                VIEW MY RESERVATIONS
            </a>


            <a
                href="rooms.php"
                class="button reservations-button"
            >
                VIEW AVAILABLE ROOMS
            </a>


            <a
                href="dashboard.html"
                class="button dashboard-button"
            >
                BACK TO DASHBOARD
            </a>

        </div>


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