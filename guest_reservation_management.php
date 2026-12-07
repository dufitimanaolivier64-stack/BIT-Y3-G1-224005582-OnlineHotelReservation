<?php

session_start();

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
        Reservation Management - Online Hotel Reservation System
    </title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =====================================================
           GLOBAL
           ===================================================== */

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
        }

        body {

            margin: 0;

            min-height: 100vh;

            display: flex;

            flex-direction: column;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background: #f4f6f8;

            color: #092A3D;

            overflow-x: hidden;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {

            flex: 1;

            width: 92%;

            max-width: 1100px;

            margin: 35px auto;

            padding: 0;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        header {

            width: 100%;

            background: #092A3D;

            color: white;

            padding: 18px 40px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            flex-wrap: wrap;

            gap: 15px;

            box-shadow:
                0 3px 10px rgba(0, 0, 0, 0.15);
        }


        header h1 {

            margin: 0;

            padding: 0;

            font-size: 26px;

            line-height: 1.3;

            overflow-wrap: break-word;
        }


        /* =====================================================
           NAVIGATION
           ===================================================== */

        nav {

            display: flex;

            gap: 6px;

            flex-wrap: wrap;

            align-items: center;

            justify-content: flex-end;
        }


        nav a {

            color: white;

            text-decoration: none;

            padding: 9px 12px;

            border-radius: 6px;

            font-size: 13px;

            font-weight: bold;

            line-height: 1.2;

            transition: 0.3s;
        }


        nav a:hover {

            background: white;

            color: #092A3D;
        }


        /* =====================================================
           PAGE TITLE
           ===================================================== */

        .page-heading {

            width: 100%;

            background: white;

            padding: 30px;

            text-align: center;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.10);

            border-top: 5px solid #092A3D;

            margin-bottom: 30px;

            overflow: hidden;
        }


        .page-heading h2 {

            margin: 0 0 10px;

            font-size: 30px;

            line-height: 1.3;

            color: #092A3D;

            overflow-wrap: break-word;
        }


        .page-heading p {

            margin: 0;

            color: #555;

            line-height: 1.6;

            overflow-wrap: break-word;
        }


        /* =====================================================
           MANAGEMENT GRID
           ===================================================== */

        .reservation-management {

            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;

            align-items: start;

            justify-items: stretch;
        }


        /* =====================================================
           MANAGEMENT CARD
           ===================================================== */

        .management-card {

            width: 100%;

            min-width: 0;

            height: auto;

            min-height: 0;

            background: white;

            padding: 24px;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.10);

            border-left: 5px solid #092A3D;

            display: flex;

            flex-direction: column;

            justify-content: flex-start;

            overflow: hidden;

            overflow-wrap: break-word;

            word-wrap: break-word;
        }


        /* =====================================================
           CARD CONTENT
           ===================================================== */

        .management-card > div {

            width: 100%;

            min-width: 0;
        }


        .management-card h3 {

            margin: 0 0 10px;

            padding: 0;

            font-size: 21px;

            line-height: 1.35;

            color: #092A3D;

            overflow-wrap: break-word;

            word-wrap: break-word;
        }


        .management-card p {

            margin: 0 0 18px;

            padding: 0;

            color: #555;

            line-height: 1.6;

            font-size: 15px;

            overflow-wrap: break-word;

            word-wrap: break-word;

            white-space: normal;
        }


        /* =====================================================
           BUTTONS
           ===================================================== */

        .management-button {

            display: inline-block;

            align-self: flex-start;

            max-width: 100%;

            padding: 11px 18px;

            margin: 0;

            text-decoration: none;

            color: white;

            border-radius: 6px;

            font-weight: bold;

            text-align: center;

            line-height: 1.3;

            font-size: 14px;

            overflow-wrap: break-word;

            word-wrap: break-word;

            white-space: normal;

            transition: 0.3s;
        }


        .management-button:hover {

            transform: translateY(-2px);

            opacity: 0.9;
        }


        .make-button {

            background: #0d6efd;
        }


        .view-button {

            background: #198754;
        }


        .cancel-button {

            background: #dc3545;
        }


        .delete-button {

            background: #6f42c1;
        }


        /* =====================================================
           INFORMATION
           ===================================================== */

        .information-box {

            width: 100%;

            margin-top: 30px;

            background: white;

            padding: 25px;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.10);

            overflow: hidden;
        }


        .information-box h3 {

            margin: 0 0 12px;

            color: #092A3D;

            font-size: 21px;

            line-height: 1.3;
        }


        .information-box p {

            margin: 0;

            color: #555;

            line-height: 1.7;

            overflow-wrap: break-word;

            word-wrap: break-word;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {

            width: 100%;

            background: #092A3D;

            color: white;

            text-align: center;

            padding: 22px;

            margin-top: 40px;
        }


        footer p {

            margin: 0;

            font-size: 14px;
        }


        /* =====================================================
           LARGE TABLET
           ===================================================== */

        @media (max-width: 1000px) {

            header {

                padding: 20px 25px;
            }

            .reservation-management {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

        }


        /* =====================================================
           TABLET
           ===================================================== */

        @media (max-width: 850px) {

            header {

                justify-content: center;

                text-align: center;
            }


            header h1 {

                width: 100%;

                font-size: 24px;
            }


            nav {

                width: 100%;

                justify-content: center;
            }


            .reservation-management {

                grid-template-columns: 1fr;

                gap: 18px;
            }

        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 700px) {

            main {

                width: 94%;

                margin: 25px auto;
            }


            header {

                padding: 18px 15px;
            }


            header h1 {

                font-size: 21px;
            }


            nav {

                gap: 4px;
            }


            nav a {

                padding: 8px 9px;

                font-size: 11px;
            }


            .page-heading {

                padding: 25px 18px;
            }


            .page-heading h2 {

                font-size: 25px;
            }


            .page-heading p {

                font-size: 14px;
            }


            .reservation-management {

                grid-template-columns: 1fr;

                gap: 15px;
            }


            .management-card {

                padding: 20px;

                min-height: 0;

                height: auto;
            }


            .management-card h3 {

                font-size: 19px;
            }


            .management-card p {

                font-size: 14px;

                line-height: 1.55;
            }


            .management-button {

                width: 100%;

                display: block;
            }


            .information-box {

                padding: 22px;
            }

        }


        /* =====================================================
           VERY SMALL MOBILE
           ===================================================== */

        @media (max-width: 450px) {

            main {

                width: 95%;
            }


            header h1 {

                font-size: 19px;
            }


            nav a {

                font-size: 10px;

                padding: 7px;
            }


            .page-heading {

                padding: 20px 15px;
            }


            .page-heading h2 {

                font-size: 22px;
            }


            .management-card {

                padding: 18px;
            }


            .management-card h3 {

                font-size: 18px;
            }


            .management-card p {

                font-size: 14px;
            }


            .information-box {

                padding: 18px;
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
     MAIN
     ========================================================= -->

<main>


    <!-- =====================================================
         PAGE HEADING
         ===================================================== -->

    <section class="page-heading">

        <h2>

            Reservation Management

        </h2>


        <p>

            Manage your hotel reservations from one place.
            You can create a new reservation, view your bookings,
            cancel eligible reservations, or access reservation
            history.

        </p>

    </section>


    <!-- =====================================================
         MANAGEMENT CARDS
         ===================================================== -->

    <section class="reservation-management">


        <!-- =================================================
             MAKE RESERVATION
             ================================================= -->

        <div class="management-card">

            <div>

                <h3>

                    Make a Reservation

                </h3>


                <p>

                    Browse available hotel rooms, view room
                    information and photos, and make a new
                    reservation for your preferred dates.

                </p>

            </div>


            <a
                href="rooms.php"
                class="management-button make-button"
            >

                Make Reservation

            </a>

        </div>


        <!-- =================================================
             VIEW RESERVATIONS
             ================================================= -->

        <div class="management-card">

            <div>

                <h3>

                    View My Reservations

                </h3>


                <p>

                    View your current and previous reservations,
                    including reservation status, room information,
                    dates, total price, and reservation documents.

                </p>

            </div>


            <a
                href="my_reservations.php"
                class="management-button view-button"
            >

                View My Reservations

            </a>

        </div>


        <!-- =================================================
             CANCEL RESERVATION
             ================================================= -->

        <div class="management-card">

            <div>

                <h3>

                    Cancel Reservation

                </h3>


                <p>

                    Review and cancel an eligible pending or
                    confirmed reservation when you no longer
                    need the booking.

                </p>

            </div>


            <a
                href="cancel_reservation.php"
                class="management-button cancel-button"
            >

                Cancel Reservation

            </a>

        </div>


        <!-- =================================================
             DELETE HISTORY
             ================================================= -->

        <div class="management-card">

            <div>

                <h3>

                    Delete Reservation History

                </h3>


                <p>

                    Manage reservation records that are no longer
                    needed according to the system's reservation
                    history rules.

                </p>

            </div>


            <a
                href="delete_reservation.php"
                class="management-button delete-button"
            >

                Reservation History

            </a>

        </div>


    </section>


    <!-- =====================================================
         INFORMATION
         ===================================================== -->

    <section class="information-box">

        <h3>

            Reservation Information

        </h3>


        <p>

            A reservation normally starts as
            <strong>Pending</strong>.
            After the hotel administrator confirms it, the status
            becomes <strong>Confirmed</strong>. When you arrive at
            the hotel, the administrator can check you in, changing
            the reservation to <strong>Checked-In</strong>. After
            your stay, the reservation can be changed to
            <strong>Checked-Out</strong>.

        </p>

    </section>


</main>


<!-- =========================================================
     FOOTER
     ========================================================= -->

<footer>

    <p>

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


</body>

</html>