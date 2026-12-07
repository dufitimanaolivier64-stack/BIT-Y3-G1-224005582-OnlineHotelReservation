<?php

session_start();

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
   VERIFY USER EXISTS
   ========================================================= */

$userSQL = "SELECT user_id
            FROM users
            WHERE user_id = ?";

$userStmt = $conn->prepare($userSQL);
$userStmt->bind_param("i", $userID);
$userStmt->execute();

$userResult = $userStmt->get_result();

if ($userResult->num_rows === 0) {

    session_destroy();

    header("Location: login.html");
    exit();

}

$userStmt->close();


/* =========================================================
   GET GUEST INFORMATION
   ========================================================= */

$guestSQL = "SELECT
                guest_id,
                full_name,
                email,
                phone
             FROM guests
             WHERE user_id = ?";

$guestStmt = $conn->prepare($guestSQL);
$guestStmt->bind_param("i", $userID);
$guestStmt->execute();

$guestResult = $guestStmt->get_result();

if ($guestResult->num_rows === 0) {

    die("Guest profile not found.");

}

$guest = $guestResult->fetch_assoc();

$guestStmt->close();


/* =========================================================
   GET AVAILABLE ROOMS
   ========================================================= */

$roomSQL = "SELECT
                room_id,
                room_number,
                room_name,
                type,
                price_per_night,
                room_photo,
                status
            FROM rooms
            WHERE status = 'Available'
            ORDER BY room_number ASC";

$roomResult = $conn->query($roomSQL);


/* =========================================================
   ESCAPE FUNCTION
   ========================================================= */

function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}


/* =========================================================
   SAFE ROOM PHOTO
   ========================================================= */

function safeRoomPhoto($photo)
{
    if (empty($photo)) {
        return "";
    }

    $photo = trim($photo);

    if (
        strpos($photo, 'uploads/') === 0 ||
        strpos($photo, 'images/') === 0 ||
        strpos($photo, 'room_photos/') === 0
    ) {
        return $photo;
    }

    return "uploads/" . basename($photo);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Make Reservation - Online Hotel Reservation System</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =====================================================
           GLOBAL FONT
           ===================================================== */

        * {
            font-family: "Bookman Old Style", Georgia, serif !important;
            box-sizing: border-box;
        }


        /* =====================================================
           PAGE
           ===================================================== */

        body {
            margin: 0;
            background: #f4f7fb;
            color: #333;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        body > header {
            width: 100%;

            background: #092a3d !important;

            color: #ffffff !important;

            padding: 18px 5% !important;

            display: flex !important;

            justify-content: space-between !important;

            align-items: center !important;

            gap: 25px;

            text-align: left !important;
        }


        body > header h1 {
            margin: 0 !important;

            color: #ffffff !important;

            font-size: 24px;

            line-height: 1.4;

            text-align: left !important;

            white-space: nowrap;
        }


        body > header nav {
            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            flex-wrap: wrap;

            gap: 20px !important;

            margin: 0 !important;
        }


        body > header nav a {
            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            padding: 0 !important;

            border-radius: 0 !important;

            font-weight: bold;

            white-space: nowrap;
        }


        body > header nav a:hover {
            color: #198754 !important;

            background: transparent !important;

            text-decoration: none !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            max-width: 1100px;

            margin: 40px auto;

            padding: 0 20px;
        }


        .page-title {
            text-align: center;

            color: #092a3d;

            margin-bottom: 30px;
        }


        /* =====================================================
           GUEST INFORMATION
           ===================================================== */

        .guest-info {
            background: #ffffff;

            padding: 25px;

            border-radius: 10px;

            box-shadow: 0 4px 12px rgba(0,0,0,0.08);

            margin-bottom: 30px;
        }


        .guest-info h2 {
            margin-top: 0;

            color: #092a3d;
        }


        .guest-info p {
            margin: 8px 0;
        }


        /* =====================================================
           RESERVATION FORM
           ===================================================== */

        .reservation-card {
            background: #ffffff;

            padding: 30px;

            border-radius: 10px;

            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }


        .reservation-card h2 {
            color: #092a3d;

            margin-top: 0;

            margin-bottom: 25px;
        }


        .form-group {
            margin-bottom: 20px;
        }


        .form-group label {
            display: block;

            margin-bottom: 8px;

            font-weight: bold;

            color: #092a3d;
        }


        .form-group input,
        .form-group select {
            width: 100%;

            padding: 12px;

            border: 1px solid #ccc;

            border-radius: 6px;

            font-size: 15px;

            background: #ffffff;
        }


        .form-group input:focus,
        .form-group select:focus {
            border-color: #092a3d;

            outline: none;
        }


        .form-row {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 20px;
        }


        /* =====================================================
           ROOM PREVIEW
           ===================================================== */

        #roomPreview {
            margin-top: 20px;

            padding: 20px;

            border: 1px solid #ddd;

            border-radius: 8px;

            background: #f8f9fa;
        }


        #roomPreview h3 {
            color: #092a3d;

            margin-top: 0;
        }


        #roomPreview img {
            max-width: 250px;

            max-height: 180px;

            object-fit: cover;

            border-radius: 8px;

            margin-top: 10px;
        }


        /* =====================================================
           SUMMARY
           ===================================================== */

        .summary-box {
            margin-top: 25px;

            padding: 20px;

            background: #eef4f7;

            border-left: 5px solid #092a3d;

            border-radius: 6px;
        }


        .summary-box h3 {
            margin-top: 0;

            color: #092a3d;
        }


        .summary-box p {
            margin: 8px 0;
        }


        /* =====================================================
           BUTTON
           ===================================================== */

        .submit-button {
            width: 100%;

            padding: 14px;

            margin-top: 25px;

            border: none;

            border-radius: 6px;

            background: #198754;

            color: #ffffff !important;

            font-size: 16px;

            font-weight: bold;

            cursor: pointer;
        }


        .submit-button:hover {
            background: #157347;
        }


        .submit-button:disabled {
            background: #777;

            cursor: not-allowed;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {
            background: #092a3d;

            color: #ffffff !important;

            text-align: center;

            padding: 20px;

            margin-top: 50px;
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 700px) {

            body > header {
                flex-direction: column !important;

                justify-content: center !important;

                align-items: center !important;

                text-align: center !important;

                padding: 18px 20px !important;
            }


            body > header h1 {
                width: 100%;

                font-size: 22px;

                text-align: center !important;

                white-space: normal;
            }


            body > header nav {
                width: 100%;

                justify-content: center !important;

                align-items: center !important;

                gap: 15px !important;
            }


            .form-row {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body class="guest-page">


<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>

        <a href="dashboard.html">
            DASHBOARD
        </a>

        <a href="guest_reservation_management.php">
            MY RESERVATION
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>


    <h2 class="page-title">
        Make a Reservation
    </h2>


    <!-- =====================================================
         GUEST INFORMATION
         ===================================================== -->

    <section class="guest-info">

        <h2>
            Guest Information
        </h2>

        <p>
            <strong>Name:</strong>
            <?php echo e($guest["full_name"]); ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?php echo e($guest["email"]); ?>
        </p>

        <p>
            <strong>Phone:</strong>
            <?php echo e($guest["phone"]); ?>
        </p>

    </section>


    <!-- =====================================================
         RESERVATION FORM
         ===================================================== -->

    <section class="reservation-card">

        <h2>
            Reservation Details
        </h2>


        <form
            id="reservationForm"
            method="POST"
            action="reservation_process.php"
        >


            <!-- ROOM -->

            <div class="form-group">

                <label for="room_id">
                    Select Room
                </label>


                <select
                    name="room_id"
                    id="room_id"
                    required
                >

                    <option value="">
                        -- Select a Room --
                    </option>


                    <?php

                    if ($roomResult && $roomResult->num_rows > 0) {

                        while ($room = $roomResult->fetch_assoc()) {

                            $photo = safeRoomPhoto(
                                $room["room_photo"]
                            );

                    ?>

                        <option
                            value="<?php echo (int) $room["room_id"]; ?>"
                            data-room-number="<?php echo e($room["room_number"]); ?>"
                            data-room-name="<?php echo e($room["room_name"]); ?>"
                            data-type="<?php echo e($room["type"]); ?>"
                            data-price="<?php echo e($room["price_per_night"]); ?>"
                            data-photo="<?php echo e($photo); ?>"
                        >

                            Room
                            <?php echo e($room["room_number"]); ?>

                            -

                            <?php echo e($room["room_name"]); ?>

                            -

                            <?php echo e($room["type"]); ?>

                            -

                            <?php
                            echo number_format(
                                (float)$room["price_per_night"],
                                2
                            );
                            ?>
                            RWF/night

                        </option>

                    <?php

                        }

                    } else {

                    ?>

                        <option value="" disabled>
                            No rooms are currently available
                        </option>

                    <?php

                    }

                    ?>

                </select>

            </div>


            <!-- ROOM NUMBER -->

            <div class="form-group">

                <label for="room_number">
                    Room Number
                </label>


                <input
                    type="text"
                    id="room_number"
                    readonly
                    placeholder="Room number will appear here"
                >

            </div>


            <!-- DATES -->

            <div class="form-row">


                <div class="form-group">

                    <label for="check_in">
                        Check-In Date
                    </label>


                    <input
                        type="date"
                        name="check_in"
                        id="check_in"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="check_out">
                        Check-Out Date
                    </label>


                    <input
                        type="date"
                        name="check_out"
                        id="check_out"
                        required
                    >

                </div>

            </div>


            <!-- NIGHTS -->

            <div class="form-group">

                <label for="nights">
                    Number of Nights
                </label>


                <input
                    type="text"
                    id="nights"
                    readonly
                    value="0"
                >

            </div>


            <!-- TOTAL -->

            <div class="form-group">

                <label for="estimated_total">
                    Estimated Total
                </label>


                <input
                    type="text"
                    id="estimated_total"
                    readonly
                    value="0 RWF"
                >

            </div>


            <!-- ROOM PREVIEW -->

            <div id="roomPreview">

                <h3>
                    Room Preview
                </h3>

                <p>
                    Select a room to view its details.
                </p>

            </div>


            <!-- SUMMARY -->

            <div class="summary-box">

                <h3>
                    Reservation Summary
                </h3>


                <p>
                    <strong>Room:</strong>

                    <span id="summaryRoom">
                        Not selected
                    </span>
                </p>


                <p>
                    <strong>Check-In:</strong>

                    <span id="summaryCheckIn">
                        Not selected
                    </span>
                </p>


                <p>
                    <strong>Check-Out:</strong>

                    <span id="summaryCheckOut">
                        Not selected
                    </span>
                </p>


                <p>
                    <strong>Nights:</strong>

                    <span id="summaryNights">
                        0
                    </span>
                </p>


                <p>
                    <strong>Total:</strong>

                    <span id="summaryTotal">
                        0 RWF
                    </span>
                </p>

            </div>


            <button
                type="submit"
                class="submit-button"
                id="submitButton"
            >
                BOOK ROOM
            </button>


        </form>

    </section>

</main>


<footer>

    &copy;

    <?php echo date("Y"); ?>

    Online Hotel Reservation System.
    All Rights Reserved.

</footer>


<script>

/* =========================================================
   ELEMENTS
   ========================================================= */

const roomSelect =
    document.getElementById("room_id");

const roomNumber =
    document.getElementById("room_number");

const checkIn =
    document.getElementById("check_in");

const checkOut =
    document.getElementById("check_out");

const nightsInput =
    document.getElementById("nights");

const totalInput =
    document.getElementById("estimated_total");

const roomPreview =
    document.getElementById("roomPreview");

const summaryRoom =
    document.getElementById("summaryRoom");

const summaryCheckIn =
    document.getElementById("summaryCheckIn");

const summaryCheckOut =
    document.getElementById("summaryCheckOut");

const summaryNights =
    document.getElementById("summaryNights");

const summaryTotal =
    document.getElementById("summaryTotal");

const reservationForm =
    document.getElementById("reservationForm");

const submitButton =
    document.getElementById("submitButton");


/* =========================================================
   ROOM CHANGE
   ========================================================= */

roomSelect.addEventListener("change", function () {

    const selectedOption =
        roomSelect.options[
            roomSelect.selectedIndex
        ];


    if (!roomSelect.value) {

        roomNumber.value = "";


        roomPreview.innerHTML = `
            <h3>Room Preview</h3>
            <p>Select a room to view its details.</p>
        `;


        summaryRoom.textContent =
            "Not selected";


        calculateTotal();

        return;
    }


    const roomNo =
        selectedOption.getAttribute(
            "data-room-number"
        );


    const roomName =
        selectedOption.getAttribute(
            "data-room-name"
        );


    const type =
        selectedOption.getAttribute(
            "data-type"
        );


    const price =
        parseFloat(
            selectedOption.getAttribute(
                "data-price"
            )
        ) || 0;


    const photo =
        selectedOption.getAttribute(
            "data-photo"
        );


    roomNumber.value =
        roomNo;


    let photoHTML = "";


    if (photo) {

        photoHTML = `
            <img
                src="${photo}"
                alt="Room Photo"
            >
        `;

    }


    roomPreview.innerHTML = `

        <h3>
            Room ${roomNo}
        </h3>

        <p>
            <strong>Name:</strong>
            ${roomName}
        </p>

        <p>
            <strong>Type:</strong>
            ${type}
        </p>

        <p>
            <strong>Price:</strong>
            ${price.toLocaleString()}
            RWF per night
        </p>

        ${photoHTML}

    `;


    summaryRoom.textContent =
        "Room " +
        roomNo +
        " - " +
        roomName;


    calculateTotal();

});


/* =========================================================
   DATE CALCULATION
   ========================================================= */

function calculateTotal() {

    const selectedOption =
        roomSelect.options[
            roomSelect.selectedIndex
        ];


    const price =
        parseFloat(
            selectedOption?.getAttribute(
                "data-price"
            )
        ) || 0;


    if (!checkIn.value || !checkOut.value) {

        nightsInput.value =
            "0";


        totalInput.value =
            "0 RWF";


        summaryNights.textContent =
            "0";


        summaryTotal.textContent =
            "0 RWF";


        summaryCheckIn.textContent =
            checkIn.value ||
            "Not selected";


        summaryCheckOut.textContent =
            checkOut.value ||
            "Not selected";


        return;
    }


    const startDate =
        new Date(
            checkIn.value +
            "T00:00:00"
        );


    const endDate =
        new Date(
            checkOut.value +
            "T00:00:00"
        );


    const difference =
        endDate.getTime() -
        startDate.getTime();


    const calculatedNights =
        Math.ceil(
            difference /
            (1000 * 60 * 60 * 24)
        );


    if (calculatedNights <= 0) {

        nightsInput.value =
            "0";


        totalInput.value =
            "0 RWF";


        summaryNights.textContent =
            "0";


        summaryTotal.textContent =
            "0 RWF";

    } else {

        const total =
            calculatedNights *
            price;


        nightsInput.value =
            calculatedNights;


        totalInput.value =
            total.toLocaleString() +
            " RWF";


        summaryNights.textContent =
            calculatedNights;


        summaryTotal.textContent =
            total.toLocaleString() +
            " RWF";

    }


    summaryCheckIn.textContent =
        checkIn.value;


    summaryCheckOut.textContent =
        checkOut.value;

}


/* =========================================================
   CHECK-IN DATE
   ========================================================= */

checkIn.addEventListener(
    "change",
    function () {

        const today =
            new Date()
                .toISOString()
                .split("T")[0];


        if (checkIn.value < today) {

            alert(
                "Check-in date cannot be in the past."
            );


            checkIn.value =
                "";

        }


        if (
            checkOut.value &&
            checkOut.value <= checkIn.value
        ) {

            checkOut.value =
                "";

        }


        checkOut.min =
            checkIn.value ||
            today;


        calculateTotal();

    }
);


/* =========================================================
   CHECK-OUT DATE
   ========================================================= */

checkOut.addEventListener(
    "change",
    function () {

        if (
            checkIn.value &&
            checkOut.value <= checkIn.value
        ) {

            alert(
                "Check-out date must be after the check-in date."
            );


            checkOut.value =
                "";

        }


        calculateTotal();

    }
);


/* =========================================================
   SET MINIMUM DATE
   ========================================================= */

const today =
    new Date()
        .toISOString()
        .split("T")[0];


checkIn.min =
    today;


checkOut.min =
    today;


/* =========================================================
   FORM SUBMISSION
   ========================================================= */

reservationForm.addEventListener(
    "submit",
    function (event) {

        if (!roomSelect.value) {

            event.preventDefault();


            alert(
                "Please select a room."
            );


            return;

        }


        if (
            !checkIn.value ||
            !checkOut.value
        ) {

            event.preventDefault();


            alert(
                "Please select both check-in and check-out dates."
            );


            return;

        }


        if (
            checkOut.value <= checkIn.value
        ) {

            event.preventDefault();


            alert(
                "Check-out date must be after the check-in date."
            );


            return;

        }


        submitButton.disabled =
            true;


        submitButton.textContent =
            "PROCESSING RESERVATION...";

    }
);


/* =========================================================
   PRESELECT ROOM FROM URL
   ========================================================= */

const urlParams =
    new URLSearchParams(
        window.location.search
    );


const roomID =
    urlParams.get("room_id");


if (roomID) {

    roomSelect.value =
        roomID;


    roomSelect.dispatchEvent(
        new Event("change")
    );

}

</script>


</body>

</html>