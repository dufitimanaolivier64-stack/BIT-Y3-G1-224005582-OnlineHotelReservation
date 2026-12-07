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
   FIND GUEST PROFILE
   ========================================================= */

$guestSQL = "SELECT
                guest_id,
                full_name,
                email,
                phone
             FROM guests
             WHERE user_id = ?";

$guestStmt = $conn->prepare($guestSQL);
$guestStmt->bind_param("i", $userID);
$guestStmt->execute();

$guestResult = $guestStmt->get_result();

if ($guestResult->num_rows == 0) {

    die("No guest profile found.");

}

$guest = $guestResult->fetch_assoc();

$guestID = (int) $guest["guest_id"];


/* =========================================================
   GET THIS GUEST'S RESERVATIONS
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

                   WHERE reservations.guest_id = ?

                   ORDER BY reservations.reservation_id DESC";

$reservationStmt = $conn->prepare($reservationSQL);
$reservationStmt->bind_param("i", $guestID);
$reservationStmt->execute();

$reservationResult = $reservationStmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Cancel My Reservation - Online Hotel Reservation System</title>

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
            font-family: "Bookman Old Style", Georgia, serif !important;
            background: #f4f7f9 !important;
            color: #222222 !important;
        }


        /* =====================================================
           HEADER
           H1 LEFT / NAVIGATION RIGHT
           ===================================================== */

        body > header {
            background: #092A3D !important;
            color: #ffffff !important;

            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;

            padding: 18px 40px !important;

            gap: 20px;
        }

        body > header h1 {
            margin: 0 !important;
            color: #ffffff !important;
            font-size: 28px;
        }

        body > header nav {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 25px !important;
        }

        body > header nav a {
            color: #ffffff !important;
            text-decoration: none !important;
            padding: 0 !important;
            border-radius: 0 !important;
            font-size: 14px;
            font-weight: bold;
            white-space: nowrap;
        }

        body > header nav a:hover {
            background: transparent !important;
            color: #198754 !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;
            width: 95%;
            max-width: 1250px;
            margin: 30px auto;
        }

        .page-title {
            text-align: center;
            margin-bottom: 10px;
            color: #092A3D !important;
        }

        .welcome {
            text-align: center;
            margin-bottom: 30px;
            color: #555555 !important;
        }

        .welcome strong {
            color: #092A3D !important;
        }


        /* =====================================================
           INFORMATION BOX
           ===================================================== */

        .info-box {
            background: #ffffff !important;
            border-left: 5px solid #092A3D !important;
            padding: 18px 20px;
            margin-bottom: 25px;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            color: #333333 !important;
        }

        .info-box strong {
            color: #092A3D !important;
        }


        /* =====================================================
           RESERVATION LIST
           ===================================================== */

        .reservation-list {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .reservation-card {
            background: #ffffff !important;
            color: #222222 !important;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.10);
        }


        /* =====================================================
           RESERVATION HEADER
           ===================================================== */

        .reservation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid #dddddd;
            padding-bottom: 15px;
            margin-bottom: 18px;
        }

        .reservation-header h3 {
            margin: 0;
            color: #092A3D !important;
        }

        .reservation-id {
            color: #666666 !important;
            font-size: 14px;
            margin-top: 5px;
        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-pending {
            background: #fff3cd !important;
            color: #856404 !important;
        }

        .status-confirmed {
            background: #d1ecf1 !important;
            color: #0c5460 !important;
        }

        .status-checked-in {
            background: #d4edda !important;
            color: #155724 !important;
        }

        .status-checked-out {
            background: #e2e3e5 !important;
            color: #383d41 !important;
        }

        .status-cancelled {
            background: #f8d7da !important;
            color: #721c24 !important;
        }

        .status-rejected {
            background: #f8d7da !important;
            color: #721c24 !important;
        }


        /* =====================================================
           RESERVATION CONTENT
           ===================================================== */

        .reservation-content {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 25px;
        }

        .room-photo-container {
            width: 100%;
        }

        .room-photo {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #dddddd;
        }

        .no-photo {
            height: 170px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9ecef !important;
            border-radius: 8px;
            color: #666666 !important;
            text-align: center;
            padding: 10px;
        }

        .room-details {
            color: #222222 !important;
        }

        .room-details h3 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #092A3D !important;
        }

        .room-details p {
            margin: 7px 0;
            color: #222222 !important;
        }

        .room-details p strong {
            color: #092A3D !important;
        }


        /* =====================================================
           DETAILS
           ===================================================== */

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 15px;
        }

        .detail-box {
            background: #f7f9fa !important;
            padding: 12px;
            border-radius: 6px;
            color: #222222 !important;
        }

        .detail-box strong {
            display: block;
            color: #092A3D !important;
            margin-bottom: 4px;
            font-size: 14px;
        }

        .detail-box span {
            color: #444444 !important;
        }


        /* =====================================================
           ACTION AREA
           ===================================================== */

        .action-area {
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid #dddddd;
            text-align: right;
        }

        .cancel-button {
            display: inline-block;
            background: #b02a37 !important;
            color: #ffffff !important;
            text-decoration: none !important;
            padding: 10px 18px;
            border-radius: 5px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }

        .cancel-button:hover {
            background: #8f1f2a !important;
            color: #ffffff !important;
        }

        .unavailable {
            color: #777777 !important;
            font-style: italic;
        }


        /* =====================================================
           EMPTY BOX
           ===================================================== */

        .empty-box {
            background: #ffffff !important;
            color: #222222 !important;
            text-align: center;
            padding: 45px 20px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .empty-box h3 {
            color: #092A3D !important;
            margin-bottom: 10px;
        }

        .empty-box p {
            color: #333333 !important;
        }

        .rooms-button {
            display: inline-block;
            margin-top: 15px;
            background: #092A3D !important;
            color: #ffffff !important;
            text-decoration: none !important;
            padding: 10px 18px;
            border-radius: 5px;
            font-weight: bold;
        }

        .rooms-button:hover {
            background: #061d2b !important;
            color: #ffffff !important;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        body > footer {
            background: #092A3D !important;
            color: #ffffff !important;
            text-align: center;
            margin-top: 30px;
        }

        .footer-bottom {
            padding: 15px;
        }

        .footer-bottom p {
            margin: 0;
            font-size: 14px;
            color: #ffffff !important;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 800px) {

            body > header {
                flex-direction: column !important;
                text-align: center;
                padding: 18px 20px !important;
            }

            body > header h1 {
                font-size: 22px;
            }

            body > header nav {
                flex-wrap: wrap;
                justify-content: center !important;
            }

            main {
                width: 92%;
            }

            .reservation-content {
                grid-template-columns: 1fr;
            }

            .room-photo {
                height: 220px;
            }

            .no-photo {
                height: 220px;
            }

        }


        @media (max-width: 600px) {

            .reservation-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .action-area {
                text-align: left;
            }

            .cancel-button {
                width: 100%;
                text-align: center;
            }

        }

    </style>


    <script>

        function confirmCancellation(reservationID) {

            return confirm(
                "Are you sure you want to cancel Reservation #" +
                reservationID +
                "?\n\nThis action cannot be undone."
            );

        }

    </script>

</head>


<body class="guest-page">


<!-- =========================================================
     HEADER
     ========================================================= -->

<header>

    <h1>
        Online Hotel Reservation System
    </h1>

    <nav>

        <a href="index.php">
            HOME
        </a>

        <a href="services.php">
            OUR SERVICES
        </a>

        <a href="about.php">
            ABOUT US
        </a>

        <a href="contact.php">
            CONTACT US
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<!-- =========================================================
     MAIN
     ========================================================= -->

<main>

    <h2 class="page-title">
        Cancel My Reservation
    </h2>


    <p class="welcome">

        Welcome,

        <strong>
            <?php echo htmlspecialchars($guest["full_name"]); ?>
        </strong>.

    </p>


    <div class="info-box">

        <strong>Cancellation Information:</strong>

        You can cancel reservations that are currently
        <strong>Pending</strong> or <strong>Confirmed</strong>.

        Reservations that are already checked in, checked out,
        rejected, or cancelled cannot be cancelled from this page.

    </div>


    <?php if ($reservationResult->num_rows > 0): ?>


        <div class="reservation-list">


            <?php while ($row = $reservationResult->fetch_assoc()): ?>


                <?php

                $reservationID = (int) $row["reservation_id"];

                $status = $row["status"];

                $checkIn = new DateTime($row["check_in"]);

                $checkOut = new DateTime($row["check_out"]);

                $nights = $checkIn->diff($checkOut)->days;

                if ($nights < 1) {

                    $nights = 1;

                }


                $statusClass = "status-pending";


                if ($status == "Confirmed") {

                    $statusClass = "status-confirmed";

                } elseif ($status == "Checked-In") {

                    $statusClass = "status-checked-in";

                } elseif ($status == "Checked-Out") {

                    $statusClass = "status-checked-out";

                } elseif ($status == "Cancelled") {

                    $statusClass = "status-cancelled";

                } elseif ($status == "Rejected") {

                    $statusClass = "status-rejected";

                }


                $canCancel =
                    ($status == "Pending" || $status == "Confirmed");

                ?>


                <div class="reservation-card">


                    <div class="reservation-header">

                        <div>

                            <h3>

                                <?php

                                if (!empty($row["room_name"])) {

                                    echo htmlspecialchars(
                                        $row["room_name"]
                                    );

                                } else {

                                    echo "Hotel Room";

                                }

                                ?>

                            </h3>


                            <div class="reservation-id">

                                Reservation #
                                <?php echo $reservationID; ?>

                            </div>

                        </div>


                        <span class="status <?php echo $statusClass; ?>">

                            <?php
                            echo htmlspecialchars($status);
                            ?>

                        </span>

                    </div>


                    <div class="reservation-content">


                        <div class="room-photo-container">

                            <?php

                            if (
                                !empty($row["room_photo"]) &&
                                file_exists($row["room_photo"])
                            ):

                            ?>

                                <img
                                    src="<?php echo htmlspecialchars($row["room_photo"]); ?>"
                                    alt="Room Photo"
                                    class="room-photo"
                                >

                            <?php else: ?>

                                <div class="no-photo">

                                    No Room Photo Available

                                </div>

                            <?php endif; ?>

                        </div>


                        <div class="room-details">


                            <h3>

                                Room
                                <?php
                                echo htmlspecialchars(
                                    $row["room_number"]
                                );
                                ?>

                            </h3>


                            <p>

                                <strong>
                                    Room Type:
                                </strong>

                                <?php
                                echo htmlspecialchars(
                                    $row["type"]
                                );
                                ?>

                            </p>


                            <p>

                                <strong>
                                    Price Per Night:
                                </strong>

                                <?php

                                echo number_format(
                                    (float) $row["price_per_night"]
                                );

                                ?>

                                RWF

                            </p>


                            <div class="details-grid">


                                <div class="detail-box">

                                    <strong>
                                        Check-In
                                    </strong>

                                    <span>

                                        <?php
                                        echo htmlspecialchars(
                                            $row["check_in"]
                                        );
                                        ?>

                                    </span>

                                </div>


                                <div class="detail-box">

                                    <strong>
                                        Check-Out
                                    </strong>

                                    <span>

                                        <?php
                                        echo htmlspecialchars(
                                            $row["check_out"]
                                        );
                                        ?>

                                    </span>

                                </div>


                                <div class="detail-box">

                                    <strong>
                                        Number of Nights
                                    </strong>

                                    <span>

                                        <?php echo $nights; ?>

                                    </span>

                                </div>


                                <div class="detail-box">

                                    <strong>
                                        Total Price
                                    </strong>

                                    <span>

                                        <?php

                                        echo number_format(
                                            (float) $row["total"]
                                        );

                                        ?>

                                        RWF

                                    </span>

                                </div>


                            </div>


                        </div>


                    </div>


                    <div class="action-area">


                        <?php if ($canCancel): ?>


                            <a
                                href="cancel_reservation_process.php?reservation_id=<?php echo $reservationID; ?>"
                                class="cancel-button"
                                onclick="return confirmCancellation(<?php echo $reservationID; ?>);"
                            >

                                CANCEL RESERVATION

                            </a>


                        <?php else: ?>


                            <span class="unavailable">

                                Cancellation is not available for this reservation.

                            </span>


                        <?php endif; ?>


                    </div>


                </div>


            <?php endwhile; ?>


        </div>


    <?php else: ?>


        <div class="empty-box">

            <h3>
                No Reservations Found
            </h3>

            <p>
                You do not have any reservations yet.
            </p>

            <a
                href="rooms.php"
                class="rooms-button"
            >
                VIEW AVAILABLE ROOMS
            </a>

        </div>


    <?php endif; ?>


</main>


<!-- =========================================================
     FOOTER
     ========================================================= -->

<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>