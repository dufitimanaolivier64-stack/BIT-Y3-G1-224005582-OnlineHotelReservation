<?php

session_start();

include "db_connect.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

$userID = (int) $_SESSION["user_id"];

$sql = "SELECT full_name, email, phone
        FROM guests
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userID);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<h2>Guest profile not found.</h2>";
    exit();
}

$guest = $result->fetch_assoc();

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
        My Profile - Online Hotel Reservation System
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
            min-height: 100vh;

            display: flex;

            flex-direction: column;

            font-family: "Bookman Old Style", Georgia, serif;

            background: #f4f6f8;

            color: #092A3D;

            overflow-x: hidden;
        }


        /* =====================================================
           HEADER
           EXISTING NAVIGATION ONLY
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
        }

        body > header h1 {
            margin: 0 !important;

            padding: 0 !important;

            color: #ffffff !important;

            font-size: 28px;

            line-height: 1.3;

            text-align: left !important;
        }


        /* =====================================================
           EXISTING NAVIGATION
           ===================================================== */

        body > header nav {
            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            gap: 25px !important;

            margin: 0 !important;

            padding: 0 !important;
        }

        body > header nav a {
            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            padding: 0 !important;

            border-radius: 0 !important;

            font-size: 14px;

            font-weight: bold;

            white-space: nowrap;
        }

        body > header nav a:hover {
            background: transparent !important;

            color: #198754 !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;

            width: 92%;

            max-width: 800px;

            margin: 40px auto;

            padding: 30px;

            background: #ffffff !important;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.10);

            border-top: 5px solid #092A3D;
        }

        main h2 {
            margin: 0 0 25px;

            color: #092A3D !important;

            font-size: 28px;

            text-align: center;
        }

        main p {
            margin: 0 0 18px;

            color: #555555 !important;

            font-size: 16px;

            line-height: 1.7;

            padding: 15px;

            background: #f4f6f8 !important;

            border-radius: 6px;
        }

        main p strong {
            color: #092A3D !important;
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
           RESPONSIVE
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

            main {
                width: 94%;

                padding: 25px;
            }

        }


        @media (max-width: 600px) {

            body > header h1 {
                font-size: 21px;
            }

            body > header nav {
                gap: 15px !important;
            }

            body > header nav a {
                font-size: 12px;
            }

            main {
                margin: 25px auto;

                padding: 20px;
            }

            main h2 {
                font-size: 24px;
            }

            main p {
                font-size: 14px;
            }

        }


        @media (max-width: 450px) {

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
     ========================================================= -->

<header>

    <h1>
        Online Hotel Reservation System
    </h1>

    <nav>

        <a href="dashboard.html">
            DASHBOARD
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
        My Profile
    </h2>

    <p>

        <strong>
            Full Name:
        </strong>

        <?php echo htmlspecialchars($guest["full_name"]); ?>

    </p>

    <p>

        <strong>
            Email:
        </strong>

        <?php echo htmlspecialchars($guest["email"]); ?>

    </p>

    <p>

        <strong>
            Phone:
        </strong>

        <?php echo htmlspecialchars($guest["phone"]); ?>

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