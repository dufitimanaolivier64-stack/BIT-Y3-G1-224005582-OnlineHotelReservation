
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

if ($user_id === false || $user_id <= 0) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK ADMIN ROLE
   ========================================================= */

$sql = "SELECT role
        FROM users
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error: " . htmlspecialchars($conn->error));

}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    die("User account not found.");

}

$user = $result->fetch_assoc();

$stmt->close();


if ($user["role"] !== "admin") {

    http_response_code(403);

    die(
        "Access denied. Only administrators can check in guests."
    );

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
       GET RESERVATION, GUEST AND ROOM
       LOCK RESERVATION DURING CHECK-IN
       ===================================================== */

    $sql = "SELECT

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

            FOR UPDATE";


    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Database error while finding reservation."
        );

    }


    $stmt->bind_param(
        "i",
        $reservation_id
    );

    $stmt->execute();

    $result = $stmt->get_result();


    if ($result->num_rows === 0) {

        throw new Exception(
            "Reservation not found."
        );

    }


    $reservation = $result->fetch_assoc();

    $stmt->close();


    /* =====================================================
       GET CURRENT STATUS
       ===================================================== */

    $current_status = $reservation["status"];

    $room_id = (int) $reservation["room_id"];

    $room_status = $reservation["room_status"];


    /* =====================================================
       ONLY CONFIRMED RESERVATIONS CAN BE CHECKED IN
       ===================================================== */

    if ($current_status !== "Confirmed") {

        throw new Exception(
            "Only confirmed reservations can be checked in. " .
            "The current reservation status is " .
            $current_status . "."
        );

    }


    /* =====================================================
       ROOM MUST BE AVAILABLE
       ===================================================== */

    if ($room_status !== "Available") {

        throw new Exception(
            "This room is not currently Available. " .
            "The guest cannot be checked in."
        );

    }


    /* =====================================================
       UPDATE RESERVATION TO CHECKED-IN
       ===================================================== */

    $sql = "UPDATE reservations

            SET status = 'Checked-In'

            WHERE reservation_id = ?

            AND status = 'Confirmed'";


    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Database error while checking in reservation."
        );

    }


    $stmt->bind_param(
        "i",
        $reservation_id
    );

    $stmt->execute();


    if ($stmt->affected_rows !== 1) {

        throw new Exception(
            "The reservation could not be checked in. " .
            "Its status may have changed."
        );

    }

    $stmt->close();


    /* =====================================================
       UPDATE ROOM TO OCCUPIED
       ===================================================== */

    $sql = "UPDATE rooms

            SET status = 'Occupied'

            WHERE room_id = ?

            AND status = 'Available'";


    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Database error while updating room status."
        );

    }


    $stmt->bind_param(
        "i",
        $room_id
    );

    $stmt->execute();


    if ($stmt->affected_rows !== 1) {

        throw new Exception(
            "The room could not be changed to Occupied."
        );

    }

    $stmt->close();


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


} catch (Exception $e) {


    /* =====================================================
       ROLLBACK
       ===================================================== */

    $conn->rollback();

    die(
        "Check-in failed: " .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            "UTF-8"
        )
    );

}


/* =========================================================
   SUCCESS PAGE DATA
   ========================================================= */

$guestName = $reservation["full_name"];

$guestEmail = $reservation["email"];

$guestPhone = $reservation["phone"];

$roomNumber = $reservation["room_number"];

$roomName = $reservation["room_name"];

$roomType = $reservation["type"];

$checkIn = $reservation["check_in"];

$checkOut = $reservation["check_out"];

$total = (float) $reservation["total"];


/* =========================================================
   CALCULATE NIGHTS
   ========================================================= */

$checkInDate = new DateTime($checkIn);

$checkOutDate = new DateTime($checkOut);

$nights = $checkInDate->diff($checkOutDate)->days;

if ($nights < 1) {

    $nights = 1;

}


/* =========================================================
   ROOM PHOTO
   ========================================================= */

$roomPhoto = trim(
    (string) $reservation["room_photo"]
);

$hasPhoto = false;


/*
 * Only allow normal local image paths.
 */

if (
    $roomPhoto !== "" &&
    !preg_match(
        '/^(javascript|data|https?|ftp):/i',
        $roomPhoto
    ) &&
    file_exists($roomPhoto)
) {

    $hasPhoto = true;

}


/* =========================================================
   HTML ESCAPE HELPER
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
        Guest Checked-In - Online Hotel Reservation System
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

            min-height: 100vh;

            margin: 0;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            background-color: #f4f7fb;

            color: #092A3D;

            display: flex;

            flex-direction: column;

        }


        /* =====================================================
           HEADER
           ===================================================== */

        header {

            width: 100%;

            background-color: #092A3D;

            color: #ffffff;

            padding: 20px;

            text-align: center;

            box-shadow:
                0 2px 8px rgba(0, 0, 0, 0.15);

        }


        header h1 {

            margin: 0 0 18px;

            color: #ffffff;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

        }


        /* =====================================================
           NAVIGATION
           ===================================================== */

        nav {

            width: 100%;

            display: flex;

            justify-content: center;

            align-items: center;

            gap: 8px;

            flex-wrap: wrap;

        }


        nav a {

            display: inline-block;

            padding: 10px 15px;

            border-radius: 6px;

            color: #ffffff;

            background-color: transparent;

            text-decoration: none;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            font-weight: bold;

            transition:
                background-color 0.25s ease,
                color 0.25s ease;

        }


        /* =====================================================
           WHITE NAVIGATION HOVER
           ===================================================== */

        header nav a:hover {

            background-color: #ffffff !important;

            color: #092A3D !important;

            text-decoration: none;

        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {

            width: 94%;

            max-width: 900px;

            margin: 40px auto;

            flex: 1;

        }


        /* =====================================================
           SUCCESS BOX
           ===================================================== */

        .success-box {

            width: 100%;

            background-color: #ffffff;

            padding: 30px;

            border-radius: 12px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08);

            overflow: hidden;

        }


        /* =====================================================
           SUCCESS TITLE
           ===================================================== */

        .success-title {

            text-align: center;

            margin-bottom: 30px;

        }


        .success-title h2 {

            color: #198754;

            margin: 0 0 10px;

        }


        .success-title p {

            margin: 0;

            color: #555555;

        }


        /* =====================================================
           ROOM SECTION
           ===================================================== */

        .room-section {

            width: 100%;

            display: flex;

            gap: 25px;

            align-items: center;

            background-color: #f7f9fa;

            padding: 20px;

            border-radius: 10px;

            margin-bottom: 25px;

            overflow: hidden;

        }


        .room-section img {

            width: 200px;

            height: 140px;

            object-fit: cover;

            border-radius: 8px;

            flex-shrink: 0;

        }


        .no-photo {

            width: 200px;

            height: 140px;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #e5eaed;

            color: #666666;

            border-radius: 8px;

            text-align: center;

            flex-shrink: 0;

        }


        .room-info {

            min-width: 0;

            flex: 1;

        }


        .room-info h3 {

            margin: 0 0 12px;

            color: #092A3D;

        }


        .room-info p {

            margin: 7px 0;

            word-wrap: break-word;

        }


        /* =====================================================
           GUEST INFORMATION
           ===================================================== */

        .guest-section {

            width: 100%;

            background-color: #f7f9fa;

            padding: 20px;

            border-radius: 10px;

            margin-bottom: 25px;

        }


        .guest-section h3 {

            margin: 0 0 15px;

            color: #092A3D;

        }


        .guest-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 15px;

        }


        .guest-item {

            background-color: #ffffff;

            border: 1px solid #dddddd;

            border-radius: 7px;

            padding: 12px;

            min-width: 0;

        }


        .guest-item strong {

            display: block;

            color: #092A3D;

            margin-bottom: 4px;

        }


        .guest-item span {

            word-break: break-word;

        }


        /* =====================================================
           DETAILS TABLE
           ===================================================== */

        .details-wrapper {

            width: 100%;

            overflow-x: auto;

            margin-bottom: 25px;

        }


        .details {

            width: 100%;

            border-collapse: collapse;

            background-color: #ffffff;

        }


        .details th,
        .details td {

            padding: 13px;

            border-bottom: 1px solid #dddddd;

            text-align: left;

            vertical-align: middle;

        }


        .details th {

            width: 35%;

            background-color: #f7f9fa;

            color: #092A3D;

        }


        .details td {

            color: #333333;

        }


        /* =====================================================
           STATUS
           ===================================================== */

        .checked-in {

            display: inline-block;

            padding: 7px 14px;

            border-radius: 20px;

            background-color: #0d6efd;

            color: #ffffff;

            font-weight: bold;

        }


        .occupied {

            display: inline-block;

            padding: 7px 14px;

            border-radius: 20px;

            background-color: #dc3545;

            color: #ffffff;

            font-weight: bold;

        }


        /* =====================================================
           BUTTONS
           ===================================================== */

        .buttons {

            width: 100%;

            display: flex;

            justify-content: center;

            align-items: stretch;

            gap: 12px;

            flex-wrap: wrap;

            margin-top: 30px;

        }


        .button {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-height: 46px;

            padding: 12px 18px;

            border-radius: 6px;

            background-color: #092A3D;

            color: #ffffff;

            text-decoration: none;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            font-weight: bold;

            text-align: center;

            transition:
                background-color 0.25s ease,
                color 0.25s ease;

        }


        .button:hover {

            background-color: #ffffff;

            color: #092A3D;

            border: 1px solid #092A3D;

        }


        .print-button {

            background-color: #198754;

        }


        .print-button:hover {

            background-color: #ffffff;

            color: #198754;

            border: 1px solid #198754;

        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {

            width: 100%;

            background-color: #092A3D;

            color: #ffffff;

            text-align: center;

            padding: 18px 15px;

            margin-top: auto;

        }


        footer p {

            margin: 0;

            color: #ffffff;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 700px) {

            main {

                width: 94%;

                margin: 25px auto;

            }


            .success-box {

                padding: 20px;

            }


            .room-section {

                flex-direction: column;

                align-items: stretch;

                text-align: left;

            }


            .room-section img,
            .no-photo {

                width: 100%;

                max-width: 100%;

                height: 220px;

            }


            .guest-grid {

                grid-template-columns: 1fr;

            }


            .details th,
            .details td {

                padding: 10px;

            }


            .details th {

                width: 40%;

            }


            .buttons {

                flex-direction: column;

            }


            .button {

                width: 100%;

            }

        }


        @media (max-width: 480px) {

            header {

                padding: 15px 10px;

            }


            header h1 {

                font-size: 21px;

            }


            nav {

                flex-direction: column;

                gap: 5px;

            }


            nav a {

                width: 100%;

                text-align: center;

            }


            main {

                width: 96%;

            }


            .success-box {

                padding: 15px;

            }


            .room-section {

                padding: 15px;

            }


            .room-section img,
            .no-photo {

                height: 180px;

            }


            .details {

                font-size: 14px;

            }


            .details th,
            .details td {

                display: block;

                width: 100%;

            }


            .details th {

                border-bottom: none;

                padding-bottom: 5px;

            }


            .details td {

                padding-top: 5px;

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

        <a href="admin_checkin.php">
            CHECK-IN
        </a>

        <a href="admin_checkout.php">
            CHECK-OUT
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="success-box">


        <div class="success-title">

            <h2>
                Guest Check-In Successful
            </h2>

            <p>
                The guest has been successfully checked in.
            </p>

        </div>


        <!-- =================================================
             ROOM INFORMATION
             ================================================= -->

        <?php if ($hasPhoto): ?>

            <div class="room-section">

                <img
                    src="<?= e($roomPhoto); ?>"
                    alt="Room Photo"
                >

                <div class="room-info">

                    <h3>
                        <?= e($roomName); ?>
                    </h3>

                    <p>
                        <strong>
                            Room Number:
                        </strong>

                        <?= e($roomNumber); ?>
                    </p>

                    <p>
                        <strong>
                            Room Type:
                        </strong>

                        <?= e($roomType); ?>
                    </p>

                    <p>
                        <strong>
                            Price Per Night:
                        </strong>

                        <?= number_format(
                            (float) $reservation["price_per_night"],
                            2
                        ); ?>

                        RWF
                    </p>

                </div>

            </div>

        <?php else: ?>

            <div class="room-section">

                <div class="room-info">

                    <h3>
                        <?= e($roomName); ?>
                    </h3>

                    <p>
                        <strong>
                            Room Number:
                        </strong>

                        <?= e($roomNumber); ?>
                    </p>

                    <p>
                        <strong>
                            Room Type:
                        </strong>

                        <?= e($roomType); ?>
                    </p>

                    <p>
                        <strong>
                            Price Per Night:
                        </strong>

                        <?= number_format(
                            (float) $reservation["price_per_night"],
                            2
                        ); ?>

                        RWF
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- =================================================
             GUEST INFORMATION
             ================================================= -->

        <div class="guest-section">

            <h3>
                Guest Information
            </h3>

            <div class="guest-grid">

                <div class="guest-item">

                    <strong>
                        Full Name
                    </strong>

                    <span>
                        <?= e($guestName); ?>
                    </span>

                </div>


                <div class="guest-item">

                    <strong>
                        Email
                    </strong>

                    <span>
                        <?= e($guestEmail); ?>
                    </span>

                </div>


                <div class="guest-item">

                    <strong>
                        Phone
                    </strong>

                    <span>
                        <?= e($guestPhone); ?>
                    </span>

                </div>


                <div class="guest-item">

                    <strong>
                        Reservation ID
                    </strong>

                    <span>
                        <?= (int) $reservation_id; ?>
                    </span>

                </div>

            </div>

        </div>


        <!-- =================================================
             RESERVATION DETAILS
             ================================================= -->

        <div class="details-wrapper">

            <table class="details">

                <tr>

                    <th>
                        Check-In
                    </th>

                    <td>
                        <?= e($checkIn); ?>
                    </td>

                </tr>


                <tr>

                    <th>
                        Check-Out
                    </th>

                    <td>
                        <?= e($checkOut); ?>
                    </td>

                </tr>


                <tr>

                    <th>
                        Number of Nights
                    </th>

                    <td>
                        <?= (int) $nights; ?>
                    </td>

                </tr>


                <tr>

                    <th>
                        Price Per Night
                    </th>

                    <td>

                        <?= number_format(
                            (float) $reservation["price_per_night"],
                            2
                        ); ?>

                        RWF

                    </td>

                </tr>


                <tr>

                    <th>
                        Total
                    </th>

                    <td>

                        <strong>

                            <?= number_format(
                                $total,
                                2
                            ); ?>

                            RWF

                        </strong>

                    </td>

                </tr>


                <tr>

                    <th>
                        Reservation Status
                    </th>

                    <td>

                        <span class="checked-in">
                            Checked-In
                        </span>

                    </td>

                </tr>


                <tr>

                    <th>
                        Room Status
                    </th>

                    <td>

                        <span class="occupied">
                            Occupied
                        </span>

                    </td>

                </tr>

            </table>

        </div>


        <!-- =================================================
             ACTION BUTTONS
             ================================================= -->

        <div class="buttons">


            <a
                href="reservation_document.php?id=<?= (int) $reservation_id; ?>"
                target="_blank"
                class="button print-button"
            >
                PRINT / SAVE GUEST DOCUMENT
            </a>


            <a
                href="admin_checkin.php"
                class="button"
            >
                BACK TO GUEST CHECK-IN
            </a>


            <a
                href="admin_checkout.php"
                class="button"
            >
                GO TO CHECK-OUT
            </a>


            <a
                href="admin_dashboard.php"
                class="button"
            >
                ADMIN DASHBOARD
            </a>

        </div>


    </div>

</main>


<footer>

    <p>
        &copy; 2026 Online Hotel Reservation System
    </p>

</footer>


</body>

</html>
