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

$user_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if (!$user_id) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK ADMIN ROLE
   ========================================================= */

$sql_user = "
    SELECT
        user_id,
        username,
        role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$stmt_user = $conn->prepare($sql_user);

if (!$stmt_user) {

    die("Database error.");

}

$stmt_user->bind_param("i", $user_id);

$stmt_user->execute();

$result_user = $stmt_user->get_result();

if ($result_user->num_rows !== 1) {

    $stmt_user->close();

    session_destroy();

    header("Location: login.html");
    exit();

}

$current_user = $result_user->fetch_assoc();

$stmt_user->close();


/* =========================================================
   ONLY ADMINISTRATORS CAN ACCESS THIS PAGE
   ========================================================= */

if (strtolower(trim($current_user["role"])) !== "admin") {

    header("Location: dashboard.html");
    exit();

}


/* =========================================================
   GET RESERVATIONS
   ========================================================= */

$sql = "
    SELECT
        reservations.reservation_id,
        reservations.check_in,
        reservations.check_out,
        reservations.status,

        users.username,

        rooms.room_number,
        rooms.room_name,
        rooms.room_photo,
        rooms.type,
        rooms.price_per_night

    FROM reservations

    LEFT JOIN guests
        ON reservations.guest_id = guests.guest_id

    LEFT JOIN users
        ON guests.user_id = users.user_id

    LEFT JOIN rooms
        ON reservations.room_id = rooms.room_id

    ORDER BY reservations.reservation_id DESC
";

$result = $conn->query($sql);

if (!$result) {

    die("Unable to load reservations.");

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

    <title>Admin - Guest Check-Out</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =====================================================
           PAGE
           ===================================================== */

        body {
            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            margin: 0 !important;

            min-height: 100vh !important;

            display: flex !important;

            flex-direction: column !important;

            background-color: #f4f7fb !important;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        body > header {
            background-color: #092A3D !important;

            color: white !important;

            padding: 18px 40px !important;

            display: flex !important;

            align-items: center !important;

            justify-content: space-between !important;

            gap: 20px !important;
        }


        body > header h1 {
            margin: 0 !important;

            color: white !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            font-size: 27px !important;
        }


        body > header nav {
            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            gap: 8px !important;

            flex-wrap: wrap !important;
        }


        body > header nav a {
            color: white !important;

            text-decoration: none !important;

            padding: 9px 12px !important;

            border-radius: 6px !important;

            font-size: 13px !important;

            font-weight: bold !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            transition: 0.3s !important;
        }


        body > header nav a:hover {
            background-color: #198754 !important;

            color: white !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1 !important;

            padding: 30px !important;

            box-sizing: border-box !important;
        }


        h2 {
            text-align: center !important;

            color: #092A3D !important;

            margin: 0 0 25px 0 !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;
        }


        /* =====================================================
           SECURITY MESSAGE
           ===================================================== */

        .security-message {
            max-width: 900px !important;

            margin: 0 auto 25px auto !important;

            padding: 14px 18px !important;

            background-color: #eaf4f8 !important;

            border-left: 5px solid #092A3D !important;

            color: #092A3D !important;

            border-radius: 5px !important;

            text-align: center !important;

            box-sizing: border-box !important;
        }


        /* =====================================================
           TABLE CONTAINER
           ===================================================== */

        .table-container {
            width: 100% !important;

            background-color: white !important;

            padding: 20px !important;

            border-radius: 15px !important;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.1) !important;

            overflow-x: auto !important;

            box-sizing: border-box !important;
        }


        /* =====================================================
           CHECKOUT TABLE
           ===================================================== */

        .checkout-table {
            width: 100% !important;

            border-collapse: collapse !important;

            min-width: 1100px !important;

            background-color: white !important;
        }


        .checkout-table th,
        .checkout-table td {
            border: 1px solid #ccc !important;

            padding: 12px !important;

            text-align: center !important;

            vertical-align: middle !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;
        }


        .checkout-table th {
            background-color: #092A3D !important;

            color: white !important;

            font-weight: bold !important;
        }


        .checkout-table tbody tr:nth-child(even) {
            background-color: #f8f8f8 !important;
        }


        .checkout-table tbody tr:hover {
            background-color: #eef5f8 !important;
        }


        /* =====================================================
           ROOM PHOTO
           ===================================================== */

        .room-photo {
            width: 90px !important;

            height: 65px !important;

            object-fit: cover !important;

            border-radius: 6px !important;

            border: 1px solid #ddd !important;
        }


        .no-photo {
            color: #777 !important;

            font-size: 13px !important;
        }


        .room-name {
            font-weight: bold !important;

            color: #092A3D !important;
        }


        /* =====================================================
           CHECKOUT BUTTON
           ===================================================== */

        .checkout-button {
            display: inline-block !important;

            padding: 8px 14px !important;

            background-color: #c0392b !important;

            color: white !important;

            text-decoration: none !important;

            border-radius: 5px !important;

            font-weight: bold !important;

            transition: 0.3s !important;
        }


        .checkout-button:hover {
            background-color: #922b21 !important;

            color: white !important;
        }


        /* =====================================================
           DOCUMENT BUTTON
           ===================================================== */

        .document-button {
            display: inline-block !important;

            margin-top: 7px !important;

            padding: 8px 14px !important;

            background-color: #092A3D !important;

            color: white !important;

            text-decoration: none !important;

            border-radius: 5px !important;

            font-weight: bold !important;

            transition: 0.3s !important;
        }


        .document-button:hover {
            background-color: #198754 !important;

            color: white !important;
        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status-checked-in {
            color: #d35400 !important;

            font-weight: bold !important;
        }


        .status-checked-out {
            color: #198754 !important;

            font-weight: bold !important;
        }


        .already-checkout {
            color: #198754 !important;

            font-weight: bold !important;
        }


        .not-available {
            color: #777 !important;
        }


        /* =====================================================
           BACK BUTTON
           ===================================================== */

        .back-button {
            display: inline-block !important;

            margin-top: 20px !important;

            padding: 10px 18px !important;

            background-color: #092A3D !important;

            color: white !important;

            text-decoration: none !important;

            border-radius: 5px !important;

            font-weight: bold !important;

            transition: 0.3s !important;
        }


        .back-button:hover {
            background-color: #198754 !important;

            color: white !important;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        body > footer {
            background-color: #092A3D !important;

            color: white !important;

            text-align: center !important;

            padding: 15px !important;

            margin-top: auto !important;
        }


        body > footer p {
            margin: 0 !important;

            color: white !important;
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 1000px) {

            body > header {
                padding: 15px 20px !important;

                flex-direction: column !important;

                text-align: center !important;
            }


            body > header h1 {
                font-size: 23px !important;
            }


            body > header nav {
                justify-content: center !important;
            }


            main {
                padding: 15px !important;
            }


            .table-container {
                padding: 10px !important;

                border-radius: 10px !important;
            }


            .checkout-table {
                font-size: 13px !important;

                min-width: 1100px !important;
            }


            .checkout-table th,
            .checkout-table td {
                padding: 8px !important;
            }

        }

    </style>

</head>


<body>


<header>

    <h1>
        Online Hotel Reservation System
    </h1>

    <nav>

        <a href="admin_dashboard.php">
            ADMIN DASHBOARD
        </a>

        <a href="admin_rooms.php">
            VIEW ROOMS
        </a>

        <a href="admin_guests.php">
            VIEW GUESTS
        </a>

        <a href="admin_reservations.php">
            VIEW RESERVATIONS
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <h2>
        Guest Check-Out
    </h2>


    <div class="security-message">

        <strong>Administrator Only:</strong>

        Guest check-out can only be performed by an
        authorized administrator.

        Guests can view their stay information but
        cannot check themselves out.

    </div>


    <div class="table-container">

        <table class="checkout-table">

            <thead>

                <tr>

                    <th>Reservation ID</th>

                    <th>Guest</th>

                    <th>Room Photo</th>

                    <th>Room Number</th>

                    <th>Room Name</th>

                    <th>Room Type</th>

                    <th>Check-In Date</th>

                    <th>Check-Out Date</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

            </thead>


            <tbody class="admin-page">


                <?php if ($result->num_rows > 0) { ?>


                    <?php while ($row = $result->fetch_assoc()) { ?>


                        <tr>


                            <!-- RESERVATION ID -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    (string) $row["reservation_id"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                ?>

                            </td>


                            <!-- GUEST -->

                            <td>

                                <?php

                                if (!empty($row["username"])) {

                                    echo htmlspecialchars(
                                        $row["username"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                } else {

                                    echo "Unknown Guest";

                                }

                                ?>

                            </td>


                            <!-- ROOM PHOTO -->

                            <td>

                                <?php

                                if (!empty($row["room_photo"])) {

                                    $photo_path =
                                        $row["room_photo"];

                                    if (file_exists($photo_path)) {

                                ?>

                                        <img
                                            src="<?php
                                            echo htmlspecialchars(
                                                $photo_path,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            );
                                            ?>"
                                            class="room-photo"
                                            alt="Room Photo"
                                        >

                                <?php

                                    } else {

                                        echo
                                            '<span class="no-photo">' .
                                            'No Photo' .
                                            '</span>';

                                    }

                                } else {

                                    echo
                                        '<span class="no-photo">' .
                                        'No Photo' .
                                        '</span>';

                                }

                                ?>

                            </td>


                            <!-- ROOM NUMBER -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    (string) $row["room_number"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                ?>

                            </td>


                            <!-- ROOM NAME -->

                            <td>

                                <span class="room-name">

                                    <?php

                                    if (!empty($row["room_name"])) {

                                        echo htmlspecialchars(
                                            $row["room_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );

                                    } else {

                                        echo "No Room Name";

                                    }

                                    ?>

                                </span>

                            </td>


                            <!-- ROOM TYPE -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    (string) $row["type"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                ?>

                            </td>


                            <!-- CHECK-IN -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    (string) $row["check_in"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                ?>

                            </td>


                            <!-- CHECK-OUT -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    (string) $row["check_out"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                                ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php

                                if (
                                    $row["status"] ===
                                    "Checked-In"
                                ) {

                                    echo
                                        '<strong class="status-checked-in">' .
                                        'Checked-In' .
                                        '</strong>';

                                } elseif (
                                    $row["status"] ===
                                    "Checked-Out"
                                ) {

                                    echo
                                        '<strong class="status-checked-out">' .
                                        'Checked-Out' .
                                        '</strong>';

                                } else {

                                    echo htmlspecialchars(
                                        (string) $row["status"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );

                                }

                                ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <?php

                                /*
                                 * ONLY CHECKED-IN RESERVATIONS
                                 * CAN BE CHECKED OUT.
                                 */

                                if (
                                    $row["status"] ===
                                    "Checked-In"
                                ) {

                                ?>

                                    <a
                                        href="admin_checkout_process.php?id=<?php
                                        echo (int)
                                            $row["reservation_id"];
                                        ?>"
                                        class="checkout-button"
                                        onclick="return confirm(
                                            'Are you sure you want to check out this guest?'
                                        );"
                                    >
                                        CHECK-OUT
                                    </a>

                                <?php

                                } elseif (
                                    $row["status"] ===
                                    "Checked-Out"
                                ) {

                                ?>

                                    <span class="already-checkout">
                                        Already Checked-Out
                                    </span>

                                    <br>

                                    <a
                                        href="reservation_document.php?id=<?php
                                        echo (int)
                                            $row["reservation_id"];
                                        ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="document-button"
                                    >
                                        VIEW / PRINT DOCUMENT
                                    </a>

                                <?php

                                } else {

                                ?>

                                    <span class="not-available">
                                        Not Available
                                    </span>

                                <?php

                                }

                                ?>

                            </td>


                        </tr>


                    <?php } ?>


                <?php } else { ?>


                    <tr>

                        <td colspan="10">

                            No reservations found.

                        </td>

                    </tr>


                <?php } ?>


            </tbody>

        </table>

    </div>


    <a
        href="admin_dashboard.php"
        class="back-button"
    >
        BACK TO ADMIN DASHBOARD
    </a>


</main>


<footer>

    <p>

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


</body>

</html>


<?php

$conn->close();

?>