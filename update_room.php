<?php

include "db_connect.php";

$sql = "SELECT room_id, room_number, type, price_per_night, status
        FROM rooms";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Update Room</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body class="admin-page">

<header>

    <h1>Online Hotel Reservation System</h1>

    <nav>

        <a href="admin_dashboard.php">ADMIN DASHBOARD</a>
        <a href="admin_rooms.php">VIEW ROOMS</a>
        <a href="add_room.php">ADD ROOM</a>
        <a href="logout.php">LOGOUT</a>

    </nav>

</header>

<main>

    <h2>Update Room</h2>

    <table border="1">

        <tr>

            <th>Room ID</th>
            <th>Room Number</th>
            <th>Room Type</th>
            <th>Price Per Night</th>
            <th>Status</th>
            <th>Action</th>

        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

        <tr>

            <td><?php echo $row["room_id"]; ?></td>

            <td><?php echo $row["room_number"]; ?></td>

            <td><?php echo $row["type"]; ?></td>

            <td><?php echo $row["price_per_night"]; ?> RWF</td>

            <td><?php echo $row["status"]; ?></td>

            <td>
                <a href="edit_room.php?room_id=<?php echo $row["room_id"]; ?>">
                    Edit
                </a>
            </td>

        </tr>

        <?php } ?>

    </table>

    <br>

    <a href="admin_dashboard.php">Back to Admin Dashboard</a>

</main>

</body>

</html>