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

$loggedInUserID = (int) $_SESSION["user_id"];


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    die(
        "Database error: " .
        htmlspecialchars($conn->error)
    );

}

$roleStmt->bind_param(
    "i",
    $loggedInUserID
);

if (!$roleStmt->execute()) {

    $roleStmt->close();

    die("Unable to verify administrator account.");

}

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows !== 1) {

    $roleStmt->close();
    $conn->close();

    die("User account not found.");

}

$roleRow = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   DENY NON-ADMIN USERS
   ========================================================= */

if (
    !isset($roleRow["role"]) ||
    strtolower(trim($roleRow["role"])) !== "admin"
) {

    $conn->close();

    die(
        "Access denied. Administrator privileges are required."
    );

}


/* =========================================================
   GET RESERVATIONS
   ========================================================= */

$sql = "SELECT
            reservations.reservation_id,
            reservations.check_in,
            reservations.check_out,
            reservations.status,
            reservations.total,

            guests.full_name,
            guests.email,
            guests.phone,

            users.username,

            rooms.room_id,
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

        ORDER BY reservations.reservation_id DESC";


$result = $conn->query($sql);

if (!$result) {

    die(
        "Unable to load reservation information: " .
        htmlspecialchars($conn->error)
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
        Admin - Check-In & Check-Out
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        body {

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;
        }


        main {

            padding: 30px;
        }


        .page-intro {

            text-align: center;

            margin-bottom: 25px;
        }


        .page-intro h2 {

            margin-bottom: 10px;

            color: #092A3D;
        }


        /* =====================================================
           SEARCH
           ===================================================== */

        .search-container {

            max-width: 600px;

            margin: 0 auto 25px auto;
        }


        .search-container input {

            width: 100%;

            padding: 13px;

            border: 1px solid #ccc;

            border-radius: 8px;

            box-sizing: border-box;

            font-size: 16px;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;
        }


        /* =====================================================
           TABLE CONTAINER
           ===================================================== */

        .checkin-checkout-container {

            max-width: 1400px;

            margin: 0 auto;

            background-color: white;

            padding: 25px;

            border-radius: 15px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.1);

            overflow-x: auto;
        }


        .checkin-checkout-container table {

            width: 100%;

            border-collapse: collapse;

            min-width: 1100px;
        }


        .checkin-checkout-container th,

        .checkin-checkout-container td {

            padding: 12px;

            text-align: center;

            border: 1px solid #ddd;

            white-space: nowrap;
        }


        .checkin-checkout-container th {

            background-color: #092A3D;

            color: white;
        }


        .checkin-checkout-container tr:nth-child(even) {

            background-color: #f8f8f8;
        }


        /* =====================================================
           ROOM PHOTO
           ===================================================== */

        .room-photo {

            width: 65px;

            height: 50px;

            object-fit: cover;

            border-radius: 6px;

            border: 1px solid #ddd;
        }


        .no-photo {

            width: 65px;

            height: 50px;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #eee;

            border-radius: 6px;

            font-size: 10px;

            text-align: center;

            color: #666;
        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status-badge {

            display: inline-block;

            padding: 6px 10px;

            border-radius: 15px;

            font-size: 12px;

            font-weight: bold;
        }


        .status-pending {

            background-color: #fff3cd;

            color: #856404;
        }


        .status-confirmed {

            background-color: #cfe2ff;

            color: #084298;
        }


        .status-checked-in {

            background-color: #f8d7da;

            color: #842029;
        }


        .status-checked-out {

            background-color: #d1e7dd;

            color: #0f5132;
        }


        .status-cancelled {

            background-color: #e2e3e5;

            color: #41464b;
        }


        .status-rejected {

            background-color: #f8d7da;

            color: #842029;
        }


        /* =====================================================
           ACTION BUTTONS
           ===================================================== */

        .action-button {

            display: inline-block;

            padding: 7px 11px;

            margin: 2px;

            border-radius: 6px;

            text-decoration: none;

            color: white;

            font-size: 13px;

            font-weight: bold;
        }


        .checkin-button {

            background-color: #28a745;
        }


        .checkin-button:hover {

            background-color: #218838;
        }


        .checkout-button {

            background-color: #dc3545;
        }


        .checkout-button:hover {

            background-color: #c82333;
        }


        .document-button {

            background-color: #092A3D;
        }


        .document-button:hover {

            background-color: #061d2a;
        }


        .not-available {

            color: #777;

            font-size: 13px;
        }


        /* =====================================================
           BACK BUTTON
           ===================================================== */

        .back-button {

            display: inline-block;

            margin-top: 25px;

            padding: 10px 16px;

            background-color: #092A3D;

            color: white;

            text-decoration: none;

            border-radius: 6px;

            font-weight: bold;
        }


        .back-button:hover {

            background-color: #061d2a;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 600px) {

            main {

                padding: 15px;
            }


            .checkin-checkout-container {

                padding: 10px;

                border-radius: 10px;
            }


            .checkin-checkout-container table {

                min-width: 1100px;

                font-size: 12px;
            }


            .checkin-checkout-container th,

            .checkin-checkout-container td {

                padding: 7px;
            }


            .action-button {

                padding: 6px 8px;

                font-size: 12px;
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

        <a href="admin_reservations.php">
            RESERVATIONS
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>


    <div class="page-intro">

        <h2>
            Guest Check-In & Check-Out
        </h2>

        <p>
            Manage confirmed guest arrivals and active guest stays.
        </p>

    </div>


    <!-- =====================================================
         SEARCH
         ===================================================== -->

    <div class="search-container">

        <input
            type="text"
            id="checkinCheckoutSearch"
            placeholder="Search by guest, room, reservation ID, or status..."
            onkeyup="searchCheckinCheckout()"
        >

    </div>


    <!-- =====================================================
         RESERVATION TABLE
         ===================================================== -->

    <div class="checkin-checkout-container">

        <table id="checkinCheckoutTable">

            <thead>

                <tr>

                    <th>
                        Reservation ID
                    </th>

                    <th>
                        Guest
                    </th>

                    <th>
                        Email
                    </th>

                    <th>
                        Room
                    </th>

                    <th>
                        Photo
                    </th>

                    <th>
                        Room Type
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

                    <th>
                        Action
                    </th>

                </tr>

            </thead>


            <body class="admin-page">

            <?php

            if ($result->num_rows > 0) {

                while ($row = $result->fetch_assoc()) {

                    $reservationID =
                        (int) $row["reservation_id"];

                    $guestName =
                        htmlspecialchars(
                            $row["full_name"] ?? "Unknown Guest"
                        );

                    $guestEmail =
                        htmlspecialchars(
                            $row["email"] ?? "N/A"
                        );

                    $roomNumber =
                        htmlspecialchars(
                            $row["room_number"] ?? "N/A"
                        );

                    $roomName =
                        htmlspecialchars(
                            $row["room_name"] ?? ""
                        );

                    $roomType =
                        htmlspecialchars(
                            $row["type"] ?? "N/A"
                        );

                    $checkIn =
                        htmlspecialchars(
                            $row["check_in"] ?? ""
                        );

                    $checkOut =
                        htmlspecialchars(
                            $row["check_out"] ?? ""
                        );

                    $status =
                        $row["status"] ?? "";

                    $statusText =
                        htmlspecialchars($status);


                    /* -------------------------------------------------
                       STATUS CLASS
                       ------------------------------------------------- */

                    $statusClass = "status-pending";

                    if ($status === "Confirmed") {

                        $statusClass = "status-confirmed";

                    } elseif ($status === "Checked-In") {

                        $statusClass = "status-checked-in";

                    } elseif ($status === "Checked-Out") {

                        $statusClass = "status-checked-out";

                    } elseif ($status === "Cancelled") {

                        $statusClass = "status-cancelled";

                    } elseif ($status === "Rejected") {

                        $statusClass = "status-rejected";

                    }


                    /* -------------------------------------------------
                       ROOM PHOTO
                       ------------------------------------------------- */

                    $roomPhoto =
                        $row["room_photo"] ?? "";

            ?>

                <tr>

                    <td>
                        <?php echo $reservationID; ?>
                    </td>


                    <td>
                        <?php echo $guestName; ?>
                    </td>


                    <td>
                        <?php echo $guestEmail; ?>
                    </td>


                    <td>

                        <strong>
                            <?php echo $roomNumber; ?>
                        </strong>

                        <?php

                        if ($roomName !== "") {

                            echo "<br>";

                            echo "<small>";
                            echo $roomName;
                            echo "</small>";

                        }

                        ?>

                    </td>


                    <td>

                        <?php

                        if (
                            !empty($roomPhoto) &&
                            file_exists($roomPhoto)
                        ) {

                        ?>

                            <img
                                src="<?php
                                echo htmlspecialchars(
                                    $roomPhoto
                                );
                                ?>"
                                alt="Room Photo"
                                class="room-photo"
                            >

                        <?php

                        } else {

                        ?>

                            <div class="no-photo">
                                No Photo
                            </div>

                        <?php

                        }

                        ?>

                    </td>


                    <td>
                        <?php echo $roomType; ?>
                    </td>


                    <td>
                        <?php echo $checkIn; ?>
                    </td>


                    <td>
                        <?php echo $checkOut; ?>
                    </td>


                    <td>

                        <span
                            class="status-badge <?php
                            echo $statusClass;
                            ?>"
                        >
                            <?php echo $statusText; ?>
                        </span>

                    </td>


                    <td>

                        <?php

                        if ($status === "Confirmed") {

                        ?>

                            <a
                                class="action-button checkin-button"
                                href="admin_checkin_process.php?id=<?php
                                echo $reservationID;
                                ?>"
                                onclick="return confirm(
                                    'Are you sure you want to check in this guest?'
                                );"
                            >
                                Check-In
                            </a>

                        <?php

                        } elseif ($status === "Checked-In") {

                        ?>

                            <a
                                class="action-button checkout-button"
                                href="admin_checkout_process.php?id=<?php
                                echo $reservationID;
                                ?>"
                                onclick="return confirm(
                                    'Are you sure you want to check out this guest?'
                                );"
                            >
                                Check-Out
                            </a>

                        <?php

                        } elseif ($status === "Checked-Out") {

                        ?>

                            <a
                                class="action-button document-button"
                                href="reservation_document.php?id=<?php
                                echo $reservationID;
                                ?>"
                            >
                                View Document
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

            <?php

                }

            } else {

            ?>

                <tr>

                    <td colspan="10">

                        No reservations found.

                    </td>

                </tr>

            <?php

            }

            ?>

            </tbody>

        </table>

    </div>


    <a
        href="admin_dashboard.php"
        class="back-button"
    >
        Back to Admin Dashboard
    </a>


</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


<script>

function searchCheckinCheckout() {

    const input =
        document.getElementById(
            "checkinCheckoutSearch"
        );

    const filter =
        input.value.toLowerCase().trim();

    const table =
        document.getElementById(
            "checkinCheckoutTable"
        );

    const rows =
        table
            .getElementsByTagName("tbody")[0]
            .getElementsByTagName("tr");


    for (let i = 0; i < rows.length; i++) {

        const rowText =
            rows[i].innerText.toLowerCase();

        if (rowText.includes(filter)) {

            rows[i].style.display = "";

        } else {

            rows[i].style.display = "none";

        }

    }

}

</script>


</body>

</html>

<?php

$conn->close();

?>