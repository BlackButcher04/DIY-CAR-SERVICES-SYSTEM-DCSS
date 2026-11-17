<?php
/**
 * Verifies the server-side limits and that the admin 2FA step enforces expiry.
 *
 *   php tests/otp_throttle_test.php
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

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../assets/ratelimit.php';
require_once __DIR__ . '/../assets/otp.php';

echo "Rate limiter\n";

$bucket = 'test:rl:' . bin2hex(random_bytes(4));
mysqli_query($conn, "DELETE FROM otp_throttle WHERE bucket LIKE 'test:%'");

$allowed = 0;
for ($i = 0; $i < 6; $i++) {
    if (dcss_rate_limit($conn, $bucket, 3, 900, 900)) { $allowed++; }
}
check('allows 3 then refuses', $allowed === 3, "allowed=$allowed");

// A cleared cookie jar is irrelevant: the bucket is server-side.
check('still refuses on a fresh request', !dcss_rate_limit($conn, $bucket, 3, 900, 900));

mysqli_query($conn, "DELETE FROM otp_throttle WHERE bucket LIKE 'test:%'");

echo "\nAdmin 2FA enforces expiry\n";

$email = 'admin1234@gmail.com';
mysqli_query($conn, "UPDATE admin SET otp = NULL, otp_expires_at = NULL, otp_attempts = 0 WHERE email = '$email'");

$code = dcss_issue_otp($conn, 'admin', $email);
mysqli_query($conn, "UPDATE admin SET otp_expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email = '$email'");
check('an expired admin code is refused by the consumer', !dcss_consume_otp($conn, 'admin', $email, $code));

$code = dcss_issue_otp($conn, 'admin', $email);
check('a fresh admin code is accepted', dcss_consume_otp($conn, 'admin', $email, $code));

echo "\nRe-issuing does not reset the attempt budget\n";

$code = dcss_issue_otp($conn, 'admin', $email);
for ($i = 0; $i < 5; $i++) { dcss_consume_otp($conn, 'admin', $email, '000000'); }
$code = dcss_issue_otp($conn, 'admin', $email); // must not clear the burn
check('a re-issued code still hits the cap', !dcss_consume_otp($conn, 'admin', $email, $code));

mysqli_query($conn, "UPDATE admin SET otp = NULL, otp_expires_at = NULL, otp_attempts = 0 WHERE email = '$email'");

echo "\nA lapsed window restores the budget\n";

$code = dcss_issue_otp($conn, 'admin', $email);
for ($i = 0; $i < 5; $i++) { dcss_consume_otp($conn, 'admin', $email, '000000'); }
check('capped after five wrong guesses', !dcss_consume_otp($conn, 'admin', $email, $code));

// Age the code past its window, as if the user came back tomorrow.
mysqli_query($conn, "UPDATE admin SET otp_expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email = '$email'");
dcss_consume_otp($conn, 'admin', $email, $code); // one expired attempt

$fresh = dcss_issue_otp($conn, 'admin', $email);
check('after expiry the budget resets', dcss_consume_otp($conn, 'admin', $email, $fresh));

mysqli_query($conn, "UPDATE admin SET otp = NULL, otp_expires_at = NULL, otp_attempts = 0 WHERE email = '$email'");

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
