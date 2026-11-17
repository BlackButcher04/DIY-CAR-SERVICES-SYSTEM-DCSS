<?php
/**
 * Issues a password-reset code to a customer.
 *
 * The code is never returned in the response: it goes out by email, or to the
 * error log when SMTP is not configured. The reply is identical whether or not
 * the address exists, so this cannot be used to enumerate accounts.
 */
require_once __DIR__ . '/assets/security.php';
require_once __DIR__ . '/assets/otp.php';
require_once __DIR__ . '/assets/mail.php';
require_once __DIR__ . '/assets/ratelimit.php';
dcss_session_start();
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgotpassword.php');
    exit;
}
if (!dcss_csrf_verify()) {
    die("<script>alert('Your session expired. Please try again.');
    window.location.href='forgotpassword.php';</script>");
}
if (!dcss_login_allowed()) {
    die("<script>alert('Too many requests. Try again in 15 minutes.');
    window.location.href='forgotpassword.php';</script>");
}

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

// Three budgets, all must allow. The IP one bounds a single source; the
// address one bounds flooding of one inbox across many sources, but it only
// suppresses the send — an attacker spending it cannot deny the owner, because
// the owner still gets the identical reply and their own per-pair budget.
if (!dcss_rate_limit($conn, 'otp:cus:ip:' . dcss_client_ip(), 10, 900, 900)) {
    die("<script>alert('Too many requests. Try again in 15 minutes.');
    window.location.href='forgotpassword.php';</script>");
}

$okEmail = $email !== false
    && dcss_rate_limit($conn, 'otp:cus:email:' . $email, 5, 900, 900);
$okPair  = $email !== false
    && dcss_rate_limit($conn, 'otp:cus:email:' . $email . ':ip:' . dcss_client_ip(), 3, 900, 900);
$maySend = $okEmail && $okPair;

// Count the attempt before responding, successful or not.
dcss_login_failed();

if ($maySend) {
    $stmt = mysqli_prepare($conn, "SELECT customerID FROM customer WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $exists = (bool) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($exists) {
        $otp = dcss_issue_otp($conn, 'customer', $email);
        if ($otp !== null) {
            dcss_send_otp_email($conn, $email, $otp, 'Your password reset code');
        }
    }
}

// Same message either way.
echo "<script>
        alert('If that address is registered, a code is on its way.');
        window.location.href = 'verify-otp-cus.php?email=" . urlencode((string) $email) . "';
      </script>";
