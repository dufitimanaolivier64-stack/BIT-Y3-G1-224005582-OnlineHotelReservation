<?php

/* =========================================================
   AUTOMATIC CHECK-OUT PROCESS

   This file automatically:

   1. Finds reservations whose checkout date has arrived.

   2. Changes the reservation:
      Confirmed / Checked-In -> Checked-Out

   3. Changes the room:
      Occupied -> Available

   4. Sends a checkout confirmation email to the guest.

   IMPORTANT:
   - No reservation ID is required.
   - No manual CHECK-OUT is required.
   - DATE and DATETIME checkout fields are supported.
   - Maintenance rooms remain Maintenance.
   - Email failure does NOT undo the successful checkout.
   - This file should be included from a page such as
     admin_dashboard.php.

   ========================================================= */


/* =========================================================
   MAKE SURE DATABASE CONNECTION EXISTS
   ========================================================= */

if (!isset($conn) || !$conn) {

    include_once "db_connect.php";

}


/* =========================================================
   CHECK DATABASE CONNECTION
   ========================================================= */

if (!isset($conn) || !$conn) {

    return;

}


/* =========================================================
   EMAIL CONFIGURATION
   ========================================================= */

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
   FIND EXPIRED RESERVATIONS
   =========================================================

   DATE() allows this to work whether check_out is stored
   as DATE or DATETIME.

   Both Confirmed and old Checked-In reservations are
   processed automatically.
   ========================================================= */

$autoCheckoutSQL = "

    SELECT
        r.reservation_id,
        r.room_id,
        r.status,
        r.check_out

    FROM reservations r

    WHERE r.status IN ('Confirmed', 'Checked-In')

      AND DATE(r.check_out) <= CURDATE()

";


$autoCheckoutResult = mysqli_query(
    $conn,
    $autoCheckoutSQL
);


/* =========================================================
   STOP IF QUERY FAILED
   ========================================================= */

if (!$autoCheckoutResult) {

    return;

}


/* =========================================================
   PROCESS EACH EXPIRED RESERVATION
   ========================================================= */

while ($reservation = mysqli_fetch_assoc($autoCheckoutResult)) {


    $reservation_id = (int)$reservation["reservation_id"];

    $room_id = (int)$reservation["room_id"];


    /* =====================================================
       START TRANSACTION
       ===================================================== */

    mysqli_begin_transaction($conn);


    try {


        /* =================================================
           LOCK RESERVATION
           ================================================= */

        $lockReservationSQL = "

            SELECT
                reservation_id,
                room_id,
                status,
                check_out

            FROM reservations

            WHERE reservation_id = ?

            FOR UPDATE

        ";


        $lockReservationStmt = mysqli_prepare(
            $conn,
            $lockReservationSQL
        );


        if (!$lockReservationStmt) {

            throw new Exception(
                "Unable to lock reservation."
            );

        }


        mysqli_stmt_bind_param(
            $lockReservationStmt,
            "i",
            $reservation_id
        );


        if (!mysqli_stmt_execute($lockReservationStmt)) {

            mysqli_stmt_close($lockReservationStmt);

            throw new Exception(
                "Unable to execute reservation lock."
            );

        }


        $lockReservationResult =
            mysqli_stmt_get_result(
                $lockReservationStmt
            );


        $lockedReservation =
            mysqli_fetch_assoc(
                $lockReservationResult
            );


        mysqli_stmt_close(
            $lockReservationStmt
        );


        /* =================================================
           VERIFY RESERVATION
           ================================================= */

        if (!$lockedReservation) {

            mysqli_rollback($conn);

            continue;

        }


        /* =================================================
           ONLY PROCESS CONFIRMED OR CHECKED-IN
           ================================================= */

        if (
            $lockedReservation["status"] !== "Confirmed"
            &&
            $lockedReservation["status"] !== "Checked-In"
        ) {

            mysqli_rollback($conn);

            continue;

        }


        /* =================================================
           VERIFY CHECKOUT DATE
           ================================================= */

        $checkoutDate =
            date(
                "Y-m-d",
                strtotime(
                    $lockedReservation["check_out"]
                )
            );


        if ($checkoutDate > date("Y-m-d")) {

            mysqli_rollback($conn);

            continue;

        }


        /* =================================================
           GET CURRENT ROOM ID
           ================================================= */

        $room_id =
            (int)$lockedReservation["room_id"];


        /* =================================================
           LOCK ROOM
           ================================================= */

        $lockRoomSQL = "

            SELECT
                room_id,
                status

            FROM rooms

            WHERE room_id = ?

            FOR UPDATE

        ";


        $lockRoomStmt = mysqli_prepare(
            $conn,
            $lockRoomSQL
        );


        if (!$lockRoomStmt) {

            throw new Exception(
                "Unable to lock room."
            );

        }


        mysqli_stmt_bind_param(
            $lockRoomStmt,
            "i",
            $room_id
        );


        if (!mysqli_stmt_execute($lockRoomStmt)) {

            mysqli_stmt_close($lockRoomStmt);

            throw new Exception(
                "Unable to execute room lock."
            );

        }


        $lockRoomResult =
            mysqli_stmt_get_result(
                $lockRoomStmt
            );


        $lockedRoom =
            mysqli_fetch_assoc(
                $lockRoomResult
            );


        mysqli_stmt_close(
            $lockRoomStmt
        );


        /* =================================================
           VERIFY ROOM EXISTS
           ================================================= */

        if (!$lockedRoom) {

            throw new Exception(
                "Room does not exist."
            );

        }


        /* =================================================
           CHECK RESERVATION OUT
           ================================================= */

        $updateReservationSQL = "

            UPDATE reservations

            SET status = 'Checked-Out'

            WHERE reservation_id = ?

              AND status IN ('Confirmed', 'Checked-In')

        ";


        $updateReservationStmt = mysqli_prepare(
            $conn,
            $updateReservationSQL
        );


        if (!$updateReservationStmt) {

            throw new Exception(
                "Unable to prepare reservation update."
            );

        }


        mysqli_stmt_bind_param(
            $updateReservationStmt,
            "i",
            $reservation_id
        );


        if (
            !mysqli_stmt_execute(
                $updateReservationStmt
            )
        ) {

            mysqli_stmt_close(
                $updateReservationStmt
            );

            throw new Exception(
                "Unable to check out reservation."
            );

        }


        /* =================================================
           VERIFY RESERVATION WAS ACTUALLY UPDATED
           ================================================= */

        $reservationUpdated =
            mysqli_stmt_affected_rows(
                $updateReservationStmt
            );


        mysqli_stmt_close(
            $updateReservationStmt
        );


        if ($reservationUpdated !== 1) {

            throw new Exception(
                "Reservation was not checked out."
            );

        }


        /* =================================================
           MAKE ROOM AVAILABLE
           =================================================

           Only Occupied rooms become Available.

           If the room is Maintenance, it remains
           Maintenance.
           ================================================= */

        if ($lockedRoom["status"] === "Occupied") {


            $updateRoomSQL = "

                UPDATE rooms

                SET status = 'Available'

                WHERE room_id = ?

                  AND status = 'Occupied'

            ";


            $updateRoomStmt = mysqli_prepare(
                $conn,
                $updateRoomSQL
            );


            if (!$updateRoomStmt) {

                throw new Exception(
                    "Unable to prepare room update."
                );

            }


            mysqli_stmt_bind_param(
                $updateRoomStmt,
                "i",
                $room_id
            );


            if (
                !mysqli_stmt_execute(
                    $updateRoomStmt
                )
            ) {

                mysqli_stmt_close(
                    $updateRoomStmt
                );

                throw new Exception(
                    "Unable to make room available."
                );

            }


            mysqli_stmt_close(
                $updateRoomStmt
            );

        }


        /* =================================================
           COMPLETE TRANSACTION
           ================================================= */

        mysqli_commit($conn);


        /* =================================================
           SEND AUTOMATIC CHECK-OUT EMAIL
           =================================================

           IMPORTANT:
           The email is sent AFTER the database transaction
           has successfully committed.

           Therefore, an email problem will NOT undo the
           successful check-out.
           ================================================= */


        try {


            /* =================================================
               GET COMPLETE RESERVATION INFORMATION
               ================================================= */

            $emailSQL = "

                SELECT
                    r.reservation_id,
                    r.check_in,
                    r.check_out,
                    r.status,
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

                LIMIT 1

            ";


            $emailStmt = mysqli_prepare(
                $conn,
                $emailSQL
            );


            if (!$emailStmt) {

                throw new Exception(
                    "Unable to prepare checkout email information."
                );

            }


            mysqli_stmt_bind_param(
                $emailStmt,
                "i",
                $reservation_id
            );


            if (!mysqli_stmt_execute($emailStmt)) {

                mysqli_stmt_close($emailStmt);

                throw new Exception(
                    "Unable to retrieve checkout email information."
                );

            }


            $emailResult =
                mysqli_stmt_get_result(
                    $emailStmt
                );


            $emailReservation =
                mysqli_fetch_assoc(
                    $emailResult
                );


            mysqli_stmt_close($emailStmt);


            if (!$emailReservation) {

                throw new Exception(
                    "Checkout reservation information was not found."
                );

            }


            /* =================================================
               VERIFY GUEST EMAIL
               ================================================= */

            if (
                empty($emailReservation["email"])
                ||
                !filter_var(
                    $emailReservation["email"],
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                throw new Exception(
                    "Guest email address is missing or invalid."
                );

            }


            /* =================================================
               CALCULATE NUMBER OF NIGHTS
               ================================================= */

            $checkInDate =
                new DateTime(
                    $emailReservation["check_in"]
                );


            $checkOutDate =
                new DateTime(
                    $emailReservation["check_out"]
                );


            $numberOfNights =
                $checkInDate->diff(
                    $checkOutDate
                )->days;


            if ($numberOfNights < 1) {

                $numberOfNights = 1;

            }


            /* =================================================
               CREATE CHECK-OUT EMAIL
               ================================================= */

            $mail = new PHPMailer(true);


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


            $mail->setFrom(
                MAIL_FROM_ADDRESS,
                "Albertum Hotel"
            );


            $mail->addAddress(
                $emailReservation["email"],
                $emailReservation["full_name"]
            );


            $mail->CharSet = "UTF-8";


            $mail->isHTML(true);


            $mail->Subject =
                "Guest Checked-Out - Albertum Hotel";


            /* =================================================
               FORMAT EMAIL VALUES
               ================================================= */

            $reservationNumber =
                (int)$emailReservation["reservation_id"];

            $guestName =
                htmlspecialchars(
                    $emailReservation["full_name"],
                    ENT_QUOTES,
                    "UTF-8"
                );

            $guestEmail =
                htmlspecialchars(
                    $emailReservation["email"],
                    ENT_QUOTES,
                    "UTF-8"
                );

            $roomNumber =
                htmlspecialchars(
                    $emailReservation["room_number"],
                    ENT_QUOTES,
                    "UTF-8"
                );

            $roomName =
                htmlspecialchars(
                    $emailReservation["room_name"],
                    ENT_QUOTES,
                    "UTF-8"
                );

            $roomType =
                htmlspecialchars(
                    $emailReservation["type"],
                    ENT_QUOTES,
                    "UTF-8"
                );

            $checkIn =
                date(
                    "F j, Y",
                    strtotime(
                        $emailReservation["check_in"]
                    )
                );

            $checkOut =
                date(
                    "F j, Y",
                    strtotime(
                        $emailReservation["check_out"]
                    )
                );

            $nights =
                (int)$numberOfNights;

            $pricePerNight =
                number_format(
                    (float)$emailReservation["price_per_night"],
                    0
                );

            $totalAmount =
                number_format(
                    (float)$emailReservation["total"],
                    0
                );


            /* =================================================
               HTML EMAIL
               ================================================= */

            $mail->Body = "

            <!DOCTYPE html>

            <html>

            <head>

                <meta charset='UTF-8'>

                <style>

                    body {
                        margin: 0;
                        padding: 0;
                        background-color: #f4f7fb;
                        font-family:
                            'Bookman Old Style',
                            Bookman,
                            Georgia,
                            serif;
                    }

                    .wrapper {
                        width: 100%;
                        padding: 30px 0;
                    }

                    .container {
                        max-width: 700px;
                        margin: 0 auto;
                        background-color: #ffffff;
                        border-radius: 10px;
                        overflow: hidden;
                        box-shadow:
                            0 4px 15px
                            rgba(0, 0, 0, 0.10);
                    }

                    .header {
                        background-color: #092A3D;
                        color: #ffffff;
                        padding: 28px;
                        text-align: center;
                    }

                    .header h1 {
                        margin: 0;
                        font-size: 28px;
                    }

                    .header p {
                        margin: 8px 0 0;
                        font-size: 15px;
                    }

                    .content {
                        padding: 30px;
                        color: #333333;
                    }

                    .success-box {
                        background-color: #e9f7ef;
                        border-left: 5px solid #198754;
                        padding: 15px;
                        margin-bottom: 25px;
                        color: #155724;
                    }

                    .details {
                        width: 100%;
                        border-collapse: collapse;
                        margin-top: 20px;
                    }

                    .details td {
                        padding: 11px;
                        border-bottom: 1px solid #eeeeee;
                    }

                    .details td:first-child {
                        font-weight: bold;
                        color: #092A3D;
                        width: 40%;
                    }

                    .status {
                        display: inline-block;
                        background-color: #198754;
                        color: #ffffff;
                        padding: 7px 14px;
                        border-radius: 5px;
                        font-weight: bold;
                    }

                    .footer {
                        background-color: #092A3D;
                        color: #ffffff;
                        text-align: center;
                        padding: 20px;
                        font-size: 13px;
                    }

                </style>

            </head>


            <body>

                <div class='wrapper'>

                    <div class='container'>

                        <div class='header'>

                            <h1>Albertum Hotel</h1>

                            <p>
                                Guest Check-Out Confirmation
                            </p>

                        </div>


                        <div class='content'>

                            <p>
                                Dear <strong>{$guestName}</strong>,
                            </p>


                            <div class='success-box'>

                                <strong>
                                    Your hotel reservation has
                                    automatically been checked out.
                                </strong>

                                <br><br>

                                Your checkout date has arrived and
                                your reservation has been successfully
                                completed.

                            </div>


                            <h2 style='color:#092A3D;'>
                                Reservation Information
                            </h2>


                            <table class='details'>

                                <tr>
                                    <td>Reservation ID</td>
                                    <td>#{$reservationNumber}</td>
                                </tr>

                                <tr>
                                    <td>Guest Name</td>
                                    <td>{$guestName}</td>
                                </tr>

                                <tr>
                                    <td>Guest Email</td>
                                    <td>{$guestEmail}</td>
                                </tr>

                                <tr>
                                    <td>Room Number</td>
                                    <td>{$roomNumber}</td>
                                </tr>

                                <tr>
                                    <td>Room Name</td>
                                    <td>{$roomName}</td>
                                </tr>

                                <tr>
                                    <td>Room Type</td>
                                    <td>{$roomType}</td>
                                </tr>

                                <tr>
                                    <td>Check-In</td>
                                    <td>{$checkIn}</td>
                                </tr>

                                <tr>
                                    <td>Check-Out</td>
                                    <td>{$checkOut}</td>
                                </tr>

                                <tr>
                                    <td>Number of Nights</td>
                                    <td>{$nights}</td>
                                </tr>

                                <tr>
                                    <td>Price Per Night</td>
                                    <td>{$pricePerNight} RWF</td>
                                </tr>

                                <tr>
                                    <td>Total Amount</td>
                                    <td><strong>{$totalAmount} RWF</strong></td>
                                </tr>

                                <tr>
                                    <td>Status</td>
                                    <td>
                                        <span class='status'>
                                            Checked-Out
                                        </span>
                                    </td>
                                </tr>

                            </table>


                            <p style='margin-top:25px;'>

                                Thank you for choosing
                                <strong>Albertum Hotel</strong>.

                                We appreciate your stay and hope
                                to welcome you again.

                            </p>


                            <p>

                                Best regards,<br>

                                <strong>
                                    Albertum Hotel
                                </strong>

                            </p>

                        </div>


                        <div class='footer'>

                            Online Hotel Reservation System<br>

                            Albertum Hotel

                        </div>

                    </div>

                </div>

            </body>

            </html>

            ";


            /* =================================================
               PLAIN TEXT EMAIL
               ================================================= */

            $mail->AltBody =

                "Albertum Hotel - Guest Check-Out Confirmation\n\n" .

                "Dear " .
                $emailReservation["full_name"] .
                ",\n\n" .

                "Your hotel reservation has been automatically " .
                "checked out because your checkout date has arrived.\n\n" .

                "Reservation Information\n" .
                "----------------------------------------\n" .

                "Reservation ID: #" .
                $reservationNumber .
                "\n" .

                "Guest Name: " .
                $emailReservation["full_name"] .
                "\n" .

                "Guest Email: " .
                $emailReservation["email"] .
                "\n" .

                "Room Number: " .
                $emailReservation["room_number"] .
                "\n" .

                "Room Name: " .
                $emailReservation["room_name"] .
                "\n" .

                "Room Type: " .
                $emailReservation["type"] .
                "\n" .

                "Check-In: " .
                $checkIn .
                "\n" .

                "Check-Out: " .
                $checkOut .
                "\n" .

                "Number of Nights: " .
                $nights .
                "\n" .

                "Price Per Night: " .
                $pricePerNight .
                " RWF\n" .

                "Total Amount: " .
                $totalAmount .
                " RWF\n" .

                "Status: Checked-Out\n\n" .

                "Thank you for choosing Albertum Hotel.\n\n" .

                "Best regards,\n" .
                "Albertum Hotel";


            /* =================================================
               SEND EMAIL
               ================================================= */

            $mail->send();


        } catch (Exception $emailException) {

            /*
             * IMPORTANT:
             * The checkout has already been committed.
             *
             * Therefore, if email sending fails, we DO NOT
             * rollback the checkout.
             *
             * The reservation remains Checked-Out and the
             * room remains correctly updated.
             */

            continue;

        }


    } catch (Exception $e) {


        /* =====================================================
           UNDO ONLY THIS RESERVATION
           ===================================================== */

        mysqli_rollback($conn);

        continue;

    }

}

?>