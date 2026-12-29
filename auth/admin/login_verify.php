<?php
// Step 2 of admin sign-in: proves the one-time code mailed by login_process.php.
require_once __DIR__ . '/../../app/security.php';
require_once __DIR__ . '/../../app/otp.php';
require_once __DIR__ . '/../../app/access.php';
require_once __DIR__ . '/../../app/audit.php';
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
$pendingStaff = dcss_staff_by_email($conn, $email);
if (!dcss_staff_allowed($pendingStaff)) { http_response_code(403); exit('Access denied.'); }

// Verified through the shared consumer, so expiry, the attempt cap and
// single-use all actually apply to this flow.
if (!dcss_consume_otp($conn, strtolower($pendingStaff['userType']), $email, $otp, purpose: 'signin')) {
    dcss_login_failed();
    die("<script>alert('That code is invalid or has expired.');
    window.location.href='login.php';</script>");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE userID = ? AND userType IN ('Admin','Subadmin') LIMIT 1");
$staffId = (int)$pendingStaff['userID'];
mysqli_stmt_bind_param($stmt, "i", $staffId);
mysqli_stmt_execute($stmt);
$admin = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

if (!$admin || !dcss_staff_allowed(dcss_staff_record($conn, (int)$admin['userID']))) {
    dcss_audit($conn, $admin['userType'] ?? 'Guest', isset($admin['userID']) ? (int)$admin['userID'] : null, 'login', 'staff', null, 'Denied');
    die("<script>alert('Start again from the admin sign-in page.');
    window.location.href='login.php';</script>");
}

// The code is single use: clear it before the session is promoted.
$clear = mysqli_prepare($conn, "UPDATE user SET otpCode = NULL WHERE userID = ? AND userType IN ('Admin','Subadmin')");
mysqli_stmt_bind_param($clear, "i", $admin['userID']);
mysqli_stmt_execute($clear);
dcss_audit($conn, $admin['userType'], (int)$admin['userID'], 'login', 'staff', null);
mysqli_close($conn);

unset($_SESSION['admin_otp_email']);
dcss_login_reset();
dcss_session_regenerate();

$_SESSION['adminID'] = (int) $admin['userID']; // legacy guard alias
$_SESSION['userID'] = (int) $admin['userID'];
$_SESSION['userType'] = $admin['userType'];
$_SESSION['email']   = $admin['email'];
$_SESSION['status']  = 'Admin';
$_SESSION['lname']   = $admin['lastName'];
$_SESSION['fname']   = $admin['firstName'];
$_SESSION['firstName'] = $admin['firstName'];
$_SESSION['message_ok'] = "Login Successfully! Welcome, " . $admin['firstName'];

echo "<script>window.location.href='../../admin/landing.php';</script>";
