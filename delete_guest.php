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

$loggedInUserID = (int) $_SESSION["user_id"];


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    die("Database query failed.");

}

$roleStmt->bind_param(
    "i",
    $loggedInUserID
);

$roleStmt->execute();

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows == 0) {

    $roleStmt->close();

    die("User account not found.");

}

$roleRow = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   REQUIRE ADMIN
   ========================================================= */

if (strtolower(trim($roleRow["role"])) !== "admin") {

    die("Access denied. Only administrators can delete guests.");

}


/* =========================================================
   GET GUEST INFORMATION
   ========================================================= */

$sql = "SELECT
            guests.guest_id,
            guests.full_name,
            guests.phone,
            users.user_id,
            users.username,
            users.email,
            COUNT(reservations.reservation_id) AS reservation_count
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

    die("Database error: " . $conn->error);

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

    <title>Delete Guest - Online Hotel Reservation System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =====================================================
           PAGE STYLING
           ===================================================== */

        body {
            font-family: "Bookman Old Style", Georgia, serif !important;
            margin: 0 !important;
            min-height: 100vh !important;
            display: flex !important;
            flex-direction: column !important;
            background-color: #f4f7fb !important;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        body > header {
            background-color: #092A3D !important;
            color: white !important;
            padding: 18px 40px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 20px !important;
        }


        body > header h1 {
            margin: 0 !important;
            color: white !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
            font-size: 27px !important;
        }


        body > header nav {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 10px !important;
            flex-wrap: wrap !important;
        }


        body > header nav a {
            color: white !important;
            text-decoration: none !important;
            padding: 9px 13px !important;
            border-radius: 6px !important;
            font-size: 13px !important;
            font-weight: bold !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
            transition: 0.3s !important;
        }


        body > header nav a:hover {
            background-color: #198754 !important;
            color: white !important;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1 !important;
            padding: 30px 25px !important;
        }


        h2 {
            text-align: center !important;
            color: #092A3D !important;
            margin: 0 0 15px 0 !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
        }


        /* =====================================================
           WARNING MESSAGE
           ===================================================== */

        .warning-message {
            max-width: 900px !important;
            margin: 0 auto 20px auto !important;
            padding: 15px !important;
            background-color: #fff3cd !important;
            border: 1px solid #ffeeba !important;
            border-radius: 8px !important;
            color: #856404 !important;
            text-align: center !important;
            box-sizing: border-box !important;
        }


        /* =====================================================
           SEARCH
           ===================================================== */

        .search-container {
            max-width: 600px !important;
            margin: 0 auto 20px auto !important;
        }


        .search-container input {
            width: 100% !important;
            padding: 12px 14px !important;
            box-sizing: border-box !important;
            border: 1px solid #ccc !important;
            border-radius: 8px !important;
            font-size: 15px !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
            background-color: white !important;
        }


        .search-container input:focus {
            outline: none !important;
            border-color: #092A3D !important;
            box-shadow: 0 0 5px rgba(9, 42, 61, 0.2) !important;
        }


        /* =====================================================
           DELETE CONTAINER
           ===================================================== */

        .delete-container {
            max-width: 1200px !important;
            margin: 0 auto !important;
            background-color: white !important;
            padding: 25px !important;
            border-radius: 15px !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
            overflow-x: auto !important;
            box-sizing: border-box !important;
        }


        /* =====================================================
           TABLE
           ===================================================== */

        table {
            width: 100% !important;
            border-collapse: collapse !important;
            min-width: 1000px !important;
        }


        th,
        td {
            padding: 12px !important;
            text-align: center !important;
            border: 1px solid #ddd !important;
            white-space: nowrap !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
        }


        th {
            background-color: #092A3D !important;
            color: white !important;
            font-weight: bold !important;
        }


        tr:nth-child(even) {
            background-color: #f8f8f8 !important;
        }


        tr:hover {
            background-color: #eef5f8 !important;
        }


        .reservation-count {
            font-weight: bold !important;
            color: #092A3D !important;
        }


        /* =====================================================
           DELETE BUTTON
           ===================================================== */

        .delete-button {
            display: inline-block !important;
            padding: 8px 13px !important;
            background-color: #dc3545 !important;
            color: white !important;
            text-decoration: none !important;
            border-radius: 6px !important;
            font-size: 13px !important;
            font-weight: bold !important;
            transition: 0.3s !important;
        }


        .delete-button:hover {
            background-color: #a71d2a !important;
            color: white !important;
        }


        .cannot-delete {
            color: #856404 !important;
            font-weight: bold !important;
        }


        .no-guests {
            padding: 20px !important;
            text-align: center !important;
            color: #666 !important;
        }


        /* =====================================================
           BACK BUTTON
           ===================================================== */

        .back-button {
            display: block !important;
            width: fit-content !important;
            margin: 25px auto 0 auto !important;
            padding: 10px 18px !important;
            background-color: #092A3D !important;
            color: white !important;
            text-decoration: none !important;
            border-radius: 7px !important;
            font-weight: bold !important;
            transition: 0.3s !important;
        }


        .back-button:hover {
            background-color: #198754 !important;
            color: white !important;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        body > footer {
            background-color: #092A3D !important;
            color: white !important;
            text-align: center !important;
            padding: 15px !important;
            margin-top: auto !important;
        }


        body > footer .footer-bottom {
            margin: 0 !important;
        }


        body > footer p {
            margin: 0 !important;
            color: white !important;
            font-family: "Bookman Old Style", Georgia, serif !important;
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 800px) {

            body > header {
                padding: 15px 20px !important;
                flex-direction: column !important;
                text-align: center !important;
            }


            body > header h1 {
                font-size: 23px !important;
            }


            body > header nav {
                justify-content: center !important;
            }


            main {
                padding: 20px 10px !important;
            }


            .delete-container {
                padding: 10px !important;
                border-radius: 10px !important;
            }


            table {
                min-width: 1000px !important;
                font-size: 12px !important;
            }


            th,
            td {
                padding: 8px !important;
            }


            .delete-button {
                padding: 6px 8px !important;
                font-size: 12px !important;
            }

        }

    </style>

</head>


<body>


<header>

    <h1>Online Hotel Reservation System</h1>

    <nav>

        <a href="admin_dashboard.php">
            ADMIN DASHBOARD
        </a>

        <a href="admin_guests.php">
            GUEST MANAGEMENT
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <h2>
        Delete Guest
    </h2>


    <div class="warning-message">

        <strong>Warning:</strong>

        Deleting a guest may affect their account and
        reservation records. Guests with reservations
        cannot be deleted.

    </div>


    <!-- Search -->

    <div class="search-container">

        <input
            type="text"
            id="deleteGuestSearch"
            placeholder="Search by ID, name, username, email, or phone..."
            onkeyup="searchDeleteGuests()"
        >

    </div>


    <div class="delete-container">

        <table id="deleteGuestTable">

            <thead>

                <tr>

                    <th>Guest ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Reservations</th>
                    <th>Action</th>

                </tr>

            </thead>


            <tbody>

                <?php

                if ($result->num_rows > 0) {

                    while ($row = $result->fetch_assoc()) {

                        $guestID = (int) $row["guest_id"];

                        $reservationCount =
                            (int) $row["reservation_count"];

                        $fullName = $row["full_name"];

                ?>

                <tr>

                    <td>

                        <?php

                        echo $guestID;

                        ?>

                    </td>


                    <td>

                        <?php

                        echo htmlspecialchars($fullName);

                        ?>

                    </td>


                    <td>

                        <?php

                        echo htmlspecialchars(
                            $row["username"]
                        );

                        ?>

                    </td>


                    <td>

                        <?php

                        echo htmlspecialchars(
                            $row["email"]
                        );

                        ?>

                    </td>


                    <td>

                        <?php

                        echo htmlspecialchars(
                            $row["phone"]
                        );

                        ?>

                    </td>


                    <td class="reservation-count">

                        <?php

                        echo $reservationCount;

                        ?>

                    </td>


                    <td>

                        <?php

                        if ($reservationCount > 0) {

                        ?>

                            <span class="cannot-delete">
                                Cannot Delete
                            </span>

                        <?php

                        } else {

                        ?>

                            <a
                                href="delete_guest_process.php?guest_id=<?php echo $guestID; ?>"
                                class="delete-button"
                                onclick="return confirmDelete(<?php echo htmlspecialchars(json_encode($fullName), ENT_QUOTES, 'UTF-8'); ?>);"
                            >
                                Delete
                            </a>

                        <?php

                        }

                        ?>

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
            © 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


<script>

function searchDeleteGuests() {

    let input =
        document.getElementById("deleteGuestSearch");

    let filter =
        input.value.toLowerCase();

    let table =
        document.getElementById("deleteGuestTable");

    let rows =
        table
            .getElementsByTagName("tbody")[0]
            .getElementsByTagName("tr");


    for (let i = 0; i < rows.length; i++) {

        let rowText =
            rows[i].innerText.toLowerCase();


        if (rowText.includes(filter)) {

            rows[i].style.display = "";

        } else {

            rows[i].style.display = "none";

        }

    }

}


function confirmDelete(fullName) {

    return confirm(

        "Are you sure you want to delete guest: " +
        fullName +
        "?\n\n" +
        "Only guests without reservations can be deleted."

    );

}

</script>


</body>

</html>


<?php

$conn->close();

?>