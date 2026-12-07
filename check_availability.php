<?php

session_start();

include "db_connect.php";


/* =========================================================
   CHECK REQUEST
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] != "POST") {

    header("Location: availability.php");
    exit();

}


/* =========================================================
   GET DATES
   ========================================================= */

$checkIn = $_POST["check_in"] ?? "";
$checkOut = $_POST["check_out"] ?? "";


/* =========================================================
   VALIDATE DATES
   ========================================================= */

if (empty($checkIn) || empty($checkOut)) {

    $errorMessage = "Please select both check-in and check-out dates.";

    $result = null;

} elseif ($checkOut <= $checkIn) {

    $errorMessage = "Check-out date must be after check-in date.";

    $result = null;

} else {

    $errorMessage = "";

    /* =====================================================
       FIND ROOMS THAT ARE NOT ALREADY RESERVED
       ===================================================== */

    $sql = "
        SELECT
            room_id,
            room_number,
            type,
            price_per_night

        FROM rooms

        WHERE room_id NOT IN (

            SELECT room_id

            FROM reservations

            WHERE check_in < ?

            AND check_out > ?

            AND status IN (
                'Pending',
                'Confirmed'
            )

        )

        AND status = 'Available'

        ORDER BY room_id
    ";


    $stmt = $conn->prepare($sql);


    if (!$stmt) {

        die("Unable to check room availability.");

    }


    $stmt->bind_param(
        "ss",
        $checkOut,
        $checkIn
    );


    $stmt->execute();


    $result = $stmt->get_result();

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
        Available Rooms - Online Hotel Reservation System
    </title>


    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =================================================
           PAGE
           ================================================= */

        * {
            box-sizing: border-box;
        }


        html,
        body {

            margin: 0 !important;

            padding: 0 !important;

            min-height: 100%;

        }


        body {

            background-color: #f4f7fb !important;

            color: #333 !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

        }


        /* =================================================
           HEADER
           ================================================= */

        body > header {

            background-color: #092A3D !important;

            color: #ffffff !important;

            padding: 18px 30px !important;

            display: flex !important;

            align-items: center !important;

            justify-content: space-between !important;

            gap: 25px !important;

            box-shadow:
                0 3px 10px
                rgba(0, 0, 0, 0.15) !important;

            position: sticky !important;

            top: 0 !important;

            z-index: 9999 !important;

        }


        body > header h1 {

            margin: 0 !important;

            padding: 0 !important;

            color: #ffffff !important;

            font-size: 25px !important;

            font-weight: bold !important;

            white-space: nowrap;

        }


        body > header nav {

            margin: 0 !important;

            padding: 0 !important;

            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            flex-wrap: wrap !important;

            gap: 5px !important;

        }


        body > header nav a {

            display: inline-block !important;

            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            font-size: 13px !important;

            font-weight: bold !important;

            padding: 10px 12px !important;

            border-radius: 5px !important;

            transition: 0.3s !important;

        }


        body > header nav a:hover {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        /* =================================================
           ACTIVE AVAILABILITY LINK
           ================================================= */

        body > header nav a[href="availability.php"] {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        body > header nav a[href="availability.php"]:hover {

            background-color: #157347 !important;

        }


        /* =================================================
           MAIN
           ================================================= */

        main {

            width: 95% !important;

            max-width: 1250px !important;

            margin: 40px auto !important;

            min-height: 600px;

        }


        /* =================================================
           PAGE TITLE
           ================================================= */

        .page-title {

            color: #092A3D !important;

            text-align: center !important;

            margin: 0 0 10px 0 !important;

            font-size: 29px !important;

        }


        .page-description {

            text-align: center !important;

            color: #555 !important;

            font-size: 16px !important;

            margin: 0 0 30px 0 !important;

        }


        /* =================================================
           SEARCH SUMMARY
           ================================================= */

        .search-summary {

            background-color: #ffffff !important;

            max-width: 800px !important;

            margin: 0 auto 30px auto !important;

            padding: 22px 25px !important;

            border-radius: 10px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            border-left: 5px solid #198754 !important;

            text-align: center !important;

        }


        .search-summary p {

            display: inline-block !important;

            margin: 5px 20px !important;

            color: #333 !important;

            font-size: 15px !important;

        }


        .search-summary strong {

            color: #092A3D !important;

        }


        /* =================================================
           RESULTS CARD
           ================================================= */

        .results-card {

            background-color: #ffffff !important;

            width: 100% !important;

            padding: 30px !important;

            border-radius: 12px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            margin-bottom: 40px !important;

        }


        .results-card h3 {

            color: #092A3D !important;

            text-align: center !important;

            margin-top: 0 !important;

            margin-bottom: 25px !important;

            font-size: 22px !important;

        }


        /* =================================================
           TABLE WRAPPER
           ================================================= */

        .table-wrapper {

            width: 100% !important;

            overflow-x: auto !important;

        }


        /* =================================================
           RESULTS TABLE
           ================================================= */

        .availability-table {

            width: 100% !important;

            border-collapse: collapse !important;

            min-width: 700px !important;

        }


        .availability-table th {

            background-color: #092A3D !important;

            color: #ffffff !important;

            padding: 14px 12px !important;

            text-align: left !important;

            font-size: 14px !important;

            border: 1px solid #092A3D !important;

        }


        .availability-table td {

            padding: 14px 12px !important;

            border: 1px solid #dfe4e8 !important;

            color: #333 !important;

            font-size: 14px !important;

            background-color: #ffffff !important;

        }


        .availability-table tbody tr:hover td {

            background-color: #f4f7fb !important;

        }


        /* =================================================
           PRICE
           ================================================= */

        .room-price {

            font-weight: bold !important;

            color: #092A3D !important;

        }


        /* =================================================
           BOOK BUTTON
           ================================================= */

        .book-button {

            display: inline-block !important;

            background-color: #198754 !important;

            color: #ffffff !important;

            text-decoration: none !important;

            padding: 9px 16px !important;

            border-radius: 6px !important;

            font-size: 13px !important;

            font-weight: bold !important;

            transition: 0.3s !important;

            white-space: nowrap !important;

        }


        .book-button:hover {

            background-color: #157347 !important;

            color: #ffffff !important;

        }


        /* =================================================
           NO ROOMS
           ================================================= */

        .no-rooms {

            text-align: center !important;

            padding: 35px 20px !important;

        }


        .no-rooms h3 {

            color: #092A3D !important;

            margin-bottom: 10px !important;

        }


        .no-rooms p {

            color: #666 !important;

            margin-bottom: 20px !important;

        }


        /* =================================================
           BACK BUTTON
           ================================================= */

        .back-button {

            display: inline-block !important;

            background-color: #092A3D !important;

            color: #ffffff !important;

            text-decoration: none !important;

            padding: 10px 20px !important;

            border-radius: 6px !important;

            font-size: 14px !important;

            font-weight: bold !important;

            transition: 0.3s !important;

        }


        .back-button:hover {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        /* =================================================
           ERROR MESSAGE
           ================================================= */

        .error-card {

            max-width: 750px !important;

            margin: 30px auto !important;

            background-color: #ffffff !important;

            padding: 35px !important;

            text-align: center !important;

            border-radius: 10px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            border-top: 5px solid #dc3545 !important;

        }


        .error-card h3 {

            color: #dc3545 !important;

            margin-top: 0 !important;

        }


        .error-card p {

            color: #555 !important;

        }


        /* =================================================
           FOOTER
           ================================================= */

        body > footer {

            background-color: #092A3D !important;

            color: #ffffff !important;

            text-align: center !important;

            padding: 25px 15px !important;

            margin-top: 40px !important;

        }


        body > footer .footer-bottom {

            margin: 0 !important;

            color: #ffffff !important;

            font-size: 14px !important;

        }


        /* =================================================
           TABLET
           ================================================= */

        @media (max-width: 900px) {

            body > header {

                flex-direction: column !important;

                text-align: center !important;

                padding: 18px 20px !important;

            }


            body > header h1 {

                white-space: normal !important;

                font-size: 23px !important;

            }


            body > header nav {

                justify-content: center !important;

            }

        }


        /* =================================================
           MOBILE
           ================================================= */

        @media (max-width: 650px) {

            body > header {

                padding: 18px 15px !important;

            }


            body > header h1 {

                font-size: 20px !important;

            }


            body > header nav {

                width: 100% !important;

                justify-content: center !important;

            }


            body > header nav a {

                font-size: 11px !important;

                padding: 8px 8px !important;

            }


            main {

                width: 94% !important;

                margin: 25px auto !important;

            }


            .page-title {

                font-size: 24px !important;

            }


            .page-description {

                font-size: 14px !important;

            }


            .search-summary {

                padding: 18px !important;

            }


            .search-summary p {

                display: block !important;

                margin: 8px 0 !important;

            }


            .results-card {

                padding: 20px 15px !important;

            }


            .book-button {

                width: 100% !important;

                text-align: center !important;

            }

        }


        /* =================================================
           VERY SMALL MOBILE
           ================================================= */

        @media (max-width: 420px) {

            body > header nav a {

                font-size: 10px !important;

                padding: 7px 6px !important;

            }


            .page-title {

                font-size: 22px !important;

            }

        }

    </style>

</head>


<body class="guest-page">


<!-- =====================================================
     HEADER
     ===================================================== -->

<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>


        <?php if (isset($_SESSION["user_id"])): ?>

            <a href="dashboard.html">
                DASHBOARD
            </a>

        <?php endif; ?>


        <a href="index.php">
            HOME
        </a>


        <a href="rooms.php">
            ROOMS
        </a>


        <a href="availability.php">
            AVAILABILITY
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


        <?php if (isset($_SESSION["user_id"])): ?>

            <a href="logout.php">
                LOGOUT
            </a>

        <?php else: ?>

            <a href="login.html">
                LOGIN
            </a>


            <a href="register.html">
                REGISTER
            </a>

        <?php endif; ?>


    </nav>

</header>


<!-- =====================================================
     MAIN
     ===================================================== -->

<main>


    <h2 class="page-title">
        Available Rooms
    </h2>


    <p class="page-description">

        Rooms available for your selected dates.

    </p>


    <?php if (!empty($errorMessage)): ?>


        <!-- =============================================
             ERROR
             ============================================= -->

        <div class="error-card">


            <h3>
                Invalid Dates
            </h3>


            <p>

                <?php

                echo htmlspecialchars(
                    $errorMessage,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <a
                href="availability.php"
                class="back-button"
            >

                SEARCH AGAIN

            </a>


        </div>


    <?php else: ?>


        <!-- =============================================
             SEARCH SUMMARY
             ============================================= -->

        <div class="search-summary">


            <p>

                <strong>
                    Check-In:
                </strong>

                <?php

                echo htmlspecialchars(
                    $checkIn,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


            <p>

                <strong>
                    Check-Out:
                </strong>

                <?php

                echo htmlspecialchars(
                    $checkOut,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </p>


        </div>


        <!-- =============================================
             RESULTS
             ============================================= -->

        <div class="results-card">


            <?php if ($result && $result->num_rows > 0): ?>


                <h3>
                    Rooms Available for Your Stay
                </h3>


                <div class="table-wrapper">


                    <table class="availability-table">


                        <thead>

                            <tr>

                                <th>
                                    Room Number
                                </th>

                                <th>
                                    Room Type
                                </th>

                                <th>
                                    Price Per Night
                                </th>

                                <th>
                                    Action
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php while ($row = $result->fetch_assoc()): ?>


                                <tr>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $row["room_number"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $row["type"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );

                                        ?>

                                    </td>


                                    <td class="room-price">

                                        <?php

                                        echo number_format(
                                            $row["price_per_night"]
                                        );

                                        ?>

                                        RWF

                                    </td>


                                    <td>


                                        <a
                                            href="reservation.html?room_id=<?php
                                            echo urlencode(
                                                $row["room_id"]
                                            );
                                            ?>&check_in=<?php
                                            echo urlencode(
                                                $checkIn
                                            );
                                            ?>&check_out=<?php
                                            echo urlencode(
                                                $checkOut
                                            );
                                            ?>"
                                            class="book-button"
                                        >

                                            Book This Room

                                        </a>


                                    </td>


                                </tr>


                            <?php endwhile; ?>


                        </tbody>


                    </table>


                </div>


            <?php else: ?>


                <!-- =====================================
                     NO ROOMS AVAILABLE
                     ===================================== -->

                <div class="no-rooms">


                    <h3>
                        No Rooms Available
                    </h3>


                    <p>

                        Sorry, there are no available rooms
                        for the selected dates.

                    </p>


                    <a
                        href="availability.php"
                        class="back-button"
                    >

                        SEARCH OTHER DATES

                    </a>


                </div>


            <?php endif; ?>


        </div>


    <?php endif; ?>


</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <p class="footer-bottom">

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


<script src="js/script.js"></script>


</body>

</html>