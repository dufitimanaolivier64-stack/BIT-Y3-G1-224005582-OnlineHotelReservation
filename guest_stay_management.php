<?php

session_start();

/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}

$user_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if (!$user_id) {

    session_destroy();

    header("Location: login.html");
    exit();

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
        My Stay Information - Online Hotel Reservation System
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background: #f4f7f9;

            color: #222;

        }

        /* =====================================================
           HEADER
           ===================================================== */

        header {

            background: #092A3D;

            color: white;

            padding: 20px 40px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            flex-wrap: wrap;

            gap: 15px;

        }

        header h1 {

            margin: 0;

            font-size: 25px;

        }

        nav {

            display: flex;

            flex-wrap: wrap;

            gap: 10px;

        }

        nav a {

            color: white;

            text-decoration: none;

            padding: 9px 14px;

            border-radius: 6px;

            font-size: 14px;

            font-weight: bold;

        }

        nav a:hover {

            background: rgba(255, 255, 255, 0.15);

        }

        /* =====================================================
           MAIN
           ===================================================== */

        main {

            width: 92%;

            max-width: 1150px;

            margin: 40px auto;

        }

        .page-header {

            text-align: center;

            margin-bottom: 35px;

        }

        .page-header h2 {

            color: #092A3D;

            margin-bottom: 10px;

            font-size: 30px;

        }

        .page-header p {

            color: #555;

            line-height: 1.6;

            margin: 0 auto;

            max-width: 700px;

        }

        /* =====================================================
           STAY INFORMATION GRID
           ===================================================== */

        .stay-information {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 25px;

        }

        .stay-card {

            background: white;

            padding: 30px 25px;

            border-radius: 12px;

            text-align: center;

            box-shadow:
                0 4px 14px rgba(0, 0, 0, 0.10);

            border-top: 5px solid #092A3D;

            transition:
                transform 0.2s,
                box-shadow 0.2s;

        }

        .stay-card:hover {

            transform: translateY(-4px);

            box-shadow:
                0 7px 20px rgba(0, 0, 0, 0.14);

        }

        .stay-icon {

            width: 65px;

            height: 65px;

            margin: 0 auto 18px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 26px;

            font-weight: bold;

        }

        .reservation-icon {

            background: #cfe2ff;

            color: #0d6efd;

        }

        .history-icon {

            background: #e2d9f3;

            color: #6f42c1;

        }

        .stay-card h3 {

            margin: 0 0 12px;

            font-size: 22px;

            color: #092A3D;

        }

        .stay-card p {

            min-height: 70px;

            margin: 0 0 22px;

            line-height: 1.6;

            color: #555;

        }

        /* =====================================================
           BUTTON
           ===================================================== */

        .stay-button {

            display: block;

            width: 100%;

            padding: 13px 15px;

            border-radius: 7px;

            color: white;

            text-decoration: none;

            font-weight: bold;

            transition: 0.3s;

        }

        .reservation-button {

            background: #0d6efd;

        }

        .reservation-button:hover {

            background: #0a58ca;

        }

        .history-button {

            background: #6f42c1;

        }

        .history-button:hover {

            background: #59339d;

        }

        /* =====================================================
           SECURITY NOTICE
           ===================================================== */

        .security-notice {

            margin-top: 30px;

            background: #fff3cd;

            border-left: 5px solid #ffc107;

            padding: 22px 25px;

            border-radius: 10px;

            box-shadow:
                0 4px 12px rgba(0, 0, 0, 0.08);

        }

        .security-notice h3 {

            margin-top: 0;

            color: #856404;

        }

        .security-notice p {

            margin-bottom: 0;

            line-height: 1.7;

            color: #66512c;

        }

        /* =====================================================
           INFORMATION
           ===================================================== */

        .information {

            margin-top: 35px;

            background: white;

            padding: 25px;

            border-radius: 10px;

            box-shadow:
                0 4px 12px rgba(0, 0, 0, 0.08);

            border-left: 5px solid #092A3D;

        }

        .information h3 {

            margin-top: 0;

            color: #092A3D;

        }

        .information p {

            line-height: 1.7;

            color: #555;

            margin-bottom: 0;

        }

        /* =====================================================
           FOOTER
           ===================================================== */

        footer {

            margin-top: 50px;

            background: #092A3D;

            color: white;

            text-align: center;

        }

        .footer-bottom {

            padding: 18px;

        }

        .footer-bottom p {

            margin: 0;

            font-size: 14px;

        }

        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 700px) {

            header {

                padding: 18px 20px;

                justify-content: center;

                text-align: center;

            }

            header h1 {

                width: 100%;

            }

            nav {

                justify-content: center;

            }

            main {

                width: 94%;

                margin: 30px auto;

            }

            .page-header h2 {

                font-size: 25px;

            }

            .stay-information {

                grid-template-columns: 1fr;

                gap: 18px;

            }

            .stay-card {

                padding: 25px 20px;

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

</header>


<!-- =========================================================
     MAIN CONTENT
     ========================================================= -->

<main>


    <!-- =====================================================
         PAGE HEADER
         ===================================================== -->

    <div class="page-header">

        <h2>
            My Stay Information
        </h2>

        <p>

            View information about your hotel reservation,
            current stay, and previous completed stays.

            Check-in and check-out are handled by the
            hotel administrator.

        </p>

    </div>


    <!-- =====================================================
         STAY INFORMATION OPTIONS
         ===================================================== -->

    <section class="stay-information">


        <!-- =================================================
             MY RESERVATIONS
             ================================================= -->

        <div class="stay-card">

            <div class="stay-icon reservation-icon">

                R

            </div>

            <h3>
                My Reservations
            </h3>

            <p>

                View your reservation details, reservation
                status, room information, check-in date,
                check-out date, and total cost.

            </p>

            <a
                href="my_reservations.php"
                class="stay-button reservation-button"
            >

                VIEW MY RESERVATIONS

            </a>

        </div>


        <!-- =================================================
             STAY HISTORY
             ================================================= -->

        <div class="stay-card">

            <div class="stay-icon history-icon">

                H

            </div>

            <h3>
                Stay History
            </h3>

            <p>

                View your previous and completed hotel
                stay records for future reference.

            </p>

            <a
                href="guest_stay_history.php"
                class="stay-button history-button"
            >

                VIEW STAY HISTORY

            </a>

        </div>


    </section>


    <!-- =====================================================
         SECURITY NOTICE
         ===================================================== -->

    <section class="security-notice">

        <h3>
            Check-In and Check-Out
        </h3>

        <p>

            For security and proper hotel administration,
            guests cannot perform check-in or check-out
            themselves. Hotel administrators are responsible
            for confirming guest arrival and completing
            guest check-out.

        </p>

    </section>


    <!-- =====================================================
         INFORMATION
         ===================================================== -->

    <section class="information">

        <h3>
            About My Stay
        </h3>

        <p>

            Your stay information section allows you to
            view your reservations and previous stay records.
            Once your reservation is confirmed, the hotel
            administrator will perform your check-in when
            you arrive. The administrator will also perform
            your check-out when your stay is completed.

        </p>

    </section>


</main>


<!-- =========================================================
     FOOTER
     ========================================================= -->

<footer>

    <div class="footer-bottom">

        <p>

            © 2026 Online Hotel Reservation System

        </p>

    </div>

</footer>


</body>

</html>