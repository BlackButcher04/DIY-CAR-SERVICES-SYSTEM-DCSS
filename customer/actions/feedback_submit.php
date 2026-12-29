<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

    dcss_require_post("../feedback.php");

    if (empty($_SESSION['customerID'])) {
        header('Location: ../../auth/login.php');
        exit;
    }

    $customerID = (int) $_SESSION['customerID'];

    $comment = trim((string) ($_POST['comment'] ?? ''));

    if ($comment === '') {
        $_SESSION['message_error'] = 'Please enter a message.';
        header('Location: ../feedback.php');
        exit;
    }

    $insert = mysqli_prepare($conn, "INSERT INTO feedback (customerID, comment) VALUES (?, ?)");
    mysqli_stmt_bind_param($insert, 'is', $customerID, $comment);

    if (mysqli_stmt_execute($insert)) {
        $_SESSION['message_ok'] = 'Thank you — your feedback has been sent.';
        require_once __DIR__ . '/../../app/audit.php';
        dcss_audit_session($conn, 'create', 'feedback', mysqli_insert_id($conn));
        mysqli_stmt_close($insert);
        mysqli_close($conn);
        header('Location: ../feedback.php');
        exit;
    }

    $_SESSION['message_error'] = 'Your feedback could not be saved. Please try again.';
    error_log("feedback_submit: " . mysqli_error($conn));
    mysqli_stmt_close($insert);
    mysqli_close($conn);
    header('Location: ../feedback.php');
    exit;
?>
