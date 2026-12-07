<?php

require_once "includes/security.php";

include "db_connect.php";


/* =========================================================
   CHECK LOGIN
   ========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.html");
    exit();

}


/* =========================================================
   VALIDATE LOGGED-IN USER ID
   ========================================================= */

$userID = filter_var(
    $_SESSION["user_id"],
    FILTER_VALIDATE_INT
);

if ($userID === false || $userID <= 0) {

    session_destroy();

    header("Location: login.html");
    exit();

}


/* =========================================================
   CHECK ADMIN ROLE FROM DATABASE
   ========================================================= */

$roleSQL = "SELECT role
            FROM users
            WHERE user_id = ?";

$roleStmt = $conn->prepare($roleSQL);

if (!$roleStmt) {

    http_response_code(500);
    exit("Unable to verify user role.");

}

$roleStmt->bind_param("i", $userID);

if (!$roleStmt->execute()) {

    $roleStmt->close();

    http_response_code(500);
    exit("Unable to verify user role.");

}

$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows !== 1) {

    $roleStmt->close();

    http_response_code(403);
    exit("Access denied.");

}

$user = $roleResult->fetch_assoc();

$roleStmt->close();


/* =========================================================
   ADMIN-ONLY ACCESS
   ========================================================= */

if ($user["role"] !== "admin") {

    http_response_code(403);
    exit("Access denied. Administrator privileges are required.");

}


/* =========================================================
   VALIDATE RESERVATION ID
   ========================================================= */

if (!isset($_GET["id"])) {

    http_response_code(400);
    exit("Reservation ID is missing.");

}

$reservationID = filter_var(
    $_GET["id"],
    FILTER_VALIDATE_INT
);

if ($reservationID === false || $reservationID <= 0) {

    http_response_code(400);
    exit("Invalid reservation ID.");

}


/* =========================================================
   GET RESERVATION AND LOCK THE ROW
   ========================================================= */

$sql = "SELECT reservation_id, status
        FROM reservations
        WHERE reservation_id = ?
        FOR UPDATE";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);
    exit("Unable to prepare reservation query.");

}

$stmt->bind_param("i", $reservationID);


/*
 * Start transaction before FOR UPDATE.
 */
if (!$conn->begin_transaction()) {

    $stmt->close();

    http_response_code(500);
    exit("Unable to start deletion process.");

}


try {

    if (!$stmt->execute()) {

        throw new Exception("Unable to check reservation.");
    }

    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {

        throw new Exception("Reservation not found.");
    }

    $reservation = $result->fetch_assoc();

    $stmt->close();


    /* =====================================================
       CHECK ALLOWED RESERVATION STATUS
       ===================================================== */

    $allowedStatuses = [
        "Rejected",
        "Checked-Out",
        "Cancelled"
    ];

    if (!in_array(
        $reservation["status"],
        $allowedStatuses,
        true
    )) {

        throw new Exception(
            "Only rejected, checked-out, or cancelled reservations can be deleted."
        );

    }


    /* =====================================================
       DELETE RESERVATION
       ===================================================== */

    $deleteSQL = "DELETE FROM reservations
                  WHERE reservation_id = ?
                  AND status IN (
                      'Rejected',
                      'Checked-Out',
                      'Cancelled'
                  )";

    $deleteStmt = $conn->prepare($deleteSQL);

    if (!$deleteStmt) {

        throw new Exception(
            "Unable to prepare deletion query."
        );

    }

    $deleteStmt->bind_param(
        "i",
        $reservationID
    );

    if (!$deleteStmt->execute()) {

        $deleteStmt->close();

        throw new Exception(
            "Unable to delete reservation."
        );

    }


    /* =====================================================
       MAKE SURE A RESERVATION WAS ACTUALLY DELETED
       ===================================================== */

    if ($deleteStmt->affected_rows !== 1) {

        $deleteStmt->close();

        throw new Exception(
            "Reservation was not deleted."
        );

    }

    $deleteStmt->close();


    /* =====================================================
       COMMIT DELETION
       ===================================================== */

    $conn->commit();


    /* =====================================================
       RETURN TO RESERVATION RECORDS
       ===================================================== */

    header(
        "Location: admin_rejected_reservations.php?message=deleted"
    );

    exit();


} catch (Exception $e) {

    /*
     * Roll back if anything goes wrong.
     */
    $conn->rollback();

    http_response_code(400);

    exit($e->getMessage());

}

?>