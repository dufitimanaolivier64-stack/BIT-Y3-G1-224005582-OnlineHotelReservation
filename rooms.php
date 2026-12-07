<?php

session_start();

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
        Rooms - Online Hotel Reservation System
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <style>

        /* =================================================
           GLOBAL PAGE
           ================================================= */

        * {
            box-sizing: border-box;
        }


        html,
        body {

            margin: 0 !important;

            padding: 0 !important;

            min-height: 100%;

        }


        body {

            background-color: #f4f7fb !important;

            color: #333 !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

        }


        /* =================================================
           HEADER
           ================================================= */

        body header {

            background-color: #092A3D !important;

            color: #ffffff !important;

            padding: 18px 30px !important;

            display: flex !important;

            align-items: center !important;

            justify-content: space-between !important;

            gap: 25px !important;

            box-shadow:
                0 3px 10px
                rgba(0, 0, 0, 0.15) !important;

            position: sticky !important;

            top: 0 !important;

            z-index: 9999 !important;

        }


        body header h1 {

            margin: 0 !important;

            padding: 0 !important;

            color: #ffffff !important;

            font-size: 25px !important;

            font-weight: bold !important;

            white-space: nowrap;

        }


        body header nav {

            margin: 0 !important;

            padding: 0 !important;

            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            flex-wrap: wrap !important;

            gap: 5px !important;

        }


        body header nav a {

            display: inline-block !important;

            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            font-size: 13px !important;

            font-weight: bold !important;

            padding: 10px 12px !important;

            border-radius: 5px !important;

            transition: 0.3s !important;

        }


        body header nav a:hover {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        /* =================================================
           ACTIVE ROOMS LINK
           ================================================= */

        body header nav a[href="rooms.php"] {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        body header nav a[href="rooms.php"]:hover {

            background-color: #157347 !important;

        }


        /* =================================================
           MAIN
           ================================================= */

        body main {

            width: 95% !important;

            max-width: 1250px !important;

            margin: 40px auto !important;

            padding: 0 !important;

            min-height: 600px;

        }


        body main > h2 {

            color: #092A3D !important;

            text-align: center !important;

            margin-top: 0 !important;

            margin-bottom: 10px !important;

            font-size: 29px !important;

        }


        body main > p {

            text-align: center !important;

            color: #555 !important;

            font-size: 16px !important;

            margin-top: 0 !important;

            margin-bottom: 25px !important;

        }


        /* =================================================
           AVAILABILITY SEARCH BUTTON
           ================================================= */

        .availability-search-link {

            text-align: center !important;

            margin: 20px 0 30px 0 !important;

        }


        .availability-search-link a {

            display: inline-block !important;

            background-color: #198754 !important;

            color: #ffffff !important;

            text-decoration: none !important;

            padding: 12px 24px !important;

            border-radius: 6px !important;

            font-size: 14px !important;

            font-weight: bold !important;

            transition: 0.3s !important;

        }


        .availability-search-link a:hover {

            background-color: #157347 !important;

            color: #ffffff !important;

        }


        /* =================================================
           ROOM CONTAINER
           ================================================= */

        .room-container {

            display: grid !important;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(280px, 1fr)
                ) !important;

            gap: 25px !important;

            margin-top: 30px !important;

        }


        /* =================================================
           ROOM CARD
           ================================================= */

        .room-card {

            background-color: #ffffff !important;

            border-radius: 12px !important;

            padding: 20px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            overflow: hidden !important;

            text-align: center !important;

            border-top: 5px solid #092A3D !important;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease,
                border-color 0.2s ease !important;

        }


        .room-card:hover {

            transform: translateY(-5px) !important;

            box-shadow:
                0 8px 22px
                rgba(0, 0, 0, 0.16) !important;

            border-top-color: #198754 !important;

        }


        /* =================================================
           ROOM PHOTO
           ================================================= */

        .room-photo {

            width: 100% !important;

            height: 220px !important;

            object-fit: cover !important;

            border-radius: 9px !important;

            margin-bottom: 15px !important;

            display: block !important;

            border: 1px solid #e1e6ea !important;

        }


        /* =================================================
           NO PHOTO
           ================================================= */

        .no-photo {

            width: 100% !important;

            height: 220px !important;

            background-color: #eeeeee !important;

            border-radius: 9px !important;

            display: flex !important;

            align-items: center !important;

            justify-content: center !important;

            color: #777 !important;

            margin-bottom: 15px !important;

            border: 1px solid #e1e6ea !important;

        }


        /* =================================================
           ROOM NAME
           ================================================= */

        .room-card h3 {

            color: #092A3D !important;

            margin: 10px 0 15px 0 !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

            font-size: 20px !important;

        }


        /* =================================================
           ROOM INFORMATION
           ================================================= */

        .room-card p {

            margin: 8px 0 !important;

            line-height: 1.5 !important;

            color: #444 !important;

        }


        .room-card p strong {

            color: #092A3D !important;

        }


        /* =================================================
           ROOM PRICE
           ================================================= */

        .room-price {

            font-size: 18px !important;

            font-weight: bold !important;

            color: #092A3D !important;

            margin-top: 16px !important;

        }


        /* =================================================
           ROOM STATUS
           ================================================= */

        .room-status {

            font-weight: bold !important;

            margin: 12px 0 !important;

        }


        /* =================================================
           AVAILABLE
           ================================================= */

        .room-status.available {

            color: #0d6efd !important;

        }


        /* =================================================
           OCCUPIED
           ================================================= */

        .room-status.occupied {

            color: #dc3545 !important;

        }


        /* =================================================
           MAINTENANCE
           ================================================= */

        .room-status.maintenance {

            color: #ffc107 !important;

        }


        /* =================================================
           UNKNOWN STATUS
           ================================================= */

        .room-status.unknown-status {

            color: #6c757d !important;

        }


        /* =================================================
           BOOK BUTTON
           ================================================= */

        .book-button {

            display: inline-block !important;

            margin-top: 12px !important;

            padding: 11px 20px !important;

            background-color: #092A3D !important;

            color: #ffffff !important;

            text-decoration: none !important;

            border-radius: 6px !important;

            font-weight: bold !important;

            font-size: 14px !important;

            transition: 0.3s !important;

        }


        .book-button:hover {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        /* =================================================
           UNAVAILABLE BUTTON
           ================================================= */

        .unavailable-button {

            display: inline-block !important;

            padding: 10px 15px !important;

            background-color: #999999 !important;

            color: #ffffff !important;

            text-decoration: none !important;

            border-radius: 5px !important;

            cursor: not-allowed !important;

            margin-top: 10px !important;

            font-size: 13px !important;

            font-weight: bold !important;

        }


        /* =================================================
           EMPTY / LOADING / ERROR MESSAGE
           ================================================= */

        .empty-message {

            grid-column: 1 / -1 !important;

            background-color: #ffffff !important;

            padding: 35px !important;

            border-radius: 10px !important;

            text-align: center !important;

            color: #666 !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

        }


        /* =================================================
           FOOTER
           ================================================= */

        body footer {

            background-color: #092A3D !important;

            color: #ffffff !important;

            text-align: center !important;

            padding: 25px 15px !important;

            margin-top: 40px !important;

        }


        body footer .footer-bottom {

            margin: 0 !important;

            color: #ffffff !important;

            font-size: 14px !important;

        }


        /* =================================================
           RESPONSIVE - TABLET
           ================================================= */

        @media (max-width: 1000px) {

            body header {

                flex-direction: column !important;

                text-align: center !important;

                padding: 18px 20px !important;

            }


            body header h1 {

                white-space: normal !important;

                font-size: 23px !important;

            }


            body header nav {

                justify-content: center !important;

            }

        }


        /* =================================================
           RESPONSIVE - MOBILE
           ================================================= */

        @media (max-width: 650px) {

            body header {

                padding: 18px 15px !important;

            }


            body header h1 {

                font-size: 20px !important;

            }


            body header nav {

                width: 100% !important;

                justify-content: center !important;

            }


            body header nav a {

                font-size: 11px !important;

                padding: 8px 8px !important;

            }


            body main {

                width: 94% !important;

                margin: 25px auto !important;

            }


            body main > h2 {

                font-size: 24px !important;

            }


            body main > p {

                font-size: 14px !important;

            }


            .room-container {

                grid-template-columns: 1fr !important;

                gap: 20px !important;

            }


            .room-card {

                padding: 18px !important;

            }


            .room-photo,
            .no-photo {

                height: 200px !important;

            }


            .availability-search-link a {

                width: 100% !important;

                max-width: 350px !important;

            }

        }


        /* =================================================
           VERY SMALL MOBILE
           ================================================= */

        @media (max-width: 420px) {

            body header nav a {

                font-size: 10px !important;

                padding: 7px 6px !important;

            }


            body main > h2 {

                font-size: 22px !important;

            }


            .room-photo,
            .no-photo {

                height: 185px !important;

            }


            .book-button {

                width: 100% !important;

            }


            .unavailable-button {

                width: 100% !important;

            }


            .availability-search-link a {

                width: 100% !important;

            }

        }

    </style>

</head>


<body class="guest-page">


<!-- =====================================================
     PUBLIC HEADER
     ===================================================== -->

<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>


        <?php if (isset($_SESSION["user_id"])): ?>

            <a href="dashboard.html">
                DASHBOARD
            </a>

        <?php endif; ?>


        <a href="index.php">
            HOME
        </a>


        <a href="services.php">
            OUR SERVICES
        </a>


        <a href="about.php">
            ABOUT US
        </a>


        <a href="contact.php">
            CONTACT US
        </a>


        <?php if (isset($_SESSION["user_id"])): ?>

            <a href="logout.php">
                LOGOUT
            </a>

        <?php else: ?>

            <a href="login.html">
                LOGIN
            </a>


            <a href="register.html">
                REGISTER
            </a>

        <?php endif; ?>

    </nav>

</header>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main>


    <h2>
        Hotel Rooms
    </h2>


    <p>
        View all rooms and their current availability.
    </p>


    <!-- =================================================
         AVAILABILITY SEARCH
         ================================================= -->

    <div class="availability-search-link">

        <a href="availability.php">
            CHECK ROOM AVAILABILITY
        </a>

    </div>


    <!-- =================================================
         ROOM CARDS
         ================================================= -->

    <div
        class="room-container"
        id="roomContainer"
    >

        <div class="empty-message">

            Loading hotel rooms...

        </div>

    </div>

</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <p class="footer-bottom">

        &copy; 2026 Online Hotel Reservation System

    </p>

</footer>


<script src="js/script.js"></script>


<!-- =====================================================
     AJAX / FETCH ROOM LOADING
     ===================================================== -->

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {


        const roomContainer =
            document.getElementById(
                "roomContainer"
            );


        /*
        =====================================================
        LOAD ROOMS USING FETCH
        =====================================================
        */

        fetch("api_rooms.php", {

            method: "GET",

            headers: {
                "Accept": "application/json"
            }

        })


        .then(function (response) {


            if (!response.ok) {

                throw new Error(
                    "Server returned HTTP " +
                    response.status
                );

            }


            return response.json();

        })


        .then(function (data) {


            if (
                data.success !== true
            ) {

                throw new Error(
                    data.message ||
                    "Unable to load rooms."
                );

            }


            roomContainer.innerHTML = "";


            /*
            =================================================
            NO ROOMS
            =================================================
            */

            if (
                data.rooms.length === 0
            ) {

                const emptyMessage =
                    document.createElement(
                        "div"
                    );


                emptyMessage.className =
                    "empty-message";


                emptyMessage.textContent =
                    "No rooms have been added yet.";


                roomContainer.appendChild(
                    emptyMessage
                );


                return;

            }


            /*
            =================================================
            CREATE ROOM CARDS
            =================================================
            */

            data.rooms.forEach(
                function (room) {


                    const roomCard =
                        document.createElement(
                            "div"
                        );


                    roomCard.className =
                        "room-card";


                    /*
                    =========================================
                    ROOM PHOTO
                    =========================================
                    */

                    if (
                        room.room_photo &&
                        room.room_photo.trim() !== ""
                    ) {


                        const image =
                            document.createElement(
                                "img"
                            );


                        image.src =
                            room.room_photo;


                        image.alt =
                            room.room_name ||
                            room.type;


                        image.className =
                            "room-photo";


                        roomCard.appendChild(
                            image
                        );


                    } else {


                        const noPhoto =
                            document.createElement(
                                "div"
                            );


                        noPhoto.className =
                            "no-photo";


                        noPhoto.textContent =
                            "No Photo Available";


                        roomCard.appendChild(
                            noPhoto
                        );

                    }


                    /*
                    =========================================
                    ROOM NAME
                    =========================================
                    */

                    const roomTitle =
                        document.createElement(
                            "h3"
                        );


                    roomTitle.textContent =
                        room.room_name ||
                        room.type;


                    roomCard.appendChild(
                        roomTitle
                    );


                    /*
                    =========================================
                    ROOM NUMBER
                    =========================================
                    */

                    const roomNumber =
                        document.createElement(
                            "p"
                        );


                    const roomNumberLabel =
                        document.createElement(
                            "strong"
                        );


                    roomNumberLabel.textContent =
                        "Room Number: ";


                    roomNumber.appendChild(
                        roomNumberLabel
                    );


                    roomNumber.appendChild(
                        document.createTextNode(
                            room.room_number
                        )
                    );


                    roomCard.appendChild(
                        roomNumber
                    );


                    /*
                    =========================================
                    ROOM TYPE
                    =========================================
                    */

                    const roomType =
                        document.createElement(
                            "p"
                        );


                    const roomTypeLabel =
                        document.createElement(
                            "strong"
                        );


                    roomTypeLabel.textContent =
                        "Room Type: ";


                    roomType.appendChild(
                        roomTypeLabel
                    );


                    roomType.appendChild(
                        document.createTextNode(
                            room.type
                        )
                    );


                    roomCard.appendChild(
                        roomType
                    );


                    /*
                    =========================================
                    PRICE
                    =========================================
                    */

                    const roomPrice =
                        document.createElement(
                            "p"
                        );


                    roomPrice.className =
                        "room-price";


                    const formattedPrice =
                        Number(
                            room.price_per_night
                        ).toLocaleString();


                    roomPrice.textContent =
                        "RWF " +
                        formattedPrice +
                        " / Night";


                    roomCard.appendChild(
                        roomPrice
                    );


                    /*
                    =========================================
                    STATUS
                    =========================================
                    */

                    const roomStatus =
                        document.createElement(
                            "p"
                        );


                    roomStatus.className =
                        "room-status";


                    roomStatus.textContent =
                        room.status;


                    if (
                        room.status ===
                        "Available"
                    ) {

                        roomStatus.classList.add(
                            "available"
                        );

                    } else if (
                        room.status ===
                        "Occupied"
                    ) {

                        roomStatus.classList.add(
                            "occupied"
                        );

                    } else if (
                        room.status ===
                        "Maintenance"
                    ) {

                        roomStatus.classList.add(
                            "maintenance"
                        );

                    } else {

                        roomStatus.classList.add(
                            "unknown-status"
                        );

                    }


                    roomCard.appendChild(
                        roomStatus
                    );


                    /*
                    =========================================
                    BOOKING BUTTON
                    =========================================
                    */

                    if (
                        room.status ===
                        "Available"
                    ) {


                        <?php if (isset($_SESSION["user_id"])): ?>


                            const bookLink =
                                document.createElement(
                                    "a"
                                );


                            bookLink.href =
                                "reservation.php?room_id=" +
                                encodeURIComponent(
                                    room.room_id
                                );


                            bookLink.className =
                                "book-button";


                            bookLink.textContent =
                                "Book This Room";


                            roomCard.appendChild(
                                bookLink
                            );


                        <?php else: ?>


                            const loginLink =
                                document.createElement(
                                    "a"
                                );


                            loginLink.href =
                                "login.html";


                            loginLink.className =
                                "book-button";


                            loginLink.textContent =
                                "Login to Book";


                            roomCard.appendChild(
                                loginLink
                            );


                        <?php endif; ?>


                    } else {


                        const unavailable =
                            document.createElement(
                                "span"
                            );


                        unavailable.className =
                            "unavailable-button";


                        unavailable.textContent =
                            "Not Available";


                        roomCard.appendChild(
                            unavailable
                        );

                    }


                    /*
                    =========================================
                    ADD CARD TO PAGE
                    =========================================
                    */

                    roomContainer.appendChild(
                        roomCard
                    );

                }
            );

        })


        .catch(function (error) {


            console.error(
                "Room loading error:",
                error
            );


            roomContainer.innerHTML = "";


            const errorMessage =
                document.createElement(
                    "div"
                );


            errorMessage.className =
                "empty-message";


            errorMessage.textContent =
                "Unable to load hotel rooms. " +
                "Please refresh the page and try again.";


            roomContainer.appendChild(
                errorMessage
            );

        });

    }

);

</script>


</body>

</html>