<?php

include "db.php";
include "email_config.php";

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");

    if ($email === "") {

        $message = "Please enter your registered email address.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        $sql = "SELECT user_id, username, email
                FROM users
                WHERE email = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            $message = "Something went wrong. Please try again.";
            $messageType = "error";

        } else {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                $userID = (int)$user["user_id"];
                $userEmail = $user["email"];
                $username = $user["username"];

                /*
                 * Remove any previous reset token for this user.
                 * Only the newest reset link will remain valid.
                 */
                $deleteSQL = "DELETE FROM password_resets
                              WHERE user_id = ?";

                $deleteStmt = $conn->prepare($deleteSQL);

                if ($deleteStmt) {

                    $deleteStmt->bind_param("i", $userID);
                    $deleteStmt->execute();
                    $deleteStmt->close();
                }

                /*
                 * Generate a secure random token.
                 */
                $token = bin2hex(random_bytes(32));

                /*
                 * IMPORTANT:
                 * Let MySQL calculate the expiration time.
                 *
                 * This avoids the PHP/MySQL one-hour timezone
                 * difference that caused the previous token to
                 * be immediately expired.
                 */
                $insertSQL = "INSERT INTO password_resets
                              (user_id, email, token, expires_at, used)
                              VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), 0)";

                $insertStmt = $conn->prepare($insertSQL);

                if ($insertStmt) {

                    $insertStmt->bind_param(
                        "iss",
                        $userID,
                        $userEmail,
                        $token
                    );

                    if ($insertStmt->execute()) {

                        /*
                         * Create the password reset link.
                         */
                        $resetLink =
                            "http://localhost/mine_version_5/reset_password.php?token="
                            . urlencode($token);

                        $mail = new PHPMailer(true);

                        try {

                            $mail->isSMTP();

                            $mail->Host = SMTP_HOST;
                            $mail->SMTPAuth = true;
                            $mail->Username = SMTP_USERNAME;
                            $mail->Password = SMTP_PASSWORD;

                            $mail->SMTPSecure =
                                PHPMailer::ENCRYPTION_SMTPS;

                            $mail->Port = SMTP_PORT;

                            $mail->setFrom(
                                MAIL_FROM_ADDRESS,
                                "Albertum Hotel"
                            );

                            $mail->addAddress(
                                $userEmail,
                                $username
                            );

                            $mail->isHTML(true);

                            $mail->Subject =
                                "Password Reset - Albertum Hotel";

                            $safeUsername =
                                htmlspecialchars(
                                    $username,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            $safeResetLink =
                                htmlspecialchars(
                                    $resetLink,
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            $mail->Body = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Password Reset - Albertum Hotel</title>
</head>

<body style="
    margin:0;
    padding:0;
    background-color:#f4f7fb;
    font-family:' . "'Bookman Old Style', Bookman, Georgia, serif" . ';
">

    <div style="
        max-width:650px;
        margin:30px auto;
        background:#ffffff;
        border-radius:10px;
        overflow:hidden;
        box-shadow:0 4px 15px rgba(0,0,0,0.10);
    ">

        <!-- Header -->
        <div style="
            background:#092A3D;
            color:#ffffff;
            padding:25px;
            text-align:center;
        ">

            <h1 style="
                margin:0;
                font-size:28px;
                font-family:' . "'Bookman Old Style', Bookman, Georgia, serif" . ';
            ">
                Albertum Hotel
            </h1>

            <p style="
                margin:8px 0 0;
                font-size:15px;
                color:#ffffff;
            ">
                Online Hotel Reservation System
            </p>

        </div>

        <!-- Content -->
        <div style="
            padding:35px;
            color:#333333;
            line-height:1.7;
        ">

            <h2 style="
                color:#092A3D;
                margin-top:0;
            ">
                Password Reset Request
            </h2>

            <p>
                Hello <strong>' . $safeUsername . '</strong>,
            </p>

            <p>
                We received a request to reset the password
                for your Albertum Hotel account.
            </p>

            <p>
                Click the button below to create a new password.
            </p>

            <div style="
                text-align:center;
                margin:30px 0;
            ">

                <a href="' . $safeResetLink . '" style="
                    display:inline-block;
                    padding:14px 28px;
                    background:#198754;
                    color:#ffffff;
                    text-decoration:none;
                    border-radius:6px;
                    font-weight:bold;
                ">
                    Reset My Password
                </a>

            </div>

            <p>
                This password-reset link will expire in
                <strong>30 minutes</strong>.
            </p>

            <p>
                If you did not request a password reset,
                you can safely ignore this email.
            </p>

            <p style="
                font-size:13px;
                color:#666666;
                word-break:break-all;
            ">
                If the button does not work, copy and paste
                the following link into your browser:
            </p>

            <p style="
                font-size:13px;
                color:#092A3D;
                word-break:break-all;
            ">
                ' . $safeResetLink . '
            </p>

        </div>

        <!-- Footer -->
        <div style="
            background:#092A3D;
            color:#ffffff;
            text-align:center;
            padding:18px;
            font-size:13px;
        ">

            © 2026 Albertum Hotel<br>
            Online Hotel Reservation System

        </div>

    </div>

</body>
</html>
';

                            $mail->AltBody =
                                "Hello " . $username . ",\n\n"
                                . "We received a request to reset "
                                . "the password for your Albertum Hotel "
                                . "account.\n\n"
                                . "Use the following link to reset "
                                . "your password:\n\n"
                                . $resetLink
                                . "\n\n"
                                . "This link will expire in 30 minutes.\n\n"
                                . "If you did not request this reset, "
                                . "you can safely ignore this email.\n\n"
                                . "Albertum Hotel";

                            $mail->send();

                        } catch (Exception $e) {

                            /*
                             * Do not expose SMTP details to the user.
                             */
                            $message =
                                "The reset request was created, "
                                . "but the email could not be sent. "
                                . "Please try again.";

                            $messageType = "error";
                        }

                        /*
                         * Use a generic message so the page does not
                         * reveal whether an email belongs to an account.
                         */
                        if ($messageType !== "error") {

                            $message =
                                "If an account exists with that email "
                                . "address, a password-reset link has "
                                . "been sent to the email.";

                            $messageType = "success";
                        }

                    } else {

                        $message =
                            "Something went wrong while creating "
                            . "the password-reset request.";

                        $messageType = "error";
                    }

                    $insertStmt->close();

                } else {

                    $message =
                        "Something went wrong. Please try again.";

                    $messageType = "error";
                }

            } else {

                /*
                 * Do not reveal whether an email exists.
                 */
                $message =
                    "If an account exists with that email "
                    . "address, a password-reset link has "
                    . "been sent to the email.";

                $messageType = "success";
            }

            $stmt->close();
        }
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Forgot Password - Albertum Hotel</title>

    <link rel="stylesheet"
          href="css/style.css">

    <style>

        body {
            margin: 0;
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;
            background: #f4f7fb;
        }

        .site-header {
            background: #092A3D !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 9999 !important;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 5%;
        }

        .site-title {
            color: white !important;
            text-decoration: none !important;
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;
            font-size: 28px;
            font-weight: bold;
        }

        .site-title:hover {
            color: #198754 !important;
        }

        .site-header nav {
            display: flex;
            gap: 18px;
            align-items: center;
        }

        .site-header nav a {
            color: white !important;
            text-decoration: none;
            font-weight: bold;
        }

        .site-header nav a:hover {
            color: #198754 !important;
        }

        .forgot-container {
            max-width: 500px;
            margin: 70px auto;
            padding: 0 20px;
        }

        .forgot-card {
            background: white;
            padding: 35px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.10);
        }

        .forgot-card h2 {
            color: #092A3D;
            text-align: center;
            margin-top: 0;
        }

        .forgot-card p {
            color: #555;
            line-height: 1.6;
        }

        .forgot-card label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #092A3D;
        }

        .forgot-card input[type="email"] {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;
            font-size: 15px;
            margin-bottom: 20px;
        }

        .forgot-card button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 5px;
            background: #198754;
            color: white;
            font-family:
                "Bookman Old Style",
                Bookman,
                Georgia,
                serif;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .forgot-card button:hover {
            background: #157347;
        }

        .message {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .message.success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }

        .message.error {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
        }

        .back-login {
            text-align: center;
            margin-top: 20px;
        }

        .back-login a {
            color: #198754;
            text-decoration: none;
            font-weight: bold;
        }

        .back-login a:hover {
            text-decoration: underline;
        }

        footer {
            background: #092A3D !important;
            color: white !important;
            text-align: center;
            padding: 20px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {

            .site-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .site-header nav {
                flex-wrap: wrap;
                justify-content: center;
            }

            .site-title {
                font-size: 23px;
            }

            .forgot-container {
                margin: 40px auto;
            }

            .forgot-card {
                padding: 25px;
            }
        }

    </style>

</head>

<body class="guest-page">

<header class="site-header">

    <a href="index.php" class="site-title">
        Online Hotel Reservation System
    </a>

    <nav>

        <a href="index.php">HOME</a>

        <a href="services.php">OUR SERVICES</a>

        <a href="about.php">ABOUT US</a>

        <a href="contact.php">CONTACT US</a>

        <a href="login.html">LOGIN</a>

        <a href="register.html">REGISTER</a>

    </nav>

</header>

<main class="forgot-container">

    <div class="forgot-card">

        <h2>Forgot Your Password?</h2>

        <p>
            Enter the email address associated with your
            Albertum Hotel account. If the account exists,
            we will send you a secure password-reset link.
        </p>

        <?php if ($message !== ""): ?>

            <div class="message <?php echo htmlspecialchars($messageType); ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>

        <form action="forgot_password.php" method="post">

            <label for="email">
                Registered Email Address
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your registered email"
                required
            >

            <button type="submit">
                Send Password Reset Link
            </button>

        </form>

        <div class="back-login">

            <a href="login.html">
                ← Back to Login
            </a>

        </div>

    </div>

</main>

<footer>

    © 2026 Albertum Hotel |
    Online Hotel Reservation System

</footer>

</body>

</html>