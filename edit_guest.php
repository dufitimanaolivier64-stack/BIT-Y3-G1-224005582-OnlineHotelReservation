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

    die("Access denied. Only administrators can edit guests.");

}


/* =========================================================
   VALIDATE USER ID
   ========================================================= */

if (!isset($_GET["user_id"])) {

    die("User ID is missing.");

}

$user_id = filter_var(
    $_GET["user_id"],
    FILTER_VALIDATE_INT
);


if ($user_id === false || $user_id <= 0) {

    die("Invalid user ID.");

}


/* =========================================================
   GET GUEST INFORMATION
   ========================================================= */

$sql = "SELECT
            users.user_id,
            users.username,
            users.email,
            guests.full_name,
            guests.phone
        FROM users
        INNER JOIN guests
            ON users.user_id = guests.user_id
        WHERE users.user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database query failed.");

}

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows == 0) {

    $stmt->close();

    die("Guest not found.");

}

$guest = $result->fetch_assoc();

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

    <title>Edit Guest - Online Hotel Reservation System</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        /* =========================================================
           EDIT GUEST PAGE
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
           EDIT GUEST CONTAINER
           ========================================================= */

        .edit-guest-container {

            max-width: 600px !important;

            margin: auto !important;

            background-color: white !important;

            padding: 30px !important;

            border-radius: 12px !important;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08) !important;

            box-sizing: border-box !important;

        }


        /* =========================================================
           FORM GROUP
           ========================================================= */

        .form-group {

            margin-bottom: 18px !important;

        }


        .form-group label {

            display: block !important;

            margin-bottom: 7px !important;

            font-weight: bold !important;

            color: #092A3D !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .form-group input {

            width: 100% !important;

            padding: 12px !important;

            box-sizing: border-box !important;

            border: 1px solid #cfd6dc !important;

            border-radius: 7px !important;

            font-size: 15px !important;

            background-color: white !important;

            color: #333 !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .form-group input:focus {

            outline: none !important;

            border-color: #092A3D !important;

            box-shadow:
                0 0 0 3px rgba(9, 42, 61, 0.10) !important;

        }


        /* =========================================================
           UPDATE BUTTON
           ========================================================= */

        .submit-button {

            width: 100% !important;

            padding: 12px !important;

            background-color: #092A3D !important;

            color: white !important;

            border: none !important;

            border-radius: 7px !important;

            cursor: pointer !important;

            font-size: 16px !important;

            font-weight: bold !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

        }


        .submit-button:hover {

            background-color: #198754 !important;

            color: white !important;

        }


        /* =========================================================
           BACK BUTTON
           ========================================================= */

        .back-button {

            display: block !important;

            width: fit-content !important;

            margin: 20px auto 0 auto !important;

            padding: 10px 18px !important;

            background-color: #092A3D !important;

            color: white !important;

            text-decoration: none !important;

            border-radius: 7px !important;

            font-weight: bold !important;

            font-family:
                "Bookman Old Style",
                Georgia,
                serif !important;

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


            .edit-guest-container {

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


            main {

                padding: 10px !important;

            }


            h2 {

                font-size: 21px !important;

            }


            .edit-guest-container {

                padding: 18px !important;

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


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<main>

    <h2>
        Edit Guest
    </h2>


    <div class="edit-guest-container">


        <form
            action="update_guest_process.php"
            method="post"
        >


            <input
                type="hidden"
                name="user_id"
                value="<?php echo htmlspecialchars($guest["user_id"]); ?>"
            >


            <div class="form-group">

                <label for="full_name">
                    Full Name:
                </label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo htmlspecialchars($guest["full_name"]); ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="phone">
                    Phone:
                </label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($guest["phone"]); ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="username">
                    Username:
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?php echo htmlspecialchars($guest["username"]); ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="email">
                    Email:
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($guest["email"]); ?>"
                    required
                >

            </div>


            <button
                type="submit"
                class="submit-button"
            >
                Update Guest
            </button>


        </form>


        <a
            href="admin_guests.php"
            class="back-button"
        >
            Back to Guest Management
        </a>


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