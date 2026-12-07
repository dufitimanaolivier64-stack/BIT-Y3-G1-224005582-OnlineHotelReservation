<?php

session_start();

include "db_connect.php";


/* =========================================================
   GET CURRENTLY CHECKED-IN GUESTS
   ========================================================= */

$sql = "
    SELECT
        r.room_id,
        r.room_number,
        r.room_name,
        res.reservation_id,
        g.full_name,
        res.check_in,
        res.check_out,
        res.status
    FROM rooms r
    INNER JOIN reservations res
        ON r.room_id = res.room_id
    INNER JOIN guests g
        ON res.guest_id = g.guest_id
    WHERE res.status = 'Checked-In'
    ORDER BY res.check_out ASC
";

$result = $conn->query($sql);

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
        Room Availability - Online Hotel Reservation System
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

            text-align: center !important;

            color: #092A3D !important;

            font-size: 29px !important;

            margin: 0 0 10px 0 !important;

        }


        .page-description {

            text-align: center !important;

            color: #555 !important;

            font-size: 16px !important;

            margin: 0 0 30px 0 !important;

        }


        /* =================================================
           AVAILABILITY SEARCH CARD
           ================================================= */

        .availability-card {

            width: 100% !important;

            max-width: 800px !important;

            margin: 0 auto 40px auto !important;

            background-color: #ffffff !important;

            padding: 30px !important;

            border-radius: 12px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            border-top: 5px solid #198754 !important;

        }


        .availability-card h3 {

            text-align: center !important;

            color: #092A3D !important;

            margin: 0 0 25px 0 !important;

            font-size: 21px !important;

        }


        /* =================================================
           FORM
           ================================================= */

        .availability-form {

            display: grid !important;

            grid-template-columns:
                1fr 1fr auto !important;

            gap: 18px !important;

            align-items: end !important;

        }


        .form-group {

            display: flex !important;

            flex-direction: column !important;

        }


        .form-group label {

            color: #092A3D !important;

            font-weight: bold !important;

            margin-bottom: 8px !important;

            font-size: 14px !important;

        }


        .form-group input {

            width: 100% !important;

            padding: 11px 12px !important;

            border: 1px solid #cbd3da !important;

            border-radius: 6px !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

            font-size: 14px !important;

            background-color: #ffffff !important;

            color: #333 !important;

        }


        .form-group input:focus {

            outline: none !important;

            border-color: #198754 !important;

            box-shadow:
                0 0 0 2px
                rgba(25, 135, 84, 0.15) !important;

        }


        /* =================================================
           SEARCH BUTTON
           ================================================= */

        .search-button {

            border: none !important;

            background-color: #198754 !important;

            color: #ffffff !important;

            padding: 12px 20px !important;

            border-radius: 6px !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

            font-size: 14px !important;

            font-weight: bold !important;

            cursor: pointer !important;

            transition: 0.3s !important;

            white-space: nowrap !important;

        }


        .search-button:hover {

            background-color: #157347 !important;

        }


        /* =================================================
           CHECKED-IN SECTION
           ================================================= */

        .checked-in-section {

            width: 100% !important;

            background-color: #ffffff !important;

            border-radius: 12px !important;

            padding: 30px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            margin-bottom: 40px !important;

        }


        .checked-in-section h3 {

            color: #092A3D !important;

            text-align: center !important;

            margin-top: 0 !important;

            margin-bottom: 10px !important;

            font-size: 22px !important;

        }


        .checked-in-section > p {

            text-align: center !important;

            color: #666 !important;

            margin-bottom: 25px !important;

            font-size: 14px !important;

        }


        /* =================================================
           TABLE WRAPPER
           ================================================= */

        .table-wrapper {

            width: 100% !important;

            overflow-x: auto !important;

        }


        /* =================================================
           CHECKED-IN TABLE
           ================================================= */

        .checked-in-table {

            width: 100% !important;

            border-collapse: collapse !important;

            min-width: 750px !important;

        }


        .checked-in-table th {

            background-color: #092A3D !important;

            color: #ffffff !important;

            padding: 13px 12px !important;

            text-align: left !important;

            font-size: 13px !important;

            border: 1px solid #092A3D !important;

        }


        .checked-in-table td {

            padding: 12px !important;

            border: 1px solid #dfe4e8 !important;

            color: #333 !important;

            font-size: 13px !important;

            background-color: #ffffff !important;

        }


        .checked-in-table tbody tr:hover td {

            background-color: #f4f7fb !important;

        }


        /* =================================================
           STATUS
           ================================================= */

        .checked-in-status {

            color: #198754 !important;

            font-weight: bold !important;

        }


        /* =================================================
           NO CHECKED-IN GUESTS
           ================================================= */

        .no-checked-in {

            text-align: center !important;

            padding: 25px !important;

            color: #666 !important;

            background-color: #f8f9fa !important;

            border-radius: 6px !important;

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


            .availability-form {

                grid-template-columns: 1fr 1fr !important;

            }


            .search-button {

                grid-column: 1 / -1 !important;

                width: 100% !important;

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


            .availability-card {

                padding: 22px 18px !important;

            }


            .availability-form {

                grid-template-columns: 1fr !important;

                gap: 15px !important;

            }


            .search-button {

                grid-column: auto !important;

                width: 100% !important;

            }


            .checked-in-section {

                padding: 20px 15px !important;

            }


            .checked-in-section h3 {

                font-size: 20px !important;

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
        Check Room Availability
    </h2>


    <p class="page-description">

        Select your check-in and check-out dates
        to find available rooms.

    </p>


    <!-- =================================================
         AVAILABILITY SEARCH
         ================================================= -->

    <div class="availability-card">


        <h3>
            Search Available Rooms
        </h3>


        <form
            action="check_availability.php"
            method="POST"
            class="availability-form"
        >


            <div class="form-group">

                <label for="check_in">

                    Check-In Date:

                </label>


                <input
                    type="date"
                    id="check_in"
                    name="check_in"
                    required
                >

            </div>


            <div class="form-group">

                <label for="check_out">

                    Check-Out Date:

                </label>


                <input
                    type="date"
                    id="check_out"
                    name="check_out"
                    required
                >

            </div>


            <button
                type="submit"
                class="search-button"
            >

                CHECK AVAILABILITY

            </button>


        </form>

    </div>


    <!-- =================================================
         CURRENTLY CHECKED-IN GUESTS
         ================================================= -->

    <section class="checked-in-section">


        <h3>
            Currently Checked-In Guests
        </h3>


        <p>

            The following guests are currently checked in.
            Their check-in and check-out dates are shown below.

        </p>


        <div class="table-wrapper">


            <?php if ($result && $result->num_rows > 0): ?>


                <table class="checked-in-table">


                    <thead>

                        <tr>

                            <th>
                                Room Number
                            </th>

                            <th>
                                Room Name
                            </th>

                            <th>
                                Guest Name
                            </th>

                            <th>
                                Check-In
                            </th>

                            <th>
                                Check-Out
                            </th>

                            <th>
                                Status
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
                                        $row["room_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo htmlspecialchars(
                                        $row["full_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo htmlspecialchars(
                                        $row["check_in"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo htmlspecialchars(
                                        $row["check_out"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                    ?>

                                </td>


                                <td>

                                    <span class="checked-in-status">

                                        <?php

                                        echo htmlspecialchars(
                                            $row["status"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );

                                        ?>

                                    </span>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    </tbody>


                </table>


            <?php else: ?>


                <div class="no-checked-in">

                    There are currently no checked-in guests.

                </div>


            <?php endif; ?>


        </div>

    </section>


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