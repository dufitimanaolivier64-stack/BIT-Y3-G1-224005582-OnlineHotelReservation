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
   ALLOW ADMIN ONLY
   ========================================================= */

if (strtolower(trim($user["role"])) !== "admin") {

    die("Access denied. Only administrators can add rooms.");

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Room - Online Hotel Reservation System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =====================================================
           PAGE
           ===================================================== */

        html,
        body {
            min-height: 100%;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            font-family: "Bookman Old Style", Georgia, serif;
            background-color: #f4f7fb;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;
            padding: 35px 20px;
        }


        /* =====================================================
           ADD ROOM CARD
           ===================================================== */

        .room-form-container {
            max-width: 700px;
            margin: 0 auto;
            padding: 35px;
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.10);
            box-sizing: border-box;
        }


        .room-form-container h2 {
            margin: 0 0 10px;
            text-align: center;
            color: #092A3D;
            font-size: 28px;
        }


        .form-introduction {
            max-width: 580px;
            margin: 0 auto 28px;
            text-align: center;
            color: #666666;
            font-size: 14px;
            line-height: 1.6;
        }


        /* =====================================================
           FORM LABELS
           ===================================================== */

        .room-form-container label {
            display: block;
            margin-top: 17px;
            margin-bottom: 7px;
            color: #092A3D;
            font-weight: bold;
            font-size: 14px;
        }


        /* =====================================================
           INPUTS AND SELECTS
           ===================================================== */

        .room-form-container input,
        .room-form-container select {

            width: 100%;
            box-sizing: border-box;

            padding: 12px 13px;

            border: 1px solid #cccccc;
            border-radius: 7px;

            background-color: #ffffff;

            color: #333333;

            font-family: "Bookman Old Style", Georgia, serif;
            font-size: 14px;

        }


        .room-form-container input:focus,
        .room-form-container select:focus {

            outline: none;

            border-color: #092A3D;

            box-shadow:
                0 0 0 3px rgba(9, 42, 61, 0.08);

        }


        .room-form-container input[type="file"] {

            background-color: #f8f9fa;

            cursor: pointer;

        }


        /* =====================================================
           PHOTO NOTE
           ===================================================== */

        .photo-note {

            margin: 7px 0 0;

            color: #666666;

            font-size: 12px;

            line-height: 1.5;

        }


        /* =====================================================
           PHOTO PREVIEW
           ===================================================== */

        .photo-preview-container {

            display: none;

            margin-top: 20px;

            padding: 15px;

            text-align: center;

            background-color: #f8f9fa;

            border: 1px solid #dddddd;

            border-radius: 10px;

        }


        .photo-preview-title {

            margin-bottom: 10px;

            color: #092A3D;

            font-weight: bold;

            font-size: 14px;

        }


        .photo-preview-container img {

            display: block;

            width: 300px;

            max-width: 100%;

            height: 190px;

            margin: 0 auto;

            object-fit: cover;

            border-radius: 8px;

            border: 2px solid #dddddd;

        }


        /* =====================================================
           BUTTONS
           ===================================================== */

        .button-container {

            display: flex;

            justify-content: center;

            align-items: center;

            gap: 12px;

            margin-top: 30px;

            flex-wrap: wrap;

        }


        .form-button {

            min-width: 140px;

            padding: 12px 25px;

            border: none;

            border-radius: 7px;

            cursor: pointer;

            font-family: "Bookman Old Style", Georgia, serif;

            font-size: 14px;

            font-weight: bold;

            transition: 0.2s ease;

        }


        .add-button {

            background-color: #092A3D;

            color: #ffffff;

        }


        .add-button:hover {

            background-color: #198754;

        }


        .clear-button {

            background-color: #6c757d;

            color: #ffffff;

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

            margin: 22px auto 0;

            color: #092A3D;

            text-decoration: none;

            font-weight: bold;

            font-size: 14px;

        }


        .back-link:hover {

            color: #198754;

            text-decoration: underline;

        }


        /* =====================================================
           REQUIRED NOTE
           ===================================================== */

        .required-note {

            margin: 22px 0 0;

            text-align: center;

            color: #777777;

            font-size: 12px;

        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {

            margin-top: auto;

            padding: 18px 15px;

            background-color: #092A3D;

            color: #ffffff;

            text-align: center;

        }


        footer p {

            margin: 0;

            font-size: 13px;

        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 700px) {

            main {

                padding: 25px 12px;

            }


            .room-form-container {

                width: 100%;

                padding: 25px 20px;

            }


            .room-form-container h2 {

                font-size: 24px;

            }

        }


        @media (max-width: 500px) {

            .room-form-container {

                padding: 22px 16px;

            }


            .button-container {

                flex-direction: column;

            }


            .form-button {

                width: 100%;

            }

        }


        /* =========================================================
           ADD ROOM PAGE - OVERRIDE SHARED STYLE
           ========================================================= */

        body {
            background-color: #f4f7fb !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
        }

        header {
            background-color: #092A3D !important;
            color: white !important;
            padding: 18px 30px !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            flex-wrap: wrap !important;
        }

        header h1 {
            margin: 0 !important;
            color: white !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
            font-size: 26px !important;
        }

        header nav {
            display: flex !important;
            gap: 8px !important;
            align-items: center !important;
            flex-wrap: wrap !important;
        }

        header nav a {
            color: white !important;
            text-decoration: none !important;
            padding: 9px 13px !important;
            border-radius: 6px !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
            font-size: 13px !important;
            font-weight: bold !important;
        }

        header nav a:hover {
            background-color: #198754 !important;
            color: white !important;
        }

        main {
            background-color: #f4f7fb !important;
        }

        footer {
            background-color: #092A3D !important;
            color: white !important;
        }

        @media (max-width: 700px) {

            header {
                flex-direction: column !important;
                gap: 15px !important;
                text-align: center !important;
            }

            header nav {
                justify-content: center !important;
            }

        }

        @media (max-width: 500px) {

            header h1 {
                font-size: 21px !important;
            }

            header nav {
                flex-direction: column !important;
                width: 100% !important;
            }

            header nav a {
                width: 100% !important;
                box-sizing: border-box !important;
                text-align: center !important;
            }

        }

    </style>

</head>


<body class="admin-page">


<!-- =========================================================
     HEADER
     ========================================================= -->

<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>

        <a href="admin_dashboard.php">
            DASHBOARD
        </a>


        <a href="admin_rooms.php">
            ROOM MANAGEMENT
        </a>


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<!-- =========================================================
     MAIN CONTENT
     ========================================================= -->

<main>


    <div class="room-form-container">


        <h2>
            Add New Room
        </h2>


        <p class="form-introduction">

            Enter the room information below to add a new room
            to the hotel reservation system.

        </p>


        <!-- =================================================
             ADD ROOM FORM
             ================================================= -->

        <form
            action="add_room_process.php"
            method="post"
            enctype="multipart/form-data"
            class="mobile-form"
            id="addRoomForm"
        >

            <!-- CSRF TOKEN -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e(generateCsrfToken()); ?>"
            >


            <!-- ROOM NUMBER -->

            <label for="room_number">
                Room Number:
            </label>


            <input
                type="text"
                id="room_number"
                name="room_number"
                placeholder="Example: 101"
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
                placeholder="Example: Deluxe King Room"
                maxlength="100"
                required
            >


            <!-- ROOM TYPE -->

            <label for="type">
                Room Type:
            </label>


            <select
                id="type"
                name="type"
                required
            >

                <option value="">
                    -- Select Room Type --
                </option>


                <option value="Single Room">
                    SINGLE ROOM
                </option>


                <option value="Deux Room">
                    TWIN ROOM
                </option>


                <option value="Double Room">
                    DOUBLE ROOM
                </option>


                <option value="Hotel Suite">
                    FAMILY ROOM
                </option>

            </select>


            <!-- PRICE -->

            <label for="price">
                Price Per Night (RWF):
            </label>


            <input
                type="number"
                id="price"
                name="price"
                min="0"
                step="0.01"
                placeholder="Example: 35000"
                required
            >


            <!-- ROOM PHOTO -->

            <label for="room_photo">
                Room Photo:
            </label>


            <input
                type="file"
                id="room_photo"
                name="room_photo"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                required
            >


            <p class="photo-note">

                Accepted formats: JPG, JPEG, PNG, and WEBP.
                Maximum file size: 5 MB.

            </p>


            <!-- PHOTO PREVIEW -->

            <div
                class="photo-preview-container"
                id="photoPreviewContainer"
            >

                <div class="photo-preview-title">

                    Selected Room Photo

                </div>


                <img
                    id="photoPreview"
                    src=""
                    alt="Room Photo Preview"
                >

            </div>


            <!-- ROOM STATUS -->

            <label for="status">
                Room Status:
            </label>


            <select
                id="status"
                name="status"
                required
            >

                <option value="Available">
                    Available
                </option>


                <option value="Occupied">
                    Occupied
                </option>


                <option value="Maintenance">
                    Maintenance
                </option>

            </select>


            <!-- BUTTONS -->

            <div class="button-container">


                <input
                    type="submit"
                    value="Add Room"
                    class="form-button add-button"
                >


                <input
                    type="reset"
                    value="Clear"
                    class="form-button clear-button"
                    id="clearButton"
                >

            </div>


            <p class="required-note">

                All fields are required.

            </p>


        </form>


        <!-- BACK -->

        <a
            href="admin_rooms.php"
            class="back-link"
        >

            Back to Room Management

        </a>


    </div>


</main>


<!-- =========================================================
     FOOTER
     ========================================================= -->

<footer>

    <p>

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


<script src="js/script.js"></script>


<script>

    /* =========================================================
       PHOTO ELEMENTS
       ========================================================= */

    const roomPhotoInput =
        document.getElementById("room_photo");


    const photoPreviewContainer =
        document.getElementById("photoPreviewContainer");


    const photoPreview =
        document.getElementById("photoPreview");


    const clearButton =
        document.getElementById("clearButton");


    /* =========================================================
       PHOTO SELECTION
       ========================================================= */

    roomPhotoInput.addEventListener("change", function () {


        const file = this.files[0];


        if (!file) {

            photoPreviewContainer.style.display = "none";

            photoPreview.src = "";

            return;

        }


        /* =====================================================
           CHECK FILE SIZE
           ===================================================== */

        const maxSize =
            5 * 1024 * 1024;


        if (file.size > maxSize) {

            alert(
                "The room photo must not exceed 5 MB."
            );


            this.value = "";


            photoPreviewContainer.style.display =
                "none";


            photoPreview.src = "";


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


            photoPreviewContainer.style.display =
                "none";


            photoPreview.src = "";


            return;

        }


        /* =====================================================
           SHOW PHOTO PREVIEW
           ===================================================== */

        const reader =
            new FileReader();


        reader.onload =
            function (event) {

                photoPreview.src =
                    event.target.result;


                photoPreviewContainer.style.display =
                    "block";

            };


        reader.readAsDataURL(file);

    });


    /* =========================================================
       CLEAR PHOTO PREVIEW
       ========================================================= */

    clearButton.addEventListener("click", function () {


        setTimeout(function () {


            photoPreviewContainer.style.display =
                "none";


            photoPreview.src = "";


        }, 50);

    });

</script>


</body>

</html>