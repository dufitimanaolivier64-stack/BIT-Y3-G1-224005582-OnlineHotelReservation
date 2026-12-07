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

if (!$guestStmt) {

    die("Database error.");

}

$guestStmt->bind_param("i", $userID);
$guestStmt->execute();

$guestResult = $guestStmt->get_result();

if ($guestResult->num_rows == 0) {

    die("Guest account not found.");

}

$guest = $guestResult->fetch_assoc();

$guestID = (int) $guest["guest_id"];


/* =========================================================
   GET DELETABLE RESERVATION HISTORY
   Only Cancelled reservations are deletable.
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

                   AND reservations.status = 'Cancelled'

                   ORDER BY reservations.reservation_id DESC";

$reservationStmt = $conn->prepare($reservationSQL);

if (!$reservationStmt) {

    die("Database error.");

}

$reservationStmt->bind_param(
    "i",
    $guestID
);

$reservationStmt->execute();

$reservationResult = $reservationStmt->get_result();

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
        Delete Reservation History - Online Hotel Reservation System
    </title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }


        /* =====================================================
           PAGE
           ===================================================== */

        body {
            margin: 0;

            min-height: 100vh;

            display: flex;
            flex-direction: column;

            font-family: "Bookman Old Style", Georgia, serif;

            color: #222;
        }


        /* =====================================================
           HEADER - SAME STYLE AS OTHER PAGES
           ===================================================== */

        body > header {
            position: sticky !important;

            top: 0 !important;

            z-index: 9999 !important;
        }


        .site-header {
            width: 100%;

            background: #092A3D;

            color: white;

            box-shadow:
                0 3px 10px rgba(0, 0, 0, 0.15);

            position: sticky;

            top: 0;

            z-index: 9999;
        }


        .header-container {
            max-width: 1400px;

            margin: 0 auto;

            padding: 18px 30px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 30px;
        }


        .header-container h1 {
            margin: 0;

            color: white;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            font-size: 28px;

            line-height: 1.2;

            white-space: nowrap;
        }


        .main-nav {
            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 5px;

            flex-wrap: wrap;
        }


        .main-nav a {
            color: white;

            text-decoration: none;

            padding: 10px 13px;

            border-radius: 5px;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            font-weight: bold;

            font-size: 14px;

            transition:
                background 0.3s ease,
                color 0.3s ease;
        }


        .main-nav a:hover {
            background: #198754;

            color: white;
        }


        /* =====================================================
           MAIN CONTENT
           ===================================================== */

        main {
            flex: 1;

            width: 95%;

            max-width: 1250px;

            margin: 30px auto;
        }


        .page-title {
            text-align: center;

            color: #092A3D;

            margin-bottom: 10px;
        }


        .welcome {
            text-align: center;

            color: #555;

            margin-bottom: 25px;
        }


        /* =====================================================
           WARNING / INFORMATION
           ===================================================== */

        .warning-box {
            background: #fff3cd;

            border-left: 5px solid #ffc107;

            color: #664d03;

            padding: 18px 20px;

            border-radius: 6px;

            margin-bottom: 25px;

            line-height: 1.6;
        }


        .warning-box strong {
            display: block;

            margin-bottom: 5px;
        }


        .info-box {
            background: white;

            border-left: 5px solid #092A3D;

            padding: 18px 20px;

            border-radius: 6px;

            margin-bottom: 25px;

            line-height: 1.6;

            box-shadow:
                0 2px 8px rgba(0, 0, 0, 0.07);
        }


        /* =====================================================
           RESERVATION LIST
           ===================================================== */

        .reservation-list {
            display: flex;

            flex-direction: column;

            gap: 20px;
        }


        .reservation-card {
            background: white;

            border-radius: 10px;

            padding: 20px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.10);
        }


        .reservation-header {
            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            border-bottom: 1px solid #ddd;

            padding-bottom: 15px;

            margin-bottom: 18px;
        }


        .reservation-header h3 {
            margin: 0;

            color: #092A3D;
        }


        .reservation-id {
            color: #666;

            font-size: 14px;

            margin-top: 5px;
        }


        .status {
            display: inline-block;

            background: #f8d7da;

            color: #721c24;

            padding: 7px 12px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: bold;
        }


        /* =====================================================
           RESERVATION CONTENT
           ===================================================== */

        .reservation-content {
            display: grid;

            grid-template-columns: 220px 1fr;

            gap: 25px;
        }


        .room-photo {
            width: 100%;

            height: 170px;

            object-fit: cover;

            border-radius: 8px;

            border: 1px solid #ddd;
        }


        .no-photo {
            width: 100%;

            height: 170px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #e9ecef;

            border-radius: 8px;

            color: #666;

            text-align: center;

            padding: 10px;
        }


        .room-details h3 {
            margin-top: 0;

            color: #092A3D;
        }


        .room-details p {
            margin: 7px 0;
        }


        .details-grid {
            display: grid;

            grid-template-columns: repeat(2, 1fr);

            gap: 12px;

            margin-top: 15px;
        }


        .detail-box {
            background: #f7f9fa;

            padding: 12px;

            border-radius: 6px;
        }


        .detail-box strong {
            display: block;

            color: #092A3D;

            margin-bottom: 4px;

            font-size: 14px;
        }


        .detail-box span {
            color: #444;
        }


        /* =====================================================
           DELETE BUTTON
           ===================================================== */

        .action-area {
            margin-top: 20px;

            padding-top: 18px;

            border-top: 1px solid #ddd;

            display: flex;

            justify-content: flex-end;
        }


        .delete-button {
            display: inline-block;

            background: #b02a37;

            color: white;

            text-decoration: none;

            padding: 10px 18px;

            border-radius: 5px;

            font-weight: bold;
        }


        .delete-button:hover {
            background: #8f1f2a;
        }


        /* =====================================================
           EMPTY BOX
           ===================================================== */

        .empty-box {
            background: white;

            text-align: center;

            padding: 45px 20px;

            border-radius: 10px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.08);
        }


        .empty-box h3 {
            color: #092A3D;

            margin-bottom: 10px;
        }


        /* =====================================================
           BACK BUTTON
           ===================================================== */

        .back-button {
            display: inline-block;

            margin-top: 25px;

            background: #092A3D;

            color: white;

            text-decoration: none;

            padding: 11px 18px;

            border-radius: 5px;

            font-weight: bold;
        }


        .back-button:hover {
            background: #061d2b;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {
            background: #092A3D;

            color: white;

            text-align: center;

            margin-top: 30px;
        }


        .footer-bottom {
            padding: 15px;
        }


        .footer-bottom p {
            margin: 0;

            font-size: 14px;
        }


        /* =====================================================
           HEADER - SMALL SCREENS
           ===================================================== */

        @media (max-width: 1000px) {

            .header-container {
                flex-direction: column;

                justify-content: center;

                text-align: center;

                padding: 18px 20px;
            }


            .header-container h1 {
                white-space: normal;

                font-size: 25px;
            }


            .main-nav {
                justify-content: center;
            }

        }


        @media (max-width: 800px) {

            main {
                width: 92%;
            }


            .reservation-content {
                grid-template-columns: 1fr;
            }


            .room-photo,
            .no-photo {
                height: 220px;
            }

        }


        @media (max-width: 600px) {

            .header-container {
                padding: 15px 10px;
            }


            .header-container h1 {
                font-size: 21px;
            }


            .main-nav {
                width: 100%;

                gap: 3px;
            }


            .main-nav a {
                padding: 8px 9px;

                font-size: 12px;
            }


            .reservation-header {
                flex-direction: column;

                align-items: flex-start;
            }


            .details-grid {
                grid-template-columns: 1fr;
            }


            .action-area {
                justify-content: stretch;
            }


            .delete-button {
                width: 100%;

                text-align: center;
            }


            .back-button {
                width: 100%;

                text-align: center;
            }

        }

    </style>


    <script>

        function confirmDelete(reservationID) {

            return confirm(
                "WARNING!\n\n" +
                "Are you sure you want to permanently delete " +
                "Reservation #" + reservationID + "?\n\n" +
                "This action cannot be undone."
            );

        }

    </script>

</head>


<body class="guest-page">


<!-- =====================================================
     HEADER / NAVIGATION
     ===================================================== -->

<header class="site-header">

    <div class="header-container">

        <h1>
            Online Hotel Reservation System
        </h1>


        <nav class="main-nav">

            <a href="dashboard.html">
                DASHBOARD
            </a>

            <a href="index.php">
                HOME
            </a>

            <a href="rooms.php">
                ROOMS
            </a>

            <a href="my_reservations.php">
                MY RESERVATIONS
            </a>

            <a href="logout.php">
                LOGOUT
            </a>

        </nav>

    </div>

</header>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main>


    <h2 class="page-title">
        Delete Reservation History
    </h2>


    <p class="welcome">

        Welcome,

        <strong>
            <?php echo htmlspecialchars($guest["full_name"]); ?>
        </strong>.

    </p>


    <div class="warning-box">

        <strong>Important:</strong>

        Deleting a reservation permanently removes it from
        your reservation history. This action cannot be undone.

    </div>


    <div class="info-box">

        Only <strong>Cancelled</strong> reservations are available
        for permanent deletion.

        Completed <strong>Checked-Out</strong> reservations are kept
        as official hotel records and cannot be deleted by guests.

    </div>


    <?php if ($reservationResult->num_rows > 0): ?>


        <div class="reservation-list">


            <?php while ($row = $reservationResult->fetch_assoc()): ?>


                <?php

                $reservationID = (int) $row["reservation_id"];

                $checkInDate = new DateTime($row["check_in"]);

                $checkOutDate = new DateTime($row["check_out"]);

                $nights = $checkInDate->diff($checkOutDate)->days;

                if ($nights < 1) {

                    $nights = 1;

                }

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


                        <span class="status">

                            Cancelled

                        </span>

                    </div>


                    <div class="reservation-content">


                        <div>

                            <?php

                            if (
                                !empty($row["room_photo"]) &&
                                file_exists($row["room_photo"])
                            ):

                            ?>

                                <img
                                    src="<?php
                                        echo htmlspecialchars(
                                            $row["room_photo"]
                                        );
                                    ?>"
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
                                        Total Amount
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


                        <a
                            href="guest_delete_reservation_process.php?id=<?php echo $reservationID; ?>"
                            class="delete-button"
                            onclick="return confirmDelete(<?php echo $reservationID; ?>);"
                        >

                            DELETE PERMANENTLY

                        </a>


                    </div>


                </div>


            <?php endwhile; ?>


        </div>


    <?php else: ?>


        <div class="empty-box">

            <h3>
                No Deletable Reservation History
            </h3>

            <p>

                You currently have no cancelled reservations
                available for permanent deletion.

            </p>

        </div>


    <?php endif; ?>


    <a
        href="guest_reservation_management.php"
        class="back-button"
    >

        BACK TO RESERVATION MANAGEMENT

    </a>


</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>