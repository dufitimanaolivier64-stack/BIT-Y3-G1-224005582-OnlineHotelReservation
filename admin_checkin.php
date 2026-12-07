<?php
include "db_connect.php";

$sql = "SELECT
            reservations.reservation_id,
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
    <title>Admin - Guest Check-In</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="admin-page">

<header>
    <h1>Online Hotel Reservation System</h1>

    <nav>
        <a href="admin_dashboard.php">ADMIN DASHBOARD</a>
        <a href="logout.php">LOGOUT</a>
    </nav>
</header>

<main>

    <h2>Guest Check-In</h2>

    <table border="1">

        <tr>
            <th>Reservation ID</th>
            <th>Guest</th>
            <th>Room Number</th>
            <th>Room Type</th>
            <th>Check-In Date</th>
            <th>Check-Out Date</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

        <tr>

            <td>
                <?php echo $row["reservation_id"]; ?>
            </td>

            <td>
                <?php echo $row["username"]; ?>
            </td>

            <td>
                <?php echo $row["room_number"]; ?>
            </td>

            <td>
                <?php echo $row["type"]; ?>
            </td>

            <td>
                <?php echo $row["check_in"]; ?>
            </td>

            <td>
                <?php echo $row["check_out"]; ?>
            </td>

            <td>
                <?php echo $row["status"]; ?>
            </td>

            <td>
                <?php
                if ($row["status"] == "Confirmed") {
                ?>
                    <a href="admin_checkin_process.php?id=<?php echo $row["reservation_id"]; ?>">
                        Check-In
                    </a>
                <?php
                } elseif ($row["status"] == "Checked-In") {
                    echo "Already Checked-In";
                } else {
                    echo "Not Available";
                }
                ?>
            </td>

        </tr>

        <?php } ?>

    </table>

    <br>

    <a href="admin_dashboard.php">Back to Admin Dashboard</a>

</main>

<footer>

   
    <P1 class="footer-bottom">
        <p>&copy; 2026 Online Hotel Reservation System</p>
   </P1>

</footer>

</body>
</html>