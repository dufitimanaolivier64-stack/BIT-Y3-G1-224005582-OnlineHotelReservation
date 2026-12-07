<?php

/*
|--------------------------------------------------------------------------
| Common Security Helpers
|--------------------------------------------------------------------------
| Reusable security functions for the Online Hotel Reservation System.
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| Escape Output
|--------------------------------------------------------------------------
| Safely displays user/database data inside HTML.
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}


/*
|--------------------------------------------------------------------------
| CSRF Token
|--------------------------------------------------------------------------
*/

function generateCsrfToken()
{
    if (empty($_SESSION["csrf_token"])) {

        $_SESSION["csrf_token"] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION["csrf_token"];
}


/*
|--------------------------------------------------------------------------
| Verify CSRF Token
|--------------------------------------------------------------------------
*/

function verifyCsrfToken($token)
{
    if (
        empty($token) ||
        empty($_SESSION["csrf_token"])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION["csrf_token"],
        $token
    );
}


/*
|--------------------------------------------------------------------------
| Regenerate Session ID
|--------------------------------------------------------------------------
| Helps protect authenticated sessions against session fixation.
|--------------------------------------------------------------------------
*/

function regenerateSession()
{
    session_regenerate_id(true);
}


/*
|--------------------------------------------------------------------------
| Require POST Request
|--------------------------------------------------------------------------
*/

function requirePostRequest()
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {

        http_response_code(405);

        exit("Method Not Allowed");
    }
}

?>