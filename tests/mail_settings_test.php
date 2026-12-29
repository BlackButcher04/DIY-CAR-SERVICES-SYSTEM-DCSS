<?php
/**
 * Mail settings regressions: save from the admin page, keep the password
 * write-only, report a failing test send honestly, and clear back to the
 * environment.
 *
 *   php tests/mail_settings_test.php
 *
 * Needs the app served (default http://127.0.0.1:8080, override with
 * DCSS_BASE_URL) and the database reachable with the app's credentials.
 * Assumes no DCSS_MAIL_KEY on the server process, so the stored password takes
 * the "raw:" path and the page reports mail as not configured.
 *
 * Safety: this test briefly saves a throwaway row in `mail_settings`. If that
 * table already holds saved SMTP settings (a row with a host) the test refuses
 * to run — it will never overwrite real configuration. Any other row it finds
 * is snapshotted and put back exactly as it was when the test ends.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;
$jar = tempnam(sys_get_temp_dir(), 'dcss-mail-jar-');

require_once __DIR__ . '/../app/connection.php';

function http(string $method, string $url, array $post = []): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    if ($post) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$status, (string) $body];
}

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
    if (!$ok) {
        $failures++;
    }
}

function csrf_from(string $html): string
{
    return preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m) ? $m[1] : '';
}

// ---------------------------------------------------------------- fixtures

$adminEmail = 'mailer-admin@example.invalid';

// Safety: never overwrite SMTP settings an admin has already saved.
$existingRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT * FROM mail_settings WHERE id = 1'));
if ($existingRow && trim((string) ($existingRow['host'] ?? '')) !== '') {
    fwrite(STDERR, "  SKIP  mail_settings already holds saved SMTP settings — refusing to overwrite them.\n");
    fwrite(STDERR, "        Clear the row in Admin -> Email settings first, or run this test against a scratch database.\n");
    @unlink($jar);
    exit(0);
}
$snapshot = $existingRow ?: null;

$cleanup = static function () use ($conn, $adminEmail, $jar, $snapshot): void {
    mysqli_query($conn, "DELETE FROM user WHERE email = '$adminEmail' AND userType = 'Admin'");
    if ($snapshot !== null) {
        // Put the row back exactly as it was found.
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO mail_settings (id, host, port, secure, username, password_enc, from_email, from_name)
             VALUES (1, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE host = VALUES(host), port = VALUES(port), secure = VALUES(secure),
                 username = VALUES(username), password_enc = VALUES(password_enc),
                 from_email = VALUES(from_email), from_name = VALUES(from_name)'
        );
        $host = (string) $snapshot['host'];
        $port = (int) $snapshot['port'];
        $secure = (string) $snapshot['secure'];
        $username = (string) $snapshot['username'];
        $passwordEnc = (string) ($snapshot['password_enc'] ?? '');
        $fromEmail = (string) $snapshot['from_email'];
        $fromName = (string) $snapshot['from_name'];
        mysqli_stmt_bind_param($stmt, 'sisssss', $host, $port, $secure, $username, $passwordEnc, $fromEmail, $fromName);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } else {
        mysqli_query($conn, 'DELETE FROM mail_settings WHERE id = 1');
    }
    if (is_file($jar)) {
        @unlink($jar);
    }
};
register_shutdown_function($cleanup);

// Clean the starting state: no leftover test admin, no row for the test to trip over.
// (The snapshot above is what gets restored at the end.)
mysqli_query($conn, "DELETE FROM user WHERE email = '$adminEmail' AND userType = 'Admin'");
mysqli_query($conn, 'DELETE FROM mail_settings WHERE id = 1');

$hash = password_hash('MailerAdmin123!', PASSWORD_DEFAULT);
mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES ('Mailer', 'Admin', '$adminEmail', '" . mysqli_real_escape_string($conn, $hash) . "', '000', 'Admin')");
$adminID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO admin (userID) VALUES ($adminID)");

// ------------------------------------------------------------ admin sign in

echo "Admin sign in\n";

[, $loginPage] = http('GET', "$base/auth/admin/login.php");
$loginToken = csrf_from($loginPage);

http('POST', "$base/auth/admin/login_process.php", ['email' => $adminEmail, 'pass' => 'MailerAdmin123!', 'csrf_token' => $loginToken]);
$otpRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT otpCode AS otp FROM user WHERE userID = $adminID"));
check('a one-time code was stored as a hash', str_starts_with((string) ($otpRow['otp'] ?? ''), '$2y$'));

$otp = '424242';
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
$seed = mysqli_prepare($conn, "UPDATE user SET otpCode = ?, otpPurpose = 'signin', otpExpiresAt = DATE_ADD(NOW(), INTERVAL 5 MINUTE), otpAttempts = 0 WHERE userID = ?");
mysqli_stmt_bind_param($seed, 'si', $otpHash, $adminID);
mysqli_stmt_execute($seed);
mysqli_stmt_close($seed);

[, $body] = http('POST', "$base/auth/admin/login_verify.php", ['otp' => $otp, 'csrf_token' => $loginToken]);
check('admin signed in', str_contains($body, 'dashboard.php'));

// ------------------------------------------------------------- the page

echo "Email settings page\n";

[$status, $body] = http('GET', "$base/admin/email_settings.php");
check('the page renders', $status === 200 && str_contains($body, 'Email settings'), "http=$status");
check('unconfigured state is explained', str_contains($body, 'not configured'));
$csrf = csrf_from($body);
check('the form ships a CSRF token', $csrf !== '');

// ------------------------------------------------------------------ save

echo "Save\n";

$password = 's3cret-Pass-42';
[$status] = http('POST', "$base/admin/actions/email_settings.php", [
    'action'      => 'save',
    'host'        => '127.0.0.1',
    'port'        => '1',
    'secure'      => 'tls',
    'username'    => 'mailer-test@example.invalid',
    'password'    => $password,
    'from_email'  => 'mailer-test@example.invalid',
    'from_name'   => 'DCSS Test',
    'csrf_token'  => $csrf,
]);

$row = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT * FROM mail_settings WHERE id = 1'));
check('the settings row exists', $row !== null, "http=$status");
check('the password is stored with a marker, not bare', $row && (str_starts_with((string) $row['password_enc'], 'raw:') || str_starts_with((string) $row['password_enc'], 'enc:v1:')));
check('host and port are stored', $row && $row['host'] === '127.0.0.1' && (int) $row['port'] === 1);

[$status, $body] = http('GET', "$base/admin/email_settings.php");
check('the page reports the saved settings', str_contains($body, 'settings saved on this page'));
check('the saved password never appears in the HTML', !str_contains($body, $password));
check('the password field is write-only', str_contains($body, 'leave blank to keep it'));

// ------------------------------------------------------------- test send

echo "Test send\n";

[$status] = http('POST', "$base/admin/actions/email_settings.php", ['action' => 'test', 'csrf_token' => $csrf]);
check('the test request is accepted', $status === 200, "http=$status");

[, $body] = http('GET', "$base/admin/email_settings.php");
check('a failing send is reported, not hidden', str_contains($body, 'Test failed'), 'no failure message');

// ----------------------------------------------------------------- clear

echo "Clear\n";

http('POST', "$base/admin/actions/email_settings.php", ['action' => 'clear', 'csrf_token' => $csrf]);
$count = (int) mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) n FROM mail_settings'))['n'];
check('clear removes the saved row', $count === 0);

[, $body] = http('GET', "$base/admin/email_settings.php");
check('the page returns to the unconfigured state', str_contains($body, 'not configured'));

// ------------------------------------------------------------------ done

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
