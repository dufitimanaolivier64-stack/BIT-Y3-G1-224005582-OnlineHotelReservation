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

$sql_user = "
    SELECT
        user_id,
        username,
        role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";


$stmt_user = $conn->prepare($sql_user);


if (!$stmt_user) {

    die("Database error.");

}


$stmt_user->bind_param(
    "i",
    $user_id
);


$stmt_user->execute();


$result_user = $stmt_user->get_result();


if ($result_user->num_rows !== 1) {

    $stmt_user->close();

    session_destroy();

    header("Location: login.html");
    exit();

}


$current_user = $result_user->fetch_assoc();


$stmt_user->close();


/* =========================================================
   ONLY ADMINISTRATORS CAN CHECK OUT
   ========================================================= */

if ($current_user["role"] !== "admin") {

    http_response_code(403);

    die("Access denied. Only administrators can check out guests.");

}


/* =========================================================
   VALIDATE RESERVATION ID
   ========================================================= */

if (!isset($_GET["id"])) {

    die("Reservation ID is missing.");

}


$reservation_id = filter_var(
    $_GET["id"],
    FILTER_VALIDATE_INT
);


if (
    $reservation_id === false ||
    $reservation_id <= 0
) {

    die("Invalid reservation ID.");

}


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       GET RESERVATION + GUEST + ROOM
       ===================================================== */

    $sql = "
        SELECT

            reservations.reservation_id,
            reservations.guest_id,
            reservations.room_id,
            reservations.check_in,
            reservations.check_out,
            reservations.status,
            reservations.total,

            guests.full_name,
            guests.email,
            guests.phone,

            rooms.room_number,
            rooms.room_name,
            rooms.room_photo,
            rooms.type,
            rooms.price_per_night,
            rooms.status AS room_status

        FROM reservations

        INNER JOIN guests
            ON reservations.guest_id = guests.guest_id

        INNER JOIN rooms
            ON reservations.room_id = rooms.room_id

        WHERE reservations.reservation_id = ?

        FOR UPDATE
    ";


    $stmt = $conn->prepare($sql);


    if (!$stmt) {

        throw new Exception(
            "Unable to access the reservation."
        );

    }


    $stmt->bind_param(
        "i",
        $reservation_id
    );


    $stmt->execute();


    $result = $stmt->get_result();


    if ($result->num_rows !== 1) {

        $stmt->close();

        throw new Exception(
            "Reservation not found."
        );

    }


    $reservation = $result->fetch_assoc();


    $stmt->close();


    /* =====================================================
       CHECK RESERVATION STATUS
       ===================================================== */

    if ($reservation["status"] !== "Checked-In") {

        throw new Exception(
            "Only checked-in reservations can be checked out."
        );

    }


    /* =====================================================
       CHECK ROOM STATUS
       ===================================================== */

    if ($reservation["room_status"] !== "Occupied") {

        throw new Exception(
            "The room is not currently marked as Occupied."
        );

    }


    /* =====================================================
       CALCULATE NUMBER OF NIGHTS
       ===================================================== */

    try {

        $checkIn = new DateTime(
            $reservation["check_in"]
        );

        $checkOut = new DateTime(
            $reservation["check_out"]
        );

        $nights = $checkIn->diff($checkOut)->days;

    } catch (Exception $dateError) {

        throw new Exception(
            "Invalid reservation dates."
        );

    }


    if ($nights < 1) {

        $nights = 1;

    }


    /* =====================================================
       UPDATE RESERVATION

       Checked-In → Checked-Out
       ===================================================== */

    $sql_update_reservation = "
        UPDATE reservations

        SET status = 'Checked-Out'

        WHERE reservation_id = ?

        AND status = 'Checked-In'
    ";


    $stmt_update_reservation = $conn->prepare(
        $sql_update_reservation
    );


    if (!$stmt_update_reservation) {

        throw new Exception(
            "Unable to update the reservation."
        );

    }


    $stmt_update_reservation->bind_param(
        "i",
        $reservation_id
    );


    $stmt_update_reservation->execute();


    if ($stmt_update_reservation->affected_rows !== 1) {

        $stmt_update_reservation->close();

        throw new Exception(
            "The reservation could not be checked out."
        );

    }


    $stmt_update_reservation->close();


    /* =====================================================
       UPDATE ROOM

       Occupied → Available
       ===================================================== */

    $room_id = (int) $reservation["room_id"];


    $sql_update_room = "
        UPDATE rooms

        SET status = 'Available'

        WHERE room_id = ?

        AND status = 'Occupied'
    ";


    $stmt_update_room = $conn->prepare(
        $sql_update_room
    );


    if (!$stmt_update_room) {

        throw new Exception(
            "Unable to update the room."
        );

    }


    $stmt_update_room->bind_param(
        "i",
        $room_id
    );


    $stmt_update_room->execute();


    if ($stmt_update_room->affected_rows !== 1) {

        $stmt_update_room->close();

        throw new Exception(
            "The room could not be made Available."
        );

    }


    $stmt_update_room->close();


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


} catch (Exception $e) {


    /* =====================================================
       ROLLBACK IF ANYTHING FAILS
       ===================================================== */

    $conn->rollback();


    http_response_code(500);


    die(
        "Check-out failed: " .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            "UTF-8"
        )
    );

}


/* =========================================================
   PREPARE DISPLAY DATA
   ========================================================= */

$guestName = $reservation["full_name"];

$guestEmail = $reservation["email"];

$guestPhone = $reservation["phone"];

$roomNumber = $reservation["room_number"];

$roomName = $reservation["room_name"];

$roomPhoto = $reservation["room_photo"];

$roomType = $reservation["type"];

$total = (float) $reservation["total"];


$checkInDisplay = date(
    "d M Y",
    strtotime($reservation["check_in"])
);


$checkOutDisplay = date(
    "d M Y",
    strtotime($reservation["check_out"])
);


$totalFormatted = number_format(
    $total,
    2
);


/* =========================================================
   CHECK ROOM PHOTO
   ========================================================= */

$hasPhoto = false;


if (
    !empty($roomPhoto) &&
    file_exists($roomPhoto)
) {

    $hasPhoto = true;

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

    <title>Guest Checked-Out - Online Hotel Reservation System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =================================================
           PAGE
           ================================================= */

        body {

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background-color: #f4f7fb;

            color: #092A3D;

        }


        /* =================================================
           HEADER
           ================================================= */

        header {

            background-color: #092A3D;

            padding: 18px 30px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;

            box-shadow:
                0 3px 10px
                rgba(0, 0, 0, 0.15);

        }


        header h1 {

            margin: 0;

            color: white;

            font-size: 25px;

            white-space: nowrap;

        }


        header nav {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            flex-wrap: wrap;

            gap: 5px;

        }


        header nav a {

            color: white;

            text-decoration: none;

            font-size: 13px;

            font-weight: bold;

            padding: 10px 12px;

            border-radius: 5px;

            transition: 0.3s;

        }


        header nav a:hover {

            background-color: #198754;

            color: white;

        }


        /* ACTIVE ADMIN CHECK-OUT */

        header nav a[href="admin_checkout.php"] {

            background-color: #198754;

            color: white;

        }


        header nav a[href="admin_checkout.php"]:hover {

            background-color: #157347;

        }


        /* =================================================
           MAIN
           ================================================= */

        main {

            padding: 45px 20px;

            min-height: 600px;

        }


        /* =================================================
           SUCCESS BOX
           ================================================= */

        .success-box {

            max-width: 900px;

            margin: auto;

            padding: 35px;

            background: white;

            border-radius: 12px;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10);

            border-top: 6px solid #198754;

        }


        .success-title {

            text-align: center;

            color: #198754;

            margin-top: 0;

            margin-bottom: 15px;

            font-size: 28px;

        }


        .success-message {

            text-align: center;

            font-size: 17px;

            color: #555;

            margin-bottom: 30px;

        }


        /* =================================================
           SUCCESS ICON
           ================================================= */

        .success-icon {

            width: 65px;

            height: 65px;

            margin: 0 auto 18px;

            border-radius: 50%;

            background-color: #198754;

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 34px;

            font-weight: bold;

        }


        /* =================================================
           ROOM PHOTO
           ================================================= */

        .room-photo {

            width: 100%;

            max-width: 350px;

            height: 220px;

            object-fit: cover;

            display: block;

            margin: 0 auto 25px auto;

            border-radius: 8px;

            border: 2px solid #e5e9ed;

        }


        /* =================================================
           INFORMATION SECTIONS
           ================================================= */

        .info-section {

            margin-top: 25px;

            padding: 22px;

            background: #f4f7fb;

            border-radius: 8px;

            border-left: 5px solid #092A3D;

        }


        .info-section h3 {

            color: #092A3D;

            margin-top: 0;

            margin-bottom: 18px;

            padding-bottom: 10px;

            border-bottom: 2px solid #dfe5ea;

            font-size: 20px;

        }


        .info {

            font-size: 15px;

            margin: 11px 0;

            padding-bottom: 8px;

            border-bottom: 1px solid #e2e2e2;

        }


        .info:last-child {

            border-bottom: none;

            padding-bottom: 0;

        }


        .info strong {

            color: #092A3D;

        }


        /* =================================================
           STATUS
           ================================================= */

        .status {

            display: inline-block;

            font-weight: bold;

            color: white;

            background-color: #198754;

            padding: 5px 12px;

            border-radius: 20px;

            font-size: 13px;

        }


        /* =================================================
           BUTTON AREA
           ================================================= */

        .button-area {

            text-align: center;

            margin-top: 30px;

            display: flex;

            justify-content: center;

            align-items: center;

            flex-wrap: wrap;

            gap: 10px;

        }


        .document-button,

        .back-button {

            display: inline-block;

            padding: 12px 20px;

            border-radius: 6px;

            text-decoration: none;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            font-weight: bold;

            font-size: 14px;

            transition: 0.3s;

        }


        /* DOCUMENT BUTTON */

        .document-button {

            background: #092A3D;

            color: white;

        }


        .document-button:hover {

            background: #198754;

            color: white;

        }


        /* BACK BUTTON */

        .back-button {

            background: #e9ecef;

            color: #092A3D;

        }


        .back-button:hover {

            background: #092A3D;

            color: white;

        }


        /* =================================================
           FOOTER
           ================================================= */

        footer {

            background-color: #092A3D;

            color: white;

            text-align: center;

            padding: 25px 15px;

            margin-top: 0;

        }


        .footer-bottom {

            margin: 0;

            color: white;

            font-size: 14px;

        }


        /* =================================================
           RESPONSIVE
           ================================================= */

        @media (max-width: 1000px) {

            header {

                flex-direction: column;

                text-align: center;

            }


            header h1 {

                white-space: normal;

                font-size: 23px;

            }


            header nav {

                justify-content: center;

            }

        }


        @media (max-width: 650px) {

            header {

                padding: 18px 15px;

            }


            header h1 {

                font-size: 20px;

            }


            header nav {

                width: 100%;

                justify-content: center;

            }


            header nav a {

                font-size: 11px;

                padding: 8px 8px;

            }


            main {

                padding: 25px 15px;

            }


            .success-box {

                padding: 22px 18px;

            }


            .success-title {

                font-size: 23px;

            }


            .success-message {

                font-size: 15px;

            }


            .info-section {

                padding: 18px;

            }


            .button-area {

                flex-direction: column;

            }


            .document-button,

            .back-button {

                display: block;

                width: 100%;

                max-width: 400px;

                margin: 0 auto;

            }

        }


        @media (max-width: 420px) {

            header nav a {

                font-size: 10px;

                padding: 7px 6px;

            }


            .success-icon {

                width: 55px;

                height: 55px;

                font-size: 28px;

            }


            .success-title {

                font-size: 21px;

            }

        }

    </style>

</head>


<body class="admin-page">


<!-- =====================================================
     ADMIN HEADER
     ===================================================== -->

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


        <a href="admin_checkout.php">
            GUEST CHECK-OUT
        </a>


        <a href="admin_reservation_history.php">
            RESERVATION HISTORY
        </a>


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main>


    <div class="success-box">


        <!-- SUCCESS ICON -->

        <div class="success-icon">
            ✓
        </div>


        <!-- SUCCESS TITLE -->

        <h2 class="success-title">

            Guest Check-Out Successful

        </h2>


        <p class="success-message">

            The guest has been successfully checked out
            and the room is now available.

        </p>


        <!-- ROOM PHOTO -->

        <?php if ($hasPhoto): ?>

            <img
                src="<?php
                echo htmlspecialchars(
                    $roomPhoto,
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>"
                alt="Room Photo"
                class="room-photo"
            >

        <?php endif; ?>


        <!-- =================================================
             GUEST INFORMATION
             ================================================= -->

        <div class="info-section">

            <h3>
                Guest Information
            </h3>


            <p class="info">

                <strong>Name:</strong>

                <?php

                echo htmlspecialchars(
                    $guestName,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Email:</strong>

                <?php

                echo htmlspecialchars(
                    $guestEmail,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Phone:</strong>

                <?php

                echo htmlspecialchars(
                    $guestPhone,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>

        </div>


        <!-- =================================================
             RESERVATION INFORMATION
             ================================================= -->

        <div class="info-section">

            <h3>
                Reservation Information
            </h3>


            <p class="info">

                <strong>Reservation ID:</strong>

                <?php

                echo (int) $reservation_id;

                ?>

            </p>


            <p class="info">

                <strong>Check-In:</strong>

                <?php

                echo htmlspecialchars(
                    $checkInDisplay,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Check-Out:</strong>

                <?php

                echo htmlspecialchars(
                    $checkOutDisplay,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Number of Nights:</strong>

                <?php

                echo (int) $nights;

                ?>

            </p>


            <p class="info">

                <strong>Total:</strong>

                RWF

                <?php

                echo htmlspecialchars(
                    $totalFormatted,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>

        </div>


        <!-- =================================================
             ROOM INFORMATION
             ================================================= -->

        <div class="info-section">

            <h3>
                Room Information
            </h3>


            <p class="info">

                <strong>Room Number:</strong>

                <?php

                echo htmlspecialchars(
                    $roomNumber,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Room Name:</strong>

                <?php

                echo htmlspecialchars(
                    $roomName,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Room Type:</strong>

                <?php

                echo htmlspecialchars(
                    $roomType,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p class="info">

                <strong>Reservation Status:</strong>

                <span class="status">

                    Checked-Out

                </span>

            </p>


            <p class="info">

                <strong>Room Status:</strong>

                <span class="status">

                    Available

                </span>

            </p>

        </div>


        <!-- =================================================
             BUTTONS
             ================================================= -->

        <div class="button-area">


            <a
                href="reservation_document.php?id=<?php
                echo (int) $reservation_id;
                ?>"
                target="_blank"
                class="document-button"
            >

                VIEW / PRINT GUEST DOCUMENT

            </a>


            <a
                href="admin_checkout.php"
                class="back-button"
            >

                BACK TO GUEST CHECK-OUT

            </a>


            <a
                href="admin_reservation_history.php"
                class="back-button"
            >

                VIEW RESERVATION HISTORY

            </a>


            <a
                href="admin_dashboard.php"
                class="back-button"
            >

                BACK TO ADMIN DASHBOARD

            </a>


        </div>


    </div>


</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <p class="footer-bottom">

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


</body>

</html>