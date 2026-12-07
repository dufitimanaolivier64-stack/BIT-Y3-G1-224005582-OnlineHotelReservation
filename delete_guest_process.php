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

    die(
        "Database error: " .
        htmlspecialchars($conn->error)
    );

}

$roleStmt->bind_param(
    "i",
    $loggedInUserID
);

$roleStmt->execute();

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows !== 1) {

    $roleStmt->close();
    $conn->close();

    die("User account not found.");

}

$roleRow = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   REQUIRE ADMIN
   ========================================================= */

if (strtolower(trim($roleRow["role"])) !== "admin") {

    $conn->close();

    die(
        "Access denied. Administrator privileges are required."
    );

}


/* =========================================================
   VALIDATE GUEST ID
   ========================================================= */

if (!isset($_GET["guest_id"])) {

    $conn->close();

    die("Guest ID is missing.");

}

$guest_id = filter_var(
    $_GET["guest_id"],
    FILTER_VALIDATE_INT
);

if ($guest_id === false || $guest_id <= 0) {

    $conn->close();

    die("Invalid guest ID.");

}


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       GET AND LOCK GUEST INFORMATION
       ===================================================== */

    $sql = "SELECT
                guests.guest_id,
                guests.user_id,
                guests.full_name,
                guests.phone,
                users.username,
                users.email
            FROM guests
            INNER JOIN users
                ON guests.user_id = users.user_id
            WHERE guests.guest_id = ?
            FOR UPDATE";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Database error: " . $conn->error
        );

    }

    $stmt->bind_param(
        "i",
        $guest_id
    );

    if (!$stmt->execute()) {

        $error = $stmt->error;

        $stmt->close();

        throw new Exception(
            "Unable to retrieve guest information: " .
            $error
        );

    }

    $result = $stmt->get_result();


    if ($result->num_rows !== 1) {

        $stmt->close();

        throw new Exception(
            "Guest not found."
        );

    }


    $guest = $result->fetch_assoc();

    $stmt->close();


    $user_id = (int) $guest["user_id"];

    $full_name = $guest["full_name"];

    $username = $guest["username"];

    $email = $guest["email"];


    /* =====================================================
       CHECK RESERVATION HISTORY
       ===================================================== */

    $sql = "SELECT COUNT(*) AS total_reservations
            FROM reservations
            WHERE guest_id = ?";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Database error: " . $conn->error
        );

    }

    $stmt->bind_param(
        "i",
        $guest_id
    );

    if (!$stmt->execute()) {

        $error = $stmt->error;

        $stmt->close();

        throw new Exception(
            "Unable to check reservation history: " .
            $error
        );

    }

    $result = $stmt->get_result();

    $row = $result->fetch_assoc();

    $total_reservations =
        (int) $row["total_reservations"];

    $stmt->close();


    /* =====================================================
       DO NOT DELETE GUEST WITH RESERVATION HISTORY
       ===================================================== */

    if ($total_reservations > 0) {

        $conn->rollback();

        ?>

        <!DOCTYPE html>
        <html lang="en">

        <head>

            <meta charset="UTF-8">

            <meta
                name="viewport"
                content="width=device-width, initial-scale=1.0"
            >

            <title>Cannot Delete Guest</title>

            <link
                rel="stylesheet"
                href="css/style.css"
            >

            <style>

                /* =================================================
                   PAGE
                   ================================================= */

                body {
                    font-family:
                        "Bookman Old Style",
                        Georgia,
                        serif !important;

                    margin: 0 !important;

                    min-height: 100vh !important;

                    display: flex !important;

                    flex-direction: column !important;

                    background-color: #f4f7fb !important;
                }


                /* =================================================
                   HEADER
                   ================================================= */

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

                    font-family:
                        "Bookman Old Style",
                        Georgia,
                        serif !important;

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

                    font-family:
                        "Bookman Old Style",
                        Georgia,
                        serif !important;

                    transition: 0.3s !important;
                }


                body > header nav a:hover {
                    background-color: #198754 !important;

                    color: white !important;
                }


                /* =================================================
                   MAIN
                   ================================================= */

                main {
                    flex: 1 !important;

                    padding: 30px 15px !important;

                    box-sizing: border-box !important;
                }


                .message-container {
                    max-width: 700px !important;

                    margin: 0 auto !important;

                    background-color: white !important;

                    padding: 30px !important;

                    border-radius: 15px !important;

                    box-shadow:
                        0 4px 15px
                        rgba(0, 0, 0, 0.1) !important;

                    text-align: center !important;

                    box-sizing: border-box !important;
                }


                .warning-title {
                    color: #dc3545 !important;

                    margin: 0 0 20px 0 !important;
                }


                .warning-box {
                    background-color: #fff3cd !important;

                    border: 1px solid #ffeeba !important;

                    color: #856404 !important;

                    padding: 15px !important;

                    border-radius: 8px !important;

                    margin: 20px 0 !important;
                }


                /* =================================================
                   GUEST DETAILS
                   ================================================= */

                .guest-details {
                    width: 100% !important;

                    border-collapse: collapse !important;

                    margin: 20px 0 !important;
                }


                .guest-details th,
                .guest-details td {
                    padding: 10px !important;

                    border: 1px solid #ddd !important;

                    text-align: left !important;
                }


                .guest-details th {
                    background-color: #092A3D !important;

                    color: white !important;
                }


                /* =================================================
                   BUTTONS
                   ================================================= */

                .button {
                    display: inline-block !important;

                    padding: 10px 18px !important;

                    margin: 5px !important;

                    border-radius: 7px !important;

                    text-decoration: none !important;

                    color: white !important;

                    font-weight: bold !important;

                    transition: 0.3s !important;
                }


                .guest-button {
                    background-color: #092A3D !important;
                }


                .guest-button:hover {
                    background-color: #198754 !important;

                    color: white !important;
                }


                .dashboard-button {
                    background-color: #198754 !important;
                }


                .dashboard-button:hover {
                    background-color: #157347 !important;

                    color: white !important;
                }


                /* =================================================
                   FOOTER
                   ================================================= */

                body > footer {
                    background-color: #092A3D !important;

                    color: white !important;

                    text-align: center !important;

                    padding: 15px !important;

                    margin-top: auto !important;
                }


                body > footer p {
                    margin: 0 !important;

                    color: white !important;
                }


                /* =================================================
                   MOBILE
                   ================================================= */

                @media (max-width: 700px) {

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
                        padding: 15px 10px !important;
                    }


                    .message-container {
                        padding: 20px !important;
                    }


                    .guest-details th,
                    .guest-details td {
                        font-size: 13px !important;

                        padding: 8px !important;
                    }


                    .button {
                        display: block !important;

                        margin: 8px 0 !important;
                    }

                }

            </style>

        </head>


        <body>


        <header>

            <h1>
                Online Hotel Reservation System
            </h1>

            <nav>

                <a href="admin_dashboard.php">
                    ADMIN DASHBOARD
                </a>

                <a href="admin_guests.php">
                    VIEW GUESTS
                </a>

                <a href="logout.php">
                    LOGOUT
                </a>

            </nav>

        </header>


        <main>

            <div class="message-container">

                <h2 class="warning-title">
                    Guest Cannot Be Deleted
                </h2>


                <div class="warning-box">

                    This guest has

                    <strong>
                        <?php
                        echo $total_reservations;
                        ?>
                    </strong>

                    reservation(s).

                    <br><br>

                    The guest cannot be deleted because
                    their reservation history must be preserved.

                </div>


                <table class="guest-details">

                    <tr>

                        <th>Guest Name</th>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $full_name
                            );
                            ?>
                        </td>

                    </tr>


                    <tr>

                        <th>Username</th>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $username
                            );
                            ?>
                        </td>

                    </tr>


                    <tr>

                        <th>Email</th>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $email
                            );
                            ?>
                        </td>

                    </tr>


                    <tr>

                        <th>Reservations</th>

                        <td>
                            <?php
                            echo $total_reservations;
                            ?>
                        </td>

                    </tr>

                </table>


                <p>

                    If the guest should no longer use
                    the system, consider managing their
                    account instead of deleting their
                    historical records.

                </p>


                <a
                    href="admin_guests.php"
                    class="button guest-button"
                >
                    Back to Guest Management
                </a>


                <a
                    href="admin_dashboard.php"
                    class="button dashboard-button"
                >
                    Admin Dashboard
                </a>

            </div>

        </main>


        <footer>

            <div class="footer-bottom">

                <p>
                    © 2026 Online Hotel Reservation System
                </p>

            </div>

        </footer>


        </body>

        </html>

        <?php

        $conn->close();

        exit();

    }


    /* =====================================================
       DELETE GUEST RECORD
       ===================================================== */

    $deleteGuestSQL = "DELETE FROM guests
                       WHERE guest_id = ?";

    $deleteGuestStmt =
        $conn->prepare($deleteGuestSQL);

    if (!$deleteGuestStmt) {

        throw new Exception(
            "Database error: " . $conn->error
        );

    }

    $deleteGuestStmt->bind_param(
        "i",
        $guest_id
    );


    if (!$deleteGuestStmt->execute()) {

        $error = $deleteGuestStmt->error;

        $deleteGuestStmt->close();

        throw new Exception(
            "Error deleting guest: " . $error
        );

    }


    if ($deleteGuestStmt->affected_rows !== 1) {

        $deleteGuestStmt->close();

        throw new Exception(
            "Guest could not be deleted."
        );

    }

    $deleteGuestStmt->close();


    /* =====================================================
       DELETE RELATED USER ACCOUNT
       ===================================================== */

    $deleteUserSQL = "DELETE FROM users
                      WHERE user_id = ?";

    $deleteUserStmt =
        $conn->prepare($deleteUserSQL);

    if (!$deleteUserStmt) {

        throw new Exception(
            "Database error: " . $conn->error
        );

    }

    $deleteUserStmt->bind_param(
        "i",
        $user_id
    );


    if (!$deleteUserStmt->execute()) {

        $error = $deleteUserStmt->error;

        $deleteUserStmt->close();

        throw new Exception(
            "Error deleting user account: " . $error
        );

    }


    if ($deleteUserStmt->affected_rows !== 1) {

        $deleteUserStmt->close();

        throw new Exception(
            "User account could not be deleted."
        );

    }

    $deleteUserStmt->close();


    /* =====================================================
       COMMIT
       ===================================================== */

    $conn->commit();

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Guest Deleted Successfully</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =================================================
           PAGE
           ================================================= */

        body {
            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            margin: 0 !important;

            min-height: 100vh !important;

            display: flex !important;

            flex-direction: column !important;

            background-color: #f4f7fb !important;
        }


        /* =================================================
           HEADER
           ================================================= */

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

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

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

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

            transition: 0.3s !important;
        }


        body > header nav a:hover {
            background-color: #198754 !important;

            color: white !important;
        }


        /* =================================================
           MAIN
           ================================================= */

        main {
            flex: 1 !important;

            padding: 30px 15px !important;

            box-sizing: border-box !important;
        }


        .success-container {
            max-width: 700px !important;

            margin: 0 auto !important;

            background-color: white !important;

            padding: 30px !important;

            border-radius: 15px !important;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.1) !important;

            text-align: center !important;

            box-sizing: border-box !important;
        }


        .success-container h2 {
            color: #198754 !important;

            margin: 0 0 20px 0 !important;
        }


        .success-message {
            margin-bottom: 25px !important;

            color: #333 !important;
        }


        /* =================================================
           GUEST DETAILS
           ================================================= */

        .guest-details {
            width: 100% !important;

            border-collapse: collapse !important;

            margin: 20px 0 !important;
        }


        .guest-details th,
        .guest-details td {
            padding: 10px !important;

            border: 1px solid #ddd !important;

            text-align: left !important;
        }


        .guest-details th {
            background-color: #092A3D !important;

            color: white !important;
        }


        /* =================================================
           BUTTONS
           ================================================= */

        .button {
            display: inline-block !important;

            padding: 10px 18px !important;

            margin: 5px !important;

            border-radius: 7px !important;

            text-decoration: none !important;

            color: white !important;

            font-weight: bold !important;

            transition: 0.3s !important;
        }


        .guest-button {
            background-color: #092A3D !important;
        }


        .guest-button:hover {
            background-color: #198754 !important;

            color: white !important;
        }


        .dashboard-button {
            background-color: #198754 !important;
        }


        .dashboard-button:hover {
            background-color: #157347 !important;

            color: white !important;
        }


        /* =================================================
           FOOTER
           ================================================= */

        body > footer {
            background-color: #092A3D !important;

            color: white !important;

            text-align: center !important;

            padding: 15px !important;

            margin-top: auto !important;
        }


        body > footer p {
            margin: 0 !important;

            color: white !important;
        }


        /* =================================================
           MOBILE
           ================================================= */

        @media (max-width: 700px) {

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
                padding: 15px 10px !important;
            }


            .success-container {
                padding: 20px !important;
            }


            .guest-details th,
            .guest-details td {
                font-size: 13px !important;

                padding: 8px !important;
            }


            .button {
                display: block !important;

                margin: 8px 0 !important;
            }

        }

    </style>

</head>


<body>


<header>

    <h1>
        Online Hotel Reservation System
    </h1>

    <nav>

        <a href="admin_dashboard.php">
            ADMIN DASHBOARD
        </a>

        <a href="admin_guests.php">
            VIEW GUESTS
        </a>

        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <div class="success-container">

        <h2>
            Guest Deleted Successfully
        </h2>


        <p class="success-message">

            The guest account has been removed
            from the hotel system.

        </p>


        <table class="guest-details">

            <tr>

                <th>Guest Name</th>

                <td>
                    <?php
                    echo htmlspecialchars(
                        $full_name
                    );
                    ?>
                </td>

            </tr>


            <tr>

                <th>Username</th>

                <td>
                    <?php
                    echo htmlspecialchars(
                        $username
                    );
                    ?>
                </td>

            </tr>


            <tr>

                <th>Email</th>

                <td>
                    <?php
                    echo htmlspecialchars(
                        $email
                    );
                    ?>
                </td>

            </tr>

        </table>


        <a
            href="admin_guests.php"
            class="button guest-button"
        >
            View All Guests
        </a>


        <a
            href="admin_dashboard.php"
            class="button dashboard-button"
        >
            Admin Dashboard
        </a>

    </div>

</main>


<footer>

    <div class="footer-bottom">

        <p>
            © 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>


<?php


} catch (Exception $e) {


    /* =====================================================
       ROLLBACK ON FAILURE
       ===================================================== */

    $conn->rollback();

    $conn->close();


    die(
        "Guest deletion failed: " .
        htmlspecialchars($e->getMessage())
    );

}

?>