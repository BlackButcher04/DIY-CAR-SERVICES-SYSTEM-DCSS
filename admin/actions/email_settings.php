<?php
/**
 * Save, clear, or test the outgoing-mail settings.
 * Passwords are write-only: an empty field keeps the stored one, and the value
 * is never rendered back or written to a log.
 */
require_once __DIR__ . '/../../app/security.php';
dcss_session_start();
require_once __DIR__ . '/../../app/ratelimit.php';
require_once __DIR__ . '/../../app/mailer.php';

if (empty($_SESSION['adminID'])) {
    die("<script>alert('Invalid Access. Please login.'); window.location.href = '../../auth/logout.php';</script>");
}

include("../../app/connection.php");
dcss_require_post("../email_settings.php");

$back   = "window.location.href = '../email_settings.php';";
$action = (string) ($_POST['action'] ?? '');

if ($action === 'clear') {
    mysqli_query($conn, "DELETE FROM mail_settings WHERE id = 1");
    $_SESSION['message_ok'] = "Saved settings cleared. Mail now falls back to the environment, then to the error log.";
    require_once __DIR__ . '/../../app/audit.php';
    dcss_audit_session($conn, 'delete', 'mail_settings', 1);
    echo "<script>$back</script>";
    exit;
}

if ($action === 'test') {
    if (!dcss_rate_limit($conn, 'mail:test:' . (int) $_SESSION['adminID'], 5, 900, 900)) {
        $_SESSION['message_error'] = "Too many test sends. Try again in 15 minutes.";
        echo "<script>$back</script>";
        exit;
    }

    $cfg = dcss_mail_settings($conn);
    if (!dcss_mail_configured($cfg)) {
        $_SESSION['message_error'] = "Save a host, username and password first, then test.";
        echo "<script>$back</script>";
        exit;
    }

    $to = (string) ($_SESSION['email'] ?? '');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['message_error'] = "Your admin account has no email address to send the test to.";
        echo "<script>$back</script>";
        exit;
    }

    $result = dcss_send_mail(
        $conn,
        $to,
        'DCSS test email',
        "This is a test from DCSS.\n\nHost: {$cfg['host']}:{$cfg['port']} ({$cfg['secure']})\nFrom: {$cfg['from_email']}\n\nIf you received this, outgoing mail works."
    );

    $_SESSION[$result['ok'] ? 'message_ok' : 'message_error'] = $result['ok']
        ? "Test email sent to $to."
        : "Test failed: " . $result['error'];

    echo "<script>$back</script>";
    exit;
}

if ($action !== 'save') {
    $_SESSION['message_error'] = "Unknown action. Nothing was saved.";
    echo "<script>$back</script>";
    exit;
}

// ------------------------------------------------------------------ save

$host      = trim((string) ($_POST['host'] ?? ''));
$port      = (int) ($_POST['port'] ?? 0);
$secure    = dcss_mail_secure((string) ($_POST['secure'] ?? 'tls'));
$username  = trim((string) ($_POST['username'] ?? ''));
$password  = (string) ($_POST['password'] ?? '');
$fromEmail = trim((string) ($_POST['from_email'] ?? $username));
$fromName  = trim((string) ($_POST['from_name'] ?? ''));

$errors = [];
if ($host === '' || strlen($host) > 190 || !preg_match('/^[A-Za-z0-9.\-\[\]:]+$/', $host)) {
    $errors[] = 'enter a valid SMTP host';
}
if ($port < 1 || $port > 65535) {
    $errors[] = 'port must be between 1 and 65535';
}
if ($username === '' || strlen($username) > 190) {
    $errors[] = 'enter the SMTP username';
}
if ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'the From address is not a valid email';
}
if (strlen($fromName) > 190) {
    $errors[] = 'the From name is too long';
}
if (strlen($password) > 190) {
    $errors[] = 'the password is too long';
}

if ($errors) {
    $_SESSION['message_error'] = "Could not save: " . implode('; ', $errors) . '.';
    echo "<script>$back</script>";
    exit;
}

if ($password === '') {
    // Keep whatever is stored; a blank field means "unchanged".
    $existing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password_enc FROM mail_settings WHERE id = 1"));
    $passwordEnc = (string) ($existing['password_enc'] ?? '');
    if ($passwordEnc === '') {
        $_SESSION['message_error'] = "Could not save: enter the SMTP password.";
        echo "<script>$back</script>";
        exit;
    }
} else {
    $passwordEnc = dcss_mail_encrypt($password);
}

$sql = "INSERT INTO mail_settings (id, host, port, secure, username, password_enc, from_email, from_name)
        VALUES (1, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            host = VALUES(host), port = VALUES(port), secure = VALUES(secure),
            username = VALUES(username), password_enc = VALUES(password_enc),
            from_email = VALUES(from_email), from_name = VALUES(from_name)";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'sisssss', $host, $port, $secure, $username, $passwordEnc, $fromEmail, $fromName);

if (!mysqli_stmt_execute($stmt)) {
    error_log('email_settings_save: ' . mysqli_stmt_error($stmt));
    $_SESSION['message_error'] = "Could not save the mail settings. Please try again.";
} else {
    $_SESSION['message_ok'] = "Mail settings saved.";
    require_once __DIR__ . '/../../app/audit.php';
    dcss_audit_session($conn, 'update', 'mail_settings', 1);
}
mysqli_stmt_close($stmt);
mysqli_close($conn);

echo "<script>$back</script>";
