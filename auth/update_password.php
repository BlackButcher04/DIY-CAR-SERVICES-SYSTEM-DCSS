<?php
/**
 * Completes a customer password reset.
 *
 * The account is taken from the session set by change_password.php after a valid
 * OTP — never from the submitted form — so this endpoint cannot be pointed at
 * somebody else's address.
 */
require_once __DIR__ . '/../app/security.php';
dcss_session_start();
include "../app/connection.php";

$fail = fn(string $msg) => die('<script>alert(' . json_encode($msg) . ');'
    . 'window.location.href="login.php";</script>');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $fail('Invalid request.');
}
if (!dcss_csrf_verify()) {
    $fail('Your session expired. Please start again.');
}
if (empty($_SESSION['reset_email'])) {
    $fail('Verify your email before setting a password.');
}

$email            = $_SESSION['reset_email'];
$new_password     = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($new_password !== $confirm_password) {
    die('<script>alert("Passwords do not match.");window.history.back();</script>');
}
if (strlen($new_password) < 8) {
    die('<script>alert("Use at least 8 characters.");window.history.back();</script>');
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);
$stmt   = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE email = ? AND userType = 'Customer'");
mysqli_stmt_bind_param($stmt, "ss", $hashed, $email);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// One reset per verification.
unset($_SESSION['reset_email']);

if ($ok) {
    $fail('Password changed. Please sign in.');  // $fail redirects to login.php
}
$fail('Could not change the password. Please try again.');
