<?php

include "db_connect.php";

$sql = "SELECT
            reservations.reservation_id,
            reservations.guest_id,
            reservations.room_id,
            reservations.check_in,
            reservations.check_out,
            reservations.status,
            reservations.total,
            users.username,
            rooms.room_number,
            rooms.type
        FROM reservations
        LEFT JOIN guests
            ON reservations.guest_id = guests.guest_id
        LEFT JOIN users
            ON guests.user_id = users.user_id
        LEFT JOIN rooms
            ON reservations.room_id = rooms.room_id
        ORDER BY reservations.reservation_id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin - Cancel Reservation</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body class="admin-page">

<header>

    <h1>Online Hotel Reservation System</h1>

    <nav>

        <a href="admin_dashboard.php">ADMIN DASHBOARD</a>
        <a href="admin_reservations.php">VIEW RESERVATIONS</a>
        <a href="reservation_update_list.php">UPDATE RESERVATION</a>
        <a href="logout.php">LOGOUT</a>

    </nav>

</header>

<main>

    <h2>Cancel Reservation</h2>

    <div class="reservation-container">

    <table border="1">
        <tr>

            <th>Reservation ID</th>
            <th>Guest</th>
            <th>Room</th>
            <th>Check-In</th>
            <th>Check-Out</th>
            <th>Status</th>
            <th>Total</th>
            <th>Action</th>

        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

        <tr>

            <td>
                <?php echo $row["reservation_id"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["username"] ?? "Unknown"); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["type"] ?? "Unknown"); ?>
                -
                <?php echo htmlspecialchars($row["room_number"] ?? ""); ?>
            </td>

            <td>
                <?php echo $row["check_in"]; ?>
            </td>

            <td>
                <?php echo $row["check_out"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["status"]); ?>
            </td>

            <td>
                <?php echo $row["total"]; ?> RWF
            </td>

            <td>

                <?php if (
                    $row["status"] != "Cancelled" &&
                    $row["status"] != "Rejected"
                ) { ?>

                    <a href="admin_cancel_reservation_process.php?id=<?php echo $row["reservation_id"]; ?>">
                        Cancel
                    </a>

                <?php } else { ?>

                    Not Available

                <?php } ?>

            </td>

        </tr>

        <?php } ?>

        </table>

</div>

    <br>

    <a href="admin_dashboard.php">
        Back to Admin Dashboard
    </a>

</main>

</body>

</html>