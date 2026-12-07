<?php

header("Content-Type: application/json");

require_once "db_connect.php";


$response = [
    "success" => false,
    "rooms" => [],
    "message" => ""
];


try {

    /*
    =========================================================
    GET ROOMS WITH REAL RESERVATION STATUS
    =========================================================

    This uses the same room-status logic as rooms.php.

    An active Pending, Confirmed, or Checked-In
    reservation makes the room Occupied for guests.
    */

    $sql = "
        SELECT
            r.room_id,
            r.room_number,
            r.room_name,
            r.room_photo,
            r.type,
            r.price_per_night,
            r.status,

            CASE

                WHEN r.status = 'Maintenance'
                    THEN 'Maintenance'

                WHEN EXISTS (
                    SELECT 1
                    FROM reservations res
                    WHERE res.room_id = r.room_id
                    AND res.status IN (
                        'Pending',
                        'Confirmed',
                        'Checked-In'
                    )
                )
                    THEN 'Occupied'

                WHEN r.status = 'Occupied'
                    THEN 'Occupied'

                WHEN r.status = 'Available'
                    THEN 'Available'

                ELSE r.status

            END AS guest_status

        FROM rooms r

        ORDER BY r.room_id ASC
    ";


    $result = $conn->query($sql);


    if (!$result) {

        throw new Exception(
            "Database query failed."
        );

    }


    while ($room = $result->fetch_assoc()) {

        $response["rooms"][] = [

            "room_id" =>
                (int) $room["room_id"],

            "room_number" =>
                $room["room_number"],

            "room_name" =>
                $room["room_name"],

            "room_photo" =>
                $room["room_photo"],

            "type" =>
                $room["type"],

            "price_per_night" =>
                (float) $room["price_per_night"],

            "status" =>
                $room["guest_status"]

        ];

    }


    $response["success"] = true;

    $response["message"] =
        "Rooms loaded successfully.";


} catch (Exception $e) {

    http_response_code(500);

    $response["message"] =
        "Unable to load rooms.";

}


echo json_encode($response);


$conn->close();

?>