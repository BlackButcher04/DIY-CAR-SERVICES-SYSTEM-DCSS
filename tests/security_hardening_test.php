<?php
/**
 * Security-hardening regressions, no framework: run it directly.
 *
 *   php tests/security_hardening_test.php
 *
 * Requires the app served (DCSS_BASE_URL, default http://127.0.0.1:8080) and the
 * database reachable with the app's credentials. Creates and removes one
 * throwaway admin and customer.
 *
 * Covers: CSRF on every POST (login, admin sign-in, contact form, booking
 * steps), hashed + purpose-bound OTPs, safe upload path, bound report dates,
 * and HTTP access denied to code folders.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$root = dirname(__DIR__);
$failures = 0;
$jar = tempnam(sys_get_temp_dir(), 'dcss-hardening-');

require_once __DIR__ . '/../app/connection.php';
require_once __DIR__ . '/../app/otp.php';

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

function admin_otp_row(mysqli $conn, string $email): array
{
    $stmt = mysqli_prepare($conn, 'SELECT otpCode AS otp, otpPurpose AS otp_purpose, otpAttempts AS otp_attempts FROM user WHERE email = ? AND userType = \'Admin\' LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);
    return $row;
}

// ---------------------------------------------------------------- fixtures

$adminEmail = 'hardening-sec@example.invalid';
$custEmail  = 'hardening-cust@example.invalid';
$realAdmin  = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT u.email FROM user u INNER JOIN admin a ON a.userID = u.userID ORDER BY u.userID LIMIT 1'));
$realAdminEmail = (string) ($realAdmin['email'] ?? '');

$cleanup = static function () use ($conn, $adminEmail, $custEmail, $jar, $realAdminEmail): void {
    mysqli_query($conn, "DELETE FROM user WHERE email = '$adminEmail' AND userType = 'Admin'");
    $c = mysqli_fetch_assoc(mysqli_query($conn, "SELECT userID FROM user WHERE email = '$custEmail' AND userType = 'Customer'"));
    if ($c) {
        mysqli_query($conn, 'DELETE FROM user WHERE userID = ' . (int) $c['userID']);
    }
    if ($realAdminEmail !== '') {
        $e = mysqli_real_escape_string($conn, $realAdminEmail);
        mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0, otpPurpose = NULL WHERE email = '$e' AND userType = 'Admin'");
    }
    if (is_file($jar)) {
        @unlink($jar);
    }
};
register_shutdown_function($cleanup);
$cleanup();

$hash = password_hash('SecAdmin123!', PASSWORD_DEFAULT);
mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES ('Sec', 'Admin', '$adminEmail', '" . mysqli_real_escape_string($conn, $hash) . "', '000', 'Admin')");
$adminID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO admin (userID) VALUES ($adminID)");

$custHash = password_hash('SecCust123!', PASSWORD_DEFAULT);
mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES ('Sec', 'Customer', '$custEmail', '" . mysqli_real_escape_string($conn, $custHash) . "', '000', 'Customer')");
$custID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO customer (userID) VALUES ($custID)");

// ------------------------------------------------------------------- CSRF

echo "CSRF is required on every POST\n";

[$status, $body] = http('POST', "$base/auth/login_process.php", ['login' => 1, 'email' => 'user123@gmail.com', 'pass' => 'whatever']);
check('customer login without a CSRF token is refused', $status === 403 && !str_contains($body, 'Login Successfully'), "http=$status");

[$status, $body] = http('POST', "$base/auth/signup_process.php", ['signup' => 1, 'firstName' => 'X', 'lastName' => 'Y', 'email' => 'x@example.invalid', 'phone' => '000', 'pass' => 'Abcdef12', 'cfpass' => 'Abcdef12']);
check('signup without a CSRF token is refused', $status === 403, "http=$status");

[$status, $body] = http('POST', "$base/auth/admin/login_process.php", ['email' => $adminEmail, 'pass' => 'SecAdmin123!']);
check('admin sign-in step 1 without a CSRF token is refused', $status === 403, "http=$status");

$feedbackBefore = (int) mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) n FROM feedback'))['n'];
[$status] = http('POST', "$base/feedback.php", ['send' => 1, 'comment' => 'x']);
$feedbackAfter = (int) mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) n FROM feedback'))['n'];
check('contact form without a CSRF token is refused and writes nothing', $status === 403 && $feedbackBefore === $feedbackAfter, "http=$status");

// Customer session: log in through the real form with its token, then try a
// booking step without one.
[, $page] = http('GET', "$base/auth/login.php");
$token = csrf_from($page);
check('customer login form ships a CSRF token', $token !== '');
[, $body] = http('POST', "$base/auth/login_process.php", ['login' => 1, 'email' => $custEmail, 'pass' => 'SecCust123!', 'csrf_token' => $token]);
check('customer signed in with a valid token', str_contains($body, 'customer/home.php'));

[$status, $body] = http('POST', "$base/customer/booking_type.php", ['id' => '1']);
check('booking step without a CSRF token is refused', $status === 403, "http=$status");
[, $body] = http('POST', "$base/customer/booking_type.php", ['id' => '1', 'csrf_token' => $token]);
check('booking step with a valid token passes the CSRF gate', !str_contains($body, 'Your session expired'), substr(strip_tags($body), 0, 60));

// --------------------------------------------------- OTP hashing + purpose

echo "\nOTP codes are hashed at rest and bound to one purpose\n";

$code = dcss_issue_otp($conn, 'admin', $realAdminEmail, purpose: 'signin');
$row = admin_otp_row($conn, $realAdminEmail);
check('the stored value is a hash, not the six digits', $code !== null && ($row['otp'] ?? '') !== $code && str_starts_with((string) ($row['otp'] ?? ''), '$2y$'));
check('the purpose is recorded', ($row['otp_purpose'] ?? '') === 'signin');

check('a reset consumer cannot spend a sign-in code', !dcss_consume_otp($conn, 'admin', $realAdminEmail, (string) $code, purpose: 'reset'));
check('the right purpose accepts the code', dcss_consume_otp($conn, 'admin', $realAdminEmail, (string) $code, purpose: 'signin'));

$code = dcss_issue_otp($conn, 'admin', $realAdminEmail, purpose: 'reset');
check('a sign-in consumer cannot spend a reset code', !dcss_consume_otp($conn, 'admin', $realAdminEmail, (string) $code, purpose: 'signin'));
check('the reset purpose accepts the code', dcss_consume_otp($conn, 'admin', $realAdminEmail, (string) $code, purpose: 'reset'));

// Over HTTP: a code marked "reset" must not complete admin sign-in step 2.
echo "\nPurpose is enforced on the sign-in endpoint\n";

[, $page] = http('GET', "$base/auth/admin/login.php");
$adminToken = csrf_from($page);
[, $body] = http('POST', "$base/auth/admin/login_process.php", ['email' => $adminEmail, 'pass' => 'SecAdmin123!', 'csrf_token' => $adminToken]);
check('step one accepted the password', str_contains($body, 'receive_otp.php'), substr(strip_tags($body), 0, 80));

$known = '424242';
$stmt = mysqli_prepare($conn, "UPDATE user SET otpCode = ?, otpPurpose = 'reset', otpExpiresAt = DATE_ADD(NOW(), INTERVAL 5 MINUTE), otpAttempts = 0 WHERE userID = ?");
$kh = password_hash($known, PASSWORD_DEFAULT);
mysqli_stmt_bind_param($stmt, 'si', $kh, $adminID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

[, $body] = http('POST', "$base/auth/admin/login_verify.php", ['otp' => $known, 'csrf_token' => $adminToken]);
check('a reset-purpose code is refused at sign-in', !str_contains($body, 'dashboard.php'), substr(strip_tags($body), 0, 80));

$stmt = mysqli_prepare($conn, "UPDATE user SET otpCode = ?, otpPurpose = 'signin', otpExpiresAt = DATE_ADD(NOW(), INTERVAL 5 MINUTE), otpAttempts = 0 WHERE userID = ?");
mysqli_stmt_bind_param($stmt, 'si', $kh, $adminID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

[$status, $body] = http('POST', "$base/auth/admin/login_verify.php", ['otp' => $known, 'csrf_token' => $adminToken]);
check('the sign-in-purpose code completes sign-in', str_contains($body, 'dashboard.php'), "http=$status");

// ------------------------------------------------ uploads, queries, exposure

echo "\nCode paths\n";

$prefs = file_get_contents("$root/admin/actions/website_preferences.php");
check('brand uploads go through dcss_save_upload()', str_contains($prefs, 'dcss_save_upload('));
check('no raw move_uploaded_file in the brand handler', !str_contains($prefs, 'move_uploaded_file'));

$past = file_get_contents("$root/admin/past_booking_list.php");
check('past-bookings date filter is bound', str_contains($past, 'BETWEEN ? AND ?') && !str_contains($past, "BETWEEN '\$firstdate'"));
$report = file_get_contents("$root/admin/done_report.php");
check('report date range is bound', str_contains($report, 'BETWEEN ? AND ?') && !str_contains($report, "BETWEEN '\$fromDate'"));
check('report date input is format-checked', str_contains($report, "preg_match('/^\\d{4}-\\d{2}-\\d{2}$/'"));

foreach ([
    'auth/login_process.php', 'auth/signup_process.php', 'auth/admin/login_process.php',
    'auth/admin/login_verify.php', 'auth/change_password.php', 'auth/admin/change_password.php',
    'feedback.php', 'customer/booking_type.php', 'customer/booking_schedule.php',
    'customer/booking_summary.php', 'admin/past_booking_list.php',
] as $file) {
    $src = file_get_contents("$root/$file");
    check("CSRF enforced in $file", str_contains($src, 'dcss_csrf_verify') || str_contains($src, 'dcss_require_post'));
}

echo "\nHTTP exposure\n";
foreach (['app', 'tests', 'database', 'vendor', 'admin/tcpdf'] as $dir) {
    $file = "$root/$dir/.htaccess";
    check("$dir/.htaccess denies access", is_file($file) && str_contains((string) file_get_contents($file), 'Require all denied'));
}

echo "\nReport with a malformed date range\n";
[$status, $body] = http('GET', "$base/admin/done_report.php?date1=" . urlencode("2024-01-01' OR '1'='1") . '&date2=x');
check('the report still renders a PDF without leaking SQL errors', $status === 200 && str_starts_with(ltrim($body), '%PDF') && !str_contains($body, 'Fatal error'), "http=$status");

// ------------------------------------------------------------------ done

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
