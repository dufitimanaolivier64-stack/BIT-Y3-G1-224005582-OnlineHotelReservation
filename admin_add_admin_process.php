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


/* =========================================================
   VALIDATE LOGGED-IN USER ID
   ========================================================= */

$user_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if ($user_id === false || $user_id <= 0) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK THAT CURRENT USER IS ADMIN
   ========================================================= */

$sql = "
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();
    session_destroy();

    header("Location: login.html");
    exit();

}

$current_user = $result->fetch_assoc();

$stmt->close();


if ($current_user["role"] !== "admin") {

    http_response_code(403);

    die("
        <!DOCTYPE html>
        <html>
        <head>
            <title>Access Denied</title>

            <style>

                * {
                    box-sizing: border-box;
                }

                body {
                    margin: 0;
                    min-height: 100vh;

                    display: flex;
                    align-items: center;
                    justify-content: center;

                    background-color: #f4f7fb;

                    font-family: 'Bookman Old Style',
                                 'Book Antiqua',
                                 Georgia,
                                 serif;

                    color: #333;
                }

                .message-card {
                    width: 90%;
                    max-width: 550px;

                    background-color: #ffffff;

                    padding: 40px;

                    border-radius: 12px;

                    text-align: center;

                    box-shadow: 0 5px 20px rgba(0,0,0,0.10);

                    border-top: 6px solid #c0392b;
                }

                h2 {
                    color: #c0392b;
                    margin-bottom: 15px;
                }

                p {
                    line-height: 1.6;
                    color: #555;
                }

                a {
                    display: inline-block;

                    margin-top: 20px;

                    padding: 12px 22px;

                    background-color: #092A3D;
                    color: #ffffff;

                    text-decoration: none;

                    border-radius: 6px;

                    transition: 0.3s;
                }

                a:hover {
                    background-color: #ffffff;
                    color: #092A3D;

                    border: 1px solid #092A3D;
                }

            </style>

        </head>

        <body>

            <div class='message-card'>

                <h2>Access Denied</h2>

                <p>
                    Only administrators can create new administrator accounts.
                </p>

                <a href='login.html'>
                    Return to Login
                </a>

            </div>

        </body>
        </html>
    ");

}


/* =========================================================
   ONLY ACCEPT POST REQUEST
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: admin_add_admin.php");
    exit();

}


/* =========================================================
   GET FORM DATA
   ========================================================= */

$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";


/* =========================================================
   VALIDATION
   ========================================================= */

$errors = [];


if ($username === "") {

    $errors[] = "Username is required.";

}

elseif (strlen($username) > 100) {

    $errors[] = "Username must not exceed 100 characters.";

}


if ($email === "") {

    $errors[] = "Email address is required.";

}

elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $errors[] = "Please enter a valid email address.";

}


if ($password === "") {

    $errors[] = "Password is required.";

}

elseif (strlen($password) < 8) {

    $errors[] = "Password must contain at least 8 characters.";

}


if ($password !== $confirm_password) {

    $errors[] = "Passwords do not match.";

}


/* =========================================================
   SHOW VALIDATION ERRORS
   ========================================================= */

if (!empty($errors)) {

    $error_list = "";

    foreach ($errors as $error) {

        $safe_error = htmlspecialchars(
            $error,
            ENT_QUOTES,
            "UTF-8"
        );

        $error_list .= "<li>$safe_error</li>";

    }

    echo "

    <!DOCTYPE html>

    <html>

    <head>

        <meta charset='UTF-8'>

        <meta name='viewport'
              content='width=device-width, initial-scale=1.0'>

        <title>Add Admin - Validation Error</title>

        <style>

            * {
                box-sizing: border-box;
            }

            body {

                margin: 0;

                min-height: 100vh;

                display: flex;

                align-items: center;

                justify-content: center;

                background-color: #f4f7fb;

                font-family:
                    'Bookman Old Style',
                    'Book Antiqua',
                    Georgia,
                    serif;

                color: #333;

                padding: 20px;

            }

            .message-card {

                width: 100%;

                max-width: 650px;

                background-color: #ffffff;

                padding: 40px;

                border-radius: 12px;

                box-shadow:
                    0 5px 20px rgba(0,0,0,0.10);

                border-top: 6px solid #c0392b;

            }

            h2 {

                color: #c0392b;

                margin-top: 0;

                margin-bottom: 20px;

                text-align: center;

            }

            ul {

                background-color: #fff5f5;

                border: 1px solid #f0cccc;

                border-radius: 8px;

                padding: 18px 35px;

                line-height: 1.8;

                color: #7a2222;

            }

            .buttons {

                display: flex;

                justify-content: center;

                gap: 12px;

                margin-top: 25px;

                flex-wrap: wrap;

            }

            a {

                display: inline-block;

                padding: 12px 22px;

                border-radius: 6px;

                text-decoration: none;

                font-weight: bold;

                transition: 0.3s;

            }

            .back-button {

                background-color: #092A3D;

                color: #ffffff;

            }

            .back-button:hover {

                background-color: #ffffff;

                color: #092A3D;

                border: 1px solid #092A3D;

            }

            .dashboard-button {

                background-color: #198754;

                color: #ffffff;

            }

            .dashboard-button:hover {

                background-color: #ffffff;

                color: #198754;

                border: 1px solid #198754;

            }

            @media (max-width: 600px) {

                .message-card {

                    padding: 25px;

                }

                .buttons {

                    flex-direction: column;

                }

                a {

                    text-align: center;

                    width: 100%;

                }

            }

        </style>

    </head>

    <body>

        <div class='message-card'>

            <h2>Unable to Create Administrator</h2>

            <ul>
                $error_list
            </ul>

            <div class='buttons'>

                <a
                    href='admin_add_admin.php'
                    class='back-button'
                >
                    Back to Add Admin
                </a>

                <a
                    href='admin_dashboard.php'
                    class='dashboard-button'
                >
                    Admin Dashboard
                </a>

            </div>

        </div>

    </body>

    </html>

    ";

    exit();

}


/* =========================================================
   CHECK DUPLICATE EMAIL
   ========================================================= */

$sql = "
    SELECT user_id
    FROM users
    WHERE LOWER(email) = LOWER(?)
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error.");

}

$stmt->bind_param("s", $email);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $stmt->close();

    echo "

    <!DOCTYPE html>

    <html>

    <head>

        <meta charset='UTF-8'>

        <meta name='viewport'
              content='width=device-width, initial-scale=1.0'>

        <title>Email Already Exists</title>

        <style>

            * {
                box-sizing: border-box;
            }

            body {

                margin: 0;

                min-height: 100vh;

                display: flex;

                align-items: center;

                justify-content: center;

                background-color: #f4f7fb;

                font-family:
                    'Bookman Old Style',
                    'Book Antiqua',
                    Georgia,
                    serif;

                padding: 20px;

            }

            .message-card {

                width: 100%;

                max-width: 600px;

                background-color: #ffffff;

                padding: 40px;

                text-align: center;

                border-radius: 12px;

                box-shadow:
                    0 5px 20px rgba(0,0,0,0.10);

                border-top: 6px solid #c0392b;

            }

            h2 {

                color: #c0392b;

                margin-top: 0;

            }

            p {

                color: #555;

                line-height: 1.6;

            }

            .buttons {

                margin-top: 25px;

            }

            a {

                display: inline-block;

                padding: 12px 22px;

                background-color: #092A3D;

                color: #ffffff;

                text-decoration: none;

                border-radius: 6px;

                transition: 0.3s;

            }

            a:hover {

                background-color: #ffffff;

                color: #092A3D;

                border: 1px solid #092A3D;

            }

        </style>

    </head>

    <body>

        <div class='message-card'>

            <h2>Email Already Exists</h2>

            <p>
                An account with this email address already exists.
                Please use a different email address.
            </p>

            <div class='buttons'>

                <a href='admin_add_admin.php'>
                    Back to Add Admin
                </a>

            </div>

        </div>

    </body>

    </html>

    ";

    exit();

}

$stmt->close();


/* =========================================================
   HASH PASSWORD
   ========================================================= */

$password_hash = password_hash(
    $password,
    PASSWORD_DEFAULT
);


/* =========================================================
   CREATE ADMIN ACCOUNT
   ========================================================= */

$sql = "
    INSERT INTO users
    (username, email, password_hash, role)
    VALUES (?, ?, ?, 'admin')
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error.");

}

$stmt->bind_param(
    "sss",
    $username,
    $email,
    $password_hash
);


if (!$stmt->execute()) {

    $stmt->close();

    echo "

    <!DOCTYPE html>

    <html>

    <head>

        <meta charset='UTF-8'>

        <meta name='viewport'
              content='width=device-width, initial-scale=1.0'>

        <title>Admin Creation Failed</title>

        <style>

            * {
                box-sizing: border-box;
            }

            body {

                margin: 0;

                min-height: 100vh;

                display: flex;

                align-items: center;

                justify-content: center;

                background-color: #f4f7fb;

                font-family:
                    'Bookman Old Style',
                    'Book Antiqua',
                    Georgia,
                    serif;

                padding: 20px;

            }

            .message-card {

                width: 100%;

                max-width: 600px;

                background-color: #ffffff;

                padding: 40px;

                text-align: center;

                border-radius: 12px;

                box-shadow:
                    0 5px 20px rgba(0,0,0,0.10);

                border-top: 6px solid #c0392b;

            }

            h2 {

                color: #c0392b;

            }

            p {

                color: #555;

                line-height: 1.6;

            }

            a {

                display: inline-block;

                margin-top: 20px;

                padding: 12px 22px;

                background-color: #092A3D;

                color: #ffffff;

                text-decoration: none;

                border-radius: 6px;

            }

            a:hover {

                background-color: #ffffff;

                color: #092A3D;

                border: 1px solid #092A3D;

            }

        </style>

    </head>

    <body>

        <div class='message-card'>

            <h2>Admin Creation Failed</h2>

            <p>
                The administrator account could not be created.
                Please try again.
            </p>

            <a href='admin_add_admin.php'>
                Back to Add Admin
            </a>

        </div>

    </body>

    </html>

    ";

    exit();

}

$stmt->close();


/* =========================================================
   SUCCESS PAGE
   ========================================================= */

?>

<!DOCTYPE html>

<html>

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Created Successfully</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

            background-color: #f4f7fb;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif;

            color: #333;

            padding: 20px;

        }

        .success-card {

            width: 100%;

            max-width: 650px;

            background-color: #ffffff;

            padding: 45px;

            text-align: center;

            border-radius: 12px;

            box-shadow:
                0 5px 20px rgba(0,0,0,0.10);

            border-top: 6px solid #198754;

        }

        .success-icon {

            width: 70px;

            height: 70px;

            margin: 0 auto 20px;

            border-radius: 50%;

            background-color: #198754;

            color: #ffffff;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 35px;

            font-weight: bold;

        }

        h2 {

            color: #198754;

            margin: 10px 0 15px;

        }

        p {

            color: #555;

            line-height: 1.7;

            margin-bottom: 25px;

        }

        .admin-info {

            background-color: #f4f7fb;

            border: 1px solid #dddddd;

            border-radius: 8px;

            padding: 18px;

            margin-bottom: 25px;

            text-align: left;

        }

        .admin-info strong {

            color: #092A3D;

        }

        .buttons {

            display: flex;

            justify-content: center;

            gap: 12px;

            flex-wrap: wrap;

        }

        .button {

            display: inline-block;

            padding: 12px 22px;

            border-radius: 6px;

            text-decoration: none;

            font-weight: bold;

            transition: 0.3s;

        }

        .dashboard-button {

            background-color: #092A3D;

            color: #ffffff;

        }

        .dashboard-button:hover {

            background-color: #ffffff;

            color: #092A3D;

            border: 1px solid #092A3D;

        }

        .add-button {

            background-color: #198754;

            color: #ffffff;

        }

        .add-button:hover {

            background-color: #ffffff;

            color: #198754;

            border: 1px solid #198754;

        }

        @media (max-width: 600px) {

            .success-card {

                padding: 30px 20px;

            }

            .buttons {

                flex-direction: column;

            }

            .button {

                width: 100%;

                text-align: center;

            }

        }

    </style>

</head>

<body class="admin-page">

    <div class="success-card">

        <div class="success-icon">
            ✓
        </div>

        <h2>
            Administrator Created Successfully
        </h2>

        <p>
            The new administrator account has been
            successfully created.
        </p>

        <div class="admin-info">

            <strong>Username:</strong>
            <?php echo htmlspecialchars(
                $username,
                ENT_QUOTES,
                "UTF-8"
            ); ?>

            <br><br>

            <strong>Email:</strong>
            <?php echo htmlspecialchars(
                $email,
                ENT_QUOTES,
                "UTF-8"
            ); ?>

            <br><br>

            <strong>Role:</strong>
            Administrator

        </div>

        <div class="buttons">

            <a
                href="admin_dashboard.php"
                class="button dashboard-button"
            >
                Admin Dashboard
            </a>

            <a
                href="admin_add_admin.php"
                class="button add-button"
            >
                Add Another Admin
            </a>

        </div>

    </div>

</body>

</html>