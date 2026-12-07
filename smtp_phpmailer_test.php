<?php

require_once "email_config.php";

require_once "PHPMailer/src/Exception.php";
require_once "PHPMailer/src/PHPMailer.php";
require_once "PHPMailer/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: text/plain");

echo "Starting PHPMailer Gmail SSL test...\n\n";

$mail = new PHPMailer(true);

try {

    $mail->isSMTP();

    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;

    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;

    /*
    |--------------------------------------------------------------------------
    | Gmail SSL
    |--------------------------------------------------------------------------
    */

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;

    $mail->Timeout = 20;
    $mail->SMTPKeepAlive = false;

    /*
    |--------------------------------------------------------------------------
    | Debug
    |--------------------------------------------------------------------------
    */

    $mail->SMTPDebug = 2;

    $mail->Debugoutput = function ($str, $level) {

        echo "DEBUG [$level]: " . $str . "\n";

    };

    /*
    |--------------------------------------------------------------------------
    | Test Email
    |--------------------------------------------------------------------------
    */

    $mail->setFrom(
        MAIL_FROM_ADDRESS,
        MAIL_FROM_NAME
    );

    $mail->addAddress(
        SMTP_USERNAME
    );

    $mail->Subject = "PHPMailer SSL Test";

    $mail->Body =
        "This is a test email from the Online Hotel Reservation System.";

    $mail->send();

    echo "\n--------------------------------\n";
    echo "SUCCESS\n";
    echo "PHPMailer connected to Gmail using SSL on port 465.\n";
    echo "--------------------------------\n";

} catch (Exception $e) {

    echo "\n--------------------------------\n";
    echo "FAILED\n";
    echo "PHPMailer Error: " . $mail->ErrorInfo . "\n";
    echo "Exception: " . $e->getMessage() . "\n";
    echo "--------------------------------\n";
}