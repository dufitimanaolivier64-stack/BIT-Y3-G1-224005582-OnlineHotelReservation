<?php

require_once "db_pdo.php";


/*
|--------------------------------------------------------------------------
| PDO Prepared Statement Test
|--------------------------------------------------------------------------
*/

$sql = "SELECT
            room_id,
            room_number,
            room_name,
            type,
            price_per_night,
            status
        FROM rooms
        WHERE status = ?
        ORDER BY room_id ASC";


$stmt = $pdo->prepare($sql);


/*
|--------------------------------------------------------------------------
| Bind the value
|--------------------------------------------------------------------------
*/

$status = "Available";

$stmt->execute([$status]);


/*
|--------------------------------------------------------------------------
| Get Results
|--------------------------------------------------------------------------
*/

$rooms = $stmt->fetchAll();


?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>PDO Test</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f7f9;
            padding: 30px;
        }

        h1 {
            color: #092A3D;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #092A3D;
            color: white;
        }

    </style>

</head>

<body>

    <h1>PDO Prepared Statement Test</h1>


    <div class="success">

        PDO connection and prepared statement are working successfully.

    </div>


    <h2>Available Rooms</h2>


    <?php if (count($rooms) > 0): ?>

        <table>

            <thead>

                <tr>

                    <th>Room ID</th>

                    <th>Room Number</th>

                    <th>Room Name</th>

                    <th>Type</th>

                    <th>Price Per Night</th>

                    <th>Status</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($rooms as $room): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($room["room_id"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($room["room_number"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($room["room_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($room["type"]); ?>
                        </td>

                        <td>
                            <?php
                            echo number_format(
                                (float) $room["price_per_night"]
                            );
                            ?>
                            RWF
                        </td>

                        <td>
                            <?php echo htmlspecialchars($room["status"]); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php else: ?>

        <p>No available rooms found.</p>

    <?php endif; ?>


</body>

</html>