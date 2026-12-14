<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../dashboard.php"); // POST + CSRF, or redirect back

    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }

    if (empty($_POST['id'])) {
        $_SESSION['message_error'] = "No booking was chosen.";
        echo "<script>window.location.href = '../dashboard.php';</script>";
        mysqli_close($conn);
        exit;
    }

    // Only a paid booking can be checked in. The status precondition is what
    // stops a crafted POST from skipping or rewinding the workflow.
    $bookingID = (int) $_POST['id'];
    $stmt = mysqli_prepare($conn, "UPDATE booking SET status = 'Pending Service' WHERE bookingID = ? AND status = 'Book Successful'");
    mysqli_stmt_bind_param($stmt, "i", $bookingID);
    mysqli_stmt_execute($stmt);
    $moved = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);

    $_SESSION[$moved ? 'message_ok' : 'message_error'] = $moved
        ? "Booking #$bookingID moved to Pending Service."
        : "Booking #$bookingID is not waiting for check-in. Refresh the list and try again.";

    echo "<script>window.location.href = '../dashboard.php';</script>";
    mysqli_close($conn);
?>
