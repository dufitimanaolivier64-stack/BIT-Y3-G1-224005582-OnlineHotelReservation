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
   VALIDATE CURRENT ADMIN ID
   ========================================================= */

$current_admin_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if (
    $current_admin_id === false ||
    $current_admin_id <= 0
) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK CURRENT USER IS ADMIN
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

$stmt->bind_param("i", $current_admin_id);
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

    die("Access denied.");

}


/* =========================================================
   ONLY ACCEPT POST
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: admin_manage_admins.php");
    exit();

}


/* =========================================================
   GET ADMIN ID
   ========================================================= */

$admin_id = filter_var(
    $_POST["admin_id"] ?? "",
    FILTER_VALIDATE_INT
);

if ($admin_id === false || $admin_id <= 0) {

    die("Invalid administrator ID.");

}


/* =========================================================
   PREVENT SELF-DELETION
   ========================================================= */

if ((int)$admin_id === (int)$current_admin_id) {

    die("
        <h2>Action Not Allowed</h2>
        <p>You cannot delete your own administrator account.</p>
        <a href='admin_manage_admins.php'>
            Back to Manage Administrators
        </a>
    ");

}


/* =========================================================
   COUNT ADMINISTRATORS
   ========================================================= */

$sql = "
    SELECT COUNT(*) AS total_admins
    FROM users
    WHERE role = 'admin'
";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to check administrator accounts.");
}

$row = $result->fetch_assoc();

$total_admins = (int)$row["total_admins"];


/* =========================================================
   DO NOT DELETE LAST ADMIN
   ========================================================= */

if ($total_admins <= 1) {

    die("
        <h2>Action Not Allowed</h2>

        <p>
            The system must always have at least one administrator.
        </p>

        <a href='admin_manage_admins.php'>
            Back to Manage Administrators
        </a>
    ");

}


/* =========================================================
   CHECK THAT TARGET IS AN ADMIN
   ========================================================= */

$sql = "
    SELECT user_id, username, email
    FROM users
    WHERE user_id = ?
    AND role = 'admin'
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $admin_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();

    die("
        <h2>Administrator Not Found</h2>

        <p>
            The selected account is not a valid administrator.
        </p>

        <a href='admin_manage_admins.php'>
            Back to Manage Administrators
        </a>
    ");

}

$admin = $result->fetch_assoc();

$stmt->close();


/* =========================================================
   DELETE ADMIN
   ========================================================= */

$sql = "
    DELETE FROM users
    WHERE user_id = ?
    AND role = 'admin'
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $admin_id);

if (!$stmt->execute()) {

    $stmt->close();

    die("
        <h2>Deletion Failed</h2>

        <p>
            The administrator account could not be deleted.
        </p>

        <a href='admin_manage_admins.php'>
            Back to Manage Administrators
        </a>
    ");

}

$deleted = $stmt->affected_rows;

$stmt->close();


/* =========================================================
   CHECK DELETE RESULT
   ========================================================= */

if ($deleted !== 1) {

    die("
        <h2>Deletion Failed</h2>

        <p>
            No administrator account was deleted.
        </p>

        <a href='admin_manage_admins.php'>
            Back to Manage Administrators
        </a>
    ");

}


/* =========================================================
   SUCCESS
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

    <title>Admin Deleted Successfully</title>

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

            padding: 20px;

        }

        .card {

            width: 100%;

            max-width: 600px;

            background-color: #ffffff;

            padding: 45px;

            text-align: center;

            border-radius: 12px;

            box-shadow:
                0 5px 20px rgba(0,0,0,0.10);

            border-top: 6px solid #198754;

        }

        .icon {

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

        }

        p {

            color: #555;

            line-height: 1.7;

        }

        .admin-name {

            font-weight: bold;

            color: #092A3D;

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

<body class="admin-page">

    <div class="card">

        <div class="icon">
            ✓
        </div>

        <h2>
            Administrator Deleted
        </h2>

        <p>

            The administrator account

            <span class="admin-name">

                <?php
                echo htmlspecialchars(
                    $admin["username"],
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>

            </span>

            has been successfully deleted.

        </p>

        <a href="admin_manage_admins.php">
            Back to Manage Administrators
        </a>

    </div>

</body>

</html>