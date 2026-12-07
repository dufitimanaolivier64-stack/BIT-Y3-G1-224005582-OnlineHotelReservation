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

$userID = (int) $_SESSION["user_id"];


/* =========================================================
   VERIFY CSRF TOKEN
   ========================================================= */

if (!verifyCsrfToken($_POST["csrf_token"] ?? "")) {

    http_response_code(403);
    exit("Invalid security token. Please go back and try again.");

}


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$sql = "SELECT role
        FROM users
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $userID);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();

    header("Location: login.html");
    exit();

}

$user = $result->fetch_assoc();

$stmt->close();


/* =========================================================
   ADMIN ONLY
   ========================================================= */

if (strtolower(trim($user["role"])) !== "admin") {

    die("Access denied. Only administrators can add rooms.");

}


/* =========================================================
   GET ROOM INFORMATION
   ========================================================= */

$roomNumber = trim($_POST["room_number"] ?? "");
$roomName   = trim($_POST["room_name"] ?? "");
$type       = trim($_POST["type"] ?? "");
$price      = $_POST["price"] ?? "";
$status     = trim($_POST["status"] ?? "");


/* =========================================================
   VALIDATE ROOM NUMBER
   ========================================================= */

if ($roomNumber === "") {

    die("Room number is required.");

}

if (strlen($roomNumber) > 20) {

    die("Room number is too long.");

}


/* =========================================================
   VALIDATE ROOM NAME
   ========================================================= */

if ($roomName === "") {

    die("Room name is required.");

}

if (strlen($roomName) > 100) {

    die("Room name is too long.");

}


/* =========================================================
   VALIDATE ROOM TYPE
   ========================================================= */

$allowedTypes = [
    "Single Room",
    "Deux Room",
    "Double Room",
    "Hotel Suite"
];

if (!in_array($type, $allowedTypes, true)) {

    die("Invalid room type.");

}


/* =========================================================
   VALIDATE PRICE
   ========================================================= */

if ($price === "" || !is_numeric($price)) {

    die("Please enter a valid room price.");

}

$price = (float) $price;

if ($price < 0) {

    die("Room price cannot be negative.");

}


/* =========================================================
   VALIDATE ROOM STATUS
   ========================================================= */

$allowedStatuses = [
    "Available",
    "Occupied",
    "Maintenance"
];

if (!in_array($status, $allowedStatuses, true)) {

    die("Invalid room status.");

}


/* =========================================================
   CHECK FOR DUPLICATE ROOM NUMBER
   ========================================================= */

$sql = "SELECT room_id
        FROM rooms
        WHERE room_number = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error.");

}

$stmt->bind_param("s", $roomNumber);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $stmt->close();

    die("A room with this room number already exists.");

}

$stmt->close();


/* =========================================================
   CHECK ROOM PHOTO
   ========================================================= */

if (
    !isset($_FILES["room_photo"]) ||
    !isset($_FILES["room_photo"]["error"]) ||
    $_FILES["room_photo"]["error"] !== UPLOAD_ERR_OK
) {

    die("Please select a valid room photo.");

}

$photo = $_FILES["room_photo"];


/* =========================================================
   CHECK UPLOAD SIZE
   ========================================================= */

$maxFileSize = 5 * 1024 * 1024;

if ($photo["size"] <= 0) {

    die("The uploaded room photo is empty.");

}

if ($photo["size"] > $maxFileSize) {

    die("Room photo is too large. Maximum size is 5 MB.");

}


/* =========================================================
   CHECK ACTUAL IMAGE TYPE
   ========================================================= */

$imageInfo = getimagesize($photo["tmp_name"]);

if ($imageInfo === false) {

    die("The uploaded file is not a valid image.");

}


$allowedMimeTypes = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp"
];


$mimeType = $imageInfo["mime"];


if (!array_key_exists($mimeType, $allowedMimeTypes)) {

    die(
        "Invalid image type. Please upload a JPG, PNG, or WEBP image."
    );

}


/* =========================================================
   CREATE UPLOAD DIRECTORY
   ========================================================= */

$uploadDir = "uploads/rooms/";


if (!is_dir($uploadDir)) {

    if (!mkdir($uploadDir, 0755, true)) {

        die("Failed to create the room photo upload folder.");

    }

}


/* =========================================================
   CREATE UNIQUE PHOTO NAME
   ========================================================= */

$extension = $allowedMimeTypes[$mimeType];

$fileName =
    "room_" .
    time() .
    "_" .
    bin2hex(random_bytes(8)) .
    "." .
    $extension;


$photoPath = $uploadDir . $fileName;


/* =========================================================
   MOVE UPLOADED PHOTO
   ========================================================= */

if (!move_uploaded_file($photo["tmp_name"], $photoPath)) {

    die("Failed to upload the room photo.");

}


/* =========================================================
   INSERT ROOM INTO DATABASE
   ========================================================= */

$sql = "INSERT INTO rooms
        (
            room_number,
            room_name,
            room_photo,
            type,
            price_per_night,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?)";


$stmt = $conn->prepare($sql);


if (!$stmt) {

    if (file_exists($photoPath)) {
        unlink($photoPath);
    }

    die("Database error.");

}


$stmt->bind_param(
    "isssds",
    $roomNumber,
    $roomName,
    $photoPath,
    $type,
    $price,
    $status
);


/* =========================================================
   SAVE ROOM
   ========================================================= */

if ($stmt->execute()) {

    $stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Room Added Successfully</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            margin: 0;
            font-family: "Bookman Old Style", Georgia, serif;
            background: #f4f6f8;
        }

        .success-container {
            min-height: 80vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .success-card {
            width: 500px;
            max-width: 100%;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            text-align: center;
        }

        .success-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #28a745;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: bold;
        }

        .success-card h2 {
            color: #28a745;
            margin-bottom: 25px;
        }

        .room-photo {
            width: 100%;
            max-width: 400px;
            height: 220px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
        }

        .room-details {
            text-align: left;
            border-top: 1px solid #ddd;
            padding-top: 15px;
            margin-top: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-weight: bold;
            color: #555;
        }

        .detail-value {
            color: #222;
            text-align: right;
            word-break: break-word;
        }

        .button-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .back-button {
            display: inline-block;
            padding: 12px 25px;
            background: #092a3d;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .back-button:hover {
            background: #0d405c;
        }

        .rooms-button {
            background: #198754;
        }

        .rooms-button:hover {
            background: #146c43;
        }

        @media (max-width: 600px) {

            .success-container {
                padding: 20px;
            }

            .success-card {
                padding: 25px 20px;
            }

            .detail-row {
                flex-direction: column;
                gap: 5px;
            }

            .detail-value {
                text-align: left;
            }

            .button-container {
                flex-direction: column;
            }

            .back-button {
                width: 100%;
                box-sizing: border-box;
            }

        }

    </style>

</head>


<body class="admin-page">


<header>

    <h1>Online Hotel Reservation System</h1>

</header>


<main class="success-container">


    <div class="success-card">


        <div class="success-icon">
            ✓
        </div>


        <h2>
            Room Added Successfully
        </h2>


        <!-- ROOM PHOTO -->

        <img
            src="<?php echo e($photoPath); ?>"
            alt="Room Photo"
            class="room-photo"
        >


        <div class="room-details">


            <!-- ROOM NUMBER -->

            <div class="detail-row">

                <span class="detail-label">
                    Room Number
                </span>

                <span class="detail-value">
                    <?php
                    echo e($roomNumber);
                    ?>
                </span>

            </div>


            <!-- ROOM NAME -->

            <div class="detail-row">

                <span class="detail-label">
                    Room Name
                </span>

                <span class="detail-value">
                    <?php
                    echo e($roomName);
                    ?>
                </span>

            </div>


            <!-- ROOM TYPE -->

            <div class="detail-row">

                <span class="detail-label">
                    Room Type
                </span>

                <span class="detail-value">
                    <?php
                    echo e($type);
                    ?>
                </span>

            </div>


            <!-- PRICE -->

            <div class="detail-row">

                <span class="detail-label">
                    Price Per Night
                </span>

                <span class="detail-value">
                    <?php
                    echo number_format($price, 2);
                    ?>
                    RWF
                </span>

            </div>


            <!-- STATUS -->

            <div class="detail-row">

                <span class="detail-label">
                    Status
                </span>

                <span class="detail-value">
                    <?php
                    echo e($status);
                    ?>
                </span>

            </div>


        </div>


        <div class="button-container">

            <a
                href="admin_rooms.php"
                class="back-button"
            >
                Room Management
            </a>


            <a
                href="admin_dashboard.php"
                class="back-button"
            >
                Admin Dashboard
            </a>

        </div>


    </div>


</main>


</body>

</html>

<?php

} else {

    /* =====================================================
       DELETE PHOTO IF DATABASE INSERTION FAILED
       ===================================================== */

    if (file_exists($photoPath)) {

        unlink($photoPath);

    }

    $errorMessage = $stmt->error;

    $stmt->close();

    die(
        "Error adding room: " .
        e($errorMessage)
    );

}

?>