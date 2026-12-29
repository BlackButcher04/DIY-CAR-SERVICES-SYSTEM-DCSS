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

require_once __DIR__ . '/../app/connection.php';
require_once __DIR__ . '/../app/ratelimit.php';
require_once __DIR__ . '/../app/otp.php';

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

// Use the admin account that actually exists — the address can be changed in
// Account settings, and this test updates the row by email.
$adminRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT u.email FROM user u INNER JOIN admin a ON a.userID = u.userID ORDER BY u.userID LIMIT 1'));
$email = (string) ($adminRow['email'] ?? '');
if ($email === '') {
    fwrite(STDERR, "No admin row to run the OTP lifecycle against.\n");
    exit(1);
}
mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0 WHERE email = '$email' AND userType = 'Admin'");

$code = dcss_issue_otp($conn, 'admin', $email);
mysqli_query($conn, "UPDATE user SET otpExpiresAt = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email = '$email' AND userType = 'Admin'");
check('an expired admin code is refused by the consumer', !dcss_consume_otp($conn, 'admin', $email, $code));

$code = dcss_issue_otp($conn, 'admin', $email);
check('a fresh admin code is accepted', dcss_consume_otp($conn, 'admin', $email, $code));

echo "\nRe-issuing does not reset the attempt budget\n";

$code = dcss_issue_otp($conn, 'admin', $email);
for ($i = 0; $i < 5; $i++) { dcss_consume_otp($conn, 'admin', $email, '000000'); }
$code = dcss_issue_otp($conn, 'admin', $email); // must not clear the burn
check('a re-issued code still hits the cap', !dcss_consume_otp($conn, 'admin', $email, $code));

mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0 WHERE email = '$email' AND userType = 'Admin'");

echo "\nA lapsed window restores the budget\n";

$code = dcss_issue_otp($conn, 'admin', $email);
for ($i = 0; $i < 5; $i++) { dcss_consume_otp($conn, 'admin', $email, '000000'); }
check('capped after five wrong guesses', !dcss_consume_otp($conn, 'admin', $email, $code));

// Age the code past its window, as if the user came back tomorrow.
mysqli_query($conn, "UPDATE user SET otpExpiresAt = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email = '$email' AND userType = 'Admin'");
dcss_consume_otp($conn, 'admin', $email, $code); // one expired attempt

$fresh = dcss_issue_otp($conn, 'admin', $email);
check('after expiry the budget resets', dcss_consume_otp($conn, 'admin', $email, $fresh));

mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0 WHERE email = '$email' AND userType = 'Admin'");

echo "\nCooldown expiry does not re-lock\n";

// A user who served their lockout and comes back must be let through. Deriving
// the lockout from the pre-roll count used to lock them again immediately.
$b2 = 'test:cooldown:' . bin2hex(random_bytes(4));
mysqli_query($conn, "DELETE FROM otp_throttle WHERE bucket = '$b2'");
for ($i = 0; $i < 4; $i++) { dcss_rate_limit($conn, $b2, 3, 900, 900); } // now locked
check('locked after exceeding the budget', !dcss_rate_limit($conn, $b2, 3, 900, 900));

// Rewind the window so both the window and the lockout have expired.
mysqli_query($conn, "UPDATE otp_throttle
                        SET window_start = DATE_SUB(NOW(), INTERVAL 1 DAY),
                            locked_until = DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                      WHERE bucket = '$b2'");
check('allowed again once the cooldown lapses', dcss_rate_limit($conn, $b2, 3, 900, 900));

mysqli_query($conn, "DELETE FROM otp_throttle WHERE bucket = '$b2'");

echo "\nOne message per live code\n";

// A live code suppresses resends, capping inbox volume without denying anyone:
// whoever asks during that window can already use the code they hold.
$email2 = 'user123@gmail.com';
mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0 WHERE email = '$email2' AND userType = 'Customer'");

check('no live code before issuing', !dcss_otp_live($conn, 'customer', $email2));
$code2 = dcss_issue_otp($conn, 'customer', $email2);
check('a live code after issuing', dcss_otp_live($conn, 'customer', $email2));
check('the live code still verifies', dcss_consume_otp($conn, 'customer', $email2, $code2));
check('no live code once consumed', !dcss_otp_live($conn, 'customer', $email2));

$code2 = dcss_issue_otp($conn, 'customer', $email2);
mysqli_query($conn, "UPDATE user SET otpExpiresAt = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE email = '$email2' AND userType = 'Customer'");
check('an expired code no longer counts as live', !dcss_otp_live($conn, 'customer', $email2));

mysqli_query($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0 WHERE email = '$email2' AND userType = 'Customer'");

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
