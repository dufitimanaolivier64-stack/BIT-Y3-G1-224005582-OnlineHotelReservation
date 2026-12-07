<?php

session_start();

include "db_connect.php";
require_once "email_config.php";


/* =========================================================
   PHPMailer
   ========================================================= */

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";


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

    http_response_code(401);

    die("Invalid user session.");

}


/* =========================================================
   CHECK ADMIN ROLE
   ========================================================= */

$sql = "
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);
    die("Database error.");

}

$stmt->bind_param("i", $userID);

if (!$stmt->execute()) {

    $stmt->close();

    http_response_code(500);
    die("Unable to verify administrator account.");

}

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();

    http_response_code(403);
    die("User account not found.");

}

$user = $result->fetch_assoc();

$stmt->close();


if (
    !isset($user["role"]) ||
    strtolower(trim($user["role"])) !== "admin"
) {

    http_response_code(403);

    die(
        "Access denied. Only administrators can update reservation status."
    );

}


/* =========================================================
   VALIDATE REQUEST
   ========================================================= */

if (
    !isset($_GET["id"]) ||
    !isset($_GET["status"])
) {

    die("Invalid request.");

}


/* =========================================================
   VALIDATE RESERVATION ID
   ========================================================= */

$reservationID = filter_var(
    $_GET["id"],
    FILTER_VALIDATE_INT
);

if (
    $reservationID === false ||
    $reservationID <= 0
) {

    die("Invalid reservation ID.");

}


/* =========================================================
   VALIDATE REQUESTED STATUS
   ========================================================= */

$status = trim(
    (string) $_GET["status"]
);

$allowedStatuses = [
    "Confirmed",
    "Rejected"
];

if (!in_array($status, $allowedStatuses, true)) {

    die("Invalid reservation status.");

}


/* =========================================================
   GET RESERVATION
   ========================================================= */

$sql = "
    SELECT
        reservation_id,
        guest_id,
        room_id,
        check_in,
        check_out,
        status,
        total

    FROM reservations

    WHERE reservation_id = ?

    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error.");

}

$stmt->bind_param(
    "i",
    $reservationID
);

if (!$stmt->execute()) {

    $stmt->close();

    die("Unable to load reservation.");

}

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();

    die("Reservation not found.");

}

$reservation = $result->fetch_assoc();

$stmt->close();


$currentStatus = trim(
    (string) $reservation["status"]
);

$roomID = filter_var(
    $reservation["room_id"],
    FILTER_VALIDATE_INT
);

if ($roomID === false || $roomID <= 0) {

    die("Invalid room connected to this reservation.");

}


/* =========================================================
   ONLY PENDING RESERVATIONS CAN BE CONFIRMED OR REJECTED
   ========================================================= */

if ($currentStatus !== "Pending") {

    die(
        "This reservation cannot be changed because its current " .
        "status is " .
        htmlspecialchars(
            $currentStatus,
            ENT_QUOTES,
            "UTF-8"
        ) .
        "."
    );

}


/* =========================================================
   CONFIRM RESERVATION
   ========================================================= */

if ($status === "Confirmed") {

    /*
     * The room is already Occupied because the guest
     * successfully booked it.
     *
     * Confirmation does NOT change room status.
     */

    $conn->begin_transaction();


    try {


        /* =================================================
           LOCK ROOM
           ================================================= */

        $sql = "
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

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            throw new Exception(
                "Database error while checking the room."
            );

        }

        $stmt->bind_param(
            "i",
            $roomID
        );

        if (!$stmt->execute()) {

            $stmt->close();

            throw new Exception(
                "Unable to check the room."
            );

        }

        $roomResult = $stmt->get_result();

        if ($roomResult->num_rows !== 1) {

            $stmt->close();

            throw new Exception(
                "The room connected to this reservation was not found."
            );

        }

        $room = $roomResult->fetch_assoc();

        $stmt->close();


        /* =================================================
           ROOM MUST STILL BE OCCUPIED
           ================================================= */

        if (
            !isset($room["status"]) ||
            $room["status"] !== "Occupied"
        ) {

            throw new Exception(
                "The room connected to this reservation is not " .
                "currently marked as Occupied."
            );

        }


        /* =================================================
           CHECK OVERLAPPING RESERVATIONS
           ================================================= */

        $sql = "
            SELECT COUNT(*) AS overlapping_reservations

            FROM reservations

            WHERE room_id = ?

            AND reservation_id != ?

            AND status IN (
                'Pending',
                'Confirmed'
            )

            AND check_in < ?

            AND check_out > ?
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            throw new Exception(
                "Database error while checking reservation dates."
            );

        }

        $stmt->bind_param(
            "iiss",
            $roomID,
            $reservationID,
            $reservation["check_out"],
            $reservation["check_in"]
        );

        if (!$stmt->execute()) {

            $stmt->close();

            throw new Exception(
                "Unable to check reservation dates."
            );

        }

        $overlapResult = $stmt->get_result();

        $overlap = $overlapResult->fetch_assoc();

        $stmt->close();


        if (
            isset($overlap["overlapping_reservations"]) &&
            (int) $overlap["overlapping_reservations"] > 0
        ) {

            throw new Exception(
                "This room has another reservation during " .
                "the selected dates."
            );

        }


        /* =================================================
           CONFIRM RESERVATION
           ================================================= */

        $sql = "
            UPDATE reservations

            SET status = 'Confirmed'

            WHERE reservation_id = ?

            AND status = 'Pending'
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            throw new Exception(
                "Database error while confirming reservation."
            );

        }

        $stmt->bind_param(
            "i",
            $reservationID
        );

        if (!$stmt->execute()) {

            $stmt->close();

            throw new Exception(
                "Unable to confirm reservation."
            );

        }

        if ($stmt->affected_rows !== 1) {

            $stmt->close();

            throw new Exception(
                "The reservation could not be confirmed. " .
                "Its status may have changed."
            );

        }

        $stmt->close();


        /* =================================================
           DO NOT CHANGE ROOM STATUS
           ================================================= */

        /*
         * The room stays Occupied.
         */


        /* =================================================
           COMMIT TRANSACTION
           ================================================= */

        $conn->commit();


        /* =================================================
           SEND CONFIRMATION EMAIL
           ================================================= */

        $emailSent = false;


        try {

            $emailSQL = "
                SELECT
                    r.reservation_id,
                    r.check_in,
                    r.check_out,
                    r.total,

                    g.full_name,
                    g.email,

                    rm.room_number,
                    rm.room_name,
                    rm.type,
                    rm.price_per_night

                FROM reservations r

                LEFT JOIN guests g
                    ON r.guest_id = g.guest_id

                LEFT JOIN rooms rm
                    ON r.room_id = rm.room_id

                WHERE r.reservation_id = ?

                LIMIT 1
            ";

            $emailStmt = $conn->prepare($emailSQL);

            if (!$emailStmt) {

                throw new Exception(
                    "Unable to load guest email information."
                );

            }

            $emailStmt->bind_param(
                "i",
                $reservationID
            );

            if (!$emailStmt->execute()) {

                $emailStmt->close();

                throw new Exception(
                    "Unable to load reservation email information."
                );

            }

            $emailResult = $emailStmt->get_result();

            if ($emailResult->num_rows !== 1) {

                $emailStmt->close();

                throw new Exception(
                    "Reservation email information was not found."
                );

            }

            $emailData = $emailResult->fetch_assoc();

            $emailStmt->close();


            $guestEmail = trim(
                (string) ($emailData["email"] ?? "")
            );

            $guestName = trim(
                (string) ($emailData["full_name"] ?? "")
            );


            if (
                $guestEmail === "" ||
                !filter_var(
                    $guestEmail,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                throw new Exception(
                    "The guest email address is invalid or missing."
                );

            }


            $checkInDate = new DateTime(
                $emailData["check_in"]
            );

            $checkOutDate = new DateTime(
                $emailData["check_out"]
            );

            $numberOfNights = $checkInDate->diff(
                $checkOutDate
            )->days;


            $pricePerNight = number_format(
                (float) ($emailData["price_per_night"] ?? 0),
                2
            );

            $totalAmount = number_format(
                (float) ($emailData["total"] ?? 0),
                2
            );


            $mail = new PHPMailer(true);

            $mail->isSMTP();

            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;

            $mail->SMTPSecure =
                PHPMailer::ENCRYPTION_SMTPS;

            $mail->Port = SMTP_PORT;


            $mail->setFrom(
                MAIL_FROM_ADDRESS,
                "Albertum Hotel"
            );

            $mail->addAddress(
                $guestEmail,
                $guestName
            );

            $mail->CharSet = "UTF-8";

            $mail->isHTML(true);

            $mail->Subject =
                "Reservation Confirmed - Albertum Hotel";


            $mail->Body = '

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Reservation Confirmed - Albertum Hotel</title>

</head>

<body style="
    margin:0;
    padding:0;
    background:#f4f7fb;
    font-family:Bookman Old Style, Bookman, Georgia, serif;
">

<div style="
    max-width:700px;
    margin:30px auto;
    background:#ffffff;
    border-radius:10px;
    overflow:hidden;
">

<div style="
    background:#092A3D;
    color:#ffffff;
    padding:25px;
    text-align:center;
">

<h1 style="margin:0;">
Albertum Hotel
</h1>

<p>
Online Hotel Reservation System
</p>

</div>


<div style="padding:30px;">

<h2 style="color:#198754;">
Reservation Confirmed
</h2>

<p>
Dear <strong>' .
htmlspecialchars(
    $guestName,
    ENT_QUOTES,
    "UTF-8"
) .
'</strong>,
</p>

<p>
Your reservation has been reviewed and confirmed
by the hotel administrator.
</p>

<table
    width="100%"
    cellpadding="8"
    cellspacing="0"
    style="border-collapse:collapse;"
>

<tr>
<td><strong>Reservation ID</strong></td>
<td>#' .
htmlspecialchars(
    $emailData["reservation_id"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Guest Name</strong></td>
<td>' .
htmlspecialchars(
    $guestName,
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Guest Email</strong></td>
<td>' .
htmlspecialchars(
    $guestEmail,
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Room Number</strong></td>
<td>' .
htmlspecialchars(
    (string) $emailData["room_number"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Room Name</strong></td>
<td>' .
htmlspecialchars(
    (string) $emailData["room_name"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Room Type</strong></td>
<td>' .
htmlspecialchars(
    (string) $emailData["type"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Check-In</strong></td>
<td>' .
htmlspecialchars(
    $emailData["check_in"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Check-Out</strong></td>
<td>' .
htmlspecialchars(
    $emailData["check_out"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>
</tr>

<tr>
<td><strong>Number of Nights</strong></td>
<td>' .
$numberOfNights .
'</td>
</tr>

<tr>
<td><strong>Price Per Night</strong></td>
<td>' .
$pricePerNight .
' RWF</td>
</tr>

<tr>
<td><strong>Total Amount</strong></td>
<td><strong>' .
$totalAmount .
' RWF</strong></td>
</tr>

<tr>
<td><strong>Status</strong></td>
<td style="color:#198754;">
<strong>Confirmed</strong>
</td>
</tr>

</table>

<p>
Please keep this email for your records.
</p>

<p>
Thank you for choosing Albertum Hotel.
</p>

</div>


<div style="
    background:#092A3D;
    color:#ffffff;
    padding:20px;
    text-align:center;
">

Albertum Hotel<br>
Online Hotel Reservation System

</div>

</div>

</body>

</html>
';


            $mail->AltBody =
                "Albertum Hotel\n\n" .
                "Reservation Confirmed\n\n" .
                "Dear " . $guestName . ",\n\n" .
                "Your reservation has been confirmed.\n\n" .
                "Reservation ID: " .
                $emailData["reservation_id"] . "\n" .
                "Guest Name: " .
                $guestName . "\n" .
                "Guest Email: " .
                $guestEmail . "\n" .
                "Room Number: " .
                ($emailData["room_number"] ?? "") . "\n" .
                "Room Name: " .
                ($emailData["room_name"] ?? "") . "\n" .
                "Room Type: " .
                ($emailData["type"] ?? "") . "\n" .
                "Check-In: " .
                $emailData["check_in"] . "\n" .
                "Check-Out: " .
                $emailData["check_out"] . "\n" .
                "Number of Nights: " .
                $numberOfNights . "\n" .
                "Price Per Night: " .
                $pricePerNight . " RWF\n" .
                "Total Amount: " .
                $totalAmount . " RWF\n" .
                "Status: Confirmed\n\n" .
                "Thank you for choosing Albertum Hotel.";


            $mail->send();

            $emailSent = true;


        } catch (Exception $emailException) {

            /*
             * Email failure does not undo confirmation.
             */

            $emailSent = false;

        }


        if ($emailSent) {

            header(
                "Location: admin_reservations.php?message=confirmed"
            );

        } else {

            header(
                "Location: admin_reservations.php?message=confirmed_email_failed"
            );

        }

        exit();


    } catch (Exception $e) {

        $conn->rollback();

        die(
            "Reservation update failed: " .
            htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                "UTF-8"
            )
        );

    }

}


/* =========================================================
   REJECT RESERVATION
   ========================================================= */

if ($status === "Rejected") {

    /*
     * Rejected reservation:
     *
     * Reservation = Rejected
     * Room = Available
     *
     * The email is sent only AFTER the database
     * transaction has successfully committed.
     */


    $conn->begin_transaction();


    try {


        /* =================================================
           LOCK ROOM
           ================================================= */

        $sql = "
            SELECT
                room_id,
                status

            FROM rooms

            WHERE room_id = ?

            FOR UPDATE
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            throw new Exception(
                "Database error while checking the room."
            );

        }

        $stmt->bind_param(
            "i",
            $roomID
        );

        if (!$stmt->execute()) {

            $stmt->close();

            throw new Exception(
                "Unable to check the room."
            );

        }

        $roomResult = $stmt->get_result();

        if ($roomResult->num_rows !== 1) {

            $stmt->close();

            throw new Exception(
                "The room connected to this reservation was not found."
            );

        }

        $room = $roomResult->fetch_assoc();

        $stmt->close();


        /* =================================================
           REJECT RESERVATION
           ================================================= */

        $sql = "
            UPDATE reservations

            SET status = 'Rejected'

            WHERE reservation_id = ?

            AND status = 'Pending'
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            throw new Exception(
                "Database error while rejecting reservation."
            );

        }

        $stmt->bind_param(
            "i",
            $reservationID
        );

        if (!$stmt->execute()) {

            $stmt->close();

            throw new Exception(
                "Unable to reject reservation."
            );

        }

        if ($stmt->affected_rows !== 1) {

            $stmt->close();

            throw new Exception(
                "The reservation could not be rejected. " .
                "Its status may have changed."
            );

        }

        $stmt->close();


        /* =================================================
           MAKE ROOM AVAILABLE AGAIN
           ================================================= */

        if ($room["status"] === "Occupied") {

            $sql = "
                UPDATE rooms

                SET status = 'Available'

                WHERE room_id = ?

                AND status = 'Occupied'
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {

                throw new Exception(
                    "Database error while releasing the room."
                );

            }

            $stmt->bind_param(
                "i",
                $roomID
            );

            if (!$stmt->execute()) {

                $stmt->close();

                throw new Exception(
                    "Unable to make the room available."
                );

            }

            $stmt->close();

        }


        /* =================================================
           COMMIT REJECTION
           ================================================= */

        $conn->commit();


        /* =================================================
           SEND REJECTION EMAIL
           ================================================= */

        $emailSent = false;


        try {


            /* =============================================
               GET COMPLETE RESERVATION DETAILS
               ============================================= */

            $emailSQL = "
                SELECT
                    r.reservation_id,
                    r.check_in,
                    r.check_out,
                    r.total,

                    g.full_name,
                    g.email,

                    rm.room_number,
                    rm.room_name,
                    rm.type,
                    rm.price_per_night

                FROM reservations r

                LEFT JOIN guests g
                    ON r.guest_id = g.guest_id

                LEFT JOIN rooms rm
                    ON r.room_id = rm.room_id

                WHERE r.reservation_id = ?

                LIMIT 1
            ";

            $emailStmt = $conn->prepare($emailSQL);

            if (!$emailStmt) {

                throw new Exception(
                    "Unable to load guest email information."
                );

            }

            $emailStmt->bind_param(
                "i",
                $reservationID
            );

            if (!$emailStmt->execute()) {

                $emailStmt->close();

                throw new Exception(
                    "Unable to load reservation email information."
                );

            }

            $emailResult = $emailStmt->get_result();

            if ($emailResult->num_rows !== 1) {

                $emailStmt->close();

                throw new Exception(
                    "Reservation email information was not found."
                );

            }

            $emailData = $emailResult->fetch_assoc();

            $emailStmt->close();


            /* =============================================
               GET GUEST INFORMATION
               ============================================= */

            $guestEmail = trim(
                (string) ($emailData["email"] ?? "")
            );

            $guestName = trim(
                (string) ($emailData["full_name"] ?? "")
            );


            if (
                $guestEmail === "" ||
                !filter_var(
                    $guestEmail,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                throw new Exception(
                    "The guest email address is invalid or missing."
                );

            }


            /* =============================================
               CALCULATE NIGHTS
               ============================================= */

            $checkInDate = new DateTime(
                $emailData["check_in"]
            );

            $checkOutDate = new DateTime(
                $emailData["check_out"]
            );

            $numberOfNights = $checkInDate->diff(
                $checkOutDate
            )->days;


            $pricePerNight = number_format(
                (float) ($emailData["price_per_night"] ?? 0),
                2
            );

            $totalAmount = number_format(
                (float) ($emailData["total"] ?? 0),
                2
            );


            /* =============================================
               CREATE REJECTION EMAIL
               ============================================= */

            $mail = new PHPMailer(true);

            $mail->isSMTP();

            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;

            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;

            $mail->SMTPSecure =
                PHPMailer::ENCRYPTION_SMTPS;

            $mail->Port = SMTP_PORT;


            $mail->setFrom(
                MAIL_FROM_ADDRESS,
                "Albertum Hotel"
            );

            $mail->addAddress(
                $guestEmail,
                $guestName
            );

            $mail->CharSet = "UTF-8";

            $mail->isHTML(true);

            $mail->Subject =
                "Reservation Rejected - Albertum Hotel";


            /* =============================================
               HTML EMAIL
               ============================================= */

            $mail->Body = '

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Reservation Rejected - Albertum Hotel</title>

</head>


<body style="
    margin:0;
    padding:0;
    background:#f4f7fb;
    font-family:
        Bookman Old Style,
        Bookman,
        Georgia,
        serif;
">


<div style="
    max-width:700px;
    margin:30px auto;
    background:#ffffff;
    border-radius:10px;
    overflow:hidden;
    box-shadow:
        0 4px 15px
        rgba(0,0,0,0.10);
">


<!-- HEADER -->

<div style="
    background:#092A3D;
    color:#ffffff;
    padding:25px;
    text-align:center;
">

<h1 style="
    margin:0;
    font-size:28px;
">
Albertum Hotel
</h1>

<p style="
    margin:8px 0 0;
">
Online Hotel Reservation System
</p>

</div>


<!-- CONTENT -->

<div style="
    padding:30px;
    color:#333333;
">

<h2 style="
    margin-top:0;
    color:#dc3545;
">
Reservation Rejected
</h2>


<p>
Dear <strong>' .
htmlspecialchars(
    $guestName,
    ENT_QUOTES,
    "UTF-8"
) .
'</strong>,
</p>


<p style="
    line-height:1.7;
">

We are sorry to inform you that your reservation
request has been <strong>rejected</strong> by the
hotel administrator.

</p>


<!-- STATUS -->

<div style="
    background:#f8d7da;
    color:#842029;
    padding:14px;
    border-radius:6px;
    text-align:center;
    font-weight:bold;
    margin:20px 0;
">

RESERVATION STATUS: REJECTED

</div>


<h3 style="
    color:#092A3D;
    border-bottom:2px solid #198754;
    padding-bottom:8px;
">

Reservation Details

</h3>


<table
    width="100%"
    cellpadding="8"
    cellspacing="0"
    border="0"
    style="
        border-collapse:collapse;
        font-size:14px;
    "
>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
    width:45%;
">
Reservation ID
</td>

<td>
#' .
htmlspecialchars(
    (string) $emailData["reservation_id"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Guest Name
</td>

<td>
' .
htmlspecialchars(
    $guestName,
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Guest Email
</td>

<td>
' .
htmlspecialchars(
    $guestEmail,
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Room Number
</td>

<td>
' .
htmlspecialchars(
    (string) ($emailData["room_number"] ?? ""),
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Room Name
</td>

<td>
' .
htmlspecialchars(
    (string) ($emailData["room_name"] ?? ""),
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Room Type
</td>

<td>
' .
htmlspecialchars(
    (string) ($emailData["type"] ?? ""),
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Check-In
</td>

<td>
' .
htmlspecialchars(
    $emailData["check_in"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Check-Out
</td>

<td>
' .
htmlspecialchars(
    $emailData["check_out"],
    ENT_QUOTES,
    "UTF-8"
) .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Number of Nights
</td>

<td>
' .
$numberOfNights .
'</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Price Per Night
</td>

<td>
' .
$pricePerNight .
' RWF
</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Total Amount
</td>

<td>
' .
$totalAmount .
' RWF
</td>

</tr>


<tr>

<td style="
    font-weight:bold;
    color:#092A3D;
">
Status
</td>

<td style="
    color:#dc3545;
    font-weight:bold;
">
Rejected
</td>

</tr>


</table>


<p style="
    margin-top:25px;
    line-height:1.7;
">

Please contact the hotel if you require further
information regarding this reservation.

</p>


<p style="
    line-height:1.7;
">

Thank you for your understanding.

</p>


</div>


<!-- FOOTER -->

<div style="
    background:#092A3D;
    color:#ffffff;
    padding:20px;
    text-align:center;
    font-size:13px;
">

<p style="margin:0;">
Albertum Hotel
</p>

<p style="
    margin:6px 0 0;
">
Online Hotel Reservation System
</p>

</div>


</div>

</body>

</html>
';


            /* =============================================
               PLAIN TEXT EMAIL
               ============================================= */

            $mail->AltBody =
                "Albertum Hotel\n\n" .

                "Reservation Rejected\n\n" .

                "Dear " .
                $guestName .
                ",\n\n" .

                "We are sorry to inform you that your " .
                "reservation request has been rejected " .
                "by the hotel administrator.\n\n" .

                "Reservation Details\n" .
                "--------------------\n" .

                "Reservation ID: " .
                $emailData["reservation_id"] .
                "\n" .

                "Guest Name: " .
                $guestName .
                "\n" .

                "Guest Email: " .
                $guestEmail .
                "\n" .

                "Room Number: " .
                ($emailData["room_number"] ?? "") .
                "\n" .

                "Room Name: " .
                ($emailData["room_name"] ?? "") .
                "\n" .

                "Room Type: " .
                ($emailData["type"] ?? "") .
                "\n" .

                "Check-In: " .
                $emailData["check_in"] .
                "\n" .

                "Check-Out: " .
                $emailData["check_out"] .
                "\n" .

                "Number of Nights: " .
                $numberOfNights .
                "\n" .

                "Price Per Night: " .
                $pricePerNight .
                " RWF\n" .

                "Total Amount: " .
                $totalAmount .
                " RWF\n" .

                "Status: Rejected\n\n" .

                "Please contact the hotel if you require " .
                "further information regarding this reservation.\n\n" .

                "Thank you for your understanding.";


            /* =============================================
               SEND EMAIL
               ============================================= */

            $mail->send();

            $emailSent = true;


        } catch (Exception $emailException) {

            /*
             * IMPORTANT:
             *
             * The rejection has already been committed.
             * Therefore, an email failure does NOT restore
             * the reservation.
             */

            $emailSent = false;

        }


        /* =================================================
           REDIRECT
           ================================================= */

        if ($emailSent) {

            header(
                "Location: admin_reservations.php?message=rejected"
            );

        } else {

            header(
                "Location: admin_reservations.php?message=rejected_email_failed"
            );

        }

        exit();


    } catch (Exception $e) {

        $conn->rollback();


        die(
            "Reservation rejection failed: " .
            htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                "UTF-8"
            )
        );

    }

}


$conn->close();

?>