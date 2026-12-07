<?php

session_start();

include "db_connect.php";

/*
|--------------------------------------------------------------------------
| V5 EMAIL CONFIGURATION
|--------------------------------------------------------------------------
| Loads the existing Gmail SMTP configuration.
| Do NOT create another SMTP configuration here.
|--------------------------------------------------------------------------
*/

require_once "email_config.php";

/*
|--------------------------------------------------------------------------
| PHPMailer
|--------------------------------------------------------------------------
*/

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";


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

    session_unset();
    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   ONLY ALLOW POST REQUEST
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: reservation.php");
    exit();

}


/* =========================================================
   GET AND VALIDATE ROOM ID
   ========================================================= */

$roomID = filter_var(
    $_POST["room_id"] ?? "",
    FILTER_VALIDATE_INT
);

if ($roomID === false || $roomID <= 0) {

    die("Invalid room selected.");

}


/* =========================================================
   GET CHECK-IN AND CHECK-OUT DATES
   ========================================================= */

$checkIn = trim($_POST["check_in"] ?? "");
$checkOut = trim($_POST["check_out"] ?? "");


/* =========================================================
   CHECK THAT BOTH DATES WERE PROVIDED
   ========================================================= */

if ($checkIn === "" || $checkOut === "") {

    die("Please select both Check-In and Check-Out dates.");

}


/* =========================================================
   VALIDATE DATE FORMAT
   ========================================================= */

$checkInDate = DateTime::createFromFormat(
    "Y-m-d",
    $checkIn
);

$checkOutDate = DateTime::createFromFormat(
    "Y-m-d",
    $checkOut
);

if (
    !$checkInDate ||
    $checkInDate->format("Y-m-d") !== $checkIn
) {

    die("Invalid Check-In date.");

}

if (
    !$checkOutDate ||
    $checkOutDate->format("Y-m-d") !== $checkOut
) {

    die("Invalid Check-Out date.");

}


/* =========================================================
   CHECK DATE ORDER
   ========================================================= */

if ($checkOutDate <= $checkInDate) {

    die("Check-Out date must be after Check-In date.");

}


/* =========================================================
   CHECK THAT CHECK-IN IS NOT IN THE PAST
   ========================================================= */

$today = new DateTime(
    date("Y-m-d")
);

if ($checkInDate < $today) {

    die("Check-In date cannot be in the past.");

}


/* =========================================================
   CALCULATE NUMBER OF NIGHTS
   ========================================================= */

$interval = $checkInDate->diff($checkOutDate);

$nights = $interval->days;

if ($nights <= 0) {

    die("Invalid number of nights.");

}


/* =========================================================
   GET LOGGED-IN GUEST
   ========================================================= */

$guestSQL = "
    SELECT guest_id, full_name, email, phone
    FROM guests
    WHERE user_id = ?
    LIMIT 1
";

$guestStmt = $conn->prepare($guestSQL);

if (!$guestStmt) {

    die("Database error while finding guest.");

}

$guestStmt->bind_param(
    "i",
    $userID
);

$guestStmt->execute();

$guestResult = $guestStmt->get_result();

if ($guestResult->num_rows !== 1) {

    $guestStmt->close();

    die("Guest profile not found.");

}

$guest = $guestResult->fetch_assoc();

$guestID = (int) $guest["guest_id"];

$guestStmt->close();


/* =========================================================
   START DATABASE TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       GET ROOM AND LOCK THE ROW
       ===================================================== */

    $roomSQL = "
        SELECT
            room_id,
            room_number,
            room_name,
            type,
            price_per_night,
            status
        FROM rooms
        WHERE room_id = ?
        FOR UPDATE
    ";

    $roomStmt = $conn->prepare($roomSQL);

    if (!$roomStmt) {

        throw new Exception(
            "Database error while checking room."
        );

    }

    $roomStmt->bind_param(
        "i",
        $roomID
    );

    $roomStmt->execute();

    $roomResult = $roomStmt->get_result();

    if ($roomResult->num_rows !== 1) {

        $roomStmt->close();

        throw new Exception(
            "The selected room does not exist."
        );

    }

    $room = $roomResult->fetch_assoc();

    $roomStmt->close();


    /* =====================================================
       CHECK ROOM STATUS
       ===================================================== */

    if ($room["status"] !== "Available") {

        throw new Exception(
            "The selected room is not currently available."
        );

    }


    /* =====================================================
       CHECK FOR OVERLAPPING RESERVATIONS
       ===================================================== */

    $overlapSQL = "
        SELECT COUNT(*) AS overlapping_reservations
        FROM reservations
        WHERE room_id = ?
        AND status IN ('Pending', 'Confirmed', 'Checked-In')
        AND check_in < ?
        AND check_out > ?
    ";

    $overlapStmt = $conn->prepare($overlapSQL);

    if (!$overlapStmt) {

        throw new Exception(
            "Database error while checking room availability."
        );

    }

    $overlapStmt->bind_param(
        "iss",
        $roomID,
        $checkOut,
        $checkIn
    );

    $overlapStmt->execute();

    $overlapResult =
        $overlapStmt->get_result();

    $overlapRow =
        $overlapResult->fetch_assoc();

    $overlapStmt->close();


    if (
        (int) $overlapRow["overlapping_reservations"] > 0
    ) {

        throw new Exception(
            "The selected room is already reserved for those dates."
        );

    }


    /* =====================================================
       CALCULATE TOTAL SERVER-SIDE
       ===================================================== */

    $pricePerNight =
        (float) $room["price_per_night"];

    $total =
        $pricePerNight * $nights;


    /* =====================================================
       INSERT RESERVATION
       ===================================================== */

    $insertSQL = "
        INSERT INTO reservations
        (
            guest_id,
            room_id,
            check_in,
            check_out,
            status,
            total
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            'Pending',
            ?
        )
    ";

    $insertStmt =
        $conn->prepare($insertSQL);

    if (!$insertStmt) {

        throw new Exception(
            "Database error while creating reservation."
        );

    }

    $insertStmt->bind_param(
        "iissd",
        $guestID,
        $roomID,
        $checkIn,
        $checkOut,
        $total
    );

    if (!$insertStmt->execute()) {

        $insertStmt->close();

        throw new Exception(
            "Failed to create reservation."
        );

    }

    $reservationID =
        $conn->insert_id;

    $insertStmt->close();


    /* =====================================================
       CHANGE ROOM STATUS TO OCCUPIED
       ===================================================== */

    $updateRoomSQL = "
        UPDATE rooms
        SET status = 'Occupied'
        WHERE room_id = ?
        AND status = 'Available'
    ";

    $updateRoomStmt =
        $conn->prepare($updateRoomSQL);

    if (!$updateRoomStmt) {

        throw new Exception(
            "Database error while updating room status."
        );

    }

    $updateRoomStmt->bind_param(
        "i",
        $roomID
    );

    if (!$updateRoomStmt->execute()) {

        $updateRoomStmt->close();

        throw new Exception(
            "Failed to update room status."
        );

    }

    if ($updateRoomStmt->affected_rows !== 1) {

        $updateRoomStmt->close();

        throw new Exception(
            "The room could not be marked as Occupied."
        );

    }

    $updateRoomStmt->close();


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


    /*
    |--------------------------------------------------------------------------
    | RESERVATION IS NOW SUCCESSFULLY SAVED
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    | The email is sent AFTER commit.
    |
    | If SMTP/email fails, the reservation remains valid.
    |--------------------------------------------------------------------------
    */

    $emailSent = false;

    try {

        /* =================================================
           CREATE PHPMailer OBJECT
           ================================================= */

        $mail = new PHPMailer(true);


        /* =================================================
           GMAIL SMTP SETTINGS
           ================================================= */

        $mail->isSMTP();

        $mail->Host =
            SMTP_HOST;

        $mail->SMTPAuth =
            true;

        $mail->Username =
            SMTP_USERNAME;

        $mail->Password =
            SMTP_PASSWORD;

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_SMTPS;

        $mail->Port =
            SMTP_PORT;


        /* =================================================
           SENDER
           ================================================= */

        $mail->setFrom(
            MAIL_FROM_ADDRESS,
            MAIL_FROM_NAME
        );


        /* =================================================
           GUEST EMAIL
           ================================================= */

        $mail->addAddress(
            $guest["email"],
            $guest["full_name"]
        );


        /* =================================================
           EMAIL CHARACTER SET
           ================================================= */

        $mail->CharSet = "UTF-8";


        /* =================================================
           EMAIL SUBJECT
           ================================================= */

        $mail->Subject =
            "Reservation Submitted - Albertum Hotel";


        /* =================================================
           SAFE EMAIL VALUES
           ================================================= */

        $emailGuestName =
            htmlspecialchars(
                $guest["full_name"],
                ENT_QUOTES,
                "UTF-8"
            );

        $emailGuestEmail =
            htmlspecialchars(
                $guest["email"],
                ENT_QUOTES,
                "UTF-8"
            );

        $emailRoomNumber =
            htmlspecialchars(
                $room["room_number"],
                ENT_QUOTES,
                "UTF-8"
            );

        $emailRoomName =
            htmlspecialchars(
                $room["room_name"],
                ENT_QUOTES,
                "UTF-8"
            );

        $emailRoomType =
            htmlspecialchars(
                $room["type"],
                ENT_QUOTES,
                "UTF-8"
            );

        $emailCheckIn =
            htmlspecialchars(
                $checkIn,
                ENT_QUOTES,
                "UTF-8"
            );

        $emailCheckOut =
            htmlspecialchars(
                $checkOut,
                ENT_QUOTES,
                "UTF-8"
            );

        $emailReservationID =
            htmlspecialchars(
                (string) $reservationID,
                ENT_QUOTES,
                "UTF-8"
            );

        $emailNights =
            htmlspecialchars(
                (string) $nights,
                ENT_QUOTES,
                "UTF-8"
            );

        $emailPrice =
            number_format(
                $pricePerNight,
                2
            );

        $emailTotal =
            number_format(
                $total,
                2
            );


        /* =================================================
           HTML EMAIL
           ================================================= */

        $mail->isHTML(true);

        $mail->Body = "

<!DOCTYPE html>

<html lang='en'>

<head>

<meta charset='UTF-8'>

<meta name='viewport'
      content='width=device-width, initial-scale=1.0'>

<title>
    Reservation Submitted
</title>

</head>

<body style='
    margin:0;
    padding:0;
    background-color:#f4f7fb;
    font-family:
        \"Bookman Old Style\",
        Bookman,
        Georgia,
        serif;
    color:#222222;
'>

<table
    width='100%'
    cellpadding='0'
    cellspacing='0'
    border='0'
    style='
        background-color:#f4f7fb;
        padding:30px 15px;
    '
>

<tr>

<td align='center'>

<table
    width='700'
    cellpadding='0'
    cellspacing='0'
    border='0'
    style='
        max-width:700px;
        width:100%;
        background:#ffffff;
        border-radius:10px;
        overflow:hidden;
        box-shadow:
            0 4px 15px rgba(0,0,0,0.10);
    '
>


<!-- HEADER -->

<tr>

<td style='
    background:#092A3D;
    padding:28px 25px;
    text-align:center;
'>

<h1 style='
    margin:0;
    color:#ffffff;
    font-family:
        \"Bookman Old Style\",
        Bookman,
        Georgia,
        serif;
    font-size:28px;
'>

Albertum Hotel

</h1>

<p style='
    margin:8px 0 0;
    color:#d5e1e7;
    font-size:14px;
'>

Online Hotel Reservation System

</p>

</td>

</tr>


<!-- GREEN LINE -->

<tr>

<td style='
    height:5px;
    background:#198754;
    font-size:0;
    line-height:0;
'>

&nbsp;

</td>

</tr>


<!-- CONTENT -->

<tr>

<td style='
    padding:35px 30px;
'>

<h2 style='
    margin:0 0 15px;
    color:#092A3D;
    font-family:
        \"Bookman Old Style\",
        Bookman,
        Georgia,
        serif;
    font-size:24px;
'>

Reservation Submitted Successfully

</h2>


<p style='
    font-size:15px;
    line-height:1.7;
    margin:0 0 20px;
'>

Dear <strong>{$emailGuestName}</strong>,

</p>


<p style='
    font-size:15px;
    line-height:1.7;
    margin:0 0 25px;
'>

Thank you for choosing Albertum Hotel.
Your reservation has been successfully submitted
and is currently <strong>Pending</strong>.

</p>


<!-- NOTICE -->

<table
    width='100%'
    cellpadding='0'
    cellspacing='0'
    border='0'
    style='
        margin-bottom:25px;
    '
>

<tr>

<td style='
    background:#e9f5ff;
    border-left:5px solid #0d6efd;
    padding:16px;
    color:#174a70;
    font-size:14px;
    line-height:1.7;
'>

<strong>Important:</strong><br>

Your reservation has not yet been confirmed.
An administrator must review and confirm
your reservation before it becomes confirmed.

</td>

</tr>

</table>


<!-- RESERVATION DETAILS -->

<h3 style='
    color:#092A3D;
    font-size:19px;
    margin:0 0 15px;
    padding-bottom:10px;
    border-bottom:2px solid #dfe5e8;
'>

Reservation Details

</h3>


<table
    width='100%'
    cellpadding='0'
    cellspacing='0'
    border='0'
    style='
        font-size:14px;
        border:1px solid #dfe5e8;
    '
>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Reservation ID

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

#{$emailReservationID}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Guest Name

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailGuestName}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Guest Email

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailGuestEmail}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Room

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailRoomNumber} - {$emailRoomName}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Room Type

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailRoomType}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Check-In

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailCheckIn}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Check-Out

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailCheckOut}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Number of Nights

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailNights}

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Price Per Night

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
'>

{$emailPrice} RWF

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
    border-bottom:1px solid #dfe5e8;
'>

Total Amount

</td>

<td style='
    padding:12px;
    border-bottom:1px solid #dfe5e8;
    color:#198754;
    font-weight:bold;
'>

{$emailTotal} RWF

</td>

</tr>


<tr>

<td style='
    padding:12px;
    background:#f8fafb;
    font-weight:bold;
'>

Reservation Status

</td>

<td style='
    padding:12px;
    color:#856404;
    font-weight:bold;
'>

Pending

</td>

</tr>


</table>


<p style='
    margin:25px 0 0;
    font-size:14px;
    line-height:1.7;
    color:#555555;
'>

Please keep this email for your records.
You will be notified when the administrator
reviews your reservation.

</p>


<p style='
    margin:25px 0 0;
    font-size:15px;
    line-height:1.7;
'>

Thank you for choosing <strong>Albertum Hotel</strong>.

</p>

</td>

</tr>


<!-- FOOTER -->

<tr>

<td style='
    background:#092A3D;
    padding:25px 20px;
    text-align:center;
    color:#ffffff;
'>

<p style='
    margin:0 0 8px;
    font-size:17px;
    font-weight:bold;
'>

Albertum Hotel

</p>

<div style='
    width:70px;
    height:2px;
    background:#ffffff;
    margin:12px auto;
    opacity:0.5;
'>

</div>

<p style='
    margin:5px 0;
    font-size:13px;
    color:#d5e1e7;
    line-height:1.6;
'>

Providing a simple, secure and convenient
hotel reservation experience.

</p>

<p style='
    margin:5px 0;
    font-size:13px;
    color:#d5e1e7;
'>

&copy; " . date("Y") . "
Online Hotel Reservation System.
All Rights Reserved.

</p>

</td>

</tr>


</table>

</td>

</tr>

</table>

</body>

</html>
";


        /* =================================================
           PLAIN TEXT EMAIL
           ================================================= */

        $mail->AltBody =
            "Albertum Hotel\n\n" .
            "Reservation Submitted Successfully\n\n" .
            "Dear " . $guest["full_name"] . ",\n\n" .
            "Your reservation has been successfully submitted " .
            "and is currently Pending.\n\n" .
            "Reservation Details\n" .
            "-------------------\n" .
            "Reservation ID: #" . $reservationID . "\n" .
            "Guest Name: " . $guest["full_name"] . "\n" .
            "Guest Email: " . $guest["email"] . "\n" .
            "Room: " . $room["room_number"] .
                " - " . $room["room_name"] . "\n" .
            "Room Type: " . $room["type"] . "\n" .
            "Check-In: " . $checkIn . "\n" .
            "Check-Out: " . $checkOut . "\n" .
            "Number of Nights: " . $nights . "\n" .
            "Price Per Night: " .
                number_format($pricePerNight, 2) .
                " RWF\n" .
            "Total Amount: " .
                number_format($total, 2) .
                " RWF\n" .
            "Reservation Status: Pending\n\n" .
            "Important: Your reservation has not yet " .
            "been confirmed. An administrator must review " .
            "and confirm your reservation.\n\n" .
            "Thank you for choosing Albertum Hotel.";


        /* =================================================
           SEND EMAIL
           ================================================= */

        $mail->send();

        $emailSent = true;


    } catch (Exception $mailException) {

        /*
        |--------------------------------------------------------------------------
        | EMAIL FAILURE DOES NOT CANCEL THE RESERVATION
        |--------------------------------------------------------------------------
        |
        | The reservation has already been committed.
        | We intentionally do NOT call rollback() here.
        |--------------------------------------------------------------------------
        */

        $emailSent = false;

    }


    /* =====================================================
       SUCCESS PAGE
       ===================================================== */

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
        Reservation Successful - Online Hotel Reservation System
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100%;
        }

        body {
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            background: #f5f7f9;

            color: #222;
        }

        a {
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;
        }

        .navbar {
            width: 100%;
            min-height: 72px;

            background: #092A3D;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 12px 35px;

            box-shadow:
                0 3px 10px rgba(0, 0, 0, 0.18);
        }

        .brand {
            color: #ffffff;

            text-decoration: none;

            font-size: 23px;

            font-weight: bold;

            white-space: nowrap;
        }

        .nav-links {
            display: flex;

            align-items: center;

            gap: 7px;
        }

        .nav-links a {
            color: #ffffff;

            text-decoration: none;

            padding: 10px 13px;

            border-radius: 6px;

            font-size: 14px;

            transition: 0.25s;
        }

        .nav-links a:hover {
            background: #174b63;
        }

        .nav-links .logout {
            background: #b02a37;
        }

        .nav-links .logout:hover {
            background: #842029;
        }

        .main-container {
            width: 100%;

            max-width: 900px;

            margin: 45px auto;

            padding: 0 20px;
        }

        .success-card {
            width: 100%;

            background: #ffffff;

            border-radius: 10px;

            padding: 40px;

            border-top: 5px solid #198754;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.10);
        }

        .success-icon {
            width: 78px;
            height: 78px;

            margin: 0 auto 20px;

            border-radius: 50%;

            background: #198754;

            color: #ffffff;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 40px;

            font-weight: bold;
        }

        .success-card h1 {
            margin: 0 0 12px;

            text-align: center;

            color: #092A3D;

            font-size: 29px;
        }

        .intro {
            text-align: center;

            line-height: 1.7;

            color: #555;

            margin: 0 auto 28px;

            max-width: 700px;
        }

        .notice {
            background: #e9f5ff;

            border-left: 5px solid #0d6efd;

            padding: 16px 18px;

            border-radius: 6px;

            color: #174a70;

            line-height: 1.7;

            margin-bottom: 28px;
        }

        .email-notice {
            background: #e8f5e9;

            border-left: 5px solid #198754;

            padding: 16px 18px;

            border-radius: 6px;

            color: #155724;

            line-height: 1.7;

            margin-bottom: 28px;
        }

        .reservation-info {
            background: #f8fafb;

            border: 1px solid #dfe5e8;

            border-radius: 8px;

            padding: 22px;

            margin-bottom: 30px;
        }

        .section-title {
            margin: 0 0 12px;

            color: #092A3D;

            font-size: 20px;

            padding-bottom: 11px;

            border-bottom: 2px solid #dfe5e8;
        }

        .info-row {
            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 25px;

            padding: 13px 5px;

            border-bottom: 1px solid #e2e6e9;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: bold;

            color: #333;
        }

        .info-value {
            text-align: right;

            color: #222;
        }

        .total {
            color: #198754;

            font-weight: bold;

            font-size: 18px;
        }

        .status {
            display: inline-block;

            padding: 6px 13px;

            border-radius: 20px;

            background: #fff3cd;

            color: #856404;

            font-weight: bold;

            font-size: 13px;
        }

        .button-group {
            display: flex;

            justify-content: center;

            align-items: center;

            gap: 12px;

            flex-wrap: wrap;
        }

        .button {
            display: inline-block;

            min-width: 190px;

            padding: 13px 20px;

            text-align: center;

            text-decoration: none;

            border-radius: 6px;

            font-weight: bold;

            font-size: 14px;

            transition: 0.25s;
        }

        .primary {
            background: #092A3D;

            color: #ffffff;
        }

        .primary:hover {
            background: #174b63;
        }

        .secondary {
            background: #198754;

            color: #ffffff;
        }

        .secondary:hover {
            background: #146c43;
        }

        .home {
            background: #6c757d;

            color: #ffffff;
        }

        .home:hover {
            background: #565e64;
        }

        .footer {
            width: 100%;

            background: #092A3D;

            color: #ffffff;

            margin-top: 60px;

            padding: 28px 20px;

            text-align: center;
        }

        .footer-title {
            margin: 0 0 8px;

            font-size: 18px;

            font-weight: bold;
        }

        .footer-text {
            margin: 5px 0;

            font-size: 14px;

            color: #d5e1e7;

            line-height: 1.6;
        }

        .footer-line {
            width: 80px;

            height: 2px;

            background: #ffffff;

            margin: 14px auto;

            opacity: 0.5;
        }

        @media (max-width: 800px) {

            .navbar {
                flex-direction: column;

                gap: 12px;

                padding: 16px;
            }

            .brand {
                font-size: 20px;
            }

            .nav-links {
                width: 100%;

                justify-content: center;

                flex-wrap: wrap;
            }

            .nav-links a {
                font-size: 13px;
            }

            .main-container {
                margin: 25px auto;

                padding: 0 12px;
            }

            .success-card {
                padding: 28px 18px;
            }

        }

        @media (max-width: 550px) {

            .info-row {
                flex-direction: column;

                align-items: flex-start;

                gap: 5px;
            }

            .info-value {
                text-align: left;
            }

            .button-group {
                flex-direction: column;
            }

            .button {
                width: 100%;
            }

            .success-card h1 {
                font-size: 23px;
            }

        }

    </style>

</head>


<body>


<nav class="navbar">

    <a
        href="dashboard.html"
        class="brand"
    >
        Online Hotel Reservation System
    </a>


    <div class="nav-links">

        <a href="dashboard.html">
            DASHBOARD
        </a>

        <a href="reservation.php">
            RESERVATION
        </a>

        <a href="guest_reservation_management.php">
            MY RESERVATION
        </a>

        <a
            href="logout.php"
            class="logout"
        >
            LOGOUT
        </a>

    </div>

</nav>


<main class="main-container">

    <div class="success-card">


        <div class="success-icon">
            ✓
        </div>


        <h1>
            Reservation Submitted Successfully
        </h1>


        <p class="intro">

            Your hotel reservation has been submitted successfully.
            Your reservation is currently
            <strong>Pending</strong>
            and will be reviewed by the administrator.

        </p>


        <?php if ($emailSent): ?>

            <div class="email-notice">

                <strong>Email Confirmation:</strong>

                A booking confirmation containing your
                reservation details has been sent to

                <strong>
                    <?= htmlspecialchars(
                        $guest["email"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </strong>.

            </div>

        <?php else: ?>

            <div class="email-notice">

                <strong>Reservation Saved:</strong>

                Your reservation has been successfully saved.
                However, we could not send the confirmation
                email at this time. Please check your
                reservation from your account.

            </div>

        <?php endif; ?>


        <div class="notice">

            <strong>Important:</strong>

            Your reservation is not yet confirmed.
            Please wait for the administrator to review
            and confirm your reservation.

        </div>


        <div class="reservation-info">

            <h2 class="section-title">
                Reservation Details
            </h2>


            <div class="info-row">

                <span class="info-label">
                    Reservation ID
                </span>

                <span class="info-value">

                    #<?= htmlspecialchars(
                        (string) $reservationID,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Guest Name
                </span>

                <span class="info-value">

                    <?= htmlspecialchars(
                        $guest["full_name"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Email
                </span>

                <span class="info-value">

                    <?= htmlspecialchars(
                        $guest["email"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Room
                </span>

                <span class="info-value">

                    <?= htmlspecialchars(
                        $room["room_number"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                    -

                    <?= htmlspecialchars(
                        $room["room_name"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Room Type
                </span>

                <span class="info-value">

                    <?= htmlspecialchars(
                        $room["type"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Check-In
                </span>

                <span class="info-value">

                    <?= htmlspecialchars(
                        $checkIn,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Check-Out
                </span>

                <span class="info-value">

                    <?= htmlspecialchars(
                        $checkOut,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Number of Nights
                </span>

                <span class="info-value">

                    <?= $nights ?>

                    <?= ($nights == 1)
                        ? "Night"
                        : "Nights"
                    ?>

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Price Per Night
                </span>

                <span class="info-value">

                    <?= number_format(
                        $pricePerNight,
                        2
                    ) ?>

                    RWF

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Total Amount
                </span>

                <span class="info-value total">

                    <?= number_format(
                        $total,
                        2
                    ) ?>

                    RWF

                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Reservation Status
                </span>

                <span class="info-value">

                    <span class="status">
                        Pending
                    </span>

                </span>

            </div>


        </div>


        <div class="button-group">

            <a
                href="guest_reservation_management.php"
                class="button primary"
            >
                View My Reservations
            </a>


            <a
                href="reservation.php"
                class="button secondary"
            >
                Make Another Reservation
            </a>


            <a
                href="dashboard.html"
                class="button home"
            >
                Back to Dashboard
            </a>

        </div>


    </div>

</main>


<footer class="footer">

    <p class="footer-title">
        Online Hotel Reservation System
    </p>

    <div class="footer-line"></div>

    <p class="footer-text">
        Providing a simple, secure and convenient
        hotel reservation experience.
    </p>

    <p class="footer-text">
        &copy; <?= date("Y") ?>
        Online Hotel Reservation System.
        All Rights Reserved.
    </p>

</footer>


</body>

</html>

<?php

exit();

}


/* =========================================================
   ERROR PAGE
   ========================================================= */

catch (Exception $e) {

    $conn->rollback();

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
        Reservation Error - Online Hotel Reservation System
    </title>


    <style>

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100%;
        }

        body {
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            background: #f5f7f9;

            color: #222;
        }

        .navbar {
            width: 100%;

            min-height: 72px;

            background: #092A3D;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 12px 35px;

            box-shadow:
                0 3px 10px rgba(0, 0, 0, 0.18);
        }

        .brand {
            color: #ffffff;

            text-decoration: none;

            font-size: 23px;

            font-weight: bold;

            white-space: nowrap;
        }

        .nav-links {
            display: flex;

            align-items: center;

            gap: 7px;
        }

        .nav-links a {
            color: #ffffff;

            text-decoration: none;

            padding: 10px 13px;

            border-radius: 6px;

            font-size: 14px;

            transition: 0.25s;
        }

        .nav-links a:hover {
            background: #174b63;
        }

        .nav-links .logout {
            background: #b02a37;
        }

        .nav-links .logout:hover {
            background: #842029;
        }

        .main-container {
            width: 100%;

            max-width: 800px;

            margin: 55px auto;

            padding: 0 20px;
        }

        .error-card {
            background: #ffffff;

            border-radius: 10px;

            padding: 40px;

            text-align: center;

            border-top: 5px solid #dc3545;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.10);
        }

        .error-icon {
            width: 78px;
            height: 78px;

            margin: 0 auto 20px;

            border-radius: 50%;

            background: #dc3545;

            color: #ffffff;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 40px;

            font-weight: bold;
        }

        .error-card h1 {
            margin: 0 0 12px;

            color: #092A3D;

            font-size: 29px;
        }

        .error-card p {
            line-height: 1.7;

            color: #555;
        }

        .error-message {
            margin: 25px 0;

            padding: 18px;

            background: #f8d7da;

            border: 1px solid #f1aeb5;

            border-left: 5px solid #dc3545;

            border-radius: 6px;

            color: #842029;

            line-height: 1.7;
        }

        .button-group {
            display: flex;

            justify-content: center;

            gap: 12px;

            flex-wrap: wrap;

            margin-top: 25px;
        }

        .button {
            display: inline-block;

            min-width: 190px;

            padding: 13px 20px;

            border-radius: 6px;

            text-align: center;

            text-decoration: none;

            font-weight: bold;

            font-size: 14px;

            transition: 0.25s;
        }

        .primary {
            background: #092A3D;

            color: #ffffff;
        }

        .primary:hover {
            background: #174b63;
        }

        .secondary {
            background: #6c757d;

            color: #ffffff;
        }

        .secondary:hover {
            background: #565e64;
        }

        .footer {
            width: 100%;

            background: #092A3D;

            color: #ffffff;

            margin-top: 60px;

            padding: 28px 20px;

            text-align: center;
        }

        .footer-title {
            margin: 0 0 8px;

            font-size: 18px;

            font-weight: bold;
        }

        .footer-text {
            margin: 5px 0;

            font-size: 14px;

            color: #d5e1e7;

            line-height: 1.6;
        }

        .footer-line {
            width: 80px;

            height: 2px;

            background: #ffffff;

            margin: 14px auto;

            opacity: 0.5;
        }

        @media (max-width: 800px) {

            .navbar {
                flex-direction: column;

                gap: 12px;

                padding: 16px;
            }

            .brand {
                font-size: 20px;
            }

            .nav-links {
                width: 100%;

                justify-content: center;

                flex-wrap: wrap;
            }

            .nav-links a {
                font-size: 13px;
            }

            .main-container {
                margin: 25px auto;

                padding: 0 12px;
            }

            .error-card {
                padding: 28px 18px;
            }

        }

        @media (max-width: 550px) {

            .button-group {
                flex-direction: column;
            }

            .button {
                width: 100%;
            }

            .error-card h1 {
                font-size: 23px;
            }

        }

    </style>

</head>


<body class="guest-page">


<nav class="navbar">

    <a
        href="dashboard.html"
        class="brand"
    >
        Online Hotel Reservation System
    </a>


    <div class="nav-links">

        <a href="dashboard.html">
            Dashboard
        </a>

        <a href="reservation.php">
            Reservation
        </a>

        <a href="guest_reservation_management.php">
            My Reservations
        </a>

        <a
            href="logout.php"
            class="logout"
        >
            Logout
        </a>

    </div>

</nav>


<main class="main-container">

    <div class="error-card">


        <div class="error-icon">
            !
        </div>


        <h1>
            Reservation Not Created
        </h1>


        <p>
            We could not complete your reservation.
        </p>


        <div class="error-message">

            <?= htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>


        <div class="button-group">

            <a
                href="reservation.php"
                class="button primary"
            >
                Back to Reservation
            </a>


            <a
                href="guest_reservation_management.php"
                class="button secondary"
            >
                My Reservations
            </a>

        </div>


    </div>

</main>


<footer class="footer">

    <p class="footer-text">

        &copy; <?= date("Y") ?>

        Online Hotel Reservation System.

        All Rights Reserved.

    </p>

</footer>


</body>

</html>

<?php

exit();

}

?>