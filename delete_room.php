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

$userID = (int) $_SESSION["user_id"];


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    die("Database error.");

}

$roleStmt->bind_param("i", $userID);
$roleStmt->execute();

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows === 0) {

    $roleStmt->close();

    die("User account not found.");

}

$user = $roleResult->fetch_assoc();

$roleStmt->close();


if ($user["role"] !== "admin") {

    die("Access denied. Only administrators can delete rooms.");

}


/* =========================================================
   GET ROOMS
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

    die("Failed to load rooms.");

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
        Delete Room - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        html,
        body {
            min-height: 100%;
        }

        body {

            min-height: 100vh;

            margin: 0;

            display: flex;

            flex-direction: column;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

        }

        main {

            flex: 1;

            padding: 25px 20px;

        }

        .page-container {

            max-width: 1200px;

            margin: 0 auto;

        }

        .page-title {

            text-align: center;

            color: #092A3D;

            margin-bottom: 10px;

        }

        .page-description {

            text-align: center;

            color: #666;

            font-size: 14px;

            margin-bottom: 25px;

        }

        .warning-box {

            max-width: 900px;

            margin: 0 auto 25px;

            padding: 15px 20px;

            background-color: #fff3cd;

            color: #664d03;

            border: 1px solid #ffecb5;

            border-radius: 8px;

            text-align: center;

            line-height: 1.6;

        }

        .table-container {

            width: 100%;

            overflow-x: auto;

            background: white;

            border-radius: 12px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.10);

        }

        .room-table {

            width: 100%;

            border-collapse: collapse;

            min-width: 950px;

        }

        .room-table th {

            background-color: #092A3D;

            color: white;

            padding: 13px 10px;

            text-align: center;

            white-space: nowrap;

        }

        .room-table td {

            padding: 12px 10px;

            border-bottom: 1px solid #ddd;

            text-align: center;

            vertical-align: middle;

        }

        .room-table tr:hover {

            background-color: #f8f9fa;

        }

        .room-photo {

            width: 90px;

            height: 65px;

            object-fit: cover;

            border-radius: 7px;

            border: 1px solid #ddd;

        }

        .no-photo {

            width: 90px;

            height: 65px;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #f1f1f1;

            color: #777;

            border-radius: 7px;

            font-size: 11px;

            text-align: center;

            margin: 0 auto;

        }

        .room-name {

            font-weight: bold;

            color: #092A3D;

        }

        .room-number {

            font-weight: bold;

        }

        .price {

            font-weight: bold;

            white-space: nowrap;

        }

        .status-badge {

            display: inline-block;

            padding: 6px 10px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: bold;

            white-space: nowrap;

        }

        .status-available {

            background-color: #d1e7dd;

            color: #0f5132;

        }

        .status-occupied {

            background-color: #f8d7da;

            color: #842029;

        }

        .status-maintenance {

            background-color: #fff3cd;

            color: #664d03;

        }

        .status-other {

            background-color: #e2e3e5;

            color: #41464b;

        }

        .delete-button {

            display: inline-block;

            padding: 8px 13px;

            background-color: #dc3545;

            color: white;

            text-decoration: none;

            border-radius: 6px;

            font-weight: bold;

            font-size: 13px;

        }

        .delete-button:hover {

            background-color: #bb2d3b;

        }

        .back-link {

            display: block;

            width: fit-content;

            margin: 25px auto 0;

            color: #092A3D;

            text-decoration: none;

            font-weight: bold;

        }

        .back-link:hover {

            text-decoration: underline;

        }

        .empty-message {

            text-align: center;

            padding: 30px;

            color: #666;

            font-size: 16px;

        }

        footer {

            margin-top: auto;

            text-align: center;

            padding: 15px;

        }

        @media (max-width: 600px) {

            main {

                padding: 20px 10px;

            }

            .page-title {

                font-size: 24px;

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
            DASHBOARD
        </a>

        <a href="admin_rooms.php">
            ROOM MANAGEMENT
        </a>

        <a href="add_room.php">
            ADD ROOM
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="page-container">

        <h2 class="page-title">
            Delete Room
        </h2>


        <p class="page-description">

            Select a room below if you want to remove it
            from the system.

        </p>


        <div class="warning-box">

            <strong>Warning:</strong>

            Deleting a room is a permanent action.

            Please make sure the room should no longer
            be used before deleting it.

            Rooms with existing reservations cannot be deleted
            so that reservation history is preserved.

        </div>


        <div class="table-container">

            <table class="room-table">

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Photo</th>

                        <th>Room Number</th>

                        <th>Room Name</th>

                        <th>Room Type</th>

                        <th>Price Per Night</th>

                        <th>Status</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>

                    <?php

                    if ($result->num_rows > 0) {

                        while ($row = $result->fetch_assoc()) {

                            $roomID =
                                (int) $row["room_id"];

                            $roomNumber =
                                $row["room_number"];

                            $roomName =
                                $row["room_name"];

                            $roomPhoto =
                                $row["room_photo"];

                            $roomType =
                                $row["type"];

                            $price =
                                (float) $row["price_per_night"];

                            $status =
                                $row["status"];


                            /* Determine status class */

                            if ($status === "Available") {

                                $statusClass =
                                    "status-available";

                            } elseif ($status === "Occupied") {

                                $statusClass =
                                    "status-occupied";

                            } elseif ($status === "Maintenance") {

                                $statusClass =
                                    "status-maintenance";

                            } else {

                                $statusClass =
                                    "status-other";

                            }

                    ?>

                    <tr>

                        <!-- ID -->

                        <td>

                            <?php
                            echo $roomID;
                            ?>

                        </td>


                        <!-- PHOTO -->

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


                        <!-- ROOM NUMBER -->

                        <td class="room-number">

                            <?php

                            echo htmlspecialchars(
                                $roomNumber
                            );

                            ?>

                        </td>


                        <!-- ROOM NAME -->

                        <td class="room-name">

                            <?php

                            if (!empty($roomName)) {

                                echo htmlspecialchars(
                                    $roomName
                                );

                            } else {

                                echo "Unnamed Room";

                            }

                            ?>

                        </td>


                        <!-- ROOM TYPE -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $roomType
                            );

                            ?>

                        </td>


                        <!-- PRICE -->

                        <td class="price">

                            <?php

                            echo number_format($price);

                            ?>

                            RWF

                        </td>


                        <!-- STATUS -->

                        <td>

                            <span
                                class="status-badge
                                <?php
                                echo $statusClass;
                                ?>"
                            >

                                <?php

                                echo htmlspecialchars(
                                    $status
                                );

                                ?>

                            </span>

                        </td>


                        <!-- DELETE -->

                        <td>

                            <a
                                href="delete_room_process.php?room_id=<?php
                                echo $roomID;
                                ?>"
                                class="delete-button"
                                onclick="return confirm(
                                    'Are you sure you want to delete Room <?php
                                    echo htmlspecialchars(
                                        $roomNumber,
                                        ENT_QUOTES
                                    );
                                    ?>? This action cannot be undone.'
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
                            class="empty-message"
                        >

                            No rooms are currently available.

                        </td>

                    </tr>

                    <?php

                    }

                    ?>

                </tbody>

            </table>

        </div>


        <a
            href="admin_rooms.php"
            class="back-link"
        >

            Back to Room Management

        </a>

    </div>

</main>


<footer>

    <p>
        &copy; 2026 Online Hotel Reservation System
    </p>

</footer>


<script src="js/script.js"></script>


</body>

</html>