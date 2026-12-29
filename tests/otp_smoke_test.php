<?php
/**
 * Verifies every OTP-issuing and OTP-consuming endpoint actually boots:
 * the helpers must be loaded, not just called.
 *
 *   php tests/otp_smoke_test.php
 *
 * This catches the class of bug where a page calls dcss_* but never includes
 * app/otp.php — a fatal error invisible to `php -l`.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;

function post(string $url, array $data): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $body   = (string) curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$status, $body];
}

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) { echo "  PASS  $name\n"; return; }
    $failures++;
    echo "  FAIL  $name" . ($detail ? "  ($detail)" : '') . "\n";
}

/** A fatal from an undefined function always names it like this. */
function looksLikeFatal(string $body): string
{
    foreach ([
        'Call to undefined function',
        'Fatal error',
        'Uncaught Error',
    ] as $needle) {
        if (stripos($body, $needle) !== false) {
            return $needle;
        }
    }
    return '';
}

echo "OTP endpoints boot\n";

[$status, $body] = post("$base/auth/admin/otp.php", ['email' => 'admin1234@gmail.com']);
check(
    'auth/admin/otp.php runs without a fatal',
    looksLikeFatal($body) === '',
    "status=$status " . looksLikeFatal($body)
);

[$status, $body] = post("$base/auth/otp.php", ['email' => 'user123@gmail.com']);
check(
    'auth/otp.php runs without a fatal',
    looksLikeFatal($body) === '',
    "status=$status " . looksLikeFatal($body)
);

[$status, $body] = post("$base/auth/admin/login_process.php", [
    'email' => 'admin1234@gmail.com',
    'pass'  => 'wrong-on-purpose',
]);
check(
    'auth/admin/login_process.php runs without a fatal',
    looksLikeFatal($body) === '',
    "status=$status " . looksLikeFatal($body)
);

[$status, $body] = post("$base/auth/change_password.php", [
    'email' => 'user123@gmail.com',
    'otp'   => '000000',
]);
check(
    'auth/change_password.php runs without a fatal',
    looksLikeFatal($body) === '',
    "status=$status " . looksLikeFatal($body)
);

[$status, $body] = post("$base/auth/admin/change_password.php", [
    'email' => 'admin1234@gmail.com',
    'otp'   => '000000',
]);
check(
    'auth/admin/change_password.php runs without a fatal',
    looksLikeFatal($body) === '',
    "status=$status " . looksLikeFatal($body)
);

echo "\nOTP lifecycle\n";

// Runs in-process against the real helper, using the same database.
require_once __DIR__ . '/../app/connection.php';
require_once __DIR__ . '/../app/otp.php';

$email = 'user123@gmail.com';
$cleanup = function () use ($conn, $email) {
    mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0 WHERE email = '$email' AND userType = 'Customer'");
};

$cleanup();
$code = dcss_issue_otp($conn, 'customer', $email);
check('a code is issued', $code !== null && strlen($code) === 6);

check('a wrong code is rejected', !dcss_consume_otp($conn, 'customer', $email, '000000'));

$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT otpAttempts FROM user WHERE email = '$email' AND userType = 'Customer'"));
check('a wrong code burns an attempt', (int) $row['otpAttempts'] === 1);

check('the right code is accepted', dcss_consume_otp($conn, 'customer', $email, $code));

$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT otpCode AS otp FROM user WHERE email = '$email' AND userType = 'Customer'"));
check('the code is single use', $row['otp'] === null);

check('replaying it fails', !dcss_consume_otp($conn, 'customer', $email, $code));

$code = dcss_issue_otp($conn, 'customer', $email);
mysqli_query($conn, "UPDATE user SET otpExpiresAt = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email = '$email' AND userType = 'Customer'");
check('an expired code is rejected', !dcss_consume_otp($conn, 'customer', $email, $code));

$code = dcss_issue_otp($conn, 'customer', $email);
mysqli_query($conn, "UPDATE user SET otpAttempts = 5 WHERE email = '$email' AND userType = 'Customer'");
check('the attempt cap is enforced', !dcss_consume_otp($conn, 'customer', $email, $code));

$cleanup();

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
