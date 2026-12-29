<?php
/**
 * Issues a password-reset code to an admin.
 *
 * Same rules as ../otp.php: POST + CSRF, throttled, the code goes out by email
 * (never in the response), and the reply does not reveal whether the address
 * exists.
 */
require_once __DIR__ . '/../../app/security.php';
require_once __DIR__ . '/../../app/otp.php';
require_once __DIR__ . '/../../app/mail.php';
require_once __DIR__ . '/../../app/ratelimit.php';
dcss_session_start();
include "../../app/connection.php";
require_once __DIR__ . '/../../app/access.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}
if (!dcss_csrf_verify()) {
    die("<script>alert('Your session expired. Please try again.');
    window.location.href='forgot_password.php';</script>");
}
if (!dcss_login_allowed()) {
    die("<script>alert('Too many requests. Try again in 15 minutes.');
    window.location.href='forgot_password.php';</script>");
}

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

// Two independent limits, neither of which can deny the owner:
//
//   ip   bounds how many requests one host may make
//   pair bounds how many sends one (address, caller) may trigger
//
// The address-wide cap is handled by not resending while a live code exists
// (see dcss_otp_live below). Gating a resend on a shared address counter is
// what let a stranger suppress the owner's email.
if (!dcss_rate_limit($conn, 'otp:adm:ip:' . dcss_client_ip(), 10, 900, 900)) {
    die("<script>alert('Too many requests. Try again in 15 minutes.');
    window.location.href='forgot_password.php';</script>");
}

$maySend = $email !== false
    && dcss_rate_limit($conn, 'otp:adm:email:' . $email . ':ip:' . dcss_client_ip(), 3, 900, 900);

dcss_login_failed();

if ($maySend) {
    $stmt = mysqli_prepare($conn, "SELECT userID FROM user WHERE email = ? AND userType IN ('Admin','Subadmin') LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $staff = dcss_staff_by_email($conn, $email);
    $exists = dcss_staff_allowed($staff);

    // One message per live code, so an inbox cannot be flooded.
    if ($exists && !dcss_otp_live($conn, strtolower($staff['userType']), $email, 'reset')) {
        $otp = dcss_issue_otp($conn, strtolower($staff['userType']), $email, purpose: 'reset');
        if ($otp !== null) {
            dcss_send_otp_email($conn, $email, $otp, 'Your admin password reset code');
        }
    }
}

echo "<script>
        alert('If that address is registered, a code is on its way.');
        window.location.href = 'verify_otp.php?email=" . urlencode((string) $email) . "';
      </script>";
