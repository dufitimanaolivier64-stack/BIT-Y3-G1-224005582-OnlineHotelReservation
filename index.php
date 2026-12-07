<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Online Hotel Reservation System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* ==========================================
           HOME VIDEO BACKGROUND
           ========================================== */

        .home-video-section {
            position: relative;

            min-height: calc(100vh - 90px);

            overflow: hidden;

            display: flex;

            align-items: center;

            justify-content: center;
        }


        .home-video {
            position: absolute;

            top: 50%;
            left: 50%;

            width: 100%;
            height: 100%;

            object-fit: cover;

            transform: translate(-50%, -50%);

            z-index: 0;
        }


        /* ==========================================
           DARK OVERLAY
           ========================================== */

        .home-overlay {
            position: absolute;

            top: 0;
            left: 0;

            width: 100%;
            height: 100%;

            background: rgba(0, 0, 0, 0.35);

            z-index: 1;
        }


        /* ==========================================
           HOME TEXT
           ========================================== */

        .home-content {
            position: relative;

            z-index: 2;

            min-height: calc(100vh - 90px);

            display: flex;

            flex-direction: column;

            justify-content: center;

            align-items: flex-start;

            text-align: left;

            color: white;

            padding: 60px 8%;
        }


        .home-content h2 {
            font-family: "Bookman Old Style", Georgia, serif;

            font-size: 60px;

            line-height: 1.15;

            margin-bottom: 25px;

            max-width: 750px;

            color: white;
        }


        .home-content p {
            font-family: "Bookman Old Style", Georgia, serif;

            font-size: 25px;

            line-height: 1.6;

            margin-bottom: 35px;

            max-width: 700px;
        }


        .home-button {
            display: inline-block;

            padding: 15px 28px;

            background-color: white;

            color: #222;

            text-decoration: none;

            border-radius: 5px;

            font-family: "Bookman Old Style", Georgia, serif;

            font-size: 18px;

            font-weight: bold;

            transition: 0.3s ease;
        }


        .home-button:hover {
            background-color: #198754;

            color: white;
        }


        /* ==========================================
           PUBLIC HEADER
           ========================================== */

        .site-header {
            width: 100%;

            background: #092A3D;

            color: white;

            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);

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

            font-family: "Bookman Old Style", Georgia, serif;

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

            font-family: "Bookman Old Style", Georgia, serif;

            font-weight: bold;

            font-size: 14px;

            transition: background 0.3s ease, color 0.3s ease;
        }


        .main-nav a:hover {
            background: #198754;

            color: white;
        }


        /* ==========================================
           HEADER - SMALL SCREENS
           ========================================== */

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

        }


        /* ==========================================
           HOME CONTENT - SMALL SCREENS
           ========================================== */

        @media (max-width: 768px) {

            .home-content {
                padding: 50px 7%;
            }


            .home-content h2 {
                font-size: 42px;
            }


            .home-content p {
                font-size: 20px;
            }

        }


        @media (max-width: 500px) {

            .home-content {
                padding: 40px 6%;
            }


            .home-content h2 {
                font-size: 34px;
            }


            .home-content p {
                font-size: 18px;
            }


            .home-button {
                font-size: 16px;

                padding: 13px 22px;
            }

        }

    </style>

</head>


<body>


<!-- ==========================================
     PUBLIC HEADER / NAVIGATION
     ========================================== -->

<header class="site-header">

    <div class="header-container">

       <a href="index.php" class="site-title">
          Online Hotel Reservation System
       </a>


        <nav class="main-nav">

            <?php if (isset($_SESSION["user_id"])): ?>

                <a href="index.php">HOME</a>


                <?php if (isset($_SESSION["role"]) && $_SESSION["role"] == "admin"): ?>

                    <a href="admin_dashboard.php">DASHBOARD</a>

                <?php else: ?>

                    <a href="dashboard.html">DASHBOARD</a>

                <?php endif; ?>


                <a href="services.php">OUR SERVICES</a>

                <a href="about.php">ABOUT US</a>

                <a href="contact.php">CONTACT US</a>

                <a href="logout.php">LOGOUT</a>


            <?php else: ?>

                <a href="index.php">HOME</a>

                <a href="services.php">OUR SERVICES</a>

                <a href="about.php">ABOUT US</a>

                <a href="contact.php">CONTACT US</a>

                <a href="login.html">LOGIN</a>

                <a href="register.html">REGISTER</a>

            <?php endif; ?>

        </nav>

    </div>

</header>



<!-- ==========================================
     HOME VIDEO BACKGROUND
     ========================================== -->

<div class="home-video-section">


    <video
        class="home-video"
        id="homeVideo"
        autoplay
        muted
        loop
        playsinline
        preload="auto"
    >

        <source src="images/hotel_home_slow.mp4" type="video/mp4">

        Your browser does not support the video element.

    </video>



    <!-- DARK OVERLAY -->

    <div class="home-overlay"></div>



    <!-- HOME CONTENT -->

    <div class="home-content">

        <h2>Welcome to Albertum Hotel</h2>


        <p>
            Find a comfortable room and make your hotel reservation
            easily through our online reservation system.
        </p>


        <a href="rooms.php" class="home-button">
            View Available Rooms
        </a>

    </div>

</div>



<!-- ==========================================
     FOOTER
     ========================================== -->

<footer>

    <div class="footer-bottom">

        <p>&copy; 2026 Online Hotel Reservation System</p>

    </div>

</footer>



<!-- ==========================================
     VIDEO PLAYBACK SPEED
     ========================================== -->

<script>

    const homeVideo = document.getElementById("homeVideo");

    homeVideo.playbackRate = 1.15;

</script>


</body>

</html>