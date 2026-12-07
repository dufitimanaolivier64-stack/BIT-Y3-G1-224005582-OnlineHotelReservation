<?php

require_once "includes/security.php";

include "db_connect.php";


/* =========================================================
   CHECK REQUEST METHOD
   ========================================================= */

requirePostRequest();


/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}

$userID = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if ($userID === false || $userID <= 0) {

    die("Invalid user session.");

}


/* =========================================================
   VERIFY CSRF TOKEN
   ========================================================= */

if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {

    http_response_code(403);

    die(
        "Invalid security token. Please go back and try again."
    );

}


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?
            LIMIT 1";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    die("Database error.");

}

$roleStmt->bind_param(
    "i",
    $userID
);

$roleStmt->execute();

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows === 0) {

    $roleStmt->close();

    die("User account not found.");

}

$user = $roleResult->fetch_assoc();

$roleStmt->close();


if (strtolower(trim($user["role"])) !== "admin") {

    http_response_code(403);

    die(
        "Access denied. Only administrators can update rooms."
    );

}


/* =========================================================
   GET AND VALIDATE ROOM ID
   ========================================================= */

$room_id = filter_input(
    INPUT_POST,
    "room_id",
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
   GET FORM DATA
   ========================================================= */

$room_number = trim(
    $_POST["room_number"] ?? ""
);

$room_name = trim(
    $_POST["room_name"] ?? ""
);

$type = trim(
    $_POST["type"] ?? ""
);

$status = trim(
    $_POST["status"] ?? ""
);

$priceInput = trim(
    $_POST["price_per_night"] ?? ""
);


/* =========================================================
   VALIDATE ROOM NUMBER
   ========================================================= */

if ($room_number === "") {

    die("Room number is required.");

}

if (strlen($room_number) > 50) {

    die("Room number is too long.");

}


/* =========================================================
   VALIDATE ROOM NAME
   ========================================================= */

if ($room_name === "") {

    die("Room name is required.");

}

if (strlen($room_name) > 100) {

    die("Room name is too long.");

}


/* =========================================================
   VALIDATE ROOM TYPE
   ========================================================= */

$allowedRoomTypes = [

    "Single Room",
    "Deux Room",
    "Double Room",
    "Hotel Suite"

];

if (!in_array(
    $type,
    $allowedRoomTypes,
    true
)) {

    die("Invalid room type.");

}


/* =========================================================
   VALIDATE PRICE
   ========================================================= */

if (
    $priceInput === "" ||
    !is_numeric($priceInput)
) {

    die("Please enter a valid room price.");

}

$price_per_night = (float) $priceInput;

if ($price_per_night < 0) {

    die("Room price cannot be negative.");

}


/* =========================================================
   START DATABASE TRANSACTION
   ========================================================= */

if (!$conn->begin_transaction()) {

    die("Failed to start database transaction.");

}


/* =========================================================
   GET CURRENT ROOM INFORMATION
   AND LOCK THE ROOM
   ========================================================= */

$selectSQL = "SELECT
                room_id,
                room_number,
                room_name,
                room_photo,
                type,
                price_per_night,
                status
              FROM rooms
              WHERE room_id = ?
              LIMIT 1
              FOR UPDATE";

$selectStmt = $conn->prepare($selectSQL);

if (!$selectStmt) {

    $conn->rollback();

    die("Database error.");

}

$selectStmt->bind_param(
    "i",
    $room_id
);

if (!$selectStmt->execute()) {

    $selectStmt->close();

    $conn->rollback();

    die("Database error while checking the room.");

}

$result = $selectStmt->get_result();

if ($result->num_rows === 0) {

    $selectStmt->close();

    $conn->rollback();

    die("Room not found.");

}

$currentRoom = $result->fetch_assoc();

$oldPhotoPath = $currentRoom["room_photo"];

$currentStatus = $currentRoom["status"];

$selectStmt->close();


/* =========================================================
   CHECK FOR ACTIVE RESERVATIONS
   ========================================================= */

$activeReservationSQL = "SELECT
                            reservation_id,
                            status,
                            check_in,
                            check_out
                         FROM reservations
                         WHERE room_id = ?
                         AND status IN (
                             'Pending',
                             'Confirmed',
                             'Checked-In'
                         )
                         LIMIT 1
                         FOR UPDATE";

$activeReservationStmt = $conn->prepare(
    $activeReservationSQL
);

if (!$activeReservationStmt) {

    $conn->rollback();

    die("Database error.");

}

$activeReservationStmt->bind_param(
    "i",
    $room_id
);

if (!$activeReservationStmt->execute()) {

    $activeReservationStmt->close();

    $conn->rollback();

    die(
        "Database error while checking room reservations."
    );

}

$activeReservationResult =
    $activeReservationStmt->get_result();

$hasActiveReservation =
    $activeReservationResult->num_rows > 0;

$activeReservationStmt->close();


/* =========================================================
   DETERMINE FINAL ROOM STATUS
   ========================================================= */

if ($hasActiveReservation) {

    $status = "Occupied";

}
elseif ($currentStatus === "Occupied") {

    if ($status !== "Occupied") {

        $conn->rollback();

        die(
            "Occupied rooms cannot be changed manually. " .
            "Automatic checkout will change the room to Available."
        );

    }

    $status = "Occupied";

}
else {

    $allowedManualStatuses = [

        "Available",
        "Maintenance"

    ];

    if (!in_array(
        $status,
        $allowedManualStatuses,
        true
    )) {

        $conn->rollback();

        die(
            "Invalid room status. " .
            "Available and Maintenance are the only " .
            "statuses that can be changed manually."
        );

    }

}


/* =========================================================
   CHECK FOR DUPLICATE ROOM NUMBER
   ========================================================= */

$duplicateSQL = "SELECT room_id
                 FROM rooms
                 WHERE room_number = ?
                 AND room_id != ?
                 LIMIT 1
                 FOR UPDATE";

$duplicateStmt = $conn->prepare(
    $duplicateSQL
);

if (!$duplicateStmt) {

    $conn->rollback();

    die("Database error.");

}

$duplicateStmt->bind_param(
    "si",
    $room_number,
    $room_id
);

if (!$duplicateStmt->execute()) {

    $duplicateStmt->close();

    $conn->rollback();

    die(
        "Database error while checking room number."
    );

}

$duplicateResult =
    $duplicateStmt->get_result();

if ($duplicateResult->num_rows > 0) {

    $duplicateStmt->close();

    $conn->rollback();

    die(
        "Another room already uses this room number."
    );

}

$duplicateStmt->close();


/* =========================================================
   PREPARE PHOTO INFORMATION
   ========================================================= */

$newPhotoPath = $oldPhotoPath;

$newPhotoUploaded = false;


/* =========================================================
   CHECK IF NEW PHOTO WAS UPLOADED
   ========================================================= */

if (
    isset($_FILES["room_photo"]) &&
    $_FILES["room_photo"]["error"] !== UPLOAD_ERR_NO_FILE
) {


    /* -----------------------------------------------------
       CHECK UPLOAD ERROR
       ----------------------------------------------------- */

    if (
        $_FILES["room_photo"]["error"] !== UPLOAD_ERR_OK
    ) {

        $conn->rollback();

        die(
            "Error uploading the new room photo."
        );

    }


    /* -----------------------------------------------------
       CHECK FILE SIZE
       ----------------------------------------------------- */

    $maxFileSize = 5 * 1024 * 1024;

    if (
        $_FILES["room_photo"]["size"] >
        $maxFileSize
    ) {

        $conn->rollback();

        die(
            "Room photo is too large. " .
            "Maximum size is 5MB."
        );

    }


    /* -----------------------------------------------------
       CHECK TEMPORARY FILE
       ----------------------------------------------------- */

    if (
        empty($_FILES["room_photo"]["tmp_name"]) ||
        !is_uploaded_file(
            $_FILES["room_photo"]["tmp_name"]
        )
    ) {

        $conn->rollback();

        die(
            "Invalid uploaded file."
        );

    }


    /* -----------------------------------------------------
       CHECK ACTUAL IMAGE
       ----------------------------------------------------- */

    $imageInfo = getimagesize(
        $_FILES["room_photo"]["tmp_name"]
    );

    if ($imageInfo === false) {

        $conn->rollback();

        die(
            "The uploaded file is not a valid image."
        );

    }


    /* -----------------------------------------------------
       ALLOWED IMAGE TYPES
       ----------------------------------------------------- */

    $allowedImageTypes = [

        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/webp" => "webp"

    ];

    $mimeType = $imageInfo["mime"];

    if (
        !isset(
            $allowedImageTypes[$mimeType]
        )
    ) {

        $conn->rollback();

        die(
            "Only JPG, PNG, and WEBP images are allowed."
        );

    }

    $extension =
        $allowedImageTypes[$mimeType];


    /* =====================================================
       CREATE UPLOAD DIRECTORY
       ===================================================== */

    $uploadDirectory =
        "uploads/rooms/";

    if (!is_dir($uploadDirectory)) {

        if (
            !mkdir(
                $uploadDirectory,
                0755,
                true
            )
        ) {

            $conn->rollback();

            die(
                "Failed to create the room photo directory."
            );

        }

    }


    /* =====================================================
       CREATE SECURE UNIQUE FILE NAME
       ===================================================== */

    try {

        $randomName = bin2hex(
            random_bytes(12)
        );

    }
    catch (Exception $e) {

        $conn->rollback();

        die(
            "Failed to create a secure file name."
        );

    }


    $fileName =
        "room_" .
        time() .
        "_" .
        $randomName .
        "." .
        $extension;


    $newPhotoPath =
        $uploadDirectory .
        $fileName;


    /* =====================================================
       MOVE NEW PHOTO
       ===================================================== */

    if (
        !move_uploaded_file(
            $_FILES["room_photo"]["tmp_name"],
            $newPhotoPath
        )
    ) {

        $conn->rollback();

        die(
            "Failed to save the new room photo."
        );

    }

    $newPhotoUploaded = true;

}


/* =========================================================
   UPDATE ROOM
   ========================================================= */

$sql = "UPDATE rooms
        SET room_number = ?,
            room_name = ?,
            room_photo = ?,
            type = ?,
            price_per_night = ?,
            status = ?
        WHERE room_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    if (
        $newPhotoUploaded &&
        !empty($newPhotoPath) &&
        file_exists($newPhotoPath)
    ) {

        unlink($newPhotoPath);

    }

    $conn->rollback();

    die("Database error.");

}


$stmt->bind_param(
    "ssssdsi",
    $room_number,
    $room_name,
    $newPhotoPath,
    $type,
    $price_per_night,
    $status,
    $room_id
);


/* =========================================================
   EXECUTE UPDATE
   ========================================================= */

if (!$stmt->execute()) {

    if (
        $newPhotoUploaded &&
        !empty($newPhotoPath) &&
        file_exists($newPhotoPath)
    ) {

        unlink($newPhotoPath);

    }

    $error = $stmt->error;

    $stmt->close();

    $conn->rollback();

    die(
        "Error updating room: " .
        e($error)
    );

}

$stmt->close();


/* =========================================================
   COMMIT DATABASE CHANGES
   ========================================================= */

if (!$conn->commit()) {

    if (
        $newPhotoUploaded &&
        !empty($newPhotoPath) &&
        file_exists($newPhotoPath)
    ) {

        unlink($newPhotoPath);

    }

    die(
        "Failed to save the room changes."
    );

}


/* =========================================================
   DELETE OLD PHOTO
   ONLY AFTER SUCCESSFUL DATABASE UPDATE
   ========================================================= */

if (
    $newPhotoUploaded &&
    !empty($oldPhotoPath) &&
    $oldPhotoPath !== $newPhotoPath &&
    file_exists($oldPhotoPath)
) {

    unlink($oldPhotoPath);

}


/* =========================================================
   SUCCESS PAGE
   ========================================================= */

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
        Room Updated - Online Hotel Reservation System
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
        }

        body {

            margin: 0;
            padding: 0;

            min-height: 100vh;

            display: flex;
            flex-direction: column;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            background-color: #f4f6f8;

        }

        header {

            background-color: #092A3D;

            color: white;

            padding: 20px;

            text-align: center;

        }

        header h1 {

            margin: 0;

            font-size: 26px;

        }

        main {

            flex: 1;

            width: 90%;

            max-width: 700px;

            margin: 40px auto;

        }

        .success-card {

            background-color: white;

            padding: 30px;

            border-radius: 12px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.15);

            text-align: center;

        }

        .success-card h2 {

            color: #198754;

            margin-top: 0;

            margin-bottom: 25px;

        }

        .room-photo {

            width: 100%;

            max-width: 450px;

            height: 260px;

            object-fit: cover;

            border-radius: 10px;

            margin-bottom: 25px;

            border: 2px solid #ddd;

        }

        .no-photo {

            padding: 25px;

            margin-bottom: 20px;

            background-color: #f1f3f5;

            border-radius: 8px;

            color: #666;

        }

        .room-info {

            text-align: left;

            margin-top: 20px;

            line-height: 1.8;

        }

        .room-info p {

            margin: 8px 0;

        }

        .room-info strong {

            color: #092A3D;

        }

        .buttons {

            margin-top: 30px;

        }

        .buttons a {

            display: inline-block;

            padding: 12px 20px;

            margin: 5px;

            text-decoration: none;

            border-radius: 6px;

            color: white;

            font-weight: bold;

        }

        .dashboard {

            background-color: #092A3D;

        }

        .edit {

            background-color: #198754;

        }

        footer {

            background-color: #092A3D;

            color: white;

            text-align: center;

            padding: 15px;

        }

        footer p {

            margin: 0;

        }

        @media (max-width: 600px) {

            main {

                width: 94%;

                margin: 25px auto;

            }

            .success-card {

                padding: 20px;

            }

            header h1 {

                font-size: 21px;

            }

            .buttons a {

                display: block;

                margin: 10px 0;

            }

            .room-photo {

                height: 220px;

            }

        }

    </style>

</head>

<body class="admin-page">


<header>

    <h1>
        Online Hotel Reservation System
    </h1>

</header>


<main>

    <div class="success-card">

        <h2>
            Room Updated Successfully
        </h2>


        <?php if (
            !empty($newPhotoPath) &&
            file_exists($newPhotoPath)
        ): ?>

            <img
                src="<?php echo e($newPhotoPath); ?>"
                alt="Room Photo"
                class="room-photo"
            >

        <?php else: ?>

            <div class="no-photo">
                No room photo available.
            </div>

        <?php endif; ?>


        <div class="room-info">

            <p>

                <strong>
                    Room Number:
                </strong>

                <?php
                echo e($room_number);
                ?>

            </p>


            <p>

                <strong>
                    Room Name:
                </strong>

                <?php
                echo e($room_name);
                ?>

            </p>


            <p>

                <strong>
                    Room Type:
                </strong>

                <?php
                echo e($type);
                ?>

            </p>


            <p>

                <strong>
                    Price Per Night:
                </strong>

                RWF
                <?php
                echo number_format(
                    $price_per_night
                );
                ?>

            </p>


            <p>

                <strong>
                    Status:
                </strong>

                <?php
                echo e($status);
                ?>

            </p>

        </div>


        <div class="buttons">

            <a
                href="admin_rooms.php"
                class="dashboard"
            >
                BACK TO ROOM MANAGEMENT
            </a>


            <a
                href="edit_room.php?room_id=<?php echo (int) $room_id; ?>"
                class="edit"
            >
                EDIT AGAIN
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