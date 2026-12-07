<?php

session_start();

include "db_connect.php";


/* =========================================================
   STEP 9 — SECURITY AND VALIDATION
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    die("Please log in to view this reservation.");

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
   CHECK USER ROLE FROM DATABASE
   ========================================================= */

$sql = "SELECT role
        FROM users
        WHERE user_id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);

    die("Database error.");

}

$stmt->bind_param("i", $userID);

if (!$stmt->execute()) {

    $stmt->close();

    http_response_code(500);

    die("Database error.");

}

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    $stmt->close();

    http_response_code(403);

    die("User account not found.");

}

$user = $result->fetch_assoc();

$stmt->close();


$isAdmin = (
    strtolower(trim($user["role"])) === "admin"
);


/* =========================================================
   GET RESERVATION ID
   ========================================================= */

if (!isset($_GET["id"])) {

    http_response_code(400);

    die("Reservation ID is missing.");

}


$reservationID = filter_var(
    $_GET["id"],
    FILTER_VALIDATE_INT
);


if ($reservationID === false || $reservationID <= 0) {

    http_response_code(400);

    die("Invalid reservation ID.");

}


/* =========================================================
   GET RESERVATION INFORMATION
   ========================================================= */

$sql = "SELECT
            r.reservation_id,
            r.guest_id,
            r.room_id,
            r.check_in,
            r.check_out,
            r.status,
            r.total,

            g.user_id,
            g.full_name,
            g.email,
            g.phone,

            rooms.room_number,
            rooms.room_name,
            rooms.room_photo,
            rooms.type,
            rooms.price_per_night

        FROM reservations r

        INNER JOIN guests g
            ON r.guest_id = g.guest_id

        INNER JOIN rooms
            ON r.room_id = rooms.room_id

        WHERE r.reservation_id = ?

        LIMIT 1";


$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);

    die("Database error.");

}


$stmt->bind_param(
    "i",
    $reservationID
);


if (!$stmt->execute()) {

    $stmt->close();

    http_response_code(500);

    die("Database error.");

}


$result = $stmt->get_result();


if ($result->num_rows === 0) {

    $stmt->close();

    http_response_code(404);

    die("Reservation not found.");

}


$reservation = $result->fetch_assoc();

$stmt->close();


/* =========================================================
   RESERVATION STATUS VALIDATION
   =========================================================

   The reservation document is only available after
   the guest has been checked in.

   Allowed:
   - Checked-In
   - Checked-Out

   Not allowed:
   - Pending
   - Confirmed
   - Cancelled
   - Rejected

   ========================================================= */

$allowedDocumentStatuses = [
    "Checked-In",
    "Checked-Out"
];


if (
    !in_array(
        $reservation["status"],
        $allowedDocumentStatuses,
        true
    )
) {

    http_response_code(403);

    die(
        "Reservation document is only available for checked-in or checked-out reservations."
    );

}


/* =========================================================
   ACCESS CONTROL
   =========================================================

   ADMIN:
   Can view any valid reservation document.

   GUEST:
   Can only view their own reservation document.

   ========================================================= */

if (!$isAdmin) {

    if (
        (int)$reservation["user_id"] !== $userID
    ) {

        http_response_code(403);

        die(
            "Access denied. You are not allowed to view this reservation."
        );

    }

}


/* =========================================================
   CALCULATE NUMBER OF NIGHTS
   ========================================================= */

try {

    $checkInDate = new DateTime(
        $reservation["check_in"]
    );

    $checkOutDate = new DateTime(
        $reservation["check_out"]
    );


    if ($checkOutDate <= $checkInDate) {

        throw new Exception(
            "Invalid reservation dates."
        );

    }


    $interval = $checkInDate->diff(
        $checkOutDate
    );


    $nights = $interval->days;


} catch (Exception $e) {

    http_response_code(500);

    die("Invalid reservation dates.");

}


/* =========================================================
   FORMAT TOTAL
   ========================================================= */

$total = number_format(
    (float)$reservation["total"]
) . " RWF";


/* =========================================================
   STATUS CLASS
   ========================================================= */

$statusClass = "status-pending";


switch ($reservation["status"]) {

    case "Confirmed":

        $statusClass = "status-confirmed";

        break;


    case "Checked-In":

        $statusClass = "status-checked-in";

        break;


    case "Checked-Out":

        $statusClass = "status-checked-out";

        break;


    case "Cancelled":

        $statusClass = "status-cancelled";

        break;


    case "Rejected":

        $statusClass = "status-rejected";

        break;

}


/* =========================================================
   ROOM PHOTO
   ========================================================= */

$roomPhoto = trim(
    (string)$reservation["room_photo"]
);

$hasRoomPhoto = false;


/*
   Only allow normal local image paths.

   This prevents unexpected values such as:
   javascript:
   data:
   http:
   https:
   from being used as the image source.
*/

if (
    $roomPhoto !== "" &&
    !preg_match(
        '/^(https?:\/\/|data:|javascript:)/i',
        $roomPhoto
    )
) {

    /*
       Check that the referenced file actually exists
       on the server.
    */

    if (file_exists($roomPhoto)) {

        $hasRoomPhoto = true;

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
        Reservation Document -
        <?php
        echo htmlspecialchars(
            $reservation["reservation_id"],
            ENT_QUOTES,
            "UTF-8"
        );
        ?>
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            padding: 30px;

            background: #f1f3f5;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            color: #222;

        }


        .document-container {

            max-width: 800px;

            margin: auto;

            background: white;

            padding: 35px;

            box-shadow:
                0 5px 20px
                rgba(0, 0, 0, 0.15);

        }


        /* =================================================
           HOTEL HEADER
           ================================================= */

        .hotel-header {

            background: #092A3D;

            color: white;

            padding: 30px;

            text-align: center;

        }


        .hotel-header h1 {

            margin: 0;

            font-size: 32px;

        }


        .hotel-header p {

            margin: 8px 0 0;

            font-size: 17px;

        }


        /* =================================================
           RESERVATION TITLE
           ================================================= */

        .reservation-title {

            text-align: center;

            margin: 25px 0;

        }


        .reservation-title h2 {

            margin: 0;

            color: #092A3D;

            font-size: 27px;

        }


        .reservation-id {

            margin-top: 8px;

            font-weight: bold;

            color: #555;

        }


        /* =================================================
           STATUS
           ================================================= */

        .status {

            display: inline-block;

            margin-top: 15px;

            padding: 8px 22px;

            border-radius: 20px;

            font-weight: bold;

            color: white;

        }


        .status-pending {

            background: #fd7e14;

        }


        .status-confirmed {

            background: #198754;

        }


        .status-checked-in {

            background: #0d6efd;

        }


        .status-checked-out {

            background: #6f42c1;

        }


        .status-cancelled {

            background: #dc3545;

        }


        .status-rejected {

            background: #6c757d;

        }


        /* =================================================
           SECTION TITLES
           ================================================= */

        .section-title {

            background: #198754;

            color: white;

            padding: 11px 15px;

            font-size: 17px;

            font-weight: bold;

            margin-top: 25px;

        }


        .section-title.room-section {

            background: #0d6efd;

        }


        /* =================================================
           ROOM PHOTO
           ================================================= */

        .room-photo-container {

            text-align: center;

            padding: 20px;

            background: #f8f9fa;

            border-bottom: 1px solid #ddd;

        }


        .room-photo {

            width: 100%;

            max-width: 450px;

            height: 250px;

            object-fit: cover;

            border-radius: 10px;

            border: 3px solid #0d6efd;

            display: block;

            margin: auto;

        }


        .no-room-photo {

            width: 100%;

            max-width: 450px;

            height: 200px;

            margin: auto;

            background: #e9ecef;

            border: 2px dashed #adb5bd;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #6c757d;

            font-weight: bold;

            border-radius: 10px;

        }


        .room-name-display {

            text-align: center;

            margin-top: 15px;

            color: #092A3D;

            font-size: 23px;

            font-weight: bold;

        }


        /* =================================================
           TABLE
           ================================================= */

        .detail-table {

            width: 100%;

            border-collapse: collapse;

        }


        .detail-table tr {

            border-bottom: 1px solid #ddd;

        }


        .detail-table td {

            padding: 13px;

        }


        .detail-label {

            width: 40%;

            font-weight: bold;

            color: #333;

        }


        .detail-value {

            color: #555;

        }


        /* =================================================
           TOTAL
           ================================================= */

        .total-box {

            margin-top: 25px;

            padding: 18px;

            background: #f8f9fa;

            border: 2px solid #092A3D;

            display: flex;

            justify-content: space-between;

            font-size: 20px;

            font-weight: bold;

            color: #092A3D;

        }


        /* =================================================
           FOOTER MESSAGE
           ================================================= */

        .footer-message {

            text-align: center;

            margin-top: 35px;

            color: #666;

            line-height: 1.6;

        }


        /* =================================================
           BUTTONS
           ================================================= */

        .buttons {

            max-width: 800px;

            margin: 20px auto;

            display: flex;

            justify-content: center;

            gap: 12px;

            flex-wrap: wrap;

        }


        .button {

            padding: 12px 22px;

            text-decoration: none;

            border: none;

            border-radius: 6px;

            cursor: pointer;

            font-family: inherit;

            font-size: 15px;

            font-weight: bold;

        }


        .print-button {

            background: #198754;

            color: white;

        }


        .print-button:hover {

            background: #146c43;

        }


        .back-button {

            background: #092A3D;

            color: white;

        }


        .back-button:hover {

            background: #061d2a;

        }


        /* =================================================
           PRINT
           ================================================= */

        @media print {

            body {

                background: white;

                padding: 0;

            }


            .document-container {

                box-shadow: none;

                max-width: 100%;

                padding: 20px;

            }


            .buttons {

                display: none;

            }

        }


        /* =================================================
           MOBILE
           ================================================= */

        @media (max-width: 600px) {

            body {

                padding: 10px;

            }


            .document-container {

                padding: 18px;

            }


            .hotel-header {

                padding: 22px 15px;

            }


            .hotel-header h1 {

                font-size: 25px;

            }


            .hotel-header p {

                font-size: 15px;

            }


            .reservation-title h2 {

                font-size: 22px;

            }


            .detail-table td {

                padding: 10px 7px;

            }


            .detail-label {

                width: 45%;

            }


            .total-box {

                font-size: 17px;

            }


            .room-photo {

                height: 210px;

            }

        }

    </style>

</head>


<body class="guest-page">


<div class="document-container">


    <!-- =================================================
         HOTEL HEADER
         ================================================= -->

    <div class="hotel-header">

        <h1>Albertum Hotel</h1>

        <p>Guest Reservation Document</p>

    </div>


    <!-- =================================================
         RESERVATION TITLE
         ================================================= -->

    <div class="reservation-title">

        <h2>Reservation Confirmation</h2>

        <div class="reservation-id">

            Reservation ID:

            <?php

            echo htmlspecialchars(
                $reservation["reservation_id"],
                ENT_QUOTES,
                "UTF-8"
            );

            ?>

        </div>


        <div class="status <?php echo htmlspecialchars(
            $statusClass,
            ENT_QUOTES,
            "UTF-8"
        ); ?>">

            <?php

            echo htmlspecialchars(
                $reservation["status"],
                ENT_QUOTES,
                "UTF-8"
            );

            ?>

        </div>

    </div>


    <!-- =================================================
         GUEST INFORMATION
         ================================================= -->

    <div class="section-title">

        GUEST INFORMATION

    </div>


    <table class="detail-table">

        <tr>

            <td class="detail-label">

                Full Name

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["full_name"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Email

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["email"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Phone

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["phone"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>

    </table>


    <!-- =================================================
         ROOM INFORMATION
         ================================================= -->

    <div class="section-title room-section">

        ROOM INFORMATION

    </div>


    <div class="room-photo-container">


        <?php if ($hasRoomPhoto): ?>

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

        <?php else: ?>

            <div class="no-room-photo">

                No Room Photo Available

            </div>

        <?php endif; ?>


        <div class="room-name-display">

            <?php

            if (
                !empty(
                    $reservation["room_name"]
                )
            ) {

                echo htmlspecialchars(
                    $reservation["room_name"],
                    ENT_QUOTES,
                    "UTF-8"
                );

            } else {

                echo "Hotel Room";

            }

            ?>

        </div>

    </div>


    <table class="detail-table">


        <tr>

            <td class="detail-label">

                Room Name

            </td>

            <td class="detail-value">

                <?php

                if (
                    !empty(
                        $reservation["room_name"]
                    )
                ) {

                    echo htmlspecialchars(
                        $reservation["room_name"],
                        ENT_QUOTES,
                        "UTF-8"
                    );

                } else {

                    echo "Not specified";

                }

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Room Number

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["room_number"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Room Type

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["type"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Price Per Night

            </td>

            <td class="detail-value">

                <?php

                echo number_format(
                    (float)$reservation[
                        "price_per_night"
                    ]
                );

                ?>

                RWF

            </td>

        </tr>

    </table>


    <!-- =================================================
         STAY INFORMATION
         ================================================= -->

    <div class="section-title">

        STAY INFORMATION

    </div>


    <table class="detail-table">


        <tr>

            <td class="detail-label">

                Check-In

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["check_in"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Check-Out

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    $reservation["check_out"],
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>


        <tr>

            <td class="detail-label">

                Number of Nights

            </td>

            <td class="detail-value">

                <?php

                echo htmlspecialchars(
                    (string)$nights,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </td>

        </tr>

    </table>


    <!-- =================================================
         TOTAL
         ================================================= -->

    <div class="total-box">

        <span>

            Total Price

        </span>


        <span>

            <?php

            echo htmlspecialchars(
                $total,
                ENT_QUOTES,
                "UTF-8"
            );

            ?>

        </span>

    </div>


    <!-- =================================================
         MESSAGE
         ================================================= -->

    <div class="footer-message">

        <p>

            Thank you for choosing Albertum Hotel.

        </p>


        <p>

            Please keep this reservation document
            for your records.

        </p>

    </div>


</div>


<!-- =====================================================
     BUTTONS
     ===================================================== -->

<div class="buttons">


    <button
        type="button"
        class="button print-button"
        onclick="window.print()"
    >

        PRINT / SAVE AS PDF

    </button>


    <?php if ($isAdmin): ?>

        <a
            href="admin_reservations.php"
            class="button back-button"
        >

            BACK TO RESERVATIONS

        </a>

    <?php else: ?>

        <a
            href="my_reservations.php"
            class="button back-button"
        >

            BACK TO MY RESERVATIONS

        </a>

    <?php endif; ?>


</div>


</body>

</html>