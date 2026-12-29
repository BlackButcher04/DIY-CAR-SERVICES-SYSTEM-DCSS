<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    include("../../app/connection.php");

  dcss_require_post("../booking_list.php"); // POST + CSRF, or redirect back

    if (empty($_POST['id'])) {
        $_SESSION['message_error'] = "No booking was chosen.";
        echo "<script>window.location.href = '../booking_list.php';</script>";
        mysqli_close($conn);
        exit;
    }

    // A booking can only start work after it has been checked in.
    $bookingID = (int) $_POST['id'];
    $stmt = mysqli_prepare($conn, "UPDATE booking SET status = 'In Progress Service' WHERE bookingID = ? AND status = 'Pending Service'");
    mysqli_stmt_bind_param($stmt, "i", $bookingID);
    mysqli_stmt_execute($stmt);
    $moved = mysqli_stmt_affected_rows($stmt) === 1;
    require_once __DIR__ . '/../../app/audit.php';
    dcss_audit_session($conn, 'start_service', 'booking', $bookingID, $moved ? 'Success' : 'Denied');
    mysqli_stmt_close($stmt);

    $_SESSION[$moved ? 'message_ok' : 'message_error'] = $moved
        ? "Booking #$bookingID moved to In Progress Service."
        : "Booking #$bookingID is not pending. Refresh the list and try again.";

    echo "<script>window.location.href = '../booking_list.php';</script>";
    mysqli_close($conn);
?>
