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

$user_id = (int) $_SESSION["user_id"];


/* =========================================================
   GET LOGGED-IN GUEST
   ========================================================= */

$sql = "SELECT
            guest_id,
            full_name,
            email,
            phone
        FROM guests
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error: " . $conn->error);

}

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    die("Guest account not found.");

}

$guest = $result->fetch_assoc();

$guest_id = (int) $guest["guest_id"];


/* =========================================================
   GET GUEST STAY HISTORY
   ========================================================= */

$sql = "SELECT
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

        AND reservations.status IN (
            'Checked-In',
            'Checked-Out'
        )

        ORDER BY reservations.reservation_id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error: " . $conn->error);

}

$stmt->bind_param(
    "i",
    $guest_id
);

$stmt->execute();

$history = $stmt->get_result();


/* =========================================================
   STORE HISTORY
   ========================================================= */

$stays = [];

while ($row = $history->fetch_assoc()) {

    $stays[] = $row;

}


/* =========================================================
   COUNT STAYS
   ========================================================= */

$totalStays = count($stays);

$currentStays = 0;

$completedStays = 0;

foreach ($stays as $stay) {

    if ($stay["status"] === "Checked-In") {

        $currentStays++;

    }

    if ($stay["status"] === "Checked-Out") {

        $completedStays++;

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
        My Stay History - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }


        html,
        body {
            min-height: 100%;
        }


        body {

            min-height: 100vh;

            margin: 0;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background: #f4f7f9;

            color: #092A3D;

            display: flex;

            flex-direction: column;

        }


        /* =====================================================
           HEADER
           ===================================================== */

        body > header {

            background: #092A3D !important;

            color: #ffffff !important;

            display: flex !important;

            justify-content: space-between !important;

            align-items: center !important;

            padding: 18px 40px !important;

            gap: 20px;

            text-align: left !important;

        }


        body > header h1 {

            margin: 0 !important;

            color: #ffffff !important;

            font-size: 28px;

            text-align: left !important;

            white-space: nowrap;

        }


        body > header nav {

            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            gap: 20px !important;

            flex-wrap: wrap;

        }


        body > header nav a {

            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            font-weight: bold;

            padding: 0 !important;

            border-radius: 0 !important;

            white-space: nowrap;

        }


        body > header nav a:hover {

            color: #198754 !important;

            text-decoration: none !important;

            background: transparent !important;

        }


        main {

            width: 94%;

            max-width: 1200px;

            margin: 35px auto;

            flex: 1;

        }


        .page-title {

            text-align: center;

            margin-bottom: 10px;

        }


        .page-description {

            text-align: center;

            margin-bottom: 30px;

            color: #555;

        }


        /* =====================================================
           GUEST INFORMATION
           ===================================================== */

        .guest-card {

            background: white;

            padding: 20px;

            border-radius: 12px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 12px rgba(0, 0, 0, 0.08);

        }


        .guest-card h3 {

            margin-top: 0;

        }


        .guest-details {

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(200px, 1fr));

            gap: 15px;

        }


        .guest-detail {

            background: #f7f9fa;

            padding: 12px;

            border-radius: 8px;

        }


        .guest-detail strong {

            display: block;

            margin-bottom: 5px;

        }


        /* =====================================================
           STAT CARDS
           ===================================================== */

        .stats {

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));

            gap: 18px;

            margin-bottom: 30px;

        }


        .stat-card {

            background: white;

            padding: 20px;

            border-radius: 12px;

            text-align: center;

            box-shadow:
                0 4px 12px rgba(0, 0, 0, 0.08);

        }


        .stat-card h3 {

            margin: 0 0 8px;

            font-size: 16px;

        }


        .stat-number {

            font-size: 28px;

            font-weight: bold;

        }


        /* =====================================================
           STAY CARDS
           ===================================================== */

        .stay-list {

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(320px, 1fr));

            gap: 25px;

        }


        .stay-card {

            background: white;

            border-radius: 12px;

            overflow: hidden;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08);

        }


        .room-photo {

            width: 100%;

            height: 210px;

            object-fit: cover;

            display: block;

        }


        .no-photo {

            height: 210px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #e9eef1;

            color: #666;

            font-weight: bold;

        }


        .stay-content {

            padding: 20px;

        }


        .stay-content h3 {

            margin-top: 0;

            margin-bottom: 8px;

        }


        .room-number {

            color: #666;

            margin-bottom: 15px;

        }


        .stay-details {

            margin-top: 15px;

        }


        .detail-row {

            display: flex;

            justify-content: space-between;

            gap: 15px;

            padding: 9px 0;

            border-bottom: 1px solid #eee;

        }


        .detail-row strong {

            color: #092A3D;

        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status {

            display: inline-block;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: bold;

        }


        .status-checked-in {

            background: #d1ecf1;

            color: #0c5460;

        }


        .status-checked-out {

            background: #d4edda;

            color: #155724;

        }


        /* =====================================================
           ACTION BUTTONS
           ===================================================== */

        .actions {

            display: flex;

            gap: 10px;

            flex-wrap: wrap;

            margin-top: 20px;

        }


        .button {

            display: inline-block;

            padding: 10px 15px;

            border-radius: 6px;

            text-decoration: none;

            font-weight: bold;

            background: #092A3D;

            color: white;

        }


        .button:hover {

            opacity: 0.9;

        }


        /* =====================================================
           EMPTY STATE
           ===================================================== */

        .empty-state {

            background: white;

            padding: 40px 20px;

            text-align: center;

            border-radius: 12px;

            box-shadow:
                0 4px 12px rgba(0, 0, 0, 0.08);

        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {

            margin-top: auto;

            background: #092A3D;

            color: white;

            text-align: center;

            padding: 20px;

        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 800px) {

            body > header {

                flex-direction: column !important;

                justify-content: center !important;

                text-align: center !important;

                padding: 18px 20px !important;

            }


            body > header h1 {

                width: 100%;

                font-size: 24px;

                text-align: center !important;

                white-space: normal;

            }


            body > header nav {

                width: 100%;

                justify-content: center !important;

                gap: 15px !important;

            }

        }


        @media (max-width: 600px) {

            main {

                width: 94%;

                margin: 25px auto;

            }


            .stay-list {

                grid-template-columns: 1fr;

            }


            .detail-row {

                flex-direction: column;

                gap: 4px;

            }

        }

    </style>

</head>


<body class="guest-page">


<header>

    <h1>
        Online Hotel Reservation System
    </h1>

    <nav>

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

        <a href="guest_stay_management.php">
            MY STAY
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>


    <h2 class="page-title">
        My Stay History
    </h2>


    <p class="page-description">

        View your current and completed hotel stays.

    </p>


    <!-- =====================================================
         GUEST INFORMATION
         ===================================================== -->

    <div class="guest-card">

        <h3>
            Guest Information
        </h3>


        <div class="guest-details">


            <div class="guest-detail">

                <strong>
                    Full Name
                </strong>

                <?php
                echo htmlspecialchars(
                    $guest["full_name"]
                );
                ?>

            </div>


            <div class="guest-detail">

                <strong>
                    Email
                </strong>

                <?php
                echo htmlspecialchars(
                    $guest["email"]
                );
                ?>

            </div>


            <div class="guest-detail">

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


    <!-- =====================================================
         STATISTICS
         ===================================================== -->

    <div class="stats">


        <div class="stat-card">

            <h3>
                Total Stays
            </h3>

            <div class="stat-number">

                <?php
                echo $totalStays;
                ?>

            </div>

        </div>


        <div class="stat-card">

            <h3>
                Current Stay
            </h3>

            <div class="stat-number">

                <?php
                echo $currentStays;
                ?>

            </div>

        </div>


        <div class="stat-card">

            <h3>
                Completed Stays
            </h3>

            <div class="stat-number">

                <?php
                echo $completedStays;
                ?>

            </div>

        </div>


    </div>


    <!-- =====================================================
         STAY HISTORY
         ===================================================== -->

    <?php if ($totalStays > 0): ?>


        <div class="stay-list">


            <?php foreach ($stays as $stay): ?>


                <div class="stay-card">


                    <?php

                    $roomPhoto = $stay["room_photo"];

                    if (
                        !empty($roomPhoto)
                        && file_exists($roomPhoto)
                    ):

                    ?>

                        <img
                            src="<?php
                            echo htmlspecialchars(
                                $roomPhoto
                            );
                            ?>"
                            alt="Room Photo"
                            class="room-photo"
                        >

                    <?php else: ?>

                        <div class="no-photo">

                            No Photo Available

                        </div>

                    <?php endif; ?>


                    <div class="stay-content">


                        <h3>

                            <?php

                            if (
                                !empty(
                                    $stay["room_name"]
                                )
                            ) {

                                echo htmlspecialchars(
                                    $stay["room_name"]
                                );

                            } else {

                                echo "Hotel Room";

                            }

                            ?>

                        </h3>


                        <div class="room-number">

                            Room Number:

                            <strong>

                                <?php
                                echo htmlspecialchars(
                                    $stay["room_number"]
                                );
                                ?>

                            </strong>

                        </div>


                        <?php

                        if (
                            $stay["status"]
                            === "Checked-In"
                        ):

                        ?>

                            <span
                                class="status status-checked-in"
                            >
                                Checked-In
                            </span>

                        <?php else: ?>

                            <span
                                class="status status-checked-out"
                            >
                                Checked-Out
                            </span>

                        <?php endif; ?>


                        <div class="stay-details">


                            <div class="detail-row">

                                <strong>
                                    Reservation ID
                                </strong>

                                <span>

                                    <?php
                                    echo htmlspecialchars(
                                        $stay[
                                            "reservation_id"
                                        ]
                                    );
                                    ?>

                                </span>

                            </div>


                            <div class="detail-row">

                                <strong>
                                    Room Type
                                </strong>

                                <span>

                                    <?php
                                    echo htmlspecialchars(
                                        $stay["type"]
                                    );
                                    ?>

                                </span>

                            </div>


                            <div class="detail-row">

                                <strong>
                                    Check-In
                                </strong>

                                <span>

                                    <?php
                                    echo htmlspecialchars(
                                        $stay["check_in"]
                                    );
                                    ?>

                                </span>

                            </div>


                            <div class="detail-row">

                                <strong>
                                    Check-Out
                                </strong>

                                <span>

                                    <?php
                                    echo htmlspecialchars(
                                        $stay["check_out"]
                                    );
                                    ?>

                                </span>

                            </div>


                            <div class="detail-row">

                                <strong>
                                    Total
                                </strong>

                                <span>

                                    <?php
                                    echo number_format(
                                        (float)
                                        $stay["total"],
                                        2
                                    );
                                    ?>

                                    RWF

                                </span>

                            </div>


                        </div>


                        <div class="actions">


                            <a
                                href="reservation_document.php?id=<?php
                                echo (int)
                                    $stay["reservation_id"];
                                ?>"
                                target="_blank"
                                class="button"
                            >
                                VIEW / PRINT DOCUMENT
                            </a>


                        </div>


                    </div>


                </div>


            <?php endforeach; ?>


        </div>


    <?php else: ?>


        <div class="empty-state">

            <h3>
                No Stay History Yet
            </h3>

            <p>

                You do not have any current or completed
                hotel stays yet.

            </p>


            <div class="actions"
                 style="justify-content: center;">

                <a
                    href="rooms.php"
                    class="button"
                >
                    VIEW AVAILABLE ROOMS
                </a>


                <a
                    href="guest_stay_management.php"
                    class="button"
                >
                    MY STAY MANAGEMENT
                </a>

            </div>

        </div>


    <?php endif; ?>


    <div
        class="actions"
        style="justify-content: center; margin-top: 30px;"
    >

        <a
            href="guest_stay_management.php"
            class="button"
        >
            BACK TO MY STAY MANAGEMENT
        </a>

        <a
            href="my_reservations.php"
            class="button"
        >
            MY RESERVATIONS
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