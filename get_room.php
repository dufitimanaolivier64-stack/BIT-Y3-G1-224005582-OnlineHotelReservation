<?php

include "db_connect.php";

if (isset($_GET["room_id"])) {

    $roomID = $_GET["room_id"];

    $sql = "SELECT room_id, type, price_per_night
            FROM rooms
            WHERE room_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $roomID);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $room = $result->fetch_assoc();

        echo json_encode([
            "success" => true,
            "room_id" => $room["room_id"],
            "type" => $room["type"],
            "price" => $room["price_per_night"]
        ]);

    } else {

        echo json_encode([
            "success" => false
        ]);
    }

} else {

    echo json_encode([
        "success" => false
    ]);
}

?>