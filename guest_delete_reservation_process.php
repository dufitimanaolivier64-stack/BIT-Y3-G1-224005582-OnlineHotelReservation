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

if (!isset($_GET["id"])) {

    $conn->close();

    die("Reservation ID is missing.");

}

$reservationID = filter_var(
    $_GET["id"],
    FILTER_VALIDATE_INT
);

if ($reservationID === false || $reservationID <= 0) {

    $conn->close();

    die("Invalid reservation ID.");

}


/* =========================================================
   FIND LOGGED-IN GUEST
   ========================================================= */

$guestSQL = "SELECT
                guest_id,
                full_name,
                email,
                phone
             FROM guests
             WHERE user_id = ?
             LIMIT 1";

$guestStmt = $conn->prepare($guestSQL);

if (!$guestStmt) {

    $conn->close();

    die("Unable to prepare guest query.");

}

$guestStmt->bind_param(
    "i",
    $userID
);

if (!$guestStmt->execute()) {

    $guestStmt->close();
    $conn->close();

    die("Unable to verify guest account.");

}

$guestResult = $guestStmt->get_result();

if ($guestResult->num_rows !== 1) {

    $guestStmt->close();
    $conn->close();

    die("Guest profile not found.");

}

$guestData = $guestResult->fetch_assoc();

$guestID = (int) $guestData["guest_id"];
$fullName = $guestData["full_name"];
$email = $guestData["email"];
$phone = $guestData["phone"];

$guestStmt->close();


/* =========================================================
   GET RESERVATION BELONGING TO LOGGED-IN GUEST
   ========================================================= */

$reservationSQL = "SELECT
                       reservations.reservation_id,
                       reservations.guest_id,
                       reservations.room_id,
                       reservations.check_in,
                       reservations.check_out,
                       reservations.status,
                       reservations.total,
                       rooms.room_number,
                       rooms.room_name,
                       rooms.room_photo,
                       rooms.type,
                       rooms.price_per_night
                   FROM reservations
                   INNER JOIN rooms
                       ON reservations.room_id = rooms.room_id
                   WHERE reservations.reservation_id = ?
                   AND reservations.guest_id = ?
                   LIMIT 1";

$reservationStmt = $conn->prepare($reservationSQL);

if (!$reservationStmt) {

    $conn->close();

    die("Unable to prepare reservation query.");

}

$reservationStmt->bind_param(
    "ii",
    $reservationID,
    $guestID
);

if (!$reservationStmt->execute()) {

    $reservationStmt->close();
    $conn->close();

    die("Unable to retrieve reservation.");

}

$reservationResult = $reservationStmt->get_result();


/* =========================================================
   CHECK RESERVATION EXISTS
   ========================================================= */

if ($reservationResult->num_rows !== 1) {

    $reservationStmt->close();
    $conn->close();

    die(
        "Reservation not found or you do not have permission to delete it."
    );

}

$reservation = $reservationResult->fetch_assoc();

$reservationStmt->close();


/* =========================================================
   GET RESERVATION INFORMATION
   ========================================================= */

$currentStatus = $reservation["status"];

$roomID = (int) $reservation["room_id"];

$roomNumber = $reservation["room_number"];

$roomName = !empty($reservation["room_name"])
    ? $reservation["room_name"]
    : "Standard Room";

$roomPhoto = $reservation["room_photo"];

$roomType = $reservation["type"];

$checkIn = $reservation["check_in"];

$checkOut = $reservation["check_out"];

$total = (float) $reservation["total"];


/* =========================================================
   ONLY CANCELLED RESERVATIONS CAN BE DELETED
   ========================================================= */

if ($currentStatus !== "Cancelled") {

    $conn->close();

    die(
        "Only cancelled reservations can be permanently deleted."
    );

}


/* =========================================================
   CALCULATE NUMBER OF NIGHTS
   ========================================================= */

try {

    $checkInDate = new DateTime($checkIn);

    $checkOutDate = new DateTime($checkOut);

    $interval = $checkInDate->diff($checkOutDate);

    $nights = (int) $interval->days;

} catch (Exception $e) {

    $conn->close();

    die("Unable to calculate reservation nights.");

}


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       LOCK RESERVATION AND RECHECK OWNERSHIP/STATUS
       ===================================================== */

    $lockSQL = "SELECT
                    reservation_id,
                    guest_id,
                    status
                FROM reservations
                WHERE reservation_id = ?
                AND guest_id = ?
                FOR UPDATE";

    $lockStmt = $conn->prepare($lockSQL);

    if (!$lockStmt) {

        throw new Exception(
            "Unable to lock reservation."
        );

    }

    $lockStmt->bind_param(
        "ii",
        $reservationID,
        $guestID
    );

    if (!$lockStmt->execute()) {

        $error = $lockStmt->error;

        $lockStmt->close();

        throw new Exception(
            "Unable to verify reservation: " . $error
        );

    }

    $lockResult = $lockStmt->get_result();

    if ($lockResult->num_rows !== 1) {

        $lockStmt->close();

        throw new Exception(
            "Reservation not found or no longer belongs to your account."
        );

    }

    $lockedReservation = $lockResult->fetch_assoc();

    $lockedStatus = $lockedReservation["status"];

    $lockStmt->close();


    /* =====================================================
       RECHECK CANCELLED STATUS
       ===================================================== */

    if ($lockedStatus !== "Cancelled") {

        throw new Exception(
            "Only cancelled reservations can be permanently deleted."
        );

    }


    /* =====================================================
       DELETE ONLY THIS GUEST'S CANCELLED RESERVATION
       ===================================================== */

    $deleteSQL = "DELETE FROM reservations
                  WHERE reservation_id = ?
                  AND guest_id = ?
                  AND status = 'Cancelled'";

    $deleteStmt = $conn->prepare($deleteSQL);

    if (!$deleteStmt) {

        throw new Exception(
            "Unable to prepare delete operation."
        );

    }

    $deleteStmt->bind_param(
        "ii",
        $reservationID,
        $guestID
    );


    if (!$deleteStmt->execute()) {

        $error = $deleteStmt->error;

        $deleteStmt->close();

        throw new Exception(
            "Unable to delete reservation: " . $error
        );

    }


    /* =====================================================
       VERIFY DELETION
       ===================================================== */

    if ($deleteStmt->affected_rows !== 1) {

        $deleteStmt->close();

        throw new Exception(
            "Reservation could not be deleted."
        );

    }

    $deleteStmt->close();


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


} catch (Exception $e) {

    /* =====================================================
       ROLLBACK ON FAILURE
       ===================================================== */

    $conn->rollback();

    $conn->close();

    die(
        "Reservation deletion failed: " .
        htmlspecialchars($e->getMessage())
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
        Reservation Deleted - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            background: #f4f6f8;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

        }

        header {

            background: #092a3d;

            color: white;

            padding: 20px 40px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            flex-wrap: wrap;

        }

        header h1 {

            margin: 0;

            font-size: 25px;

        }

        nav {

            display: flex;

            gap: 10px;

            flex-wrap: wrap;

        }

        nav a {

            color: white;

            text-decoration: none;

            padding: 9px 14px;

            border-radius: 5px;

        }

        nav a:hover {

            background: white;

            color: #092a3d;

        }

        main {

            max-width: 750px;

            margin: 40px auto;

            padding: 20px;

        }

        .success-card {

            background: white;

            padding: 35px;

            border-radius: 14px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.12);

            text-align: center;

        }

        .success-icon {

            width: 70px;

            height: 70px;

            margin: 0 auto 20px;

            border-radius: 50%;

            background: #198754;

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 38px;

            font-weight: bold;

        }

        .success-card h2 {

            color: #198754;

            margin-bottom: 10px;

        }

        .success-message {

            color: #555;

            line-height: 1.6;

            margin-bottom: 25px;

        }

        .reservation-number {

            background: #092a3d;

            color: white;

            padding: 15px;

            border-radius: 8px;

            margin-bottom: 25px;

        }

        .reservation-number strong {

            font-size: 20px;

        }

        .room-photo {

            width: 100%;

            max-width: 430px;

            height: 240px;

            object-fit: cover;

            border-radius: 10px;

            margin: 0 auto 20px;

            display: block;

        }

        .no-photo {

            width: 100%;

            max-width: 430px;

            height: 180px;

            margin: 0 auto 20px;

            background: #eeeeee;

            border-radius: 10px;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #777;

        }

        .room-name {

            color: #092a3d;

            font-size: 21px;

            font-weight: bold;

            margin-bottom: 20px;

        }

        .details {

            border: 1px solid #ddd;

            border-radius: 10px;

            overflow: hidden;

            text-align: left;

        }

        .detail-row {

            display: flex;

            justify-content: space-between;

            gap: 20px;

            padding: 13px 16px;

            border-bottom: 1px solid #eee;

        }

        .detail-row:last-child {

            border-bottom: none;

        }

        .detail-label {

            font-weight: bold;

            color: #333;

        }

        .detail-value {

            color: #555;

            text-align: right;

        }

        .status {

            color: #dc3545;

            font-weight: bold;

        }

        .buttons {

            margin-top: 30px;

            display: flex;

            justify-content: center;

            gap: 12px;

            flex-wrap: wrap;

        }

        .button {

            display: inline-block;

            padding: 12px 22px;

            border-radius: 7px;

            text-decoration: none;

            font-weight: bold;

        }

        .dashboard-button {

            background: #092a3d;

            color: white;

        }

        .rooms-button {

            background: #0d6efd;

            color: white;

        }

        .reservations-button {

            background: #198754;

            color: white;

        }

        .button:hover {

            opacity: 0.9;

        }

        footer {

            text-align: center;

            margin-top: 40px;

            padding: 20px;

            background: #092a3d;

            color: white;

        }

        @media (max-width: 600px) {

            header {

                padding: 20px;

                justify-content: center;

                text-align: center;

                gap: 15px;

            }

            main {

                margin: 20px auto;

                padding: 10px;

            }

            .success-card {

                padding: 25px 15px;

            }

            .detail-row {

                flex-direction: column;

                gap: 5px;

            }

            .detail-value {

                text-align: left;

            }

            .button {

                width: 100%;

                text-align: center;

            }

            .buttons {

                flex-direction: column;

            }

        }

    </style>

</head>


<body class="guest-page">

<header>

    <h1>
        Online Hotel Reservation System
    </h1>

    <nav>

        <a href="dashboard.html">
            DASHBOARD
        </a>

        <a href="rooms.php">
            ROOMS
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="success-card">


        <div class="success-icon">
            ✓
        </div>


        <h2>
            Reservation Deleted Successfully
        </h2>


        <p class="success-message">

            The cancelled reservation has been
            permanently removed from your reservation history.

        </p>


        <div class="reservation-number">

            Deleted Reservation Number:

            <br>

            <strong>
                #<?php echo htmlspecialchars($reservationID); ?>
            </strong>

        </div>


        <?php

        if (
            !empty($roomPhoto) &&
            file_exists($roomPhoto)
        ) {

        ?>

            <img
                src="<?php echo htmlspecialchars($roomPhoto); ?>"
                alt="Room Photo"
                class="room-photo"
            >

        <?php

        } else {

        ?>

            <div class="no-photo">
                No Room Photo Available
            </div>

        <?php

        }

        ?>


        <div class="room-name">

            <?php

            echo htmlspecialchars($roomName);

            ?>

        </div>


        <div class="details">


            <div class="detail-row">

                <span class="detail-label">
                    Guest Name
                </span>

                <span class="detail-value">

                    <?php

                    echo htmlspecialchars($fullName);

                    ?>

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Room Number
                </span>

                <span class="detail-value">

                    <?php

                    echo htmlspecialchars($roomNumber);

                    ?>

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Room Type
                </span>

                <span class="detail-value">

                    <?php

                    echo htmlspecialchars($roomType);

                    ?>

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Check-In
                </span>

                <span class="detail-value">

                    <?php

                    echo htmlspecialchars($checkIn);

                    ?>

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Check-Out
                </span>

                <span class="detail-value">

                    <?php

                    echo htmlspecialchars($checkOut);

                    ?>

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Number of Nights
                </span>

                <span class="detail-value">

                    <?php

                    echo htmlspecialchars($nights);

                    ?>

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Total Price
                </span>

                <span class="detail-value">

                    <?php

                    echo number_format($total, 0);

                    ?>

                    RWF

                </span>

            </div>


            <div class="detail-row">

                <span class="detail-label">
                    Previous Status
                </span>

                <span class="detail-value status">

                    <?php

                    echo htmlspecialchars($currentStatus);

                    ?>

                </span>

            </div>


        </div>


        <div class="buttons">


            <a
                href="my_reservations.php"
                class="button reservations-button"
            >
                My Reservations
            </a>


            <a
                href="rooms.php"
                class="button rooms-button"
            >
                View Rooms
            </a>


            <a
                href="dashboard.html"
                class="button dashboard-button"
            >
                Guest Dashboard
            </a>


        </div>


    </div>

</main>


<footer>

    <p>
        © 2026 Online Hotel Reservation System
    </p>

</footer>


</body>

</html>

<?php

$conn->close();

?>