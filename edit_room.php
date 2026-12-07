<?php

require_once "includes/security.php";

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

    die("Access denied. Only administrators can edit rooms.");

}


/* =========================================================
   VALIDATE ROOM ID
   ========================================================= */

if (!isset($_GET["room_id"])) {

    die("Room ID is missing.");

}

$room_id = filter_var(
    $_GET["room_id"],
    FILTER_VALIDATE_INT
);

if ($room_id === false || $room_id <= 0) {

    die("Invalid room ID.");

}


/* =========================================================
   GET ROOM INFORMATION
   ========================================================= */

$sql = "SELECT
            room_id,
            room_number,
            room_name,
            room_photo,
            type,
            price_per_night,
            status
        FROM rooms
        WHERE room_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $room_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();

    die("Room not found.");

}

$room = $result->fetch_assoc();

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

    <title>Edit Room - Online Hotel Reservation System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =====================================================
           GENERAL PAGE
           ===================================================== */

        html,
        body {
            min-height: 100%;
        }

        * {
            font-family: "Bookman Old Style", Georgia, serif !important;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        body > header {
            background: #092A3D !important;
            color: #ffffff !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            padding: 18px 40px !important;
            gap: 20px;
        }

        body > header h1 {
            margin: 0 !important;
            color: #ffffff !important;
            font-size: 28px;
            text-align: left !important;
        }

        body > header nav {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 25px !important;
        }

        body > header nav a {
            color: #ffffff !important;
            background: transparent !important;
            text-decoration: none !important;
            padding: 0 !important;
            border-radius: 0 !important;
            font-size: 14px;
            font-weight: bold;
            white-space: nowrap;
        }

        body > header nav a:hover {
            background: transparent !important;
            color: #198754 !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;
            padding: 20px 0;
        }


        /* =====================================================
           EDIT ROOM CONTAINER
           ===================================================== */

        .edit-room-container {
            max-width: 650px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
        }

        .edit-room-container h2 {
            text-align: center;
            color: #092A3D;
            margin-bottom: 10px;
        }

        .form-introduction {
            text-align: center;
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .room-id-display {
            text-align: center;
            background: #f1f5f7;
            color: #092A3D;
            padding: 10px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-weight: bold;
        }


        /* =====================================================
           FORM
           ===================================================== */

        .edit-room-container label {
            display: block;
            margin-top: 15px;
            margin-bottom: 7px;
            font-weight: bold;
            color: #333;
        }

        .edit-room-container input,
        .edit-room-container select {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-family: "Bookman Old Style", Georgia, serif;
            font-size: 15px;
        }

        .edit-room-container input:focus,
        .edit-room-container select:focus {
            outline: none;
            border-color: #092A3D;
            box-shadow: 0 0 4px rgba(9, 42, 61, 0.2);
        }


        /* =====================================================
           CURRENT PHOTO
           ===================================================== */

        .current-photo {
            margin: 15px 0 25px 0;
            text-align: center;
        }

        .current-photo img {
            width: 100%;
            max-width: 400px;
            height: 230px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .no-photo {
            padding: 35px 20px;
            background: #f1f1f1;
            border-radius: 10px;
            color: #666;
            text-align: center;
        }


        /* =====================================================
           PHOTO NOTE
           ===================================================== */

        .photo-note {
            color: #666;
            font-size: 13px;
            line-height: 1.5;
            margin-top: 8px;
        }


        /* =====================================================
           NEW PHOTO PREVIEW
           ===================================================== */

        .new-photo-preview {
            display: none;
            margin-top: 15px;
            text-align: center;
        }

        .new-photo-preview-title {
            font-weight: bold;
            color: #092A3D;
            margin-bottom: 8px;
        }

        .new-photo-preview img {
            width: 100%;
            max-width: 400px;
            height: 230px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #ddd;
        }


        /* =====================================================
           STATUS NOTE
           ===================================================== */

        .status-note {
            margin-top: 8px;
            padding: 10px 12px;
            background: #f1f5f7;
            border-left: 4px solid #092A3D;
            border-radius: 5px;
            color: #555;
            font-size: 13px;
            line-height: 1.5;
        }


        /* =====================================================
           LOCKED OCCUPIED STATUS
           ===================================================== */

        .locked-status {
            background-color: #e9ecef !important;
            color: #555 !important;
            cursor: not-allowed;
        }


        /* =====================================================
           BUTTONS
           ===================================================== */

        .button-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .form-button {
            padding: 12px 25px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-family: "Bookman Old Style", Georgia, serif;
            font-size: 15px;
            font-weight: bold;
        }

        .update-button {
            background-color: #0d6efd;
            color: white;
        }

        .update-button:hover {
            background-color: #0b5ed7;
        }

        .clear-button {
            background-color: #6c757d;
            color: white;
        }

        .clear-button:hover {
            background-color: #565e64;
        }


        /* =====================================================
           BACK LINK
           ===================================================== */

        .back-link {
            display: block;
            width: fit-content;
            margin: 20px auto 0;
            color: #092A3D;
            font-weight: bold;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }


        /* =====================================================
           REQUIRED NOTE
           ===================================================== */

        .required-note {
            margin-top: 20px;
            text-align: center;
            color: #777;
            font-size: 13px;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {
            margin-top: auto;
            text-align: center;
            padding: 15px;
        }


        /* =====================================================
           RESPONSIVE DESIGN
           ===================================================== */

        @media (max-width: 800px) {

            body > header {
                flex-direction: column !important;
                justify-content: center !important;
                text-align: center;
                padding: 18px 20px !important;
            }

            body > header h1 {
                width: 100%;
                font-size: 24px;
                text-align: center !important;
            }

            body > header nav {
                width: 100%;
                justify-content: center !important;
            }

        }


        @media (max-width: 600px) {

            .edit-room-container {
                width: 94%;
                padding: 20px;
                box-sizing: border-box;
            }

            .button-container {
                flex-direction: column;
            }

            .form-button {
                width: 100%;
            }

            .current-photo img,
            .new-photo-preview img {
                height: auto;
            }

        }

    </style>

</head>


<body class="admin-page">


<header>

    <h1>Online Hotel Reservation System</h1>

    <nav>

        <a href="admin_dashboard.php">
            DASHBOARD
        </a>

        <a href="admin_rooms.php">
            ROOM MANAGEMENT
        </a>

        <a href="add_room.php">
            ADD ROOM
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="edit-room-container">

        <h2>Edit Room</h2>

        <p class="form-introduction">
            Update the room information below.
            Leave the new photo empty to keep the current room photo.
        </p>


        <div class="room-id-display">

            Room ID:
            <?php
            echo e($room["room_id"]);
            ?>

        </div>


        <form
            action="update_room_process.php"
            method="post"
            enctype="multipart/form-data"
            id="editRoomForm"
        >

            <!-- CSRF TOKEN -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e(generateCsrfToken()); ?>"
            >


            <input
                type="hidden"
                name="room_id"
                value="<?php
                echo e($room["room_id"]);
                ?>"
            >


            <!-- ROOM NUMBER -->

            <label for="room_number">
                Room Number:
            </label>

            <input
                type="text"
                id="room_number"
                name="room_number"
                value="<?php
                echo e($room["room_number"]);
                ?>"
                maxlength="20"
                required
            >


            <!-- ROOM NAME -->

            <label for="room_name">
                Room Name:
            </label>

            <input
                type="text"
                id="room_name"
                name="room_name"
                value="<?php
                echo e($room["room_name"]);
                ?>"
                maxlength="100"
                placeholder="Example: Deluxe King Room"
                required
            >


            <!-- CURRENT PHOTO -->

            <label>
                Current Room Photo:
            </label>

            <div class="current-photo">

                <?php

                if (
                    !empty($room["room_photo"]) &&
                    file_exists($room["room_photo"])
                ) {

                ?>

                    <img
                        src="<?php
                        echo e($room["room_photo"]);
                        ?>"
                        alt="Current Room Photo"
                    >

                <?php

                } else {

                ?>

                    <div class="no-photo">
                        No room photo available.
                    </div>

                <?php

                }

                ?>

            </div>


            <!-- NEW PHOTO -->

            <label for="room_photo">
                Change Room Photo:
            </label>

            <input
                type="file"
                id="room_photo"
                name="room_photo"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            >

            <p class="photo-note">
                Leave this empty if you want to keep the current photo.
                Accepted formats: JPG, JPEG, PNG, and WEBP.
                Maximum size: 5 MB.
            </p>


            <!-- NEW PHOTO PREVIEW -->

            <div
                class="new-photo-preview"
                id="newPhotoPreviewContainer"
            >

                <div class="new-photo-preview-title">
                    New Photo Preview
                </div>

                <img
                    id="newPhotoPreview"
                    src=""
                    alt="New Room Photo Preview"
                >

            </div>


            <!-- ROOM TYPE -->

            <label for="type">
                Room Type:
            </label>

            <select
                id="type"
                name="type"
                required
            >

                <option
                    value="Single Room"
                    <?php
                    if ($room["type"] === "Single Room") {
                        echo "selected";
                    }
                    ?>
                >
                    Single Room
                </option>

                <option
                    value="Deux Room"
                    <?php
                    if ($room["type"] === "Deux Room") {
                        echo "selected";
                    }
                    ?>
                >
                    Deux Room
                </option>

                <option
                    value="Double Room"
                    <?php
                    if ($room["type"] === "Double Room") {
                        echo "selected";
                    }
                    ?>
                >
                    Double Room
                </option>

                <option
                    value="Hotel Suite"
                    <?php
                    if ($room["type"] === "Hotel Suite") {
                        echo "selected";
                    }
                    ?>
                >
                    Hotel Suite
                </option>

            </select>


            <!-- PRICE -->

            <label for="price_per_night">
                Price Per Night (RWF):
            </label>

            <input
                type="number"
                id="price_per_night"
                name="price_per_night"
                value="<?php
                echo e($room["price_per_night"]);
                ?>"
                min="0"
                step="0.01"
                required
            >


            <!-- ROOM STATUS -->

            <label for="status">
                Room Status:
            </label>


            <?php if ($room["status"] === "Occupied"): ?>

                <!--
                    OCCUPIED ROOM
                    Status is locked.
                    Hidden input ensures Occupied is still
                    submitted to update_room_process.php.
                -->

                <select
                    id="status"
                    class="locked-status"
                    disabled
                >

                    <option value="Occupied" selected>
                        Occupied
                    </option>

                </select>


                <input
                    type="hidden"
                    name="status"
                    value="Occupied"
                >


                <div class="status-note">

                    <strong>Occupied room:</strong>
                    This room cannot be changed manually.
                    When the checkout date arrives, the system will
                    automatically change the room to
                    <strong>Available</strong>.

                </div>


            <?php else: ?>

                <!--
                    AVAILABLE OR MAINTENANCE ROOM
                    Admin can switch only between these two statuses.
                -->

                <select
                    id="status"
                    name="status"
                    required
                >

                    <option
                        value="Available"
                        <?php
                        if ($room["status"] === "Available") {
                            echo "selected";
                        }
                        ?>
                    >
                        Available
                    </option>

                    <option
                        value="Maintenance"
                        <?php
                        if ($room["status"] === "Maintenance") {
                            echo "selected";
                        }
                        ?>
                    >
                        Maintenance
                    </option>

                </select>


                <div class="status-note">

                    You can change this room between
                    <strong>Available</strong> and
                    <strong>Maintenance</strong>.
                    Occupied status is controlled automatically by
                    reservations.

                </div>

            <?php endif; ?>


            <!-- BUTTONS -->

            <div class="button-container">

                <input
                    type="submit"
                    value="Update Room"
                    class="form-button update-button"
                >

                <input
                    type="reset"
                    value="Clear"
                    class="form-button clear-button"
                    id="clearButton"
                >

            </div>


            <p class="required-note">
                Room number, name, type, price, and status are required.
            </p>

        </form>


        <a
            href="admin_rooms.php"
            class="back-link"
        >
            Back to Room Management
        </a>

    </div>

</main>


<footer>

    <p>
        &copy; 2026 Online Hotel Reservation System
    </p>

</footer>


<script src="js/script.js"></script>


<script>

    const roomPhotoInput =
        document.getElementById("room_photo");

    const newPhotoPreviewContainer =
        document.getElementById("newPhotoPreviewContainer");

    const newPhotoPreview =
        document.getElementById("newPhotoPreview");

    const clearButton =
        document.getElementById("clearButton");


    roomPhotoInput.addEventListener("change", function () {

        const file = this.files[0];


        if (!file) {

            newPhotoPreviewContainer.style.display = "none";

            newPhotoPreview.src = "";

            return;

        }


        /* =====================================================
           CHECK FILE SIZE
           ===================================================== */

        const maxSize = 5 * 1024 * 1024;


        if (file.size > maxSize) {

            alert(
                "The room photo must not exceed 5 MB."
            );

            this.value = "";

            newPhotoPreviewContainer.style.display = "none";

            newPhotoPreview.src = "";

            return;

        }


        /* =====================================================
           CHECK FILE TYPE
           ===================================================== */

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];


        if (!allowedTypes.includes(file.type)) {

            alert(
                "Please select a JPG, JPEG, PNG, or WEBP image."
            );

            this.value = "";

            newPhotoPreviewContainer.style.display = "none";

            newPhotoPreview.src = "";

            return;

        }


        /* =====================================================
           DISPLAY NEW PHOTO PREVIEW
           ===================================================== */

        const reader = new FileReader();


        reader.onload = function (event) {

            newPhotoPreview.src = event.target.result;

            newPhotoPreviewContainer.style.display = "block";

        };


        reader.readAsDataURL(file);

    });


    /* =========================================================
       CLEAR NEW PHOTO PREVIEW
       ========================================================= */

    clearButton.addEventListener("click", function () {

        setTimeout(function () {

            newPhotoPreviewContainer.style.display = "none";

            newPhotoPreview.src = "";

        }, 50);

    });

</script>


</body>

</html>