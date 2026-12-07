<?php

include "db_connect.php";

if (!isset($_GET["id"])) {
    die("Reservation ID is missing.");
}

$reservation_id = $_GET["id"];

/* Get reservation information */

$sql = "SELECT
            reservations.reservation_id,
            reservations.check_in,
            reservations.check_out,
            reservations.status,
            reservations.total,

            guests.full_name,
            guests.email,
            guests.phone,

            rooms.room_number,
            rooms.type,
            rooms.price_per_night

        FROM reservations

        INNER JOIN guests
            ON reservations.guest_id = guests.guest_id

        INNER JOIN rooms
            ON reservations.room_id = rooms.room_id

        WHERE reservations.reservation_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $reservation_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Reservation not found.");
}

$reservation = $result->fetch_assoc();


/* Calculate number of nights */

$check_in = new DateTime($reservation["check_in"]);
$check_out = new DateTime($reservation["check_out"]);

$nights = $check_in->diff($check_out)->days;


/* Prevent zero nights */

if ($nights < 1) {
    $nights = 1;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Guest Check-In Document - Albertum Hotel</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;

            padding: 30px;

            background-color: #eeeeee;

            font-family: "Bookman Old Style", serif;
        }


        /* DOCUMENT */

        .document {
            max-width: 800px;

            margin: 0 auto;

            background-color: white;

            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.20);

            border-radius: 12px;

            overflow: hidden;
        }


        /* HEADER */

        .document-header {
            background-color: #092A3D;

            color: white;

            text-align: center;

            padding: 30px 20px;
        }

        .document-header h1 {
            margin: 0;

            font-size: 34px;

            font-family: "Bookman Old Style", serif;
        }

        .document-header h2 {
            margin: 8px 0 0;

            font-size: 18px;

            font-weight: normal;
        }


        /* STATUS */

        .status {
            width: fit-content;

            margin: 25px auto;

            padding: 10px 25px;

            background-color: #198754;

            color: white;

            border-radius: 30px;

            font-size: 18px;

            font-weight: bold;

            text-align: center;
        }


        /* CONTENT */

        .content {
            padding: 30px;
        }

        .section-title {
            color: #092A3D;

            font-size: 21px;

            font-weight: bold;

            margin-top: 20px;

            margin-bottom: 15px;

            border-bottom: 2px solid #092A3D;

            padding-bottom: 8px;
        }


        /* INFORMATION */

        .info-row {
            display: flex;

            justify-content: space-between;

            gap: 20px;

            padding: 12px 10px;

            border-bottom: 1px solid #dddddd;
        }

        .info-row:nth-child(even) {
            background-color: #f5f8fa;
        }

        .label {
            font-weight: bold;

            color: #555555;
        }

        .value {
            text-align: right;

            color: #222222;
        }


        /* TOTAL */

        .total-box {
            margin-top: 25px;

            padding: 20px;

            background-color: #eaf4f8;

            border-left: 6px solid #092A3D;

            display: flex;

            justify-content: space-between;

            align-items: center;
        }

        .total-label {
            font-size: 20px;

            font-weight: bold;

            color: #092A3D;
        }

        .total-value {
            font-size: 24px;

            font-weight: bold;

            color: #198754;
        }


        /* FOOTER */

        .document-footer {
            background-color: #092A3D;

            color: white;

            text-align: center;

            padding: 20px;
        }

        .document-footer p {
            margin: 5px 0;

            font-size: 14px;
        }


        /* PRINT BUTTON */

        .print-area {
            text-align: center;

            margin: 25px;
        }

        .print-button {
            background-color: #198754;

            color: white;

            border: none;

            padding: 13px 30px;

            border-radius: 6px;

            font-family: "Bookman Old Style", serif;

            font-size: 17px;

            cursor: pointer;
        }

        .print-button:hover {
            background-color: #146c43;
        }


        /* PRINT SETTINGS */

        @media print {

            body {
                background-color: white;

                padding: 0;
            }

            .document {
                box-shadow: none;

                width: 100%;

                max-width: 100%;
            }

            .print-area {
                display: none;
            }

        }


        /* MOBILE */

        @media (max-width: 600px) {

            body {
                padding: 10px;
            }

            .document-header h1 {
                font-size: 26px;
            }

            .content {
                padding: 20px 15px;
            }

            .info-row {
                flex-direction: column;

                gap: 5px;
            }

            .value {
                text-align: left;
            }

            .total-box {
                flex-direction: column;

                align-items: flex-start;

                gap: 10px;
            }

        }

    </style>

</head>

<body class="admin-page">


<div class="document">


    <!-- HEADER -->

    <div class="document-header">

        <h1>Albertum Hotel</h1>

        <h2>Guest Check-In Document</h2>

    </div>


    <!-- STATUS -->

    <div class="status">

        CHECKED-IN

    </div>


    <div class="content">


        <!-- GUEST INFORMATION -->

        <div class="section-title">

            Guest Information

        </div>


        <div class="info-row">

            <span class="label">Guest Name</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["full_name"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Email</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["email"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Phone</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["phone"]); ?>
            </span>

        </div>


        <!-- RESERVATION INFORMATION -->

        <div class="section-title">

            Reservation Information

        </div>


        <div class="info-row">

            <span class="label">Reservation ID</span>

            <span class="value">
                #<?php echo htmlspecialchars($reservation["reservation_id"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Room Number</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["room_number"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Room Type</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["type"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Check-In</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["check_in"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Check-Out</span>

            <span class="value">
                <?php echo htmlspecialchars($reservation["check_out"]); ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Number of Nights</span>

            <span class="value">
                <?php echo $nights; ?>
            </span>

        </div>


        <div class="info-row">

            <span class="label">Price Per Night</span>

            <span class="value">
                <?php echo number_format($reservation["price_per_night"]); ?> RWF
            </span>

        </div>


        <!-- TOTAL -->

        <div class="total-box">

            <span class="total-label">
                Total Amount
            </span>

            <span class="total-value">
                <?php echo number_format($reservation["total"]); ?> RWF
            </span>

        </div>


    </div>


    <!-- FOOTER -->

    <div class="document-footer">

        <p>
            Thank you for choosing Albertum Hotel.
        </p>

        <p>
            We wish you a comfortable and pleasant stay.
        </p>

    </div>


</div>


<!-- PRINT BUTTON -->

<div class="print-area">

    <button
        class="print-button"
        onclick="window.print()">

        Print Guest Document

    </button>

</div>


</body>

</html>