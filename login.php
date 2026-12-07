<?php

session_start();

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST["email"];
    $password = $_POST["password"];

    // Find user by email
    $sql = "SELECT user_id, username, email, password_hash, role
            FROM users
            WHERE email = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    // Check if email exists
    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        // Check password
        if (password_verify($password, $user["password_hash"])) {

            // Store user information
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            // Check user's role
            if ($user["role"] == "admin") {

                // Admin goes to admin dashboard
                header("Location: admin_dashboard.php");
                exit();

            } else {

                // Guest goes to guest dashboard
                header("Location: dashboard.html");
                exit();

            }

        } else {

            echo "Incorrect password.";

        }

    } else {

        echo "Email not found.";

    }

    $stmt->close();
    $conn->close();
}

?>