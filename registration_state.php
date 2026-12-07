<?php

session_start();

header("Content-Type: application/json");


/*
|--------------------------------------------------------------------------
| Get Saved Registration Data
|--------------------------------------------------------------------------
*/

$oldData = $_SESSION["registration_old"] ?? [];

$error = $_SESSION["registration_error"] ?? [];


/*
|--------------------------------------------------------------------------
| Clear Session Data After Reading
|--------------------------------------------------------------------------
| This makes the saved form data and error one-time data.
|--------------------------------------------------------------------------
*/

unset($_SESSION["registration_old"]);

unset($_SESSION["registration_error"]);


/*
|--------------------------------------------------------------------------
| Return JSON
|--------------------------------------------------------------------------
*/

echo json_encode([
    "success" => true,

    "old" => [
        "fullName" => $oldData["fullName"] ?? "",
        "email"    => $oldData["email"] ?? "",
        "phone"    => $oldData["phone"] ?? ""
    ],

    "error" => [
        "title"   => $error["title"] ?? "",
        "message" => $error["message"] ?? ""
    ]
]);

?>