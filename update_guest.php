<?php

include "db_connect.php";

$sql = "SELECT 
            guests.guest_id,
            users.user_id,
            users.username,
            users.email
        FROM guests
        INNER JOIN users
        ON guests.user_id = users.user_id";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Update Guest</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body class="admin-page">

<header>

    <h1>Online Hotel Reservation System</h1>

    <nav>

        <a href="admin_dashboard.php">ADMIN DASHBOARD</a>
        <a href="admin_guests.php">VIEW GUESTS</a>
        <a href="update_guest.php">UPDATE GUEST</a>
        <a href="logout.php">LOGOUT</a>

    </nav>

</header>

<main>

    <h2>Update Guest</h2>

    <table border="1">

        <tr>

            <th>Guest ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Action</th>

        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

        <tr>

            <td>
                <?php echo $row["guest_id"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["username"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["email"]); ?>
            </td>

            <td>

                <a href="edit_guest.php?user_id=<?php echo $row["user_id"]; ?>">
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