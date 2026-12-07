<?php

$servername = "localhost";
$username = "root";
$password = "";
$database = "online_hotel_management";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

?>