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

$token = trim($_POST["token"] ?? "");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: forgot_password.php");
    exit();
}

$newPassword = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirm_password"] ?? "";

if ($token === "") {

    $message = "Invalid password reset request.";
    $messageType = "error";

} elseif ($newPassword === "" || $confirmPassword === "") {

    $message = "Please enter and confirm your new password.";
    $messageType = "error";

} elseif (strlen($newPassword) < 6) {

    $message = "Password must be at least 6 characters long.";
    $messageType = "error";

} elseif ($newPassword !== $confirmPassword) {

    $message = "The passwords do not match.";
    $messageType = "error";

} else {

    /*
     * Find valid reset token.
     */
    $sql = "SELECT id, user_id, email
            FROM password_resets
            WHERE token = ?
            AND used = 0
            AND expires_at > NOW()
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        $message = "Something went wrong. Please try again.";
        $messageType = "error";

    } else {

        $stmt->bind_param("s", $token);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows !== 1) {

            $message =
                "This password reset link is invalid, expired, "
                . "or has already been used.";

            $messageType = "error";

        } else {

            $resetData = $result->fetch_assoc();

            $resetID = (int)$resetData["id"];
            $userID = (int)$resetData["user_id"];
            $userEmail = $resetData["email"];

            /*
             * Get user's name for the confirmation email.
             */
            $userSQL = "SELECT username
                        FROM users
                        WHERE user_id = ?
                        LIMIT 1";

            $userStmt = $conn->prepare($userSQL);

            $username = "Guest";

            if ($userStmt) {

                $userStmt->bind_param("i", $userID);
                $userStmt->execute();

                $userResult = $userStmt->get_result();

                if ($userResult->num_rows === 1) {

                    $userData = $userResult->fetch_assoc();

                    $username = $userData["username"];
                }

                $userStmt->close();
            }

            /*
             * Securely hash the new password.
             */
            $passwordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            /*
             * Update user's password.
             */
            $updateSQL = "UPDATE users
                          SET password_hash = ?
                          WHERE user_id = ?";

            $updateStmt = $conn->prepare($updateSQL);

            if (!$updateStmt) {

                $message =
                    "Unable to update your password. "
                    . "Please try again.";

                $messageType = "error";

            } else {

                $updateStmt->bind_param(
                    "si",
                    $passwordHash,
                    $userID
                );

                if ($updateStmt->execute()) {

                    /*
                     * Mark this reset token as used.
                     */
                    $usedSQL = "UPDATE password_resets
                                SET used = 1
                                WHERE id = ?";

                    $usedStmt = $conn->prepare($usedSQL);

                    if ($usedStmt) {

                        $usedStmt->bind_param(
                            "i",
                            $resetID
                        );

                        $usedStmt->execute();

                        $usedStmt->close();
                    }

                    /*
                     * Delete other reset tokens for this user.
                     */
                    $deleteSQL = "DELETE FROM password_resets
                                  WHERE user_id = ?
                                  AND id != ?";

                    $deleteStmt = $conn->prepare($deleteSQL);

                    if ($deleteStmt) {

                        $deleteStmt->bind_param(
                            "ii",
                            $userID,
                            $resetID
                        );

                        $deleteStmt->execute();

                        $deleteStmt->close();
                    }

                    /*
                     * Send password-change confirmation email.
                     */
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
                            "Password Changed Successfully - Albertum Hotel";

                        $safeUsername =
                            htmlspecialchars(
                                $username,
                                ENT_QUOTES,
                                "UTF-8"
                            );

                        $mail->Body = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Password Changed - Albertum Hotel</title>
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
                Password Changed Successfully
            </h2>

            <p>
                Hello <strong>' . $safeUsername . '</strong>,
            </p>

            <p>
                This is a confirmation that the password for
                your <strong>Albertum Hotel</strong> account
                has been successfully changed.
            </p>

            <div style="
                background:#d1e7dd;
                border:1px solid #badbcc;
                border-radius:6px;
                padding:15px;
                margin:25px 0;
                color:#0f5132;
            ">
                <strong>
                    Your password has been updated successfully.
                </strong>
            </div>

            <p>
                If you made this change, no further action
                is required.
            </p>

            <p>
                If you did not make this change, please contact
                the hotel administrator immediately and secure
                your account.
            </p>

            <div style="
                text-align:center;
                margin:30px 0;
            ">

                <a href="http://localhost/mine_version_5/login.html"
                   style="
                    display:inline-block;
                    padding:14px 28px;
                    background:#198754;
                    color:#ffffff;
                    text-decoration:none;
                    border-radius:6px;
                    font-weight:bold;
                ">
                    Login to My Account
                </a>

            </div>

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
                            . "This is a confirmation that the "
                            . "password for your Albertum Hotel "
                            . "account has been successfully changed.\n\n"
                            . "If you made this change, no further "
                            . "action is required.\n\n"
                            . "If you did not make this change, "
                            . "please contact the hotel administrator "
                            . "immediately and secure your account.\n\n"
                            . "Albertum Hotel";

                        $mail->send();

                        /*
                         * Password changed and notification sent.
                         */
                        $message =
                            "Your password has been successfully "
                            . "changed. A confirmation email has "
                            . "been sent to your registered email "
                            . "address.";

                        $messageType = "success";

                    } catch (Exception $e) {

                        /*
                         * Password was changed successfully even
                         * if the confirmation email failed.
                         */
                        $message =
                            "Your password has been successfully "
                            . "changed. However, the confirmation "
                            . "email could not be sent.";

                        $messageType = "success";
                    }

                } else {

                    $message =
                        "Unable to update your password. "
                        . "Please try again.";

                    $messageType = "error";
                }

                $updateStmt->close();
            }
        }

        $stmt->close();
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

    <title>Password Updated - Albertum Hotel</title>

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

        .result-container {
            max-width: 550px;
            margin: 80px auto;
            padding: 0 20px;
        }

        .result-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.10);
            text-align: center;
        }

        .result-card h2 {
            color: #092A3D;
            margin-top: 0;
        }

        .message {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
            line-height: 1.6;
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

        .login-button {
            display: inline-block;
            background: #198754;
            color: white;
            text-decoration: none;
            padding: 13px 28px;
            border-radius: 6px;
            font-weight: bold;
        }

        .login-button:hover {
            background: #157347;
        }

        .back-button {
            display: inline-block;
            margin-top: 15px;
            color: #198754;
            text-decoration: none;
            font-weight: bold;
        }

        .back-button:hover {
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

            .result-container {
                margin: 40px auto;
            }

            .result-card {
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

<main class="result-container">

    <div class="result-card">

        <?php if ($messageType === "success"): ?>

            <h2>Password Changed Successfully</h2>

            <div class="message success">

                <?php echo htmlspecialchars($message); ?>

            </div>

            <a href="login.html" class="login-button">
                Go to Login
            </a>

        <?php else: ?>

            <h2>Password Reset Failed</h2>

            <div class="message error">

                <?php echo htmlspecialchars($message); ?>

            </div>

            <a href="forgot_password.php" class="login-button">
                Request New Reset Link
            </a>

            <br>

            <a href="login.html" class="back-button">
                Back to Login
            </a>

        <?php endif; ?>

    </div>

</main>

<footer>

    © 2026 Albertum Hotel |
    Online Hotel Reservation System

</footer>

</body>

</html>