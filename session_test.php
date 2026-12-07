<?php

session_start();

echo "<h2>Session Test</h2>";

if (isset($_SESSION["user_id"])) {
    echo "User ID: " . $_SESSION["user_id"] . "<br>";
    echo "Username: " . $_SESSION["username"] . "<br>";
    echo "Email: " . $_SESSION["email"] . "<br>";
    echo "Role: " . $_SESSION["role"];
} else {
    echo "NO SESSION FOUND";
}

?>