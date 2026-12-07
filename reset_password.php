<?php

include "db.php";

$token = trim($_GET["token"] ?? "");

$resetData = null;

if ($token !== "") {

    $sql = "SELECT id, user_id
            FROM password_resets
            WHERE token = ?
            AND used = 0
            AND expires_at > NOW()
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $resetData = $result->fetch_assoc();
    }

    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reset Password - Albertum Hotel</title>

    <link rel="stylesheet" href="css/style.css">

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
            color: white;
            padding: 18px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            position: sticky;
            top: 0;
            z-index: 9999;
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

        .main-nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .main-nav a {
            color: white !important;
            text-decoration: none;
            font-weight: bold;
        }

        .main-nav a:hover {
            color: #198754 !important;
        }

        .reset-container {
            min-height: 70vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .reset-card {
            width: 100%;
            max-width: 500px;
            background: white;
            padding: 35px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
        }

        .reset-card h2 {
            text-align: center;
            color: #092A3D;
            margin-bottom: 12px;
        }

        .reset-card p {
            text-align: center;
            color: #555;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #092A3D;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family: inherit;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #198754;
        }

        .reset-button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 5px;
            background: #198754;
            color: white;
            font-family: inherit;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .reset-button:hover {
            background: #157347;
        }

        .error-message {
            text-align: center;
            color: #b02a37;
            font-weight: bold;
            line-height: 1.6;
        }

        .login-link {
            display: block;
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: #198754;
            font-weight: bold;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        footer {
            background: #092A3D !important;
            color: white !important;
            text-align: center;
            padding: 20px;
        }

        @media (max-width: 768px) {

            .site-header {
                flex-direction: column;
                padding: 18px 20px;
            }

            .main-nav {
                flex-wrap: wrap;
                justify-content: center;
            }

            .site-title {
                font-size: 23px;
                text-align: center;
            }

            .reset-card {
                padding: 25px 20px;
            }

        }

    </style>

</head>

<body class="guest-page">

<header class="site-header">

    <a href="index.php" class="site-title">
        Albertum Hotel
    </a>

    <nav class="main-nav">

        <a href="index.php">HOME</a>

        <a href="services.php">OUR SERVICES</a>

        <a href="about.php">ABOUT US</a>

        <a href="contact.php">CONTACT US</a>

        <a href="login.html">LOGIN</a>

        <a href="register.html">REGISTER</a>

    </nav>

</header>


<main class="reset-container">

    <div class="reset-card">

        <?php if ($resetData === null): ?>

            <h2>Invalid Reset Link</h2>

            <p class="error-message">
                This password reset link is invalid, expired,
                or has already been used.
            </p>

            <div class="login-link">
                <a href="forgot_password.php">
                    Request a New Password Reset Link
                </a>
            </div>

        <?php else: ?>

            <h2>Create New Password</h2>

            <p>
                Enter your new password below.
            </p>

            <form action="update_password.php" method="post">

                <input
                    type="hidden"
                    name="token"
                    value="<?php echo htmlspecialchars($token); ?>"
                >

                <div class="form-group">

                    <label for="password">
                        New Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your new password"
                        minlength="6"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">
                        Confirm New Password
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Confirm your new password"
                        minlength="6"
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="reset-button"
                >
                    Update Password
                </button>

            </form>

        <?php endif; ?>

    </div>

</main>


<footer>

    <p>
        &copy; 2026 Online Hotel Reservation System |
        Albertum Hotel
    </p>

</footer>

</body>

</html>