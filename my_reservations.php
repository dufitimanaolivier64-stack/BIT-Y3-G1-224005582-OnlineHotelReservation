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

    die("Unable to prepare guest query.");

}

$guestStmt->bind_param("i", $userID);

$guestStmt->execute();

$guestResult = $guestStmt->get_result();


if ($guestResult->num_rows == 0) {

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Guest Profile Not Found - Online Hotel Reservation System
    </title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        html body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            font-family: "Bookman Old Style", Georgia, serif !important;
            color: #222222 !important;
            background: #f4f7fb !important;
        }

        /* =====================================================
           HEADER - H1 LEFT / NAV RIGHT
           ===================================================== */

        body > header {
            background: #092a3d !important;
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
            font-weight: bold;
            white-space: nowrap;
        }

        body > header nav a:hover {
            color: #198754 !important;
        }

        .message-card {
            max-width: 650px;
            margin: 50px auto;
            padding: 35px;
            background: #ffffff !important;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
            text-align: center;
            color: #222222 !important;
        }

        .message-card h2 {
            color: #dc3545 !important;
        }

        .message-card p {
            color: #333333 !important;
        }

        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 25px;
            background: #092a3d !important;
            color: #ffffff !important;
            text-decoration: none !important;
            border-radius: 6px;
            font-weight: bold;
        }

        .back-button:hover {
            background: #198754 !important;
            color: #ffffff !important;
        }

        body > footer {
            background: #092a3d !important;
            color: #ffffff !important;
        }

        body > footer p {
            color: #ffffff !important;
        }

        @media (max-width: 800px) {

            body > header {
                flex-direction: column !important;
                text-align: center;
            }

            body > header nav {
                flex-wrap: wrap;
                justify-content: center !important;
            }

        }

    </style>

</head>

<body>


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


<main>

    <div class="message-card">

        <h2>
            Guest Profile Not Found
        </h2>

        <p>
            Your account does not have a guest profile yet.
        </p>

        <a
            href="index.php"
            class="back-button"
        >
            Back to Home
        </a>

    </div>

</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>

<?php

    exit();

}


$guest = $guestResult->fetch_assoc();

$guestID = (int) $guest["guest_id"];


/* =========================================================
   GET RESERVATIONS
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


$reservationStmt =
    $conn->prepare($reservationSQL);


if (!$reservationStmt) {

    die("Unable to prepare reservation query.");

}


$reservationStmt->bind_param(
    "i",
    $guestID
);


$reservationStmt->execute();


$reservationResult =
    $reservationStmt->get_result();


/* =========================================================
   COUNT RESERVATION STATUSES
   ========================================================= */

$totalReservations = 0;
$pendingReservations = 0;
$confirmedReservations = 0;
$checkedInReservations = 0;
$checkedOutReservations = 0;
$cancelledReservations = 0;
$rejectedReservations = 0;


$reservations = [];


while ($row = $reservationResult->fetch_assoc()) {

    $reservations[] = $row;

    $totalReservations++;


    switch ($row["status"]) {

        case "Pending":
            $pendingReservations++;
            break;

        case "Confirmed":
            $confirmedReservations++;
            break;

        case "Checked-In":
            $checkedInReservations++;
            break;

        case "Checked-Out":
            $checkedOutReservations++;
            break;

        case "Cancelled":
            $cancelledReservations++;
            break;

        case "Rejected":
            $rejectedReservations++;
            break;

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        My Reservations - Online Hotel Reservation System
    </title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =====================================================
           GLOBAL
           ===================================================== */

        * {
            box-sizing: border-box;
        }

        html body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            font-family: "Bookman Old Style", Georgia, serif !important;
            background: #f4f7fb !important;
            color: #222222 !important;
        }


        /* =====================================================
           HEADER
           H1 LEFT / NAVIGATION RIGHT
           ===================================================== */

        body > header {
            background: #092a3d !important;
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
            font-weight: bold;
            white-space: nowrap;
        }

        body > header nav a:hover {
            color: #198754 !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;
            width: 100%;
            max-width: 1250px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-title {
            text-align: center;
            color: #092a3d !important;
            margin-bottom: 8px;
        }

        .welcome-message {
            text-align: center;
            margin-bottom: 30px;
            color: #333333 !important;
        }

        .welcome-message strong {
            color: #092a3d !important;
        }


        /* =====================================================
           GUEST INFORMATION
           ===================================================== */

        .guest-card {
            background: #ffffff !important;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 25px;
            border: 1px solid #dddddd;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            color: #222222 !important;
        }

        .guest-card h3 {
            margin-top: 0;
            color: #092a3d !important;
        }

        .guest-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .guest-info-item {
            background: #f5f7f8 !important;
            color: #222222 !important;
            padding: 12px;
            border-radius: 7px;
        }

        .guest-info-item strong {
            display: block;
            color: #092a3d !important;
            margin-bottom: 5px;
        }


        /* =====================================================
           STATISTICS
           ===================================================== */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
            margin-bottom: 30px;
        }

        .stat-card {
            padding: 18px 10px;
            border-radius: 10px;
            text-align: center;
            color: #ffffff !important;
            box-shadow: 0 3px 8px rgba(0,0,0,0.10);
        }

        .stat-card h3,
        .stat-card p {
            color: #ffffff !important;
        }

        .stat-card h3 {
            margin: 0;
            font-size: 24px;
        }

        .stat-card p {
            margin: 6px 0 0;
            font-size: 13px;
        }

        .stat-total {
            background: #092a3d !important;
        }

        .stat-pending {
            background: #fd7e14 !important;
        }

        .stat-confirmed {
            background: #0d6efd !important;
        }

        .stat-checkedin {
            background: #198754 !important;
        }

        .stat-checkedout {
            background: #6c757d !important;
        }

        .stat-cancelled {
            background: #dc3545 !important;
        }


        /* =====================================================
           RESERVATIONS
           ===================================================== */

        .section-title {
            color: #092a3d !important;
            margin-bottom: 15px;
        }

        .reservation-list {
            display: grid;
            gap: 20px;
        }

        .reservation-card {
            background: #ffffff !important;
            color: #222222 !important;
            border-radius: 12px;
            border: 1px solid #dddddd;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .reservation-card-header {
            background: #092a3d !important;
            color: #ffffff !important;
            padding: 15px 20px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            gap: 15px;
        }

        .reservation-number {
            color: #ffffff !important;
            font-weight: bold;
            font-size: 17px;
        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 13px;
        }

        .status-pending {
            background: #fff3cd !important;
            color: #856404 !important;
        }

        .status-confirmed {
            background: #cfe2ff !important;
            color: #084298 !important;
        }

        .status-checked-in {
            background: #d1e7dd !important;
            color: #0f5132 !important;
        }

        .status-checked-out {
            background: #e2e3e5 !important;
            color: #41464b !important;
        }

        .status-cancelled {
            background: #f8d7da !important;
            color: #842029 !important;
        }

        .status-rejected {
            background: #f8d7da !important;
            color: #842029 !important;
        }


        /* =====================================================
           RESERVATION BODY
           ===================================================== */

        .reservation-card-body {
            padding: 20px;
            color: #222222 !important;
        }

        .room-section {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .room-photo {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
        }

        .no-room-photo {
            width: 100%;
            height: 150px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #eeeeee !important;
            color: #555555 !important;

            border-radius: 10px;
            text-align: center;
        }

        .room-details {
            color: #222222 !important;
        }

        .room-details h3 {
            margin-top: 0;
            color: #092a3d !important;
        }

        .room-details p {
            margin: 7px 0;
            color: #222222 !important;
        }

        .room-details strong {
            color: #092a3d !important;
        }


        /* =====================================================
           DATE / PRICE
           ===================================================== */

        .reservation-details {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 15px;
        }

        .detail-box {
            padding: 13px;
            background: #f8f9fa !important;
            color: #222222 !important;
            border-radius: 8px;
        }

        .detail-box strong {
            display: block;
            color: #092a3d !important;
            margin-bottom: 5px;
        }

        .total-price {
            font-size: 17px;
            font-weight: bold;
            color: #092a3d !important;
        }


        /* =====================================================
           ACTIONS
           ===================================================== */

        .reservation-actions {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #dddddd;

            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-button {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none !important;
            font-weight: bold;
            font-size: 14px;
        }

        .view-button {
            background: #198754 !important;
            color: #ffffff !important;
        }

        .view-button:hover {
            background: #146c43 !important;
            color: #ffffff !important;
        }

        .home-button {
            background: #092a3d !important;
            color: #ffffff !important;
        }

        .home-button:hover {
            background: #061d2a !important;
            color: #ffffff !important;
        }

        .room-button {
            background: #0d6efd !important;
            color: #ffffff !important;
        }

        .room-button:hover {
            background: #0a58ca !important;
            color: #ffffff !important;
        }

        .reservation-actions span.action-button {
            color: #856404 !important;
        }

        .reservation-actions span[style*="f8d7da"] {
            color: #842029 !important;
        }


        /* =====================================================
           EMPTY
           ===================================================== */

        .empty-card {
            background: #ffffff !important;
            color: #222222 !important;
            padding: 45px 25px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid #dddddd;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .empty-card h3 {
            color: #092a3d !important;
            margin-top: 0;
        }

        .empty-card p {
            color: #333333 !important;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        body > footer {
            background: #092a3d !important;
            color: #ffffff !important;
        }

        body > footer p {
            color: #ffffff !important;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 1000px) {

            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .reservation-details {
                grid-template-columns: repeat(2, 1fr);
            }

        }


        @media (max-width: 800px) {

            body > header {
                flex-direction: column !important;
                text-align: center;
            }

            body > header nav {
                flex-wrap: wrap;
                justify-content: center !important;
            }

        }


        @media (max-width: 700px) {

            main {
                padding: 20px 12px;
            }

            .guest-info {
                grid-template-columns: 1fr;
            }

            .room-section {
                grid-template-columns: 1fr;
            }

            .room-photo,
            .no-room-photo {
                height: 200px;
            }

            .reservation-card-header {
                flex-direction: column;
                align-items: flex-start;
            }

        }


        @media (max-width: 500px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .reservation-details {
                grid-template-columns: 1fr;
            }

            .action-button {
                width: 100%;
                text-align: center;
            }

        }

    </style>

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
        My Reservations
    </h2>


    <p class="welcome-message">

        Welcome,

        <strong>
            <?php
            echo htmlspecialchars(
                $guest["full_name"]
            );
            ?>
        </strong>.

        Here you can view all your reservations.

    </p>


    <!-- =====================================================
         GUEST INFORMATION
         ===================================================== -->

    <div class="guest-card">

        <h3>
            My Guest Information
        </h3>


        <div class="guest-info">


            <div class="guest-info-item">

                <strong>
                    Full Name
                </strong>

                <?php
                echo htmlspecialchars(
                    $guest["full_name"]
                );
                ?>

            </div>


            <div class="guest-info-item">

                <strong>
                    Email
                </strong>

                <?php
                echo htmlspecialchars(
                    $guest["email"]
                );
                ?>

            </div>


            <div class="guest-info-item">

                <strong>
                    Phone
                </strong>

                <?php
                echo htmlspecialchars(
                    $guest["phone"]
                );
                ?>

            </div>


        </div>

    </div>


    <?php if ($totalReservations > 0) { ?>


    <!-- =====================================================
         STATISTICS
         ===================================================== -->

    <div class="stats-grid">


        <div class="stat-card stat-total">

            <h3>
                <?php echo $totalReservations; ?>
            </h3>

            <p>
                Total
            </p>

        </div>


        <div class="stat-card stat-pending">

            <h3>
                <?php echo $pendingReservations; ?>
            </h3>

            <p>
                Pending
            </p>

        </div>


        <div class="stat-card stat-confirmed">

            <h3>
                <?php echo $confirmedReservations; ?>
            </h3>

            <p>
                Confirmed
            </p>

        </div>


        <div class="stat-card stat-checkedin">

            <h3>
                <?php echo $checkedInReservations; ?>
            </h3>

            <p>
                Checked-In
            </p>

        </div>


        <div class="stat-card stat-checkedout">

            <h3>
                <?php echo $checkedOutReservations; ?>
            </h3>

            <p>
                Checked-Out
            </p>

        </div>


        <div class="stat-card stat-cancelled">

            <h3>

                <?php
                echo
                    $cancelledReservations +
                    $rejectedReservations;
                ?>

            </h3>

            <p>
                Cancelled / Rejected
            </p>

        </div>


    </div>


    <!-- =====================================================
         RESERVATIONS
         ===================================================== -->

    <h2 class="section-title">
        Reservation History
    </h2>


    <div class="reservation-list">


        <?php foreach ($reservations as $row) { ?>


        <?php

        $statusClass = "status-pending";


        if ($row["status"] == "Confirmed") {

            $statusClass =
                "status-confirmed";

        } elseif ($row["status"] == "Checked-In") {

            $statusClass =
                "status-checked-in";

        } elseif ($row["status"] == "Checked-Out") {

            $statusClass =
                "status-checked-out";

        } elseif ($row["status"] == "Cancelled") {

            $statusClass =
                "status-cancelled";

        } elseif ($row["status"] == "Rejected") {

            $statusClass =
                "status-rejected";

        }


        $checkInDate =
            new DateTime(
                $row["check_in"]
            );

        $checkOutDate =
            new DateTime(
                $row["check_out"]
            );

        $reservationNights =
            $checkInDate->diff(
                $checkOutDate
            )->days;


        $roomName =
            !empty($row["room_name"])
            ? $row["room_name"]
            : "Standard Room";

        ?>


        <div class="reservation-card">


            <!-- CARD HEADER -->

            <div class="reservation-card-header">


                <span class="reservation-number">

                    Reservation #

                    <?php
                    echo htmlspecialchars(
                        $row["reservation_id"]
                    );
                    ?>

                </span>


                <span
                    class="status-badge <?php echo $statusClass; ?>"
                >

                    <?php
                    echo htmlspecialchars(
                        $row["status"]
                    );
                    ?>

                </span>


            </div>


            <!-- CARD BODY -->

            <div class="reservation-card-body">


                <!-- ROOM -->

                <div class="room-section">


                    <div>

                        <?php

                        if (
                            !empty($row["room_photo"]) &&
                            file_exists(
                                $row["room_photo"]
                            )
                        ) {

                        ?>

                            <img
                                src="<?php echo htmlspecialchars($row["room_photo"]); ?>"
                                alt="Room Photo"
                                class="room-photo"
                            >

                        <?php

                        } else {

                        ?>

                            <div class="no-room-photo">

                                No Room Photo

                            </div>

                        <?php

                        }

                        ?>

                    </div>


                    <div class="room-details">


                        <h3>

                            <?php
                            echo htmlspecialchars(
                                $roomName
                            );
                            ?>

                        </h3>


                        <p>

                            <strong>
                                Room Number:
                            </strong>

                            <?php
                            echo htmlspecialchars(
                                $row["room_number"]
                            );
                            ?>

                        </p>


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
                                $row["price_per_night"]
                            );
                            ?>

                            RWF

                        </p>


                    </div>


                </div>


                <!-- RESERVATION DETAILS -->

                <div class="reservation-details">


                    <div class="detail-box">

                        <strong>
                            Check-In
                        </strong>

                        <?php
                        echo htmlspecialchars(
                            $row["check_in"]
                        );
                        ?>

                    </div>


                    <div class="detail-box">

                        <strong>
                            Check-Out
                        </strong>

                        <?php
                        echo htmlspecialchars(
                            $row["check_out"]
                        );
                        ?>

                    </div>


                    <div class="detail-box">

                        <strong>
                            Nights
                        </strong>

                        <?php
                        echo $reservationNights;
                        ?>

                    </div>


                    <div class="detail-box">

                        <strong>
                            Total
                        </strong>

                        <span class="total-price">

                            <?php
                            echo number_format(
                                $row["total"]
                            );
                            ?>

                            RWF

                        </span>

                    </div>


                </div>


                <!-- ACTIONS -->

                <div class="reservation-actions">


                    <?php

                    if (
                        $row["status"] == "Confirmed" ||
                        $row["status"] == "Checked-In" ||
                        $row["status"] == "Checked-Out"
                    ) {

                    ?>

                        <a
                            href="reservation_document.php?id=<?php echo $row["reservation_id"]; ?>"
                            target="_blank"
                            class="action-button view-button"
                        >
                            View / Print Reservation
                        </a>

                    <?php

                    }

                    ?>


                    <?php

                    if ($row["status"] == "Pending") {

                    ?>

                        <span
                            class="action-button"
                            style="
                                background:#fff3cd !important;
                                color:#856404 !important;
                            "
                        >
                            Waiting for Confirmation
                        </span>

                    <?php

                    }

                    ?>


                    <?php

                    if (
                        $row["status"] == "Cancelled" ||
                        $row["status"] == "Rejected"
                    ) {

                    ?>

                        <span
                            class="action-button"
                            style="
                                background:#f8d7da !important;
                                color:#842029 !important;
                            "
                        >

                            <?php

                            if (
                                $row["status"] == "Cancelled"
                            ) {

                                echo "Reservation Cancelled";

                            } else {

                                echo "Reservation Rejected";

                            }

                            ?>

                        </span>

                    <?php

                    }

                    ?>


                    <a
                        href="rooms.php"
                        class="action-button room-button"
                    >
                        View Available Rooms
                    </a>


                </div>


            </div>

        </div>


        <?php } ?>


    </div>


    <?php } else { ?>


    <!-- =====================================================
         NO RESERVATIONS
         ===================================================== -->

    <div class="empty-card">

        <h3>
            You Have No Reservations Yet
        </h3>

        <p>
            You have not made any hotel reservations yet.
        </p>

        <p>
            Browse our available rooms and make your first reservation.
        </p>


        <a
            href="rooms.php"
            class="action-button room-button"
        >
            View Available Rooms
        </a>

    </div>


    <?php } ?>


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