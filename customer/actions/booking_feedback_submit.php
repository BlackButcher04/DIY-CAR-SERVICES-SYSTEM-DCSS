<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

    dcss_require_post("../previous_booking_record.php");

    if (empty($_SESSION['customerID'])) {
        header('Location: ../../auth/login.php');
        exit;
    }

    $customerID = (int) $_SESSION['customerID'];
    $bookingID = (int) ($_POST['bookingID'] ?? 0);
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim((string) ($_POST['comment'] ?? ''));

    if ($bookingID < 1 || $rating < 1 || $rating > 5 || mb_strlen($comment) < 5 || mb_strlen($comment) > 2000) {
        $_SESSION['message_error'] = 'Please choose a rating from 1 to 5 and enter a comment of 5 to 2000 characters.';
        header('Location: ../booking_feedback.php?bookingID=' . $bookingID);
        exit;
    }

    $booking_sql = "
        SELECT booking.bookingID, booking.status
        FROM booking
        INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
        WHERE booking.bookingID = ? AND Vehicle.customerID = ?
        LIMIT 1";
    $booking_stmt = mysqli_prepare($conn, $booking_sql);
    mysqli_stmt_bind_param($booking_stmt, 'ii', $bookingID, $customerID);
    mysqli_stmt_execute($booking_stmt);
    $booking = mysqli_fetch_array(mysqli_stmt_get_result($booking_stmt));
    mysqli_stmt_close($booking_stmt);

    if (!$booking) {
        $_SESSION['message_error'] = 'We could not find that booking.';
        header('Location: ../previous_booking_record.php');
        exit;
    }

    if (!in_array($booking['status'], ['Available for Pickup', 'Completed', 'Done'], true)) {
        $_SESSION['message_error'] = 'You can leave feedback once the service is complete.';
        header('Location: ../previous_booking_record.php');
        exit;
    }

    $exists_stmt = mysqli_prepare($conn, "SELECT feedbackID FROM feedback WHERE bookingID = ? AND rating IS NOT NULL LIMIT 1");
    mysqli_stmt_bind_param($exists_stmt, 'i', $bookingID);
    mysqli_stmt_execute($exists_stmt);
    $exists = mysqli_fetch_array(mysqli_stmt_get_result($exists_stmt));
    mysqli_stmt_close($exists_stmt);

    if ($exists) {
        $_SESSION['message_error'] = 'You have already submitted feedback for this booking.';
        header('Location: ../booking_feedback.php?bookingID=' . $bookingID);
        exit;
    }

    $insert = mysqli_prepare($conn, "INSERT INTO feedback (bookingID, customerID, comment, rating) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insert, 'iisi', $bookingID, $customerID, $comment, $rating);

    if (mysqli_stmt_execute($insert)) {
        require_once __DIR__ . '/../../app/audit.php';
        dcss_audit_session($conn, 'create', 'review', mysqli_insert_id($conn));
        $_SESSION['message_ok'] = 'Thank you - your feedback has been saved.';
        mysqli_stmt_close($insert);
        mysqli_close($conn);
        header('Location: ../booking_feedback.php?bookingID=' . $bookingID);
        exit;
    }

    $_SESSION['message_error'] = 'Your feedback could not be saved. Please try again.';
    error_log("booking_feedback_submit: " . mysqli_error($conn));
    mysqli_stmt_close($insert);
    mysqli_close($conn);
    header('Location: ../booking_feedback.php?bookingID=' . $bookingID);
    exit;
?>
