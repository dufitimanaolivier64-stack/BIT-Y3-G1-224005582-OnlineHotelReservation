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

$userID = (int) $_SESSION["user_id"];


/* =========================================================
   CHECK ADMIN ROLE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    die("Database error.");

}

$roleStmt->bind_param(
    "i",
    $userID
);

$roleStmt->execute();

$roleResult = $roleStmt->get_result();


if ($roleResult->num_rows != 1) {

    $roleStmt->close();

    die("User account not found.");

}


$roleRow = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   ADMIN ONLY
   ========================================================= */

if ($roleRow["role"] !== "admin") {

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
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       GET AND LOCK RESERVATION
       ===================================================== */

    $reservationSQL = "SELECT
                           reservation_id,
                           guest_id,
                           room_id,
                           check_in,
                           check_out,
                           status,
                           total

                       FROM reservations

                       WHERE reservation_id = ?

                       FOR UPDATE";


    $reservationStmt = $conn->prepare(
        $reservationSQL
    );


    if (!$reservationStmt) {

        throw new Exception(
            "Database error while finding reservation."
        );

    }


    $reservationStmt->bind_param(
        "i",
        $reservationID
    );


    $reservationStmt->execute();

    $reservationResult =
        $reservationStmt->get_result();


    if ($reservationResult->num_rows != 1) {

        $reservationStmt->close();

        throw new Exception(
            "Reservation not found."
        );

    }


    $reservation =
        $reservationResult->fetch_assoc();


    $reservationStmt->close();


    /* =====================================================
       ONLY CONFIRMED RESERVATIONS CAN BE CHECKED IN
       ===================================================== */

    if ($reservation["status"] !== "Confirmed") {

        throw new Exception(
            "This reservation cannot be checked in. " .
            "Only confirmed reservations can be checked in."
        );

    }


    /* =====================================================
       CHECK-IN RESERVATION
       ===================================================== */

    $updateSQL = "UPDATE reservations

                  SET status = 'Checked-In'

                  WHERE reservation_id = ?

                  AND status = 'Confirmed'";


    $updateStmt = $conn->prepare(
        $updateSQL
    );


    if (!$updateStmt) {

        throw new Exception(
            "Database error while checking in the guest."
        );

    }


    $updateStmt->bind_param(
        "i",
        $reservationID
    );


    $updateStmt->execute();


    /* =====================================================
       VERIFY UPDATE
       ===================================================== */

    if ($updateStmt->affected_rows != 1) {

        $updateStmt->close();

        throw new Exception(
            "The guest could not be checked in. " .
            "The reservation status may have changed."
        );

    }


    $updateStmt->close();


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


    /* =====================================================
       GET GUEST AND ROOM INFORMATION FOR EMAIL
       ===================================================== */

    $emailSQL = "SELECT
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

                 INNER JOIN guests g
                     ON r.guest_id = g.guest_id

                 INNER JOIN rooms rm
                     ON r.room_id = rm.room_id

                 WHERE r.reservation_id = ?

                 LIMIT 1";


    $emailStmt = $conn->prepare($emailSQL);


    if (!$emailStmt) {

        header(
            "Location: admin_reservations.php?message=checked_in_email_failed"
        );

        exit();

    }


    $emailStmt->bind_param(
        "i",
        $reservationID
    );


    $emailStmt->execute();

    $emailResult = $emailStmt->get_result();


    if ($emailResult->num_rows != 1) {

        $emailStmt->close();

        header(
            "Location: admin_reservations.php?message=checked_in_email_failed"
        );

        exit();

    }


    $emailData = $emailResult->fetch_assoc();

    $emailStmt->close();


    /* =====================================================
       SEND CHECK-IN EMAIL
       ===================================================== */

    $emailSent = false;


    try {


        /* =================================================
           CALCULATE NUMBER OF NIGHTS
           ================================================= */

        $checkInDate = new DateTime(
            $emailData["check_in"]
        );

        $checkOutDate = new DateTime(
            $emailData["check_out"]
        );

        $nights = $checkInDate->diff(
            $checkOutDate
        )->days;


        if ($nights < 1) {
            $nights = 1;
        }


        /* =================================================
           CREATE MAIL
           ================================================= */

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
            $emailData["email"],
            $emailData["full_name"]
        );


        $mail->CharSet = "UTF-8";


        $mail->isHTML(true);


        $mail->Subject =
            "Guest Checked-In - Albertum Hotel";


        /* =================================================
           FORMAT TOTAL AMOUNT
           ================================================= */

        $totalAmount = number_format(
            (float) $emailData["total"],
            0
        );


        $pricePerNight = number_format(
            (float) $emailData["price_per_night"],
            0
        );


        /* =================================================
           HTML EMAIL
           ================================================= */

        $mail->Body = '

        <div style="
            margin:0;
            padding:30px 15px;
            background:#f4f7fb;
            font-family:Bookman Old Style, Bookman, Georgia, serif;
        ">

            <div style="
                max-width:700px;
                margin:0 auto;
                background:#ffffff;
                border-radius:10px;
                overflow:hidden;
                box-shadow:0 4px 15px rgba(0,0,0,0.08);
            ">

                <div style="
                    background:#092A3D;
                    color:#ffffff;
                    padding:25px;
                    text-align:center;
                ">

                    <h1 style="
                        margin:0;
                        font-family:Bookman Old Style, Bookman, Georgia, serif;
                        font-size:28px;
                    ">
                        Albertum Hotel
                    </h1>

                    <p style="
                        margin:8px 0 0;
                        font-size:15px;
                    ">
                        Online Hotel Reservation System
                    </p>

                </div>


                <div style="
                    padding:30px;
                    color:#333333;
                ">

                    <h2 style="
                        color:#198754;
                        margin-top:0;
                    ">
                        Guest Checked-In Successfully
                    </h2>

                    <p>
                        Dear <strong>' .
                        htmlspecialchars(
                            $emailData["full_name"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) .
                        '</strong>,
                    </p>

                    <p>
                        Your check-in has been successfully completed.
                        The following are your reservation details:
                    </p>


                    <div style="
                        border:1px solid #dddddd;
                        border-radius:8px;
                        overflow:hidden;
                        margin:25px 0;
                    ">

                        <table style="
                            width:100%;
                            border-collapse:collapse;
                            font-family:Bookman Old Style, Bookman, Georgia, serif;
                        ">

                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Reservation ID
                                </td>

                                <td style="padding:12px;">
                                    #' .
                                    htmlspecialchars(
                                        $emailData["reservation_id"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Guest Name
                                </td>

                                <td style="padding:12px;">
                                    ' .
                                    htmlspecialchars(
                                        $emailData["full_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Guest Email
                                </td>

                                <td style="padding:12px;">
                                    ' .
                                    htmlspecialchars(
                                        $emailData["email"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Room Number
                                </td>

                                <td style="padding:12px;">
                                    ' .
                                    htmlspecialchars(
                                        $emailData["room_number"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Room Name
                                </td>

                                <td style="padding:12px;">
                                    ' .
                                    htmlspecialchars(
                                        $emailData["room_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Room Type
                                </td>

                                <td style="padding:12px;">
                                    ' .
                                    htmlspecialchars(
                                        $emailData["type"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Check-In
                                </td>

                                <td style="padding:12px;">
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
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Check-Out
                                </td>

                                <td style="padding:12px;">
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
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Number of Nights
                                </td>

                                <td style="padding:12px;">
                                    ' .
                                    $nights .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Price Per Night
                                </td>

                                <td style="padding:12px;">
                                    RWF ' .
                                    $pricePerNight .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Total Amount
                                </td>

                                <td style="
                                    padding:12px;
                                    font-weight:bold;
                                ">
                                    RWF ' .
                                    $totalAmount .
                                '</td>
                            </tr>


                            <tr>
                                <td style="
                                    padding:12px;
                                    background:#f4f7fb;
                                    font-weight:bold;
                                ">
                                    Status
                                </td>

                                <td style="
                                    padding:12px;
                                    color:#198754;
                                    font-weight:bold;
                                ">
                                    Checked-In
                                </td>
                            </tr>

                        </table>

                    </div>


                    <p>
                        Your reservation has now been marked as
                        <strong>Checked-In</strong> in the Albertum Hotel
                        reservation system.
                    </p>

                    <p>
                        Thank you for choosing Albertum Hotel.
                        We wish you a pleasant stay.
                    </p>

                </div>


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
                        opacity:0.85;
                    ">
                        Online Hotel Reservation System
                    </p>

                </div>

            </div>

        </div>
        ';


        /* =================================================
           PLAIN TEXT EMAIL
           ================================================= */

        $mail->AltBody =
            "Albertum Hotel\n\n" .

            "Guest Checked-In Successfully\n\n" .

            "Dear " .
            $emailData["full_name"] .
            ",\n\n" .

            "Your check-in has been successfully completed.\n\n" .

            "Reservation Details\n" .
            "--------------------\n" .

            "Reservation ID: #" .
            $emailData["reservation_id"] .
            "\n" .

            "Guest Name: " .
            $emailData["full_name"] .
            "\n" .

            "Guest Email: " .
            $emailData["email"] .
            "\n" .

            "Room Number: " .
            $emailData["room_number"] .
            "\n" .

            "Room Name: " .
            $emailData["room_name"] .
            "\n" .

            "Room Type: " .
            $emailData["type"] .
            "\n" .

            "Check-In: " .
            $emailData["check_in"] .
            "\n" .

            "Check-Out: " .
            $emailData["check_out"] .
            "\n" .

            "Number of Nights: " .
            $nights .
            "\n" .

            "Price Per Night: RWF " .
            $pricePerNight .
            "\n" .

            "Total Amount: RWF " .
            $totalAmount .
            "\n" .

            "Status: Checked-In\n\n" .

            "Your reservation has now been marked as Checked-In.\n\n" .

            "Thank you for choosing Albertum Hotel.\n" .
            "We wish you a pleasant stay.";


        /* =================================================
           SEND EMAIL
           ================================================= */

        $mail->send();

        $emailSent = true;


    } catch (Exception $mailException) {

        /*
         * Email failure must NOT undo the successful check-in.
         * The reservation is already Checked-In.
         */

        $emailSent = false;

    }


    /* =====================================================
       RETURN TO RESERVATION MANAGEMENT
       ===================================================== */

    if ($emailSent) {

        header(
            "Location: admin_reservations.php?message=checked_in"
        );

    } else {

        header(
            "Location: admin_reservations.php?message=checked_in_email_failed"
        );

    }

    exit();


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

?>