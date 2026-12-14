<?php
// Step 2 of admin sign-in: proves the one-time code mailed by login_process.php.
require_once __DIR__ . '/../../app/security.php';
require_once __DIR__ . '/../../app/otp.php';
dcss_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !dcss_csrf_verify()) {
    http_response_code(403);
    die("<script>alert('Your session expired. Start again from the admin sign-in page.');
    window.location.href='login.php';</script>");
}

if (!dcss_login_allowed()) {
    die("<script>alert('Too many attempts. Try again in 15 minutes.');
    window.history.back();</script>");
}

// The password was verified before the code was sent, so the address comes from
// the session rather than the form and cannot be switched to another account.
$email = $_SESSION['admin_otp_email'] ?? '';
$otp   = $_POST['otp'] ?? '';

if ($email === '' || $otp === '') {
    die("<script>alert('Start again from the admin sign-in page.');
    window.location.href='login.php';</script>");
}

include('../../app/connection.php');

// Verified through the shared consumer, so expiry, the attempt cap and
// single-use all actually apply to this flow.
if (!dcss_consume_otp($conn, 'admin', $email, $otp, purpose: 'signin')) {
    dcss_login_failed();
    die("<script>alert('That code is invalid or has expired.');
    window.location.href='login.php';</script>");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$admin = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

if (!$admin) {
    die("<script>alert('Start again from the admin sign-in page.');
    window.location.href='login.php';</script>");
}

// The code is single use: clear it before the session is promoted.
$clear = mysqli_prepare($conn, "UPDATE admin SET otp = NULL WHERE adminID = ?");
mysqli_stmt_bind_param($clear, "i", $admin['adminID']);
mysqli_stmt_execute($clear);
mysqli_close($conn);

unset($_SESSION['admin_otp_email']);
dcss_login_reset();
dcss_session_regenerate();

$_SESSION['adminID'] = $admin['adminID'];
$_SESSION['email']   = $admin['email'];
$_SESSION['status']  = $admin['status'];
$_SESSION['lname']   = $admin['lname'];
$_SESSION['message_ok'] = "Login Successfully! Welcome, " . $admin['lname'];

echo "<script>window.location.href='../../admin/dashboard.php';</script>";
