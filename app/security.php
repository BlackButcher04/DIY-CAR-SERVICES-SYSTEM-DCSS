<?php
require_once __DIR__ . '/env.php'; // loads a project-root .env, if present

/**
 * Shared security helpers: session bootstrap, CSRF tokens, upload validation,
 * and a small login throttle.
 *
 * Include this before anything that touches $_SESSION.
 */

/** Start the session with hardened cookie settings, once. */
function dcss_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/** Call immediately after a successful login. Rotates the ID, keeps the data. */
function dcss_session_regenerate(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/** Current CSRF token for this session, created on first use. */
function dcss_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for a form. Echo inside <form>. */
function dcss_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(dcss_csrf_token(), ENT_QUOTES) . '">';
}

/** True when the submitted token matches the session token. */
function dcss_csrf_verify(?string $token = null): bool
{
    $token ??= $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Reject the request unless it is a POST carrying a valid CSRF token.
 * Every state-changing endpoint starts with this.
 */
function dcss_require_post(string $onFail = '../auth/logout.php'): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !dcss_csrf_verify()) {
        http_response_code(403);
        die('<script>alert("Invalid or expired request. Please try again.");'
            . 'window.location.href=' . json_encode($onFail) . ';</script>');
    }
}

/**
 * Validate and store an uploaded image.
 *
 * Returns the stored path relative to the site root (e.g. "../images/ab12….jpg")
 * or null when there was no file. Dies on an invalid file.
 *
 * The stored name is generated, never derived from the client filename, and the
 * extension follows the detected image type rather than what was submitted.
 *
 * ponytail: images/ must stay non-executable. .htaccess covers Apache; on nginx
 * add `location /images { location ~ \.php$ { deny all; } }`.
 */
function dcss_save_upload(array $file, string $relDir = '../images/')
{
    $maxBytes = 5_000_000;
    $allowed  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    // A partial upload is a failed upload, never a silent success.
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        die('<script>alert("The upload failed. Please try again.");window.history.back();</script>');
    }
    if ($file['size'] > $maxBytes) {
        die('<script>alert("Images must be 5MB or smaller.");window.history.back();</script>');
    }

    // getimagesize parses the file itself, so a PHP payload renamed .jpg fails here.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowed[$info[2]])) {
        die('<script>alert("Upload a JPG, PNG or WebP image.");window.history.back();</script>');
    }

    $ext      = $allowed[$info[2]];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $dir      = rtrim($relDir, '/') . '/';

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        die('<script>alert("Could not store the image.");window.history.back();</script>');
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        die('<script>alert("Could not store the image.");window.history.back();</script>');
    }
    return $dir . $filename;
}

/**
 * Login throttle kept in the session: 5 failures, then a 15 minute cooldown.
 * Returns true when the caller may try again.
 */
function dcss_login_allowed(int $maxAttempts = 5, int $cooldownSeconds = 900): bool
{
    $now = time();
    $lock = $_SESSION['login_locked_until'] ?? 0;
    if ($lock > $now) {
        return false;
    }
    if ($lock) { // cooldown elapsed, start a clean window
        unset($_SESSION['login_locked_until'], $_SESSION['login_attempts']);
    }
    return ($_SESSION['login_attempts'] ?? 0) < $maxAttempts;
}

/** Record a failed attempt, locking the session out once the limit is hit. */
function dcss_login_failed(int $maxAttempts = 5, int $cooldownSeconds = 900): void
{
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= $maxAttempts) {
        $_SESSION['login_locked_until'] = time() + $cooldownSeconds;
    }
}

/** Clear the throttle after a successful login. */
function dcss_login_reset(): void
{
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
}
