<?php

session_start();

require_once "csrf.php";

include "db.php";
include "email_config.php";

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


/*
|--------------------------------------------------------------------------
| Redirect Registration Error
|--------------------------------------------------------------------------
| Saves only safe form values.
| Password is NEVER saved.
|--------------------------------------------------------------------------
*/

function redirectRegistrationError(
    $title,
    $message,
    $fullname,
    $email,
    $phone
) {
    $_SESSION["registration_old"] = [
        "fullName" => $fullname,
        "email"    => $email,
        "phone"    => $phone
    ];

    $_SESSION["registration_error"] = [
        "title"   => $title,
        "message" => $message
    ];

    header("Location: register.html");
    exit();
}


/*
|--------------------------------------------------------------------------
| Show Message
|--------------------------------------------------------------------------
*/

function showMessage($title, $message, $type = "error")
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, "UTF-8");
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, "UTF-8");

    $icon = ($type === "success") ? "✓" : "!";
    $color = ($type === "success") ? "#198754" : "#dc3545";

    echo '<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>' . $safeTitle . '</title>

<style>

body {
    margin: 0;
    padding: 0;
    font-family: "Bookman Old Style",
                 "Book Antiqua",
                 Georgia,
                 serif;
    background: #f4f6f8;
}

.message-container {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.message-box {
    width: 100%;
    max-width: 600px;
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    text-align: center;
}

.message-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 20px;
    border-radius: 50%;
    background: ' . $color . ';
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 40px;
    font-weight: bold;
}

.message-box h1 {
    color: #092A3D;
    margin-bottom: 15px;
}

.message-box p {
    color: #555;
    line-height: 1.6;
}

.back-button {
    display: inline-block;
    margin-top: 25px;
    padding: 12px 25px;
    background: #198754;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.back-button:hover {
    background: #157347;
}

</style>

</head>

<body>

<div class="message-container">

    <div class="message-box">

        <div class="message-icon">
            ' . $icon . '
        </div>

        <h1>' . $safeTitle . '</h1>

        <p>' . nl2br($safeMessage) . '</p>

        <a href="register.html"
           class="back-button">
            Back to Registration
        </a>

    </div>

</div>

</body>
</html>';
}


/*
|--------------------------------------------------------------------------
| Show Success Page
|--------------------------------------------------------------------------
*/

function showSuccess(
    $fullname,
    $email,
    $phone,
    $emailSent
) {

    $safeFullname = htmlspecialchars(
        $fullname,
        ENT_QUOTES,
        "UTF-8"
    );

    $safeEmail = htmlspecialchars(
        $email,
        ENT_QUOTES,
        "UTF-8"
    );

    $safePhone = htmlspecialchars(
        $phone,
        ENT_QUOTES,
        "UTF-8"
    );

    if ($emailSent) {

        $emailMessage =
            "A confirmation email has been sent to " .
            $safeEmail . ".";

    } else {

        $emailMessage =
            "Your account was created successfully, " .
            "but the confirmation email could not be sent.";

    }

    echo '<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Registration Successful</title>

<style>

body {
    margin: 0;
    padding: 0;
    font-family: "Bookman Old Style",
                 "Book Antiqua",
                 Georgia,
                 serif;
    background: #f4f6f8;
}

.success-container {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.success-box {
    width: 100%;
    max-width: 650px;
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.success-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 20px;
    border-radius: 50%;
    background: #198754;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 40px;
    font-weight: bold;
}

.success-box h1 {
    text-align: center;
    color: #092A3D;
    margin-bottom: 25px;
}

.success-box p {
    color: #555;
    line-height: 1.7;
}

.details {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.details p {
    margin: 8px 0;
}

.login-button {
    display: block;
    width: fit-content;
    margin: 25px auto 0;
    padding: 12px 30px;
    background: #198754;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.login-button:hover {
    background: #157347;
}

</style>

</head>

<body>

<div class="success-container">

    <div class="success-box">

        <div class="success-icon">
            ✓
        </div>

        <h1>
            Registration Successful
        </h1>

        <p>
            Welcome to Albertum Hotel,
            <strong>' . $safeFullname . '</strong>.
        </p>

        <div class="details">

            <p>
                <strong>Full Name:</strong>
                ' . $safeFullname . '
            </p>

            <p>
                <strong>Email:</strong>
                ' . $safeEmail . '
            </p>

            <p>
                <strong>Phone:</strong>
                ' . $safePhone . '
            </p>

        </div>

        <p>
            ' . $emailMessage . '
        </p>

        <a href="login.html"
           class="login-button">
            Go to Login
        </a>

    </div>

</div>

</body>
</html>';
}


/*
|--------------------------------------------------------------------------
| Registration Email
|--------------------------------------------------------------------------
*/

function sendRegistrationEmail($fullname, $email)
{

    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();

        $mail->Host = SMTP_HOST;

        $mail->SMTPAuth = true;

        $mail->Username = SMTP_USERNAME;

        $mail->Password = SMTP_PASSWORD;

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        $mail->Port = SMTP_PORT;


        /*
        |--------------------------------------------------------------------------
        | Sender
        |--------------------------------------------------------------------------
        */

        $mail->setFrom(
            SMTP_USERNAME,
            "Albertum Hotel"
        );


        /*
        |--------------------------------------------------------------------------
        | Recipient
        |--------------------------------------------------------------------------
        */

        $mail->addAddress(
            $email,
            $fullname
        );


        /*
        |--------------------------------------------------------------------------
        | Email Content
        |--------------------------------------------------------------------------
        */

        $mail->isHTML(true);

        $mail->Subject =
            "Welcome to Albertum Hotel";


        $safeFullname = htmlspecialchars(
            $fullname,
            ENT_QUOTES,
            "UTF-8"
        );


        $mail->Body = '

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

</head>

<body style="
    margin:0;
    padding:0;
    background:#f4f6f8;
    font-family:Georgia,serif;
">

<table
    width="100%"
    cellpadding="0"
    cellspacing="0"
    style="
        background:#f4f6f8;
        padding:30px 0;
    "
>

<tr>

<td align="center">

<table
    width="600"
    cellpadding="0"
    cellspacing="0"
    style="
        max-width:600px;
        background:#ffffff;
        border-radius:8px;
        overflow:hidden;
    "
>

<tr>

<td
    style="
        background:#092A3D;
        color:#ffffff;
        padding:25px;
        text-align:center;
    "
>

<h1 style="
    margin:0;
    font-family:Georgia,serif;
">
    Albertum Hotel
</h1>

</td>

</tr>

<tr>

<td
    style="
        padding:35px;
        color:#333333;
        line-height:1.7;
    "
>

<h2 style="
    color:#092A3D;
">
    Welcome, ' . $safeFullname . '!
</h2>

<p>
    Thank you for registering with
    <strong>Albertum Hotel</strong>.
</p>

<p>
    Your guest account has been created
    successfully.
</p>

<p>
    You can now log in to your account and
    explore our available rooms and services.
</p>

<p>
    We look forward to welcoming you.
</p>

<p>
    <strong>
        Albertum Hotel Team
    </strong>
</p>

</td>

</tr>

<tr>

<td
    style="
        background:#092A3D;
        color:#ffffff;
        padding:15px;
        text-align:center;
        font-size:13px;
    "
>

© 2026 Albertum Hotel

</td>

</tr>

</table>

</td>

</tr>

</table>

</body>

</html>
';


        $mail->AltBody =
            "Welcome to Albertum Hotel, " .
            $fullname .
            ". Your guest account has been created successfully.";


        $mail->send();

        return true;

    } catch (Exception $e) {

        return false;
    }
}


/*
|--------------------------------------------------------------------------
| Only Accept POST Requests
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: register.html");

    exit();
}


/*
|--------------------------------------------------------------------------
| CSRF Verification
|--------------------------------------------------------------------------
*/

$csrf_token = $_POST["csrf_token"] ?? "";

if (!verifyCsrfToken($csrf_token)) {

    showMessage(
        "Security Error",
        "Your registration request could not be verified. Please refresh the registration page and try again.",
        "error"
    );

    exit();
}


/*
|--------------------------------------------------------------------------
| Get Form Data
|--------------------------------------------------------------------------
*/

$fullname = trim(
    $_POST["fullName"] ?? ""
);

$email = trim(
    $_POST["email"] ?? ""
);

$phone = trim(
    $_POST["phone"] ?? ""
);

$password = $_POST["password"] ?? "";


/*
|--------------------------------------------------------------------------
| Server-Side Validation
|--------------------------------------------------------------------------
*/

if (
    $fullname === "" ||
    $email === "" ||
    $phone === "" ||
    $password === ""
) {

    redirectRegistrationError(
        "Missing Information",
        "Please fill in all required fields.",
        $fullname,
        $email,
        $phone
    );
}


/*
|--------------------------------------------------------------------------
| Validate Email
|--------------------------------------------------------------------------
*/

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    redirectRegistrationError(
        "Invalid Email",
        "Please enter a valid email address.",
        $fullname,
        $email,
        $phone
    );
}


/*
|--------------------------------------------------------------------------
| Check Password Length
|--------------------------------------------------------------------------
*/

if (strlen($password) < 8) {

    redirectRegistrationError(
        "Invalid Password",
        "Your password must contain at least 8 characters.",
        $fullname,
        $email,
        $phone
    );
}


/*
|--------------------------------------------------------------------------
| Check Duplicate Email
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT user_id
    FROM users
    WHERE email = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    redirectRegistrationError(
        "Registration Error",
        "Unable to process your registration at this time. Please try again.",
        $fullname,
        $email,
        $phone
    );
}

$stmt->bind_param(
    "s",
    $email
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $stmt->close();

    redirectRegistrationError(
        "Email Already Registered",
        "An account with this email address already exists. Please use another email address or log in to your existing account.",
        $fullname,
        $email,
        $phone
    );
}

$stmt->close();


/*
|--------------------------------------------------------------------------
| Hash Password
|--------------------------------------------------------------------------
*/

$password_hash = password_hash(
    $password,
    PASSWORD_DEFAULT
);

if ($password_hash === false) {

    redirectRegistrationError(
        "Registration Error",
        "Unable to securely process your password. Please try again.",
        $fullname,
        $email,
        $phone
    );
}


/*
|--------------------------------------------------------------------------
| Start Database Transaction
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();


try {

    /*
    |--------------------------------------------------------------------------
    | Insert User
    |--------------------------------------------------------------------------
    */

    $sql = "
        INSERT INTO users
        (
            username,
            email,
            password_hash,
            role
        )
        VALUES
        (
            ?,
            ?,
            ?,
            'guest'
        )
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Unable to prepare user registration."
        );
    }

    $stmt->bind_param(
        "sss",
        $fullname,
        $email,
        $password_hash
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Unable to create user account."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Get New User ID
    |--------------------------------------------------------------------------
    */

    $user_id = $conn->insert_id;

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | Insert Guest
    |--------------------------------------------------------------------------
    */

    $sql = "
        INSERT INTO guests
        (
            user_id,
            full_name,
            email,
            phone
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?
        )
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Unable to prepare guest registration."
        );
    }

    $stmt->bind_param(
        "isss",
        $user_id,
        $fullname,
        $email,
        $phone
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Unable to create guest profile."
        );
    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | Commit Transaction
    |--------------------------------------------------------------------------
    */

    $conn->commit();


    /*
    |--------------------------------------------------------------------------
    | Clear Old Registration Data
    |--------------------------------------------------------------------------
    */

    unset(
        $_SESSION["registration_old"]
    );

    unset(
        $_SESSION["registration_error"]
    );


    /*
    |--------------------------------------------------------------------------
    | Invalidate CSRF Token After Successful Registration
    |--------------------------------------------------------------------------
    */

    unset(
        $_SESSION["csrf_token"]
    );


    /*
    |--------------------------------------------------------------------------
    | Send Registration Email
    |--------------------------------------------------------------------------
    */

    $emailSent = sendRegistrationEmail(
        $fullname,
        $email
    );


    /*
    |--------------------------------------------------------------------------
    | Close Database Connection
    |--------------------------------------------------------------------------
    */

    $conn->close();


    /*
    |--------------------------------------------------------------------------
    | Show Success
    |--------------------------------------------------------------------------
    */

    showSuccess(
        $fullname,
        $email,
        $phone,
        $emailSent
    );

    exit();


} catch (Exception $e) {


    /*
    |--------------------------------------------------------------------------
    | Rollback Database Changes
    |--------------------------------------------------------------------------
    */

    $conn->rollback();


    if (isset($stmt)) {

        $stmt->close();
    }


    $conn->close();


    /*
    |--------------------------------------------------------------------------
    | Redirect Back With Form Data
    |--------------------------------------------------------------------------
    */

    redirectRegistrationError(
        "Registration Failed",
        "We could not complete your registration. Please check your information and try again.",
        $fullname,
        $email,
        $phone
    );
}

?>