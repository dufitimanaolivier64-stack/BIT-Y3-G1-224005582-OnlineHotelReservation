<?php

/*
|--------------------------------------------------------------------------
| PDO Database Connection
|--------------------------------------------------------------------------
| Used for features that require PDO prepared statements.
|--------------------------------------------------------------------------
*/

$pdoHost = "localhost";
$pdoDatabase = "online_hotel_management";
$pdoUsername = "root";
$pdoPassword = "";

try {

    $pdo = new PDO(
        "mysql:host=" . $pdoHost . ";dbname=" . $pdoDatabase . ";charset=utf8mb4",
        $pdoUsername,
        $pdoPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    die("Database connection failed.");

}

?>