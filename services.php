<?php

session_start();

/* =========================================================
   SECURITY
   ========================================================= */

/*
 * Regenerate the session ID when the page is accessed
 * to help reduce session fixation risks.
 */

if (!isset($_SESSION["session_started"])) {

    session_regenerate_id(true);

    $_SESSION["session_started"] = true;
}


/*
 * Safe output function.
 * This protects displayed dynamic values from XSS.
 */

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Explore the services provided by the Online Hotel Reservation System.">

    <meta name="robots"
          content="index, follow">

    <title>Our Services - Online Hotel Reservation System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =====================================================
           SERVICES PAGE
           ===================================================== */

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            padding: 0;

            background-color: #f4f7fb;

            color: #333333;

            font-family:
                "Bookman Old Style",
                Bookman,
                "Times New Roman",
                serif;

            overflow-x: hidden;
        }

        body,
        h1,
        h2,
        h3,
        p,
        a,
        button,
        input,
        select,
        textarea {
            font-family:
                "Bookman Old Style",
                Bookman,
                "Times New Roman",
                serif;
        }


        /* =====================================================
           PUBLIC HEADER
           ===================================================== */

        .site-header {
            width: 100%;

            background-color: #092A3D;

            color: white;

            box-shadow:
                0 3px 10px rgba(0, 0, 0, 0.15);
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

        .main-nav a:focus {
            outline: 3px solid rgba(255, 255, 255, 0.5);

            outline-offset: 2px;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            width: 94%;

            max-width: 1100px;

            margin: 45px auto;

            text-align: center;
        }

        main > h2 {
            color: #092A3D;

            font-size: 32px;

            margin: 0 0 12px 0;
        }

        .intro-text {
            max-width: 750px;

            margin: 0 auto 35px auto;

            font-size: 16px;

            line-height: 1.7;

            color: #555555;
        }


        /* =====================================================
           SERVICES CONTAINER
           ===================================================== */

        .services-container {
            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(260px, 1fr));

            gap: 25px;

            margin: 0 auto 40px auto;
        }


        /* =====================================================
           SERVICE CARD
           ===================================================== */

        .service-card {
            background-color: #ffffff;

            padding: 30px 25px;

            border-radius: 15px;

            border: 1px solid #e3e8ed;

            box-shadow:
                0 5px 18px rgba(0, 0, 0, 0.08);

            min-height: 235px;

            display: flex;

            flex-direction: column;

            justify-content: flex-start;

            align-items: center;

            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease,
                border-color 0.3s ease;

            overflow-wrap: break-word;

            word-wrap: break-word;
        }

        .service-card:hover {
            transform: translateY(-7px);

            box-shadow:
                0 10px 25px rgba(0, 0, 0, 0.13);

            border-color: #198754;
        }


        /* =====================================================
           SERVICE ICON
           ===================================================== */

        .service-icon {
            width: 65px;

            height: 65px;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #092A3D;

            color: white;

            border-radius: 50%;

            font-size: 28px;

            margin-bottom: 18px;

            box-shadow:
                0 4px 10px rgba(9, 42, 61, 0.20);
        }


        /* =====================================================
           CARD TITLE
           ===================================================== */

        .service-card h3 {
            color: #092A3D;

            margin: 0 0 13px 0;

            font-size: 20px;

            line-height: 1.4;
        }


        /* =====================================================
           CARD DESCRIPTION
           ===================================================== */

        .service-card p {
            margin: 0;

            color: #555555;

            font-size: 14px;

            line-height: 1.7;

            max-width: 310px;
        }


        /* =====================================================
           BACK HOME BUTTON
           ===================================================== */

        .back-home {
            display: inline-block;

            background-color: #092A3D;

            color: white;

            text-decoration: none;

            padding: 12px 24px;

            border-radius: 8px;

            font-size: 15px;

            font-weight: bold;

            transition:
                background-color 0.3s ease,
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .back-home:hover {
            background-color: #198754;

            color: white;

            transform: translateY(-2px);

            box-shadow:
                0 5px 12px rgba(0, 0, 0, 0.15);
        }

        .back-home:focus {
            outline: 3px solid rgba(25, 135, 84, 0.35);

            outline-offset: 3px;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {
            background-color: #092A3D;

            color: #ffffff;

            margin-top: 50px;

            padding: 30px 20px 20px 20px;

            text-align: center;
        }

        .footer-bottom {
            display: block;

            border-top: 1px solid rgba(255, 255, 255, 0.2);

            padding-top: 15px;

            color: #c8d6dd;

            font-size: 13px;
        }


        /* =====================================================
           TABLET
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


        @media (max-width: 768px) {

            main {
                width: 92%;

                margin: 35px auto;
            }

            main > h2 {
                font-size: 28px;
            }

            .services-container {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

                gap: 18px;
            }

            .service-card {
                min-height: 230px;

                padding: 25px 18px;
            }
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 600px) {

            .header-container {
                padding: 15px 10px;
            }

            .header-container h1 {
                font-size: 21px;
            }

            .main-nav {
                width: 100%;

                justify-content: center;

                gap: 3px;
            }

            .main-nav a {
                padding: 8px 9px;

                font-size: 12px;
            }

            main {
                width: 92%;

                margin: 30px auto;
            }

            main > h2 {
                font-size: 25px;
            }

            .intro-text {
                font-size: 14px;

                line-height: 1.6;

                margin-bottom: 25px;
            }

            .services-container {
                grid-template-columns: 1fr;

                gap: 18px;
            }

            .service-card {
                width: 100%;

                min-height: 0;

                padding: 25px 20px;
            }

            .service-icon {
                width: 60px;

                height: 60px;

                font-size: 25px;
            }

            .service-card h3 {
                font-size: 19px;
            }

            .service-card p {
                font-size: 14px;
            }

            .back-home {
                width: 100%;

                max-width: 280px;
            }

            footer {
                padding: 25px 15px 18px 15px;
            }
        }


        /* =====================================================
           VERY SMALL SCREENS
           ===================================================== */

        @media (max-width: 350px) {

            .header-container h1 {
                font-size: 19px;
            }

            .main-nav a {
                font-size: 12px;

                padding: 8px 10px;
            }

            main > h2 {
                font-size: 22px;
            }

            .service-card {
                padding: 22px 15px;
            }

            .service-card h3 {
                font-size: 17px;
            }

            .service-card p {
                font-size: 13px;
            }
        }

    </style>

</head>


<body class="guest-page">


<!-- =====================================================
     HEADER
     ===================================================== -->

<header class="site-header">

    <div class="header-container">

        <h1>Online Hotel Reservation System</h1>

        <nav class="main-nav">

            <a href="index.php">HOME</a>

            <a href="services.php">OUR SERVICES</a>

            <a href="about.php">ABOUT US</a>

            <a href="contact.php">CONTACT US</a>


            <?php if (isset($_SESSION["user_id"])): ?>

                <a href="logout.php">LOGOUT</a>

            <?php else: ?>

                <a href="login.html">LOGIN</a>

                <a href="register.html">REGISTER</a>

            <?php endif; ?>

        </nav>

    </div>

</header>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main>

    <h2>Our Services</h2>

    <p class="intro-text">

        We provide quality hotel services to make your stay
        comfortable, convenient, and enjoyable.

    </p>


    <div class="services-container">


        <!-- =================================================
             SERVICE 1
             ================================================= -->

        <div class="service-card">

            <div class="service-icon" aria-hidden="true">
                🛏
            </div>

            <h3>Comfortable Rooms</h3>

            <p>
                Enjoy clean, comfortable, and well-maintained
                rooms suitable for your stay.
            </p>

        </div>


        <!-- =================================================
             SERVICE 2
             ================================================= -->

        <div class="service-card">

            <div class="service-icon" aria-hidden="true">
                📅
            </div>

            <h3>Online Room Reservation</h3>

            <p>
                Browse available rooms and make your hotel
                reservation conveniently online.
            </p>

        </div>


        <!-- =================================================
             SERVICE 3
             ================================================= -->

        <div class="service-card">

            <div class="service-icon" aria-hidden="true">
                ✓
            </div>

            <h3>Guest Check-in</h3>

            <p>
                Complete your hotel check-in process easily
                for your confirmed reservation.
            </p>

        </div>


        <!-- =================================================
             SERVICE 4
             ================================================= -->

        <div class="service-card">

            <div class="service-icon" aria-hidden="true">
                🚪
            </div>

            <h3>Guest Check-out</h3>

            <p>
                Complete your check-out when your hotel stay
                is finished.
            </p>

        </div>


        <!-- =================================================
             SERVICE 5
             ================================================= -->

        <div class="service-card">

            <div class="service-icon" aria-hidden="true">
                ☎
            </div>

            <h3>24/7 Reception</h3>

            <p>
                Our reception service is available to assist
                guests with their needs.
            </p>

        </div>


    </div>


    <!-- =====================================================
         BACK HOME
         ===================================================== -->

    <a href="index.php" class="back-home">
        Back to Home
    </a>

</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <p class="footer-bottom">

        © <?= date("Y") ?>

        Online Hotel Reservation System.

        All Rights Reserved.

    </p>

</footer>


</body>

</html>