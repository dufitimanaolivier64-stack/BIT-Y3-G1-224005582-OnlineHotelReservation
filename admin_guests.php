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
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?
            LIMIT 1";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    die("Unable to verify user role.");

}

$roleStmt->bind_param("i", $userID);

$roleStmt->execute();

$roleResult = $roleStmt->get_result();


if ($roleResult->num_rows === 0) {

    $roleStmt->close();
    $conn->close();

    die("User account not found.");

}


$userData = $roleResult->fetch_assoc();

$roleStmt->close();


if (strtolower(trim($userData["role"])) !== "admin") {

    $conn->close();

    header("Location: dashboard.html");
    exit();

}


/* =========================================================
   GET ALL GUESTS
   ========================================================= */

$sql = "SELECT
            guests.guest_id,
            guests.full_name,
            guests.phone,

            users.user_id,
            users.username,
            users.email,

            COUNT(reservations.reservation_id)
            AS reservation_count

        FROM guests

        INNER JOIN users
            ON guests.user_id = users.user_id

        LEFT JOIN reservations
            ON guests.guest_id = reservations.guest_id

        GROUP BY
            guests.guest_id,
            guests.full_name,
            guests.phone,
            users.user_id,
            users.username,
            users.email

        ORDER BY guests.guest_id DESC";


$result = $conn->query($sql);


if (!$result) {

    die("Unable to load guests.");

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

    <title>Admin - Guest Management</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =========================================================
           GUEST MANAGEMENT PAGE
           ========================================================= */

        body {

            margin: 0 !important;

            min-height: 100vh !important;

            display: flex !important;

            flex-direction: column !important;

            background-color: #f4f7fb !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        main {

            flex: 1 !important;

            padding: 30px !important;

            background-color: #f4f7fb !important;

        }


        h2 {

            text-align: center !important;

            color: #092A3D !important;

            margin: 0 0 25px 0 !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        /* =========================================================
           SEARCH
           ========================================================= */

        .search-container {

            max-width: 600px !important;

            margin: 0 auto 25px auto !important;

        }


        .search-container input {

            width: 100% !important;

            padding: 13px 15px !important;

            border: 1px solid #cfd6dc !important;

            border-radius: 8px !important;

            box-sizing: border-box !important;

            font-size: 15px !important;

            background-color: white !important;

            color: #333 !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .search-container input:focus {

            outline: none !important;

            border-color: #092A3D !important;

            box-shadow:
                0 0 0 3px rgba(9, 42, 61, 0.10) !important;

        }


        /* =========================================================
           GUEST CONTAINER
           ========================================================= */

        .guest-container {

            max-width: 1200px !important;

            margin: auto !important;

            background-color: white !important;

            padding: 25px !important;

            border-radius: 12px !important;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08) !important;

            overflow-x: auto !important;

        }


        .guest-container table {

            width: 100% !important;

            border-collapse: collapse !important;

            min-width: 950px !important;

        }


        .guest-container th,
        .guest-container td {

            padding: 12px !important;

            text-align: center !important;

            border: 1px solid #e1e5e8 !important;

            white-space: nowrap !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .guest-container th {

            background-color: #092A3D !important;

            color: white !important;

            font-weight: bold !important;

        }


        .guest-container tr:nth-child(even) {

            background-color: #f8fafc !important;

        }


        .guest-container tr:hover {

            background-color: #eef5f8 !important;

        }


        /* =========================================================
           RESERVATION COUNT
           ========================================================= */

        .reservation-count {

            font-weight: bold !important;

            color: #092A3D !important;

        }


        /* =========================================================
           ACTION BUTTONS
           ========================================================= */

        .action-button {

            display: inline-block !important;

            padding: 8px 12px !important;

            margin: 2px !important;

            border-radius: 6px !important;

            text-decoration: none !important;

            color: white !important;

            font-size: 13px !important;

            font-weight: bold !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .update-button {

            background-color: #092A3D !important;

        }


        .update-button:hover {

            background-color: #198754 !important;

            color: white !important;

        }


        .delete-button {

            background-color: #dc3545 !important;

        }


        .delete-button:hover {

            background-color: #a71d2a !important;

            color: white !important;

        }


        /* =========================================================
           NO GUESTS
           ========================================================= */

        .no-guests {

            text-align: center !important;

            padding: 20px !important;

            color: #666 !important;

        }


        /* =========================================================
           BACK BUTTON
           ========================================================= */

        .back-button {

            display: block !important;

            width: fit-content !important;

            margin: 25px auto 0 auto !important;

            padding: 10px 18px !important;

            background-color: #092A3D !important;

            color: white !important;

            text-decoration: none !important;

            border-radius: 7px !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            font-weight: bold !important;

        }


        .back-button:hover {

            background-color: #198754 !important;

            color: white !important;

        }


        /* =========================================================
           FOOTER
           ========================================================= */

        footer {

            margin-top: auto !important;

            background-color: #092A3D !important;

            color: white !important;

        }


        /* =========================================================
           HEADER OVERRIDE
           ========================================================= */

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

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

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

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            font-size: 13px !important;

            font-weight: bold !important;

        }


        header nav a:hover {

            background-color: #198754 !important;

            color: white !important;

        }


        /* =========================================================
           RESPONSIVE DESIGN
           ========================================================= */

        @media (max-width: 700px) {

            header {

                flex-direction: column !important;

                gap: 15px !important;

                text-align: center !important;

                padding: 18px 15px !important;

            }


            header nav {

                justify-content: center !important;

            }


            main {

                padding: 15px !important;

            }


            .guest-container {

                padding: 12px !important;

                border-radius: 10px !important;

            }


            .guest-container table {

                min-width: 950px !important;

                font-size: 12px !important;

            }


            .guest-container th,
            .guest-container td {

                padding: 8px !important;

            }


            .action-button {

                padding: 6px 8px !important;

                font-size: 12px !important;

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


            main {

                padding: 10px !important;

            }


            h2 {

                font-size: 21px !important;

            }


            .search-container {

                width: 100% !important;

            }


            .search-container input {

                font-size: 14px !important;

            }

        }

    </style>

</head>


<body class="admin-page">


<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>

        <a href="admin_dashboard.php">
            ADMIN DASHBOARD
        </a>


        <a href="admin_rooms.php">
            ROOMS
        </a>


        <a href="admin_reservations.php">
            RESERVATIONS
        </a>


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>


    <h2>
        Guest Management
    </h2>


    <!-- =========================================================
         SEARCH GUESTS
         ========================================================= -->

    <div class="search-container">

        <input
            type="text"
            id="guestSearch"
            placeholder="Search by ID, name, username, email, or phone..."
            onkeyup="searchGuests()"
        >

    </div>


    <!-- =========================================================
         GUEST TABLE
         ========================================================= -->

    <div class="guest-container">


        <table id="guestTable">


            <thead>

                <tr>

                    <th>
                        Guest ID
                    </th>

                    <th>
                        Full Name
                    </th>

                    <th>
                        Username
                    </th>

                    <th>
                        Email
                    </th>

                    <th>
                        Phone
                    </th>

                    <th>
                        Reservations
                    </th>

                    <th>
                        Action
                    </th>

                </tr>

            </thead>


            <tbody>


                <?php

                if (
                    $result &&
                    $result->num_rows > 0
                ) {

                    while (
                        $row = $result->fetch_assoc()
                    ) {

                ?>


                    <tr>


                        <!-- GUEST ID -->

                        <td>

                            <?php

                            echo (int) $row["guest_id"];

                            ?>

                        </td>


                        <!-- FULL NAME -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $row["full_name"] ?? ""
                            );

                            ?>

                        </td>


                        <!-- USERNAME -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $row["username"] ?? ""
                            );

                            ?>

                        </td>


                        <!-- EMAIL -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $row["email"] ?? ""
                            );

                            ?>

                        </td>


                        <!-- PHONE -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $row["phone"] ?? ""
                            );

                            ?>

                        </td>


                        <!-- RESERVATION COUNT -->

                        <td class="reservation-count">

                            <?php

                            echo (int)
                                $row["reservation_count"];

                            ?>

                        </td>


                        <!-- ACTION -->

                        <td>


                            <!-- UPDATE -->

                            <a
                                class="action-button update-button"
                                href="edit_guest.php?user_id=<?php
                                    echo (int) $row["user_id"];
                                ?>"
                            >
                                Update
                            </a>


                            <!-- DELETE -->

                            <a
                                class="action-button delete-button"
                                href="delete_guest.php?id=<?php
                                    echo (int) $row["guest_id"];
                                ?>"
                                onclick="return confirm('Are you sure you want to delete this guest?');"
                            >
                                Delete
                            </a>


                        </td>


                    </tr>


                <?php

                    }

                } else {

                ?>


                    <tr>

                        <td
                            colspan="7"
                            class="no-guests"
                        >
                            No guests found.
                        </td>

                    </tr>


                <?php

                }

                ?>


            </tbody>


        </table>


    </div>


    <a
        href="admin_dashboard.php"
        class="back-button"
    >
        Back to Admin Dashboard
    </a>


</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


<script>

function searchGuests() {

    let input =
        document.getElementById("guestSearch");


    let filter =
        input.value.toLowerCase();


    let table =
        document.getElementById("guestTable");


    let rows =
        table
        .getElementsByTagName("tbody")[0]
        .getElementsByTagName("tr");


    for (
        let i = 0;
        i < rows.length;
        i++
    ) {

        let rowText =
            rows[i]
            .innerText
            .toLowerCase();


        if (
            rowText.includes(filter)
        ) {

            rows[i].style.display = "";

        } else {

            rows[i].style.display = "none";

        }

    }

}

</script>


</body>

</html>

<?php

$conn->close();

?>