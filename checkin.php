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


$user_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);


if (!$user_id) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK ADMIN ROLE
   ========================================================= */

$sql = "
    SELECT user_id, username, role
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


$user = $result->fetch_assoc();

$stmt->close();


/* =========================================================
   ONLY ADMIN CAN ACCESS CHECK-IN
   ========================================================= */

if ($user["role"] !== "admin") {

    header("Location: dashboard.html");
    exit();

}


/* =========================================================
   ADMIN IS ALLOWED TO CONTINUE
   ========================================================= */

header("Location: admin_reservations.php");
exit();

?>