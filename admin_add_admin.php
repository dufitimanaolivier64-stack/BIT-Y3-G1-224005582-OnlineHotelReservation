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


/* =========================================================
   CHECK THAT LOGGED-IN USER IS ADMIN
   ========================================================= */

$user_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);


if ($user_id === false || $user_id <= 0) {

    session_unset();
    session_destroy();

    header("Location: login.html");
    exit();

}


$sql = "
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";


$stmt = $conn->prepare($sql);


if (!$stmt) {

    die("Database error.");

}


$stmt->bind_param(
    "i",
    $user_id
);


$stmt->execute();


$result = $stmt->get_result();


$user = $result->fetch_assoc();


$stmt->close();


if (!$user || $user["role"] !== "admin") {

    http_response_code(403);

    die(
        "Access denied. Only administrators can create another administrator."
    );

}


/* =========================================================
   ESCAPE OUTPUT
   ========================================================= */

function e($value)
{

    return htmlspecialchars(
        $value ?? "",
        ENT_QUOTES,
        "UTF-8"
    );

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
        Add Admin - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =================================================
           GLOBAL
           ================================================= */

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background-color: #f4f7fb;

            color: #092A3D;

        }


        /* =================================================
           HEADER
           ================================================= */

        .site-header {

            background-color: #092A3D;

            width: 100%;

            box-shadow:
                0 3px 10px
                rgba(0, 0, 0, 0.15);

        }


        .header-container {

            max-width: 1400px;

            margin: 0 auto;

            padding: 18px 30px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;

        }


        .header-container h1 {

            margin: 0;

            color: white;

            font-size: 25px;

            font-weight: bold;

            white-space: nowrap;

        }


        /* =================================================
           NAVIGATION
           ================================================= */

        .main-nav {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 6px;

            flex-wrap: wrap;

        }


        .main-nav a {

            color: white;

            text-decoration: none;

            padding: 10px 13px;

            border-radius: 5px;

            font-size: 13px;

            font-weight: bold;

            transition: 0.3s;

        }


        .main-nav a:hover {

            background-color: #198754;

            color: white;

        }


        .main-nav a:focus {

            outline: 2px solid white;

            outline-offset: 2px;

        }


        /* =================================================
           ACTIVE ADMIN PAGE
           ================================================= */

        .main-nav a[href="admin_add_admin.php"] {

            background-color: #198754;

            color: white;

        }


        .main-nav a[href="admin_add_admin.php"]:hover {

            background-color: #157347;

        }


        /* =================================================
           MAIN CONTENT
           ================================================= */

        main {

            width: 100%;

            max-width: 750px;

            margin: 45px auto;

            padding: 0 20px;

        }


        /* =================================================
           ADMIN CARD
           ================================================= */

        .admin-card {

            background-color: white;

            padding: 35px;

            border-radius: 12px;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10);

            border-top: 6px solid #092A3D;

        }


        .admin-card h2 {

            color: #092A3D;

            text-align: center;

            margin-top: 0;

            margin-bottom: 12px;

            font-size: 27px;

        }


        .description {

            text-align: center;

            color: #555555;

            line-height: 1.6;

            margin-bottom: 25px;

        }


        /* =================================================
           SECURITY WARNING
           ================================================= */

        .warning {

            background-color: #fff3cd;

            border: 1px solid #ffe69c;

            color: #664d03;

            padding: 16px;

            border-radius: 7px;

            margin-bottom: 25px;

            line-height: 1.6;

            font-size: 14px;

        }


        .warning strong {

            color: #664d03;

        }


        /* =================================================
           FORM
           ================================================= */

        .form-group {

            margin-bottom: 19px;

        }


        label {

            display: block;

            margin-bottom: 7px;

            font-weight: bold;

            color: #092A3D;

        }


        input {

            width: 100%;

            padding: 12px;

            border: 1px solid #cccccc;

            border-radius: 6px;

            font-family: inherit;

            font-size: 15px;

            background-color: white;

        }


        input:focus {

            outline: none;

            border-color: #198754;

            box-shadow:
                0 0 5px
                rgba(25, 135, 84, 0.25);

        }


        /* =================================================
           BUTTONS
           ================================================= */

        .buttons {

            display: flex;

            gap: 12px;

            flex-wrap: wrap;

            margin-top: 27px;

        }


        .buttons input,

        .buttons a {

            flex: 1;

            min-width: 150px;

            padding: 12px;

            border: none;

            border-radius: 6px;

            text-align: center;

            text-decoration: none;

            font-family: inherit;

            font-size: 15px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.3s;

        }


        /* CREATE ADMIN */

        .create-button {

            background-color: #198754;

            color: white;

        }


        .create-button:hover {

            background-color: #157347;

        }


        /* CLEAR */

        .clear-button {

            background-color: #e9ecef;

            color: #092A3D;

        }


        .clear-button:hover {

            background-color: #092A3D;

            color: white;

        }


        /* BACK */

        .back-button {

            background-color: #092A3D;

            color: white;

        }


        .back-button:hover {

            background-color: #198754;

            color: white;

        }


        /* =================================================
           FOOTER
           ================================================= */

        footer {

            margin-top: 50px;

            background-color: #092A3D;

            color: white;

            text-align: center;

            padding: 25px 15px;

        }


        .footer-bottom {

            margin: 0;

            color: white;

            font-size: 14px;

        }


        /* =================================================
           RESPONSIVE
           ================================================= */

        @media (max-width: 1000px) {

            .header-container {

                flex-direction: column;

                align-items: center;

                text-align: center;

            }


            .header-container h1 {

                white-space: normal;

                font-size: 23px;

            }


            .main-nav {

                justify-content: center;

            }

        }


        @media (max-width: 650px) {

            .header-container {

                padding: 18px 15px;

            }


            .header-container h1 {

                font-size: 20px;

            }


            .main-nav {

                width: 100%;

                justify-content: center;

                gap: 4px;

            }


            .main-nav a {

                padding: 8px 9px;

                font-size: 11px;

            }


            main {

                margin: 25px auto;

                padding: 0 12px;

            }


            .admin-card {

                padding: 22px 18px;

            }


            .admin-card h2 {

                font-size: 23px;

            }


            .buttons {

                flex-direction: column;

            }


            .buttons input,

            .buttons a {

                width: 100%;

            }

        }


        @media (max-width: 420px) {

            .main-nav a {

                padding: 7px 6px;

                font-size: 10px;

            }


            .admin-card h2 {

                font-size: 21px;

            }

        }

    </style>

</head>


<body class="admin-page">


<!-- =====================================================
     ADMIN HEADER
     ===================================================== -->

<header class="site-header">

    <div class="header-container">

        <h1>
            Online Hotel Reservation System
        </h1>


        <nav class="main-nav">

            <a href="admin_dashboard.php">
                ADMIN DASHBOARD
            </a>


            <a href="admin_reservations.php">
                RESERVATIONS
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

    <div class="admin-card">


        <h2>
            Create New Administrator
        </h2>


        <p class="description">

            Use this form to create another administrator
            account for the Online Hotel Reservation System.

        </p>


        <!-- =================================================
             SECURITY NOTICE
             ================================================= -->

        <div class="warning">

            <strong>
                Security Notice:
            </strong>

            <br>

            Only trusted users should be given administrator
            privileges. Administrators can manage reservations,
            guests, rooms, and other system functions.

        </div>


        <!-- =================================================
             CREATE ADMIN FORM
             ================================================= -->

        <form
            action="admin_add_admin_process.php"
            method="POST"
            autocomplete="off"
        >


            <!-- USERNAME -->

            <div class="form-group">

                <label for="username">

                    Username / Full Name:

                </label>


                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="100"
                    required
                >

            </div>


            <!-- EMAIL -->

            <div class="form-group">

                <label for="email">

                    Email:

                </label>


                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    required
                >

            </div>


            <!-- PASSWORD -->

            <div class="form-group">

                <label for="password">

                    Password:

                </label>


                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    required
                >

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="form-group">

                <label for="confirm_password">

                    Confirm Password:

                </label>


                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    required
                >

            </div>


            <!-- BUTTONS -->

            <div class="buttons">


                <input
                    type="submit"
                    value="Create Admin"
                    class="create-button"
                >


                <input
                    type="reset"
                    value="Clear"
                    class="clear-button"
                >


                <a
                    href="admin_dashboard.php"
                    class="back-button"
                >

                    Back

                </a>


            </div>


        </form>


    </div>

</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <p class="footer-bottom">

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


</body>

</html>