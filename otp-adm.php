<?php
/**
 * Issues a password-reset code to an admin.
 *
 * Same rules as otp-cus.php: POST + CSRF, throttled, the code goes out by email
 * (never in the response), and the reply does not reveal whether the address
 * exists.
 */
require_once __DIR__ . '/assets/security.php';
require_once __DIR__ . '/assets/otp.php';
require_once __DIR__ . '/assets/mail.php';
dcss_session_start();
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgotpassword-admin.php');
    exit;
}
if (!dcss_csrf_verify()) {
    die("<script>alert('Your session expired. Please try again.');
    window.location.href='forgotpassword-admin.php';</script>");
}
if (!dcss_login_allowed()) {
    die("<script>alert('Too many requests. Try again in 15 minutes.');
    window.location.href='forgotpassword-admin.php';</script>");
}

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

dcss_login_failed();

if ($email !== false) {
    $stmt = mysqli_prepare($conn, "SELECT adminID FROM admin WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $exists = (bool) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($exists) {
        $otp = dcss_issue_otp($conn, 'admin', $email);
        if ($otp !== null) {
            dcss_send_otp_email($conn, $email, $otp, 'Your admin password reset code');
        }
    }
}

echo "<script>
        alert('If that address is registered, a code is on its way.');
        window.location.href = 'verify-otp-adm.php?email=" . urlencode((string) $email) . "';
      </script>";
