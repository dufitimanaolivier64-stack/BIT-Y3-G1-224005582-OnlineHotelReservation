<!DOCTYPE html>
<html>

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Account Management - Online Hotel Reservation System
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
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100%;
        }

        body {
            font-family: "Bookman Old Style", Georgia, serif;
            background: #f4f6f8;
            color: #092A3D;
            overflow-x: hidden;
        }


        /* =====================================================
           HEADER
           H1 LEFT - NAVIGATION RIGHT
           ===================================================== */

        body > header {
            width: 100% !important;

            background: #092A3D !important;

            color: #ffffff !important;

            padding: 18px 40px !important;

            display: flex !important;

            justify-content: space-between !important;

            align-items: center !important;

            flex-wrap: nowrap !important;

            gap: 20px;

            box-shadow:
                0 3px 10px rgba(0, 0, 0, 0.15);
        }

        body > header h1 {
            margin: 0 !important;

            padding: 0 !important;

            color: #ffffff !important;

            font-size: 28px;

            line-height: 1.3;

            text-align: left !important;

            flex: 0 0 auto;
        }


        /* =====================================================
           NAVIGATION
           ===================================================== */

        body > header nav {
            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            gap: 25px !important;

            flex-wrap: wrap;

            margin: 0 !important;

            padding: 0 !important;
        }

        body > header nav a {
            display: inline-block !important;

            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            padding: 0 !important;

            border-radius: 0 !important;

            font-size: 14px;

            font-weight: bold;

            line-height: 1.2;

            white-space: nowrap;

            transition: 0.3s;
        }

        body > header nav a:hover {
            background: transparent !important;

            color: #198754 !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            width: 92%;

            max-width: 900px;

            margin: 35px auto;

            text-align: center;
        }

        main > h2 {
            color: #092A3D !important;

            margin-bottom: 10px;
        }

        main > p {
            color: #555555 !important;

            line-height: 1.6;

            margin-bottom: 25px;
        }


        /* =====================================================
           ACCOUNT MANAGEMENT
           ===================================================== */

        .account-management {
            max-width: 700px;

            margin: 30px auto;

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;
        }


        /* =====================================================
           ACCOUNT CARD
           ===================================================== */

        .account-card {
            background-color: #ffffff !important;

            padding: 25px 20px;

            text-align: center;

            border-radius: 12px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.10);
        }

        .account-card h3 {
            color: #092A3D !important;

            margin: 0 0 15px;
        }

        .account-card p {
            color: #555555 !important;

            font-size: 14px;

            line-height: 1.5;

            margin-bottom: 20px;
        }


        /* =====================================================
           ACCOUNT BUTTON
           ===================================================== */

        .account-button {
            display: inline-block;

            width: 100%;

            box-sizing: border-box;

            padding: 11px;

            color: #ffffff !important;

            text-decoration: none !important;

            border-radius: 6px;

            font-weight: bold;

            transition: 0.3s;
        }


        /* =====================================================
           PROFILE BUTTON
           ===================================================== */

        .profile-button {
            background-color: #092A3D !important;
        }


        /* =====================================================
           LOGOUT BUTTON
           ===================================================== */

        .logout-button {
            background-color: #dc3545 !important;
        }


        /* =====================================================
           BUTTON HOVER
           ===================================================== */

        .account-button:hover {
            opacity: 0.9;

            color: #ffffff !important;
        }


        /* =====================================================
           BACK TO DASHBOARD
           ===================================================== */

        .back-dashboard {
            display: inline-block;

            margin-top: 10px;

            color: #092A3D !important;

            font-weight: bold;

            text-decoration: none;
        }

        .back-dashboard:hover {
            color: #198754 !important;

            text-decoration: underline;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        body > footer {
            width: 100%;

            background: #092A3D !important;

            color: #ffffff !important;

            text-align: center;

            padding: 22px;

            margin-top: 40px;
        }

        body > footer p {
            margin: 0;

            color: #ffffff !important;

            font-size: 14px;
        }


        /* =====================================================
           800px
           ===================================================== */

        @media (max-width: 800px) {

            body > header {
                flex-direction: column !important;

                justify-content: center !important;

                text-align: center;

                padding: 18px 20px !important;
            }

            body > header h1 {
                width: 100%;

                font-size: 24px;

                text-align: center !important;
            }

            body > header nav {
                width: 100%;

                justify-content: center !important;

                gap: 20px !important;
            }

        }


        /* =====================================================
           600px
           ===================================================== */

        @media (max-width: 600px) {

            .account-management {
                grid-template-columns: 1fr;

                width: 94%;

                gap: 15px;
            }

            .account-card {
                padding: 20px 15px;
            }

            body > header h1 {
                font-size: 21px;
            }

            body > header nav {
                gap: 15px !important;
            }

            body > header nav a {
                font-size: 12px;
            }

        }


        /* =====================================================
           450px
           ===================================================== */

        @media (max-width: 450px) {

            main {
                width: 94%;
            }

            body > header {
                padding: 18px 15px !important;
            }

            body > header h1 {
                font-size: 19px;
            }

            body > header nav {
                gap: 12px !important;
            }

            body > header nav a {
                font-size: 10px;
            }

        }

    </style>

</head>


<body class="guest-page">


<!-- =========================================================
     HEADER
     H1 LEFT - NAVIGATION RIGHT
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

    <h2>
        Account Management
    </h2>

    <p>
        Manage your account and access your profile from one place.
    </p>


    <div class="account-management">


        <!-- My Profile -->

        <div class="account-card">

            <h3>
                My Profile
            </h3>

            <p>
                View and manage your personal account information.
            </p>

            <a
                class="account-button profile-button"
                href="profile.php"
            >
                My Profile
            </a>

        </div>


        <!-- Logout -->

        <div class="account-card">

            <h3>
                Logout
            </h3>

            <p>
                Securely log out of your hotel reservation account.
            </p>

            <a
                class="account-button logout-button"
                href="logout.php"
            >
                Logout
            </a>

        </div>


    </div>


    <p>

        <a
            href="dashboard.html"
            class="back-dashboard"
        >
            Back to Guest Dashboard
        </a>

    </p>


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