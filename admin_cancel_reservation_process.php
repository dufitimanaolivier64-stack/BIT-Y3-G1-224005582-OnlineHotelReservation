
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
   CHECK ADMIN ROLE
   ========================================================= */

$sql = "SELECT role
        FROM users
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error.");

}

$stmt->bind_param(
    "i",
    $userID
);

$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows != 1) {

    $stmt->close();

    die("User account not found.");

}

$user = $result->fetch_assoc();

$stmt->close();


if ($user["role"] !== "admin") {

    http_response_code(403);

    die(
        "Access denied. Only administrators can cancel reservations."
    );

}


/* =========================================================
   VALIDATE RESERVATION ID
   ========================================================= */

if (!isset($_GET["id"])) {

    die("Reservation ID is missing.");

}


$reservationID = filter_var(
    $_GET["id"],
    FILTER_VALIDATE_INT
);


if (
    $reservationID === false ||
    $reservationID <= 0
) {

    die("Invalid reservation ID.");

}


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       GET RESERVATION AND LOCK IT
       ===================================================== */

    $sql = "SELECT
                r.reservation_id,
                r.guest_id,
                r.room_id,
                r.check_in,
                r.check_out,
                r.status,
                r.total,

                g.full_name,
                g.email,

                rm.room_number,
                rm.room_name,
                rm.room_photo,
                rm.type,
                rm.status AS room_status

            FROM reservations r

            INNER JOIN guests g
                ON r.guest_id = g.guest_id

            INNER JOIN rooms rm
                ON r.room_id = rm.room_id

            WHERE r.reservation_id = ?

            FOR UPDATE";


    $stmt = $conn->prepare($sql);


    if (!$stmt) {

        throw new Exception(
            "Database error while finding reservation."
        );

    }


    $stmt->bind_param(
        "i",
        $reservationID
    );


    $stmt->execute();

    $result = $stmt->get_result();


    if ($result->num_rows != 1) {

        $stmt->close();

        throw new Exception(
            "Reservation not found."
        );

    }


    $reservation = $result->fetch_assoc();

    $stmt->close();


    /* =====================================================
       GET CURRENT STATUS
       ===================================================== */

    $currentStatus = $reservation["status"];

    $roomID = (int) $reservation["room_id"];


    /* =====================================================
       ONLY PENDING OR CONFIRMED CAN BE CANCELLED
       ===================================================== */

    if (
        $currentStatus !== "Pending" &&
        $currentStatus !== "Confirmed"
    ) {

        throw new Exception(
            "Only Pending or Confirmed reservations can be " .
            "cancelled. The current status is " .
            htmlspecialchars(
                $currentStatus,
                ENT_QUOTES,
                "UTF-8"
            ) .
            "."
        );

    }


    /* =====================================================
       CANCEL RESERVATION
       ===================================================== */

    $sql = "UPDATE reservations

            SET status = 'Cancelled'

            WHERE reservation_id = ?

            AND status IN ('Pending', 'Confirmed')";


    $stmt = $conn->prepare($sql);


    if (!$stmt) {

        throw new Exception(
            "Database error while cancelling reservation."
        );

    }


    $stmt->bind_param(
        "i",
        $reservationID
    );


    $stmt->execute();


    if ($stmt->affected_rows != 1) {

        $stmt->close();

        throw new Exception(
            "The reservation could not be cancelled. " .
            "Its status may have changed."
        );

    }


    $stmt->close();


    /* =====================================================
       CHECK FOR OTHER ACTIVE RESERVATIONS
       ===================================================== */

    /*
     * We do NOT automatically make the room available yet.
     *
     * First we check whether another Pending, Confirmed,
     * or Checked-In reservation is using the same room.
     */

    $sql = "SELECT COUNT(*) AS active_reservations

            FROM reservations

            WHERE room_id = ?

            AND reservation_id != ?

            AND status IN (
                'Pending',
                'Confirmed',
                'Checked-In'
            )";


    $stmt = $conn->prepare($sql);


    if (!$stmt) {

        throw new Exception(
            "Database error while checking room reservations."
        );

    }


    $stmt->bind_param(
        "ii",
        $roomID,
        $reservationID
    );


    $stmt->execute();

    $activeResult = $stmt->get_result();

    $activeRow = $activeResult->fetch_assoc();

    $stmt->close();


    $activeReservations = (int)
        $activeRow["active_reservations"];


    /* =====================================================
       UPDATE ROOM STATUS ONLY WHEN NO ACTIVE RESERVATION
       EXISTS
       ===================================================== */

    if ($activeReservations == 0) {


        $sql = "UPDATE rooms

                SET status = 'Available'

                WHERE room_id = ?";


        $stmt = $conn->prepare($sql);


        if (!$stmt) {

            throw new Exception(
                "Database error while updating room status."
            );

        }


        $stmt->bind_param(
            "i",
            $roomID
        );


        $stmt->execute();


        /*
         * affected_rows can be 0 if the room was already
         * Available. That is not an error.
         */

        $stmt->close();

    }


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


} catch (Exception $e) {


    /* =====================================================
       ROLLBACK TRANSACTION
       ===================================================== */

    $conn->rollback();


    die(
        "Reservation cancellation failed: " .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            "UTF-8"
        )
    );

}


/* =========================================================
   FORMAT INFORMATION FOR SUCCESS PAGE
   ========================================================= */

$guestName = $reservation["full_name"];

$roomNumber = $reservation["room_number"];

$roomName = $reservation["room_name"];

$roomType = $reservation["type"];

$roomPhoto = $reservation["room_photo"];

$checkIn = $reservation["check_in"];

$checkOut = $reservation["check_out"];

$total = (float) $reservation["total"];


/* =========================================================
   CALCULATE NUMBER OF NIGHTS
   ========================================================= */

$checkInDate = new DateTime($checkIn);

$checkOutDate = new DateTime($checkOut);

$nights = $checkInDate->diff($checkOutDate)->days;


if ($nights < 1) {

    $nights = 1;

}


/* =========================================================
   CHECK ROOM PHOTO
   ========================================================= */

$hasPhoto = false;

if (
    !empty($roomPhoto) &&
    file_exists($roomPhoto)
) {

    $hasPhoto = true;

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
        Reservation Cancelled - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            min-height: 100vh;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif;

            background: #f4f7f9;

            color: #092A3D;

            display: flex;

            flex-direction: column;

        }


        header {

            background: #092A3D;

            color: white;

            padding: 20px;

            text-align: center;

        }


        header h1 {

            margin: 0 0 15px;

        }


        nav {

            display: flex;

            justify-content: center;

            gap: 20px;

            flex-wrap: wrap;

        }


        nav a {

            color: white;

            text-decoration: none;

            font-weight: bold;

        }


        nav a:hover {

            text-decoration: underline;

        }


        main {

            width: 94%;

            max-width: 900px;

            margin: 40px auto;

            flex: 1;

        }


        .success-card {

            background: white;

            padding: 30px;

            border-radius: 12px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08);

        }


        .title {

            text-align: center;

            margin-bottom: 25px;

        }


        .title h2 {

            margin-bottom: 10px;

        }


        .room-section {

            display: flex;

            gap: 20px;

            align-items: center;

            background: #f7f9fa;

            padding: 20px;

            border-radius: 10px;

            margin-bottom: 25px;

        }


        .room-section img {

            width: 180px;

            height: 130px;

            object-fit: cover;

            border-radius: 8px;

        }


        .no-photo {

            width: 180px;

            height: 130px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #e5eaed;

            border-radius: 8px;

            color: #666;

            text-align: center;

        }


        .room-info h3 {

            margin-top: 0;

        }


        .details {

            width: 100%;

            border-collapse: collapse;

        }


        .details th,

        .details td {

            padding: 12px;

            border-bottom: 1px solid #ddd;

            text-align: left;

        }


        .details th {

            width: 35%;

            background: #f7f9fa;

        }


        .cancelled {

            display: inline-block;

            padding: 7px 14px;

            border-radius: 20px;

            background: #dc3545;

            color: white;

            font-weight: bold;

        }


        .available {

            display: inline-block;

            padding: 7px 14px;

            border-radius: 20px;

            background: #198754;

            color: white;

            font-weight: bold;

        }


        .buttons {

            display: flex;

            justify-content: center;

            gap: 12px;

            flex-wrap: wrap;

            margin-top: 30px;

        }


        .button {

            display: inline-block;

            padding: 12px 18px;

            border-radius: 6px;

            background: #092A3D;

            color: white;

            text-decoration: none;

            font-weight: bold;

        }


        .button:hover {

            opacity: 0.9;

        }


        footer {

            background: #092A3D;

            color: white;

            text-align: center;

            padding: 20px;

            margin-top: auto;

        }


        @media (max-width: 650px) {

            .room-section {

                flex-direction: column;

                text-align: center;

            }


            .room-section img,

            .no-photo {

                width: 100%;

                max-width: 300px;

            }


            .details th,

            .details td {

                display: block;

                width: 100%;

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


        <a href="admin_cancel_reservation.php">
            CANCEL RESERVATIONS
        </a>


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="success-card">


        <div class="title">

            <h2>
                Reservation Cancelled Successfully
            </h2>

            <p>
                The reservation has been cancelled successfully.
            </p>

        </div>


        <?php if ($hasPhoto): ?>

            <div class="room-section">

                <img
                    src="<?php
                    echo htmlspecialchars(
                        $roomPhoto,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>"
                    alt="Room Photo"
                >


                <div class="room-info">

                    <h3>

                        <?php
                        echo htmlspecialchars(
                            $roomName,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </h3>


                    <p>

                        <strong>
                            Room Number:
                        </strong>


                        <?php
                        echo htmlspecialchars(
                            $roomNumber,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </p>


                    <p>

                        <strong>
                            Room Type:
                        </strong>


                        <?php
                        echo htmlspecialchars(
                            $roomType,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </p>

                </div>

            </div>


        <?php else: ?>


            <div class="room-section">

                <div class="room-info">

                    <h3>

                        <?php
                        echo htmlspecialchars(
                            $roomName,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </h3>


                    <p>

                        <strong>
                            Room Number:
                        </strong>


                        <?php
                        echo htmlspecialchars(
                            $roomNumber,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </p>


                    <p>

                        <strong>
                            Room Type:
                        </strong>


                        <?php
                        echo htmlspecialchars(
                            $roomType,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </p>

                </div>

            </div>


        <?php endif; ?>


        <table class="details">


            <tr>

                <th>
                    Guest Name
                </th>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $guestName,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Reservation ID
                </th>

                <td>

                    <?php
                    echo (int) $reservationID;
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Check-In
                </th>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $checkIn,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Check-Out
                </th>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $checkOut,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Number of Nights
                </th>

                <td>

                    <?php
                    echo (int) $nights;
                    ?>

                </td>

            </tr>


            <tr>

                <th>
                    Total
                </th>

                <td>

                    <?php
                    echo number_format(
                        $total,
                        2
                    );
                    ?>

                    RWF

                </td>

            </tr>


            <tr>

                <th>
                    Reservation Status
                </th>

                <td>

                    <span class="cancelled">
                        Cancelled
                    </span>

                </td>

            </tr>


            <tr>

                <th>
                    Room Status
                </th>

                <td>

                    <span class="available">
                        <?php

                        if ($activeReservations == 0) {

                            echo "Available";

                        } else {

                            echo "Still in use";

                        }

                        ?>
                    </span>

                </td>

            </tr>


        </table>


        <div class="buttons">


            <a
                href="admin_cancel_reservation.php"
                class="button"
            >
                BACK TO CANCEL RESERVATIONS
            </a>


            <a
                href="admin_reservations.php"
                class="button"
            >
                VIEW ALL RESERVATIONS
            </a>


            <a
                href="admin_dashboard.php"
                class="button"
            >
                ADMIN DASHBOARD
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
