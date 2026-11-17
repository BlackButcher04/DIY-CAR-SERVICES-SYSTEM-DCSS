<?php
// Step 2 of admin sign-in: proves the one-time code mailed by send-otp-admin-auth.php.
require_once __DIR__ . '/assets/security.php';
dcss_session_start();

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
    window.location.href='login-admin.php';</script>");
}

include('connection.php');

$stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE email = ? AND otp = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $email, $otp);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) !== 1) {
    dcss_login_failed();
    die("<script>alert('Login Unsuccessful. Please try again later.');
    window.location.href='login-admin.php';</script>");
}

$admin = mysqli_fetch_array($result);

// The code is single-use: clear it before the session is promoted.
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

echo "<script>window.location.href='admin/dashboard_admin.php';</script>";
