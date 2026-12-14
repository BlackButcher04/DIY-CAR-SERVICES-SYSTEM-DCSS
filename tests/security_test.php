<?php
/**
 * Security regression checks. No framework: run it directly.
 *
 *   php tests/security_test.php
 *
 * Exits non-zero on the first failure so CI or a pre-push hook can gate on it.
 * Requires the app to be served (default http://127.0.0.1:8080); override with
 * the DCSS_BASE_URL environment variable.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;

function request(string $method, string $url, array $post = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CUSTOMREQUEST  => $method,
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
    if ($ok) {
        echo "  PASS  $name\n";
        return;
    }
    $failures++;
    echo "  FAIL  $name" . ($detail ? "  ($detail)" : '') . "\n";
}

echo "Password reset endpoint\n";

// The worst hole: a password reset that only needs an email address.
// Must be rejected without a verified session, whatever the payload.
[$status, $body] = request('POST', "$base/auth/update_password.php", [
    'email'            => 'admin1234@gmail.com',
    'new_password'     => 'pwned-by-test',
    'confirm_password' => 'pwned-by-test',
]);
check(
    'unauthenticated POST to auth/update_password.php is refused',
    !str_contains($body, 'Password changed') && !str_contains($body, 'successfully'),
    "status=$status body=" . substr(strip_tags($body), 0, 80)
);

check(
    'response never claims success',
    !preg_match('/\bpassword changed\b/i', $body),
    substr(strip_tags($body), 0, 80)
);

[$status, $body] = request('POST', "$base/auth/admin/update_password.php", [
    'email'            => 'admin1234@gmail.com',
    'new_password'     => 'pwned-by-test',
    'confirm_password' => 'pwned-by-test',
]);
check(
    'unauthenticated POST to auth/admin/update_password.php is refused',
    !str_contains($body, 'Password changed') && !str_contains($body, 'successfully'),
    "status=$status body=" . substr(strip_tags($body), 0, 80)
);

echo "\nState-changing endpoints require POST\n";

foreach ([
    'customer/actions/vehicle_delete.php?id=3',
    'admin/actions/services_delete.php?id=15',
] as $path) {
    [$status, $body] = request('GET', "$base/$path");
    check(
        "GET $path does not delete",
        !str_contains($body, 'deleted') && !str_contains($body, 'successfully deleted'),
        "status=$status"
    );
}

echo "\nRole separation\n";

// Admin-only endpoints used to accept any non-empty session. A request with no
// admin session must be refused, whatever CSRF token it carries.
foreach ([
    'admin/actions/website_preferences.php',
    'admin/actions/operations_settings.php',
    'admin/actions/payment_account.php',
] as $path) {
    [$status, $body] = request('POST', "$base/$path", ['reset' => 1]);
    check(
        "unauthenticated POST $path is refused",
        $status === 403 || str_contains($body, 'Invalid Access') || str_contains($body, '../auth/logout.php'),
        "status=$status"
    );
}

echo "\nLogin throttle\n";
// Five failures should lock the session out; a sixth attempt must be refused
// before it ever reaches the password check.
$jar = tempnam(sys_get_temp_dir(), 'dcss-cookies');
// The login form now carries a CSRF token; load it once in the same session.
$ch = curl_init("$base/auth/login.php");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR      => $jar,
    CURLOPT_COOKIEFILE     => $jar,
    CURLOPT_TIMEOUT        => 10,
]);
$loginPage = (string) curl_exec($ch);
curl_close($ch);
$loginToken = preg_match('/name="csrf_token" value="([^"]+)"/', $loginPage, $m) ? $m[1] : '';
$locked = false;
for ($i = 0; $i < 7; $i++) {
    $ch = curl_init("$base/auth/login_process.php");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'login' => 1,
            'email' => 'user123@gmail.com',
            'pass'  => 'definitely-wrong-' . $i,
            'csrf_token' => $loginToken,
        ]),
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $out = (string) curl_exec($ch);
    curl_close($ch);
    if (str_contains($out, 'Too many attempts')) {
        $locked = true;
        break;
    }
}
@unlink($jar);
check('repeated bad logins hit the throttle', $locked);

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
