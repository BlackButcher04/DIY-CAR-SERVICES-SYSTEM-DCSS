<?php
/**
 * Completes an admin password reset.
 *
 * The account comes from the session set by change_password.php after a
 * valid OTP, never from the submitted form.
 */
require_once __DIR__ . '/../../app/security.php';
dcss_session_start();
include "../../app/connection.php";
require_once __DIR__ . '/../../app/access.php';

$fail = fn(string $msg) => die('<script>alert(' . json_encode($msg) . ');'
    . 'window.location.href="login.php";</script>');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $fail('Invalid request.');
}
if (!dcss_csrf_verify()) {
    $fail('Your session expired. Please start again.');
}
if (empty($_SESSION['admin_reset_email'])) {
    $fail('Verify your email before setting a password.');
}

$email            = $_SESSION['admin_reset_email'];
$resetStaff = dcss_staff_by_email($conn, $email);
if (!dcss_staff_allowed($resetStaff)) { unset($_SESSION['admin_reset_email']); http_response_code(403); exit('Access denied.'); }
$new_password     = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($new_password !== $confirm_password) {
    die('<script>alert("Passwords do not match.");window.history.back();</script>');
}
if (strlen($new_password) < 8) {
    die('<script>alert("Use at least 8 characters.");window.history.back();</script>');
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);
$stmt   = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE userID = ? AND userType IN ('Admin','Subadmin')");
$resetId = (int)$resetStaff['userID'];
mysqli_stmt_bind_param($stmt, "si", $hashed, $resetId);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

unset($_SESSION['admin_reset_email']);

if ($ok) {
    $fail('Password changed. Please sign in.');
}
$fail('Could not change the password. Please try again.');
