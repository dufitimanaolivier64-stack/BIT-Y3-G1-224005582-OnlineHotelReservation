<?php

session_start();

include "db_connect.php";


/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}


/* =========================================================
   VALIDATE SESSION USER ID
   ========================================================= */

$current_admin_id = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if ($current_admin_id === false || $current_admin_id <= 0) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK CURRENT USER ROLE
   ========================================================= */

$sql = "
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database error.");

}

$stmt->bind_param(
    "i",
    $current_admin_id
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    $stmt->close();

    session_destroy();

    header("Location: login.html");
    exit();

}

$current_user = $result->fetch_assoc();

$stmt->close();


/* =========================================================
   ONLY ADMINISTRATORS CAN MANAGE ADMINISTRATORS
   ========================================================= */

if (strtolower(trim($current_user["role"])) !== "admin") {

    http_response_code(403);

    die("
        <!DOCTYPE html>

        <html>

        <head>

            <meta charset='UTF-8'>

            <meta
                name='viewport'
                content='width=device-width, initial-scale=1.0'
            >

            <title>Access Denied</title>

            <style>

                * {
                    box-sizing: border-box;
                }

                body {

                    margin: 0;

                    min-height: 100vh;

                    display: flex;

                    align-items: center;

                    justify-content: center;

                    background-color: #f4f7fb;

                    font-family:
                        'Bookman Old Style',
                        'Book Antiqua',
                        Georgia,
                        serif;

                }

                .card {

                    width: 90%;

                    max-width: 550px;

                    background: #ffffff;

                    padding: 40px;

                    text-align: center;

                    border-radius: 12px;

                    box-shadow:
                        0 5px 20px
                        rgba(0, 0, 0, 0.10);

                    border-top: 6px solid #c0392b;

                }

                h2 {

                    color: #c0392b;

                    margin-top: 0;

                }

                p {

                    color: #555;

                    line-height: 1.6;

                }

                a {

                    display: inline-block;

                    margin-top: 20px;

                    padding: 12px 22px;

                    background-color: #092A3D;

                    color: #ffffff;

                    text-decoration: none;

                    border-radius: 6px;

                    transition: 0.3s;

                }

                a:hover {

                    background-color: #198754;

                    color: #ffffff;

                }

            </style>

        </head>


        <body>

            <div class='card'>

                <h2>
                    Access Denied
                </h2>

                <p>
                    Only administrators can manage administrator accounts.
                </p>

                <a href='login.html'>
                    Return to Login
                </a>

            </div>

        </body>

        </html>
    ");

}


/* =========================================================
   GET ALL ADMINISTRATORS
   ========================================================= */

$sql = "
    SELECT
        user_id,
        username,
        email,
        created_at
    FROM users
    WHERE role = 'admin'
    ORDER BY user_id ASC
";

$result = $conn->query($sql);

if (!$result) {

    die("Unable to load administrators.");

}


/* =========================================================
   COUNT ADMINS
   ========================================================= */

$admin_count = $result->num_rows;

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
        Manage Administrators - Online Hotel Reservation System
    </title>


    <style>

        /* =================================================
           GLOBAL PAGE STYLING
           ================================================= */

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

            background-color: #f4f7fb !important;

            color: #333 !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

        }


        /* =================================================
           HEADER
           ================================================= */

        body header {

            background-color: #092A3D !important;

            color: #ffffff !important;

            padding: 18px 30px !important;

            display: flex !important;

            align-items: center !important;

            justify-content: space-between !important;

            gap: 25px !important;

            box-shadow:
                0 3px 10px
                rgba(0, 0, 0, 0.15) !important;

        }


        body header h1 {

            margin: 0 !important;

            color: #ffffff !important;

            font-size: 25px !important;

            font-weight: bold !important;

            white-space: nowrap;

        }


        body header nav {

            margin: 0 !important;

            padding: 0 !important;

            display: flex !important;

            align-items: center !important;

            justify-content: flex-end !important;

            flex-wrap: wrap !important;

            gap: 5px !important;

        }


        body header nav a {

            display: inline-block !important;

            color: #ffffff !important;

            background: transparent !important;

            text-decoration: none !important;

            padding: 10px 12px !important;

            border-radius: 5px !important;

            font-size: 13px !important;

            font-weight: bold !important;

            transition: 0.3s !important;

        }


        body header nav a:hover {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        /* ACTIVE MANAGE ADMIN */

        body header nav a[href="admin_manage_admins.php"] {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        body header nav a[href="admin_manage_admins.php"]:hover {

            background-color: #157347 !important;

        }


        /* =================================================
           MAIN
           ================================================= */

        body main {

            width: 95% !important;

            max-width: 1200px !important;

            margin: 40px auto !important;

            padding: 0 !important;

            min-height: 600px;

        }


        /* =================================================
           PAGE CARD
           ================================================= */

        .page-card {

            width: 100% !important;

            background-color: #ffffff !important;

            padding: 30px !important;

            border-radius: 12px !important;

            box-shadow:
                0 5px 18px
                rgba(0, 0, 0, 0.10) !important;

            border-top: 5px solid #092A3D !important;

        }


        /* =================================================
           PAGE TITLE
           ================================================= */

        .page-title {

            margin-top: 0 !important;

            margin-bottom: 20px !important;

            color: #092A3D !important;

            font-size: 27px !important;

        }


        /* =================================================
           ADMIN COUNT
           ================================================= */

        .admin-count {

            background-color: #f4f7fb !important;

            border-left: 5px solid #198754 !important;

            padding: 14px 18px !important;

            margin-bottom: 25px !important;

            border-radius: 6px !important;

            color: #333 !important;

            font-size: 15px !important;

        }


        .admin-count strong {

            color: #198754 !important;

        }


        /* =================================================
           TABLE CONTAINER
           ================================================= */

        .table-container {

            width: 100% !important;

            overflow-x: auto !important;

            border: 1px solid #e1e6ea !important;

            border-radius: 8px !important;

        }


        /* =================================================
           TABLE
           ================================================= */

        body table {

            width: 100% !important;

            min-width: 750px !important;

            border-collapse: collapse !important;

            margin: 0 !important;

        }


        body table th {

            background-color: #092A3D !important;

            color: #ffffff !important;

            padding: 14px !important;

            text-align: left !important;

            font-size: 14px !important;

            white-space: nowrap;

        }


        body table td {

            padding: 13px !important;

            border-bottom: 1px solid #e1e1e1 !important;

            color: #333 !important;

            background-color: #ffffff !important;

            vertical-align: middle !important;

            font-size: 14px !important;

        }


        body table tr:last-child td {

            border-bottom: none !important;

        }


        body table tr:hover td {

            background-color: #f8fafc !important;

        }


        /* =================================================
           CURRENT ADMIN
           ================================================= */

        .current-admin {

            color: #198754 !important;

            font-weight: bold !important;

            white-space: nowrap;

        }


        /* =================================================
           DELETE BUTTON
           ================================================= */

        .delete-button {

            background-color: #c0392b !important;

            color: #ffffff !important;

            border: none !important;

            padding: 9px 14px !important;

            border-radius: 5px !important;

            cursor: pointer !important;

            font-family:
                "Bookman Old Style",
                "Book Antiqua",
                Georgia,
                serif !important;

            font-weight: bold !important;

            font-size: 13px !important;

            transition: 0.3s !important;

        }


        .delete-button:hover {

            background-color: #922b21 !important;

        }


        /* =================================================
           DISABLED BUTTON
           ================================================= */

        .disabled-button {

            display: inline-block !important;

            background-color: #999999 !important;

            color: #ffffff !important;

            padding: 9px 14px !important;

            border-radius: 5px !important;

            font-size: 12px !important;

            font-weight: bold !important;

            white-space: nowrap;

        }


        /* =================================================
           BACK BUTTON
           ================================================= */

        .back-button {

            display: inline-block !important;

            margin-top: 25px !important;

            padding: 12px 20px !important;

            background-color: #092A3D !important;

            color: #ffffff !important;

            text-decoration: none !important;

            border-radius: 6px !important;

            font-weight: bold !important;

            font-size: 14px !important;

            transition: 0.3s !important;

        }


        .back-button:hover {

            background-color: #198754 !important;

            color: #ffffff !important;

        }


        /* =================================================
           FOOTER
           ================================================= */

        body footer {

            margin-top: 40px !important;

            background-color: #092A3D !important;

            color: #ffffff !important;

            text-align: center !important;

            padding: 25px 15px !important;

        }


        body footer .footer-bottom {

            margin: 0 !important;

            color: #ffffff !important;

            font-size: 14px !important;

        }


        body footer .footer-bottom p {

            margin: 0 !important;

            color: #ffffff !important;

        }


        /* =================================================
           RESPONSIVE
           ================================================= */

        @media (max-width: 1000px) {

            body header {

                flex-direction: column !important;

                text-align: center !important;

                padding: 18px 20px !important;

            }


            body header h1 {

                white-space: normal !important;

                font-size: 23px !important;

            }


            body header nav {

                justify-content: center !important;

            }

        }


        @media (max-width: 650px) {

            body header {

                padding: 18px 15px !important;

            }


            body header h1 {

                font-size: 20px !important;

            }


            body header nav {

                width: 100% !important;

                justify-content: center !important;

            }


            body header nav a {

                font-size: 11px !important;

                padding: 8px 8px !important;

            }


            body main {

                width: 94% !important;

                margin: 25px auto !important;

            }


            .page-card {

                padding: 20px 16px !important;

            }


            .page-title {

                font-size: 23px !important;

            }


            .admin-count {

                font-size: 14px !important;

            }

        }


        @media (max-width: 420px) {

            body header nav a {

                font-size: 10px !important;

                padding: 7px 6px !important;

            }


            .page-title {

                font-size: 21px !important;

            }


            .back-button {

                width: 100% !important;

                text-align: center !important;

            }

        }

    </style>

</head>


<body class="admin-page">


<!-- =====================================================
     ADMIN HEADER
     ===================================================== -->

<header>

    <h1>
        Online Hotel Reservation System
    </h1>


    <nav>

        <a href="admin_dashboard.php">
            ADMIN DASHBOARD
        </a>


        <a href="admin_reservations.php">
            RESERVATION
        </a>


        <a href="admin_add_admin.php">
            ADD ADMIN
        </a>


        <a href="admin_manage_admins.php">
            MANAGE ADMIN
        </a>


        <a href="logout.php">
            LOGOUT
        </a>

    </nav>

</header>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main>

    <div class="page-card">


        <h2 class="page-title">
            Manage Administrators
        </h2>


        <div class="admin-count">

            Total Administrators:

            <strong>
                <?php echo (int) $admin_count; ?>
            </strong>

        </div>


        <div class="table-container">

            <table>

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Username
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Created
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>

                <?php while ($admin = $result->fetch_assoc()): ?>

                    <tr>

                        <td>

                            <?php

                            echo (int) $admin["user_id"];

                            ?>

                        </td>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $admin["username"],
                                ENT_QUOTES,
                                "UTF-8"
                            );

                            ?>


                            <?php if (
                                (int) $admin["user_id"]
                                ===
                                (int) $current_admin_id
                            ): ?>

                                <span class="current-admin">
                                    (You)
                                </span>

                            <?php endif; ?>

                        </td>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $admin["email"],
                                ENT_QUOTES,
                                "UTF-8"
                            );

                            ?>

                        </td>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $admin["created_at"],
                                ENT_QUOTES,
                                "UTF-8"
                            );

                            ?>

                        </td>


                        <td>

                            <?php if (
                                (int) $admin["user_id"]
                                ===
                                (int) $current_admin_id
                            ): ?>


                                <span class="disabled-button">

                                    Cannot Delete Yourself

                                </span>


                            <?php elseif ($admin_count <= 1): ?>


                                <span class="disabled-button">

                                    Last Admin

                                </span>


                            <?php else: ?>


                                <form
                                    method="POST"
                                    action="admin_delete_admin.php"
                                    onsubmit="return confirm(
                                        'Are you sure you want to delete this administrator account? This action cannot be undone.'
                                    );"
                                    style="margin: 0;"
                                >


                                    <input
                                        type="hidden"
                                        name="admin_id"
                                        value="<?php
                                            echo (int) $admin["user_id"];
                                        ?>"
                                    >


                                    <button
                                        type="submit"
                                        class="delete-button"
                                    >

                                        Delete Admin

                                    </button>


                                </form>


                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        </div>


        <a
            href="admin_dashboard.php"
            class="back-button"
        >

            Back to Admin Dashboard

        </a>


    </div>

</main>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer>

    <div class="footer-bottom">

        <p>
            &copy; 2026 Online Hotel Reservation System
        </p>

    </div>

</footer>


</body>

</html>