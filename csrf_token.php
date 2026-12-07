<?php

require_once "csrf.php";

header("Content-Type: application/json");

$token = generateCsrfToken();

echo json_encode([
    "success" => true,
    "csrf_token" => $token
]);