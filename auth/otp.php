<?php
/**
 * Issues a password-reset code to a customer.
 *
 * The code is never returned in the response: it goes out by email, or to the
 * error log when SMTP is not configured. The reply is identical whether or not
 * the address exists, so this cannot be used to enumerate accounts.
 */
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/otp.php';
require_once __DIR__ . '/../app/mail.php';
require_once __DIR__ . '/../app/ratelimit.php';
dcss_session_start();
include "../app/connection.php";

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
// (see dcss_otp_live below): that caps one inbox at one message per code
// window, and whoever is asking while a code is live can already use it, so
// nothing is denied. Gating a resend on a shared address counter is what let a
// stranger suppress the owner's email.
if (!dcss_rate_limit($conn, 'otp:cus:ip:' . dcss_client_ip(), 10, 900, 900)) {
    die("<script>alert('Too many requests. Try again in 15 minutes.');
    window.location.href='forgot_password.php';</script>");
}

$maySend = $email !== false
    && dcss_rate_limit($conn, 'otp:cus:email:' . $email . ':ip:' . dcss_client_ip(), 3, 900, 900);

// Count the attempt before responding, successful or not.
dcss_login_failed();

if ($maySend) {
    $stmt = mysqli_prepare($conn, "SELECT userID FROM user WHERE email = ? AND userType = 'Customer' LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $exists = (bool) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // One message per live code: a resend would only duplicate the same inbox
    // volume, and the requester can already use the code they hold.
    if ($exists && !dcss_otp_live($conn, 'customer', $email, 'reset')) {
        $otp = dcss_issue_otp($conn, 'customer', $email, purpose: 'reset');
        if ($otp !== null) {
            dcss_send_otp_email($conn, $email, $otp, 'Your password reset code');
        }
    }
}

// Same message either way.
echo "<script>
        alert('If that address is registered, a code is on its way.');
        window.location.href = 'verify_otp.php?email=" . urlencode((string) $email) . "';
      </script>";
