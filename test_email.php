<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require "PHPMailer/src/Exception.php";
require "PHPMailer/src/PHPMailer.php";
require "PHPMailer/src/SMTP.php";

require "email_config.php";


/* =========================================================
   SEND TEST EMAIL
   ========================================================= */

$message = "";
$messageType = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $test_email = trim($_POST["test_email"] ?? "");

    if ($test_email === "") {

        $message = "Please enter an email address.";
        $messageType = "error";

    } elseif (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        $mail = new PHPMailer(true);

        try {

            /* =================================================
               SMTP SETTINGS
               ================================================= */

            $mail->isSMTP();

            $mail->Host = SMTP_HOST;

            $mail->SMTPAuth = true;

            $mail->Username = SMTP_USERNAME;

            $mail->Password = SMTP_PASSWORD;

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;

            $mail->Port = SMTP_PORT;


            /* =================================================
               SENDER
               ================================================= */

            $mail->setFrom(
                MAIL_FROM_ADDRESS,
                MAIL_FROM_NAME
            );


            /* =================================================
               RECIPIENT
               ================================================= */

            $mail->addAddress($test_email);


            /* =================================================
               EMAIL CONTENT
               ================================================= */

            $mail->isHTML(true);

            $mail->Subject =
                "V5 Email Test - Online Hotel Reservation System";


            $mail->Body = "
                <div style='
                    font-family: Arial, sans-serif;
                    max-width: 650px;
                    margin: 0 auto;
                    padding: 25px;
                    border: 1px solid #dddddd;
                    border-radius: 10px;
                '>

                    <h2 style='
                        color: #092A3D;
                        margin-top: 0;
                    '>
                        Online Hotel Reservation System
                    </h2>

                    <p>
                        This is a test email from Version 5 of the
                        Online Hotel Reservation System.
                    </p>

                    <p>
                        If you received this message, Gmail SMTP
                        and PHPMailer are working correctly.
                    </p>

                    <p style='
                        color: #198754;
                        font-weight: bold;
                    '>
                        Email test successful.
                    </p>

                    <hr>

                    <p style='
                        color: #666666;
                        font-size: 13px;
                    '>
                        This email was generated automatically by
                        the Online Hotel Reservation System V5.
                    </p>

                </div>
            ";


            $mail->AltBody =
                "This is a test email from Version 5 of the "
                . "Online Hotel Reservation System. "
                . "If you received this message, Gmail SMTP "
                . "and PHPMailer are working correctly.";


            /* =================================================
               SEND EMAIL
               ================================================= */

            $mail->send();

            $message =
                "Test email sent successfully. "
                . "Please check the recipient's inbox.";

            $messageType = "success";


        } catch (Exception $e) {

            /*
             * TEMPORARY DIAGNOSTIC MESSAGE
             *
             * We are showing the real PHPMailer error so we
             * can identify exactly why Gmail rejected the
             * connection or message.
             */

            $message =
                "Email could not be sent.<br><br>"
                . "<strong>PHPMailer Error:</strong><br>"
                . htmlspecialchars(
                    $mail->ErrorInfo,
                    ENT_QUOTES,
                    "UTF-8"
                );

            $messageType = "error";

        }

    }

}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Test Email - Online Hotel Reservation System
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100%;
        }


        body {
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            background-color: #f4f7fb;

            color: #092A3D;

            min-height: 100vh;

            display: flex;

            flex-direction: column;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        header {
            background-color: #092A3D;

            color: #ffffff;

            padding: 18px 30px;

            box-shadow:
                0 2px 8px rgba(0, 0, 0, 0.15);

            position: sticky;

            top: 0;

            z-index: 9999;
        }


        .header-container {
            max-width: 1200px;

            margin: 0 auto;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;
        }


        .logo {
            color: #ffffff;

            text-decoration: none;

            font-size: 22px;

            font-weight: bold;

            white-space: nowrap;
        }


        .logo:hover {
            color: #198754;

            text-decoration: none;
        }


        /* =====================================================
           NAVIGATION
           ===================================================== */

        nav {
            display: flex;

            align-items: center;

            gap: 8px;

            flex-wrap: wrap;
        }


        nav a {
            color: #ffffff;

            text-decoration: none;

            padding: 10px 14px;

            border-radius: 6px;

            font-weight: bold;

            transition: 0.3s ease;
        }


        nav a:hover {
            background-color: #ffffff;

            color: #092A3D;

            text-decoration: none;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        main {
            flex: 1;

            width: 100%;

            max-width: 700px;

            margin: 0 auto;

            padding: 55px 20px;
        }


        .email-card {
            background-color: #ffffff;

            width: 100%;

            padding: 40px;

            border-radius: 12px;

            box-shadow:
                0 5px 20px rgba(0, 0, 0, 0.10);

            border-top: 6px solid #092A3D;
        }


        h1 {
            color: #092A3D;

            margin-top: 0;

            margin-bottom: 12px;

            font-size: 28px;
        }


        .intro {
            color: #555555;

            line-height: 1.7;

            margin-bottom: 30px;
        }


        /* =====================================================
           FORM
           ===================================================== */

        label {
            display: block;

            margin-bottom: 8px;

            font-weight: bold;

            color: #092A3D;
        }


        input[type="email"] {
            width: 100%;

            padding: 13px 14px;

            border: 1px solid #cccccc;

            border-radius: 6px;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            font-size: 15px;

            margin-bottom: 20px;
        }


        input[type="email"]:focus {
            outline: none;

            border-color: #198754;

            box-shadow:
                0 0 0 3px rgba(25, 135, 84, 0.12);
        }


        button {
            background-color: #198754;

            color: #ffffff;

            border: 1px solid #198754;

            padding: 12px 22px;

            border-radius: 6px;

            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;

            font-weight: bold;

            cursor: pointer;

            transition: 0.3s ease;
        }


        button:hover {
            background-color: #157347;

            border-color: #157347;
        }


        /* =====================================================
           MESSAGE
           ===================================================== */

        .message {
            padding: 15px 18px;

            border-radius: 6px;

            margin-bottom: 25px;

            line-height: 1.6;

            word-break: break-word;
        }


        .message.success {
            background-color: #e9f7ef;

            border: 1px solid #198754;

            color: #146c43;
        }


        .message.error {
            background-color: #fdecec;

            border: 1px solid #dc3545;

            color: #a71d2a;
        }


        .message strong {
            color: #092A3D;
        }


        /* =====================================================
           BACK LINK
           ===================================================== */

        .back-link {
            display: inline-block;

            margin-top: 25px;

            color: #092A3D;

            text-decoration: none;

            font-weight: bold;
        }


        .back-link:hover {
            color: #198754;

            text-decoration: underline;
        }


        /* =====================================================
           FOOTER
           ===================================================== */

        footer {
            background-color: #092A3D;

            color: #ffffff;

            text-align: center;

            padding: 15px 20px;

            margin-top: auto;
        }


        .footer-bottom {
            margin: 0;
        }


        .footer-bottom p {
            margin: 0;

            font-size: 14px;

            color: #ffffff;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 768px) {

            header {
                padding: 15px 20px;
            }


            .header-container {
                flex-direction: column;
            }


            nav {
                justify-content: center;
            }


            main {
                padding: 35px 15px;
            }


            .email-card {
                padding: 30px 20px;
            }


            h1 {
                font-size: 25px;
            }

        }


        @media (max-width: 480px) {

            nav {
                width: 100%;

                flex-direction: column;
            }


            nav a {
                width: 100%;

                text-align: center;
            }

        }

    </style>

</head>


<body class="guest-page">


<header>

    <div class="header-container">

        <a
            href="index.php"
            class="logo"
        >
            Online Hotel Reservation System
        </a>


        <nav>

            <a href="index.php">
                Home
            </a>

            <a href="services.php">
                Our Services
            </a>

            <a href="about.php">
                About Us
            </a>

            <a href="contact.php">
                Contact Us
            </a>

            <a href="login.html">
                Login
            </a>

            <a href="register.html">
                Register
            </a>

        </nav>

    </div>

</header>


<main>

    <div class="email-card">

        <h1>
            Test Email Configuration
        </h1>


        <p class="intro">
            Use this page to test the Gmail SMTP connection
            for Version 5 of the Online Hotel Reservation System.
        </p>


        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars(
                $messageType,
                ENT_QUOTES,
                "UTF-8"
            ) ?>">

                <?= $message ?>

            </div>

        <?php endif; ?>


        <form
            method="post"
            action="test_email.php"
        >

            <label for="test_email">
                Send Test Email To:
            </label>


            <input
                type="email"
                id="test_email"
                name="test_email"
                placeholder="Enter an email address"
                required
            >


            <button type="submit">
                Send Test Email
            </button>

        </form>


        <a
            href="index.php"
            class="back-link"
        >
            ← Back to Home
        </a>

    </div>

</main>


<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>