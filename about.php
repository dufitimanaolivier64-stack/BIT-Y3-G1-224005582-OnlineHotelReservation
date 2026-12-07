<?php

session_start();

/* =========================================================
   SECURITY
   ========================================================= */

if (!isset($_SESSION["session_started"])) {

    session_regenerate_id(true);

    $_SESSION["session_started"] = true;

}


/* =========================================================
   SAFE OUTPUT FUNCTION
   ========================================================= */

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
          content="Learn more about the Online Hotel Reservation System, our services, and our goal.">

    <meta name="robots"
          content="index, follow">

    <title>
        About Us - Online Hotel Reservation System
    </title>

    <link rel="stylesheet"
          href="css/style.css">

    <style>

        /* =====================================================
           ABOUT PAGE
           ===================================================== */

        * {
            box-sizing: border-box;
        }

        html {
            min-height: 100%;

            scroll-behavior: smooth;
        }

        body {
            min-height: 100vh;

            margin: 0;

            padding: 0;

            display: flex;

            flex-direction: column;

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
            outline:
                3px solid rgba(255, 255, 255, 0.5);

            outline-offset: 2px;
        }

        /* Active About Us page */

        .main-nav a[href="about.php"] {
            background: #198754;

            color: white;
        }

        .main-nav a[href="about.php"]:hover {
            background: #157347;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;

            width: 94%;

            max-width: 1100px;

            margin: 45px auto;

            text-align: center;
        }

        main > h2 {
            color: #092A3D;

            font-size: 32px;

            margin: 0 0 30px 0;
        }


        /* =====================================================
           ABOUT CONTAINER
           ===================================================== */

        .about-container {
            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(280px, 1fr));

            gap: 25px;

            margin: 0 auto 40px auto;
        }


        /* =====================================================
           ABOUT CARD
           ===================================================== */

        .about-card {
            background-color: white;

            padding: 30px 25px;

            min-height: 300px;

            border-radius: 15px;

            border:
                1px solid #e3e8ed;

            box-shadow:
                0 5px 18px rgba(0, 0, 0, 0.08);

            display: flex;

            flex-direction: column;

            justify-content: flex-start;

            align-items: center;

            overflow-wrap: break-word;

            word-wrap: break-word;

            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease,
                border-color 0.3s ease;
        }

        .about-card:hover {
            transform: translateY(-7px);

            border-color: #198754;

            box-shadow:
                0 10px 25px rgba(0, 0, 0, 0.13);
        }


        /* =====================================================
           ABOUT ICON
           ===================================================== */

        .about-icon {
            width: 68px;

            height: 68px;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #092A3D;

            color: white;

            border-radius: 50%;

            font-size: 28px;

            margin-bottom: 20px;

            box-shadow:
                0 4px 10px rgba(9, 42, 61, 0.20);

            transition:
                background-color 0.3s ease;
        }

        .about-card:hover .about-icon {
            background-color: #198754;
        }


        /* =====================================================
           CARD TITLE
           ===================================================== */

        .about-card h3 {
            color: #092A3D;

            margin: 0 0 15px 0;

            font-size: 20px;

            line-height: 1.4;
        }


        /* =====================================================
           CARD TEXT
           ===================================================== */

        .about-card p {
            margin: 0;

            color: #555555;

            font-size: 15px;

            line-height: 1.8;

            max-width: 360px;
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
            outline:
                3px solid rgba(25, 135, 84, 0.30);

            outline-offset: 3px;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {
            background-color: #092A3D;

            color: white;

            text-align: center;

            padding: 10px 20px;

            margin-top: auto;
        }

        footer p {
            margin: 10px 0;

            color: white;

            font-size: 13px;

            line-height: 1.5;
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

            .about-container {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

                gap: 18px;
            }

            .about-card {
                min-height: 280px;

                padding: 25px 18px;
            }

            .about-card p {
                font-size: 14px;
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

                margin-bottom: 25px;
            }

            .about-container {
                grid-template-columns: 1fr;

                gap: 18px;
            }

            .about-card {
                width: 100%;

                min-height: 0;

                padding: 25px 20px;
            }

            .about-icon {
                width: 60px;

                height: 60px;

                font-size: 25px;
            }

            .about-card h3 {
                font-size: 19px;
            }

            .about-card p {
                font-size: 14px;

                line-height: 1.7;
            }

            .back-home {
                width: 100%;

                max-width: 280px;
            }

            footer {
                padding: 10px 15px;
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

            .about-card {
                padding: 22px 15px;
            }

            .about-card h3 {
                font-size: 17px;
            }

            .about-card p {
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

        <h1>
            Online Hotel Reservation System
        </h1>

        <nav class="main-nav">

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

    </div>

</header>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main>

    <h2>
        About Us
    </h2>


    <div class="about-container">


        <!-- =================================================
             WHO WE ARE
             ================================================= -->

        <div class="about-card">

            <div class="about-icon"
                 aria-hidden="true">
                👥
            </div>

            <h3>
                Who We Are
            </h3>

            <p>
                Our hotel provides comfortable accommodation
                and quality services for guests looking for
                a convenient and relaxing stay.
            </p>

        </div>


        <!-- =================================================
             RESERVATION SYSTEM
             ================================================= -->

        <div class="about-card">

            <div class="about-icon"
                 aria-hidden="true">
                🏨
            </div>

            <h3>
                Our Hotel Reservation System
            </h3>

            <p>
                The Online Hotel Reservation System allows
                guests to browse available rooms, make
                reservations, view their reservations, and
                manage their hotel stay conveniently online.
            </p>

        </div>


        <!-- =================================================
             OUR GOAL
             ================================================= -->

        <div class="about-card">

            <div class="about-icon"
                 aria-hidden="true">
                🎯
            </div>

            <h3>
                Our Goal
            </h3>

            <p>
                Our goal is to make hotel reservations easier,
                faster, and more convenient for our guests
                while providing a reliable hotel management
                experience.
            </p>

        </div>


    </div>


    <!-- =====================================================
         BACK HOME
         ===================================================== -->

    <a
        href="index.php"
        class="back-home"
    >

        Back to Home

    </a>


</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <p>

        © <?= date("Y") ?>

        Online Hotel Reservation System

    </p>

</footer>


</body>

</html>