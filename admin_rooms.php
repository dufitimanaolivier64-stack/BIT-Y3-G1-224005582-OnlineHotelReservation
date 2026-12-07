<?php

require_once "includes/security.php";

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
        e($conn->error)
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
   GET ALL ROOMS
   ========================================================= */

$sql = "SELECT
            room_id,
            room_number,
            room_name,
            room_photo,
            type,
            price_per_night,
            status
        FROM rooms
        ORDER BY room_id DESC";


$result = $conn->query($sql);


if (!$result) {

    die(
        "Database error: " .
        e($conn->error)
    );

}


/* =========================================================
   ROOM STATISTICS
   ========================================================= */

$totalRooms = 0;

$availableRooms = 0;

$occupiedRooms = 0;

$otherRooms = 0;


/*
    Store room records so that we can use them
    for both statistics and the table.
*/

$rooms = [];


while ($row = $result->fetch_assoc()) {

    $rooms[] = $row;

    $totalRooms++;


    if ($row["status"] === "Available") {

        $availableRooms++;

    } elseif ($row["status"] === "Occupied") {

        $occupiedRooms++;

    } else {

        $otherRooms++;

    }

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
        Room Management - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
        }

        body {

            min-height: 100vh;

            display: flex;

            flex-direction: column;

            margin: 0;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background-color: #f4f7fb;

            color: #333333;

        }


        /* ==========================================
           HEADER
           ========================================== */

        header {

            background-color: #092A3D;

            color: #ffffff;

            padding: 18px 30px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            flex-wrap: wrap;

        }


        header h1 {

            margin: 0;

            font-size: 26px;

        }


        nav {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            flex-wrap: wrap;

            gap: 8px;

        }


        nav a {

            color: #ffffff;

            text-decoration: none;

            padding: 10px 14px;

            border-radius: 5px;

            font-weight: bold;

            transition: 0.3s;

        }


        nav a:hover {

            background-color: #198754;

            color: #ffffff;

        }


        nav a.active {

            background-color: #198754;

            color: #ffffff;

        }


        /* ==========================================
           MAIN
           ========================================== */

        main {

            flex: 1;

            width: 100%;

            max-width: 1400px;

            margin: 0 auto;

            padding: 35px 25px;

        }


        .page-card {

            background-color: #ffffff;

            padding: 30px;

            border-radius: 10px;

            box-shadow:
                0 3px 12px
                rgba(0, 0, 0, 0.10);

        }


        h2 {

            text-align: center;

            color: #092A3D;

            margin-top: 0;

            margin-bottom: 25px;

        }


        /* ==========================================
           ROOM STATISTICS
           ========================================== */

        .room-stats {

            width: 100%;

            margin: 0 auto 25px auto;

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 15px;

        }


        .stat-card {

            background-color: #f8fafc;

            padding: 20px;

            border-radius: 10px;

            text-align: center;

            border: 1px solid #e4e9ee;

        }


        .stat-card h3 {

            margin: 0 0 10px 0;

            color: #092A3D;

            font-size: 16px;

        }


        .stat-number {

            font-size: 28px;

            font-weight: bold;

        }


        .total-number {

            color: #092A3D;

        }


        .available-number {

            color: #198754;

        }


        .occupied-number {

            color: #dc3545;

        }


        .other-number {

            color: #6c757d;

        }


        /* ==========================================
           SEARCH
           ========================================== */

        .search-container {

            width: 100%;

            max-width: 650px;

            margin: 0 auto 20px auto;

        }


        .search-container input {

            width: 100%;

            padding: 13px 15px;

            border: 1px solid #cccccc;

            border-radius: 6px;

            font-size: 15px;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background-color: #ffffff;

        }


        .search-container input:focus {

            outline: none;

            border-color: #092A3D;

            box-shadow:
                0 0 4px
                rgba(9, 42, 61, 0.25);

        }


        /* ==========================================
           ROOM ACTIONS
           ========================================== */

        .room-actions {

            margin-bottom: 20px;

        }


        .action-button {

            display: inline-block;

            padding: 9px 14px;

            margin: 2px;

            border-radius: 5px;

            text-decoration: none;

            color: #ffffff;

            font-size: 13px;

            font-weight: bold;

            transition: 0.3s;

        }


        .add-button {

            background-color: #198754;

        }


        .add-button:hover {

            background-color: #157347;

        }


        .update-button {

            background-color: #092A3D;

        }


        .update-button:hover {

            background-color: #198754;

        }


        .delete-button {

            background-color: #dc3545;

        }


        .delete-button:hover {

            background-color: #b02a37;

        }


        /* ==========================================
           ROOM TABLE
           ========================================== */

        .room-management-container {

            width: 100%;

            background-color: #ffffff;

            border-radius: 8px;

            overflow-x: auto;

            box-shadow:
                0 2px 8px
                rgba(0, 0, 0, 0.08);

        }


        .room-management-container table {

            width: 100%;

            min-width: 950px;

            border-collapse: collapse;

        }


        .room-management-container th,

        .room-management-container td {

            padding: 11px 10px;

            text-align: center;

            border: 1px solid #dddddd;

            vertical-align: middle;

        }


        .room-management-container th {

            background-color: #092A3D;

            color: #ffffff;

            font-size: 13px;

        }


        .room-management-container td {

            font-size: 13px;

        }


        .room-management-container tbody tr:nth-child(even) {

            background-color: #f8fafc;

        }


        .room-management-container tbody tr:hover {

            background-color: #eef5f8;

        }


        /* ==========================================
           ROOM PHOTO
           ========================================== */

        .room-photo {

            width: 90px;

            height: 65px;

            object-fit: cover;

            border-radius: 7px;

            border: 1px solid #dddddd;

            display: block;

            margin: auto;

        }


        .no-photo {

            width: 90px;

            height: 65px;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #eeeeee;

            color: #777777;

            border-radius: 7px;

            font-size: 11px;

            margin: auto;

        }


        /* ==========================================
           ROOM NAME
           ========================================== */

        .room-name {

            font-weight: bold;

            color: #092A3D;

        }


        /* ==========================================
           STATUS
           ========================================== */

        .status {

            display: inline-block;

            padding: 6px 10px;

            border-radius: 15px;

            font-size: 12px;

            font-weight: bold;

        }


        .status-available {

            background-color: #d1e7dd;

            color: #0f5132;

        }


        .status-occupied {

            background-color: #f8d7da;

            color: #842029;

        }


        .status-other {

            background-color: #e2e3e5;

            color: #41464b;

        }


        /* ==========================================
           NO ROOMS
           ========================================== */

        .no-rooms {

            text-align: center;

            padding: 25px;

            color: #666666;

        }


        /* ==========================================
           BACK BUTTON
           ========================================== */

        .back-button {

            display: inline-block;

            margin-top: 25px;

            padding: 11px 18px;

            background-color: #092A3D;

            color: #ffffff;

            text-decoration: none;

            border-radius: 6px;

            font-weight: bold;

            transition: 0.3s;

        }


        .back-button:hover {

            background-color: #198754;

        }


        /* ==========================================
           FOOTER
           ========================================== */

        footer {

            margin-top: 40px;

            background-color: #092A3D;

            color: #ffffff;

            text-align: center;

            padding: 15px;

        }


        .footer-bottom p {

            margin: 0;

        }


        /* ==========================================
           RESPONSIVE
           ========================================== */

        @media (max-width: 1000px) {

            header {

                padding: 18px 20px;

            }


            header h1 {

                font-size: 22px;

            }


            .room-stats {

                grid-template-columns:
                    repeat(2, 1fr);

            }

        }


        @media (max-width: 700px) {

            header {

                flex-direction: column;

                text-align: center;

                padding: 18px 12px;

            }


            header h1 {

                font-size: 20px;

            }


            nav {

                justify-content: center;

            }


            nav a {

                padding: 8px 10px;

                font-size: 12px;

            }


            main {

                padding: 15px 8px;

            }


            .page-card {

                padding: 18px 10px;

            }


            h2 {

                font-size: 21px;

            }


            .room-stats {

                grid-template-columns:
                    1fr 1fr;

                gap: 10px;

            }


            .stat-card {

                padding: 15px 10px;

            }


            .stat-card h3 {

                font-size: 13px;

            }


            .stat-number {

                font-size: 23px;

            }


            .room-management-container {

                overflow-x: auto;

            }


            .room-management-container table {

                min-width: 950px;

            }


            .room-management-container th,

            .room-management-container td {

                padding: 7px;

                font-size: 11px;

            }


            .action-button {

                padding: 6px 8px;

                font-size: 11px;

            }


            .room-photo,

            .no-photo {

                width: 75px;

                height: 55px;

            }

        }


        @media (max-width: 450px) {

            .room-stats {

                grid-template-columns: 1fr;

            }


            .stat-card {

                padding: 12px;

            }


            .room-management-container table {

                min-width: 900px;

            }

        }

    </style>

</head>


<body class="admin-page">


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

        <a
            href="admin_guests.php"
        >
            GUESTS
        </a>

        <a
            href="logout.php"
        >
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="page-card">


        <h2>
            Room Management
        </h2>


        <!-- =====================================================
             ROOM STATISTICS
             ===================================================== -->

        <div class="room-stats">


            <div class="stat-card">

                <h3>
                    Total Rooms
                </h3>

                <div class="stat-number total-number">

                    <?php

                    echo e($totalRooms);

                    ?>

                </div>

            </div>


            <div class="stat-card">

                <h3>
                    Available Rooms
                </h3>

                <div class="stat-number available-number">

                    <?php

                    echo e($availableRooms);

                    ?>

                </div>

            </div>


            <div class="stat-card">

                <h3>
                    Occupied Rooms
                </h3>

                <div class="stat-number occupied-number">

                    <?php

                    echo e($occupiedRooms);

                    ?>

                </div>

            </div>


            <div class="stat-card">

                <h3>
                    Other Status
                </h3>

                <div class="stat-number other-number">

                    <?php

                    echo e($otherRooms);

                    ?>

                </div>

            </div>


        </div>


        <!-- =====================================================
             SEARCH ROOMS
             ===================================================== -->

        <div class="search-container">

            <input
                type="text"
                id="roomSearch"
                placeholder="Search by room number, name, type, price, or status..."
                onkeyup="searchRooms()"
            >

        </div>


        <!-- =====================================================
             ADD ROOM
             ===================================================== -->

        <div class="room-actions">

            <a
                class="action-button add-button"
                href="add_room.php"
            >
                + Add Room
            </a>

        </div>


        <!-- =====================================================
             ROOM TABLE
             ===================================================== -->

        <div class="room-management-container">

            <table id="roomTable">

                <thead>

                    <tr>

                        <th>
                            Room ID
                        </th>

                        <th>
                            Photo
                        </th>

                        <th>
                            Room Number
                        </th>

                        <th>
                            Room Name
                        </th>

                        <th>
                            Room Type
                        </th>

                        <th>
                            Price Per Night
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>

                <?php

                if (count($rooms) > 0) {

                    foreach ($rooms as $row) {

                        $roomID =
                            (int) $row["room_id"];

                        $roomNumber =
                            e(
                                $row["room_number"]
                            );

                        $roomName =
                            !empty($row["room_name"])
                            ? e(
                                $row["room_name"]
                            )
                            : "Not Set";

                        $roomType =
                            e(
                                $row["type"]
                            );

                        $roomStatus =
                            $row["status"] ?? "";

                        $roomStatusText =
                            e(
                                $roomStatus
                            );

                        $roomPhoto =
                            $row["room_photo"] ?? "";

                        $price =
                            (float)
                            $row["price_per_night"];

                ?>

                    <tr>


                        <!-- ROOM ID -->

                        <td>

                            <?php
                            echo e($roomID);
                            ?>

                        </td>


                        <!-- ROOM PHOTO -->

                        <td>

                            <?php

                            if (
                                !empty($roomPhoto) &&
                                file_exists($roomPhoto)
                            ) {

                            ?>

                                <img
                                    src="<?php
                                        echo e($roomPhoto);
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


                        <!-- ROOM NUMBER -->

                        <td>

                            <?php
                            echo $roomNumber;
                            ?>

                        </td>


                        <!-- ROOM NAME -->

                        <td class="room-name">

                            <?php
                            echo $roomName;
                            ?>

                        </td>


                        <!-- ROOM TYPE -->

                        <td>

                            <?php
                            echo $roomType;
                            ?>

                        </td>


                        <!-- PRICE -->

                        <td>

                            <?php

                            echo number_format(
                                $price
                            );

                            ?>

                            RWF

                        </td>


                        <!-- STATUS -->

                        <td>

                            <?php

                            if (
                                $roomStatus === "Available"
                            ) {

                            ?>

                                <span
                                    class="status status-available"
                                >
                                    Available
                                </span>

                            <?php

                            } elseif (
                                $roomStatus === "Occupied"
                            ) {

                            ?>

                                <span
                                    class="status status-occupied"
                                >
                                    Occupied
                                </span>

                            <?php

                            } else {

                            ?>

                                <span
                                    class="status status-other"
                                >

                                    <?php
                                    echo $roomStatusText;
                                    ?>

                                </span>

                            <?php

                            }

                            ?>

                        </td>


                        <!-- ACTION -->

                        <td>


                            <a
                                class="action-button update-button"
                                href="edit_room.php?room_id=<?php
                                    echo $roomID;
                                ?>"
                            >
                                Update
                            </a>


                            <a
                                class="action-button delete-button"
                                href="delete_room.php?id=<?php
                                    echo $roomID;
                                ?>"
                                onclick="return confirm(
                                    'Are you sure you want to open the room deletion page?'
                                );"
                            >
                                Delete
                            </a>


                        </td>


                    </tr>

                <?php

                    }

                } else {

                ?>

                    <tr>

                        <td
                            colspan="8"
                            class="no-rooms"
                        >
                            No rooms found.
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


    </div>


</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


<script>

function searchRooms() {

    const input =
        document.getElementById(
            "roomSearch"
        );

    const filter =
        input.value.toLowerCase().trim();

    const table =
        document.getElementById(
            "roomTable"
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