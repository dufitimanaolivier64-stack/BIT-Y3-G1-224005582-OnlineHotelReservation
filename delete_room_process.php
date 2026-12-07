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

    http_response_code(500);

    die("Database error.");

}

$roleStmt->bind_param("i", $userID);
$roleStmt->execute();

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows === 0) {

    $roleStmt->close();

    http_response_code(403);

    die("User account not found.");

}

$user = $roleResult->fetch_assoc();

$roleStmt->close();


if (strtolower(trim($user["role"])) !== "admin") {

    http_response_code(403);

    die(
        "Access denied. Only administrators can delete rooms."
    );

}


/* =========================================================
   VALIDATE ROOM ID
   ========================================================= */

if (!isset($_GET["room_id"])) {

    die("Room ID is missing.");

}

$room_id = filter_var(
    $_GET["room_id"],
    FILTER_VALIDATE_INT
);

if (
    $room_id === false ||
    $room_id === null ||
    $room_id <= 0
) {

    die("Invalid room ID.");

}


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();

try {


    /* =====================================================
       LOCK ROOM AND GET ROOM INFORMATION
       ===================================================== */

    $roomSQL = "SELECT
                    room_id,
                    room_number,
                    room_name,
                    room_photo,
                    type,
                    price_per_night,
                    status
                FROM rooms
                WHERE room_id = ?
                FOR UPDATE";

    $roomStmt = $conn->prepare($roomSQL);

    if (!$roomStmt) {

        throw new Exception(
            "Could not prepare room query."
        );

    }

    $roomStmt->bind_param(
        "i",
        $room_id
    );

    $roomStmt->execute();

    $roomResult = $roomStmt->get_result();

    if ($roomResult->num_rows === 0) {

        $roomStmt->close();

        throw new Exception(
            "Room not found."
        );

    }

    $room = $roomResult->fetch_assoc();

    $roomStmt->close();


    /* =====================================================
       CHECK RESERVATION HISTORY
       ===================================================== */

    $reservationSQL =
        "SELECT COUNT(*) AS reservation_count
         FROM reservations
         WHERE room_id = ?";

    $reservationStmt =
        $conn->prepare($reservationSQL);

    if (!$reservationStmt) {

        throw new Exception(
            "Could not verify reservation history."
        );

    }

    $reservationStmt->bind_param(
        "i",
        $room_id
    );

    $reservationStmt->execute();

    $reservationResult =
        $reservationStmt->get_result();

    $reservationData =
        $reservationResult->fetch_assoc();

    $reservationStmt->close();

    $reservationCount =
        (int) $reservationData["reservation_count"];


    /* =====================================================
       DO NOT DELETE ROOM WITH RESERVATION HISTORY
       ===================================================== */

    if ($reservationCount > 0) {

        $conn->rollback();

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
                Room Cannot Be Deleted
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

                    margin: 0;

                    min-height: 100vh;

                    display: flex;

                    flex-direction: column;

                    background-color: #f4f6f8;

                }

                main {

                    flex: 1;

                    padding: 30px 20px;

                }

                .message-container {

                    max-width: 650px;

                    margin: 30px auto;

                    background: white;

                    padding: 30px;

                    border-radius: 15px;

                    box-shadow:
                        0 4px 15px
                        rgba(0, 0, 0, 0.12);

                    text-align: center;

                }

                .message-container h2 {

                    color: #dc3545;

                    margin-bottom: 15px;

                }

                .warning-box {

                    background-color: #fff3cd;

                    border: 1px solid #ffecb5;

                    color: #664d03;

                    padding: 18px;

                    border-radius: 8px;

                    line-height: 1.6;

                    margin: 20px 0;

                }

                .room-info {

                    width: 100%;

                    border-collapse: collapse;

                    margin: 20px 0;

                }

                .room-info th,
                .room-info td {

                    border: 1px solid #ddd;

                    padding: 10px;

                    text-align: left;

                }

                .room-info th {

                    background-color: #092A3D;

                    color: white;

                }

                .button-container {

                    margin-top: 25px;

                }

                .button {

                    display: inline-block;

                    padding: 11px 20px;

                    margin: 5px;

                    border-radius: 7px;

                    text-decoration: none;

                    font-weight: bold;

                }

                .primary-button {

                    background-color: #092A3D;

                    color: white;

                }

                .secondary-button {

                    background-color: #6c757d;

                    color: white;

                }

                footer {

                    text-align: center;

                    padding: 15px;

                    margin-top: auto;

                }

                @media (max-width: 600px) {

                    .message-container {

                        padding: 20px;

                    }

                    .room-info {

                        font-size: 14px;

                    }

                    .button {

                        display: block;

                        margin: 10px 0;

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

            <div class="message-container">

                <h2>
                    Room Cannot Be Deleted
                </h2>


                <div class="warning-box">

                    This room has

                    <strong>
                        <?php
                        echo $reservationCount;
                        ?>
                    </strong>

                    reservation record(s).

                    <br><br>

                    The room cannot be deleted because
                    its reservation history must be preserved.

                </div>


                <table class="room-info">

                    <tr>

                        <th>
                            Room Number
                        </th>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $room["room_number"]
                            );
                            ?>
                        </td>

                    </tr>


                    <tr>

                        <th>
                            Room Name
                        </th>

                        <td>

                            <?php

                            if (
                                !empty($room["room_name"])
                            ) {

                                echo htmlspecialchars(
                                    $room["room_name"]
                                );

                            } else {

                                echo "Unnamed Room";

                            }

                            ?>

                        </td>

                    </tr>


                    <tr>

                        <th>
                            Room Type
                        </th>

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $room["type"]
                            );
                            ?>

                        </td>

                    </tr>


                    <tr>

                        <th>
                            Status
                        </th>

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $room["status"]
                            );
                            ?>

                        </td>

                    </tr>

                </table>


                <div class="button-container">

                    <a
                        href="admin_rooms.php"
                        class="button primary-button"
                    >
                        Back to Room Management
                    </a>


                    <a
                        href="admin_reservation_history.php"
                        class="button secondary-button"
                    >
                        View Reservation History
                    </a>

                </div>

            </div>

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

        exit();

    }


    /* =====================================================
       DELETE ROOM
       ===================================================== */

    $deleteSQL =
        "DELETE FROM rooms
         WHERE room_id = ?";

    $deleteStmt =
        $conn->prepare($deleteSQL);

    if (!$deleteStmt) {

        throw new Exception(
            "Could not prepare room deletion."
        );

    }

    $deleteStmt->bind_param(
        "i",
        $room_id
    );

    $deleteStmt->execute();


    if ($deleteStmt->affected_rows !== 1) {

        $deleteStmt->close();

        throw new Exception(
            "The room could not be deleted."
        );

    }

    $deleteStmt->close();


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


} catch (Exception $e) {

    $conn->rollback();

    http_response_code(500);

    die(
        "Room deletion failed: " .
        htmlspecialchars(
            $e->getMessage()
        )
    );

}


/* =========================================================
   DELETE ROOM PHOTO AFTER SUCCESSFUL DATABASE DELETE
   ========================================================= */

if (
    !empty($room["room_photo"]) &&
    file_exists($room["room_photo"])
) {

    if (!unlink($room["room_photo"])) {

        /*
         * The room was already successfully deleted
         * from the database. Therefore, do not undo
         * the database operation if photo deletion fails.
         */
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
        Room Deleted Successfully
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

            margin: 0;

            min-height: 100vh;

            display: flex;

            flex-direction: column;

            background-color: #f4f6f8;

        }

        main {

            flex: 1;

            padding: 30px 20px;

        }

        .success-container {

            max-width: 650px;

            margin: 30px auto;

            background: white;

            padding: 30px;

            border-radius: 15px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.12);

            text-align: center;

        }

        .success-container h2 {

            color: #198754;

            margin-bottom: 20px;

        }

        .success-message {

            background-color: #d1e7dd;

            border: 1px solid #badbcc;

            color: #0f5132;

            padding: 15px;

            border-radius: 8px;

            margin-bottom: 20px;

            line-height: 1.6;

        }

        .room-info {

            width: 100%;

            border-collapse: collapse;

            margin: 20px 0;

        }

        .room-info th,
        .room-info td {

            border: 1px solid #ddd;

            padding: 10px;

            text-align: left;

        }

        .room-info th {

            background-color: #092A3D;

            color: white;

        }

        .button-container {

            margin-top: 25px;

        }

        .button {

            display: inline-block;

            padding: 11px 20px;

            margin: 5px;

            border-radius: 7px;

            text-decoration: none;

            font-weight: bold;

        }

        .primary-button {

            background-color: #092A3D;

            color: white;

        }

        .secondary-button {

            background-color: #198754;

            color: white;

        }

        footer {

            text-align: center;

            padding: 15px;

            margin-top: auto;

        }

        @media (max-width: 600px) {

            .success-container {

                padding: 20px;

            }

            .room-info {

                font-size: 14px;

            }

            .button {

                display: block;

                margin: 10px 0;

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

    <div class="success-container">

        <h2>
            Room Deleted Successfully
        </h2>


        <div class="success-message">

            The room has been successfully removed
            from the hotel room list.

        </div>


        <table class="room-info">

            <tr>

                <th>
                    Room Number
                </th>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $room["room_number"]
                    );
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Room Name
                </th>

                <td>

                    <?php

                    if (
                        !empty($room["room_name"])
                    ) {

                        echo htmlspecialchars(
                            $room["room_name"]
                        );

                    } else {

                        echo "Unnamed Room";

                    }

                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Room Type
                </th>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $room["type"]
                    );
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Price Per Night
                </th>

                <td>

                    <?php

                    echo number_format(
                        (float) $room["price_per_night"]
                    );

                    ?>

                    RWF

                </td>

            </tr>


            <tr>

                <th>
                    Previous Status
                </th>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $room["status"]
                    );
                    ?>

                </td>

            </tr>

        </table>


        <div class="button-container">

            <a
                href="admin_rooms.php"
                class="button primary-button"
            >
                Back to Room Management
            </a>


            <a
                href="add_room.php"
                class="button secondary-button"
            >
                Add New Room
            </a>

        </div>

    </div>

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