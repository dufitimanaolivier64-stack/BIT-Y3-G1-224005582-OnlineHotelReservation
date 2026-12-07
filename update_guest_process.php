<?php

session_start();

include "db_connect.php";


/* =========================================================
   CHECK REQUEST METHOD
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    die("Invalid request.");

}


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

$roleStmt->bind_param("i", $loggedInUserID);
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

    die("Access denied. Only administrators can update guests.");

}


/* =========================================================
   GET FORM DATA
   ========================================================= */

$user_id = filter_var(
    $_POST["user_id"] ?? "",
    FILTER_VALIDATE_INT
);

$full_name = trim($_POST["full_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");


/* =========================================================
   VALIDATE USER ID
   ========================================================= */

if ($user_id === false || $user_id <= 0) {

    die("Invalid user ID.");

}


/* =========================================================
   BASIC VALIDATION
   ========================================================= */

if (
    $full_name === "" ||
    $phone === "" ||
    $username === "" ||
    $email === ""
) {

    die("All guest information is required.");

}


/* =========================================================
   VALIDATE EMAIL
   ========================================================= */

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    die("Please enter a valid email address.");

}


/* =========================================================
   VALIDATE TEXT LENGTH
   ========================================================= */

if (strlen($full_name) > 150) {

    die("Full name is too long.");

}

if (strlen($phone) > 30) {

    die("Phone number is too long.");

}

if (strlen($username) > 100) {

    die("Username is too long.");

}

if (strlen($email) > 150) {

    die("Email address is too long.");

}


/* =========================================================
   CHECK THAT TARGET USER IS A GUEST
   ========================================================= */

$guestCheckSQL = "SELECT
                      users.user_id,
                      users.username,
                      users.email,
                      guests.guest_id
                  FROM users
                  INNER JOIN guests
                      ON users.user_id = guests.user_id
                  WHERE users.user_id = ?";

$guestCheckStmt = $conn->prepare($guestCheckSQL);

if (!$guestCheckStmt) {

    die("Database error: " . $conn->error);

}

$guestCheckStmt->bind_param(
    "i",
    $user_id
);

$guestCheckStmt->execute();

$guestCheckResult = $guestCheckStmt->get_result();

if ($guestCheckResult->num_rows == 0) {

    $guestCheckStmt->close();

    die("Guest record was not found.");

}

$guestCheckStmt->close();


/* =========================================================
   CHECK DUPLICATE USERNAME OR EMAIL
   ========================================================= */

$checkSql = "SELECT user_id
             FROM users
             WHERE (username = ? OR email = ?)
             AND user_id != ?";

$checkStmt = $conn->prepare($checkSql);

if (!$checkStmt) {

    die("Database error: " . $conn->error);

}

$checkStmt->bind_param(
    "ssi",
    $username,
    $email,
    $user_id
);

$checkStmt->execute();

$checkResult = $checkStmt->get_result();


if ($checkResult->num_rows > 0) {

    $checkStmt->close();
    $conn->close();

    die("Username or email is already being used by another user.");

}

$checkStmt->close();


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {


    /* =====================================================
       UPDATE USERS TABLE
       ===================================================== */

    $userSql = "UPDATE users
                SET username = ?,
                    email = ?
                WHERE user_id = ?";

    $userStmt = $conn->prepare($userSql);

    if (!$userStmt) {

        throw new Exception(
            "Database error while preparing user update."
        );

    }

    $userStmt->bind_param(
        "ssi",
        $username,
        $email,
        $user_id
    );


    if (!$userStmt->execute()) {

        throw new Exception(
            "Error updating user information: " .
            $userStmt->error
        );

    }


    /* =====================================================
       UPDATE GUESTS TABLE
       ===================================================== */

    $guestSql = "UPDATE guests
                 SET full_name = ?,
                     phone = ?
                 WHERE user_id = ?";

    $guestStmt = $conn->prepare($guestSql);

    if (!$guestStmt) {

        throw new Exception(
            "Database error while preparing guest update."
        );

    }

    $guestStmt->bind_param(
        "ssi",
        $full_name,
        $phone,
        $user_id
    );


    if (!$guestStmt->execute()) {

        throw new Exception(
            "Error updating guest information: " .
            $guestStmt->error
        );

    }


    /* =====================================================
       VERIFY GUEST RECORD STILL EXISTS
       ===================================================== */

    if ($guestStmt->affected_rows == 0) {

        $verifySql = "SELECT guest_id
                      FROM guests
                      WHERE user_id = ?";

        $verifyStmt = $conn->prepare($verifySql);

        if (!$verifyStmt) {

            throw new Exception(
                "Database error while verifying guest."
            );

        }

        $verifyStmt->bind_param(
            "i",
            $user_id
        );

        $verifyStmt->execute();

        $verifyResult = $verifyStmt->get_result();

        if ($verifyResult->num_rows == 0) {

            $verifyStmt->close();

            throw new Exception(
                "Guest record was not found."
            );

        }

        $verifyStmt->close();

    }


    /* =====================================================
       COMMIT TRANSACTION
       ===================================================== */

    $conn->commit();


    $guestStmt->close();
    $userStmt->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Guest Updated Successfully</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =========================================================
           SUCCESS PAGE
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

            padding: 30px 15px !important;

            background-color: #f4f7fb !important;

        }


        /* =========================================================
           SUCCESS CONTAINER
           ========================================================= */

        .success-container {

            max-width: 700px !important;

            margin: auto !important;

            background-color: white !important;

            padding: 30px !important;

            border-radius: 12px !important;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08) !important;

            box-sizing: border-box !important;

        }


        h2 {

            text-align: center !important;

            color: #198754 !important;

            margin: 0 0 20px 0 !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .success-message {

            text-align: center !important;

            margin-bottom: 25px !important;

            color: #333 !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        /* =========================================================
           GUEST DETAILS TABLE
           ========================================================= */

        .guest-details {

            width: 100% !important;

            border-collapse: collapse !important;

            margin-bottom: 25px !important;

        }


        .guest-details th,
        .guest-details td {

            padding: 12px !important;

            border: 1px solid #e1e5e8 !important;

            text-align: left !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .guest-details th {

            background-color: #092A3D !important;

            color: white !important;

            width: 35% !important;

        }


        .guest-details tr:nth-child(even) {

            background-color: #f8fafc !important;

        }


        .guest-details tr:hover {

            background-color: #eef5f8 !important;

        }


        /* =========================================================
           BUTTONS
           ========================================================= */

        .button-container {

            text-align: center !important;

        }


        .action-button {

            display: inline-block !important;

            padding: 10px 16px !important;

            margin: 5px !important;

            border-radius: 7px !important;

            text-decoration: none !important;

            color: white !important;

            font-weight: bold !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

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


        /* =========================================================
           FOOTER
           ========================================================= */

        footer {

            margin-top: auto !important;

            background-color: #092A3D !important;

            color: white !important;

        }


        /* =========================================================
           HEADER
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
           RESPONSIVE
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

                padding: 20px 10px !important;

            }


            .success-container {

                padding: 22px !important;

                border-radius: 10px !important;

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


            .success-container {

                padding: 18px !important;

            }


            h2 {

                font-size: 21px !important;

            }


            .guest-details th,
            .guest-details td {

                padding: 9px !important;

                font-size: 13px !important;

            }


            .guest-details th {

                width: 40% !important;

            }


            .action-button {

                display: block !important;

                margin: 8px 0 !important;

                text-align: center !important;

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
            Guest Updated Successfully
        </h2>


        <p class="success-message">
            The guest information has been updated successfully.
        </p>


        <table class="guest-details">


            <tr>

                <th>
                    Full Name
                </th>

                <td>
                    <?php echo htmlspecialchars($full_name); ?>
                </td>

            </tr>


            <tr>

                <th>
                    Phone
                </th>

                <td>
                    <?php echo htmlspecialchars($phone); ?>
                </td>

            </tr>


            <tr>

                <th>
                    Username
                </th>

                <td>
                    <?php echo htmlspecialchars($username); ?>
                </td>

            </tr>


            <tr>

                <th>
                    Email
                </th>

                <td>
                    <?php echo htmlspecialchars($email); ?>
                </td>

            </tr>


        </table>


        <div class="button-container">


            <a
                href="admin_guests.php"
                class="action-button guest-button"
            >
                View All Guests
            </a>


            <a
                href="admin_dashboard.php"
                class="action-button dashboard-button"
            >
                Admin Dashboard
            </a>


        </div>


    </div>

</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>


<?php


} catch (Exception $e) {


    /* =====================================================
       ROLLBACK IF SOMETHING FAILS
       ===================================================== */

    $conn->rollback();


    if (isset($guestStmt)) {

        $guestStmt->close();

    }


    if (isset($userStmt)) {

        $userStmt->close();

    }


    $conn->close();


    die(
        "Guest update failed: " .
        htmlspecialchars($e->getMessage())
    );

}


$conn->close();

?>