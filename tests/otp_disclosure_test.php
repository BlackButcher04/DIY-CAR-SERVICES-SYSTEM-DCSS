<?php
/**
 * Verifies no endpoint leaks a one-time code in its HTTP response.
 *
 *   php tests/otp_disclosure_test.php
 *
 * A code in the response body defeats the whole OTP mechanism: anyone who can
 * reach the endpoint reads it. Codes must travel by email only.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) { echo "  PASS  $name\n"; return; }
    $failures++;
    echo "  FAIL  $name" . ($detail ? "  ($detail)" : '') . "\n";
}

/** Opens a page and returns [status, body, cookie jar]. */
function open(string $url): array
{
    $jar = tempnam(sys_get_temp_dir(), 'dcss-otp');
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $body = (string) curl_exec($ch);
    curl_close($ch);
    return [$body, $jar];
}

function postWithJar(string $url, array $data, string $jar): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $body = (string) curl_exec($ch);
    curl_close($ch);
    return $body;
}

/** Pulls a CSRF token out of a rendered form. */
function tokenFrom(string $html): string
{
    return preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $m) ? $m[1] : '';
}

/** Six digits appearing on their own is the shape of a leaked code. */
function containsCode(string $body): bool
{
    return (bool) preg_match('/\b\d{6}\b/', strip_tags($body));
}

echo "No code in any response\n";

// Password reset request, customer and admin.
foreach ([
    ['auth/otp.php', 'auth/forgot_password.php', 'user123@gmail.com'],
    ['auth/admin/otp.php', 'auth/admin/forgot_password.php', 'admin1234@gmail.com'],
] as [$endpoint, $form, $email]) {
    [$page, $jar] = open("$base/$form");
    $token = tokenFrom($page);
    check("$endpoint: request form ships a CSRF token", $token !== '');

    $body = postWithJar("$base/$endpoint", ['email' => $email, 'csrf_token' => $token], $jar);
    check("$endpoint: response leaks no six-digit code", !containsCode($body), substr(strip_tags($body), 0, 60));
    @unlink($jar);
}

// Admin sign-in step 1 (POST + the CSRF token from its form).
[$page, $jar] = open("$base/auth/admin/login.php");
$body = postWithJar("$base/auth/admin/login_process.php", [
    'email' => 'admin1234@gmail.com',
    'pass'  => 'wrong-on-purpose',
    'csrf_token' => tokenFrom($page),
], $jar);
check('auth/admin/login_process.php: response leaks no code', !containsCode($body), substr(strip_tags($body), 0, 60));
@unlink($jar);

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
