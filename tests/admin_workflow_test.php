<?php
/**
 * Admin workflow regressions: sign in, service edit page, and the three status
 * transitions with their preconditions.
 *
 *   php tests/admin_workflow_test.php
 *
 * Needs the app served (default http://127.0.0.1:8080, override with
 * DCSS_BASE_URL) and the database reachable with the app's credentials.
 * Creates a throwaway admin, customer, car and bookings, then removes them.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;
$jar = tempnam(sys_get_temp_dir(), 'dcss-jar-');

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

function status_of(mysqli $conn, int $id): ?string
{
    $r = mysqli_query($conn, "SELECT status FROM booking WHERE bookingID = $id");
    $row = $r ? mysqli_fetch_assoc($r) : null;
    return $row['status'] ?? null;
}

// ---------------------------------------------------------------- fixtures

$adminEmail = 'admin-hardening@example.invalid';
$custEmail  = 'cust-hardening@example.invalid';

$cleanup = static function () use ($conn, $adminEmail, $custEmail, $jar): void {
    $c = mysqli_fetch_assoc(mysqli_query($conn, "SELECT userID FROM user WHERE email = '$custEmail' AND userType = 'Customer'"));
    if ($c) {
        mysqli_query($conn, "DELETE FROM user WHERE userID = " . (int) $c['userID']);
    }
    mysqli_query($conn, "DELETE FROM user WHERE email = '$adminEmail' AND userType = 'Admin'");
    if (is_file($jar)) {
        @unlink($jar);
    }
};
register_shutdown_function($cleanup);
$cleanup();

$hash = password_hash('TestAdmin123!', PASSWORD_DEFAULT);
mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES ('Hardening', 'Admin', '$adminEmail', '" . mysqli_real_escape_string($conn, $hash) . "', '000', 'Admin')");
$adminID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO admin (userID) VALUES ($adminID)");
mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES ('Hardening', 'Customer', '$custEmail', 'x', '000', 'Customer')");
$customerID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO customer (userID) VALUES ($customerID)");
mysqli_query($conn, "INSERT INTO Vehicle (plate_number, brand, model, mac_year, colour, mileage, image, customerID) VALUES ('ADM 1', 'Test', 'Car', '2020', 'Blue', '0', '', $customerID)");
$vehicleID = (int) mysqli_insert_id($conn);
$serviceRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT servicesID, deposit FROM services ORDER BY servicesID LIMIT 1'));
$serviceID = (int) $serviceRow['servicesID'];
$serviceDeposit = number_format((float) $serviceRow['deposit'], 2, '.', '');

$slotA = date('Y-m-d', strtotime('+14 days'));
$slotB = date('Y-m-d', strtotime('+15 days'));
$slotC = date('Y-m-d', strtotime('+16 days'));

$makeBooking = static function (string $status, string $date) use ($conn, $vehicleID, $serviceID, $serviceDeposit, $customerID): int {
    mysqli_query(
        $conn,
        "INSERT INTO booking (vehicleID, booking_date, booking_time, status)
         VALUES ($vehicleID, '$date', '9.00 a.m. - 10.00 a.m.', '$status')"
    );
    $bookingID = (int) mysqli_insert_id($conn);
    mysqli_query($conn, "INSERT INTO booking_service (bookingID, servicesID) VALUES ($bookingID, $serviceID)");
    mysqli_query($conn, "INSERT INTO payment (bookingID, depositAmount, paymentStatus) VALUES ($bookingID, $serviceDeposit, 'Valid')");
    return $bookingID;
};

$paidID  = $makeBooking('Book Successful', $slotA);
$doneID  = $makeBooking('Available for Pickup', $slotB);
$workID  = $makeBooking('In Progress Service', $slotC);

// ------------------------------------------------------------ admin sign in

echo "Admin sign in\n";

[, $loginPage] = http('GET', "$base/auth/admin/login.php");
$loginToken = csrf_from($loginPage);

[$status, $body] = http('POST', "$base/auth/admin/login_process.php", ['email' => $adminEmail, 'pass' => 'TestAdmin123!', 'csrf_token' => $loginToken]);
check('step one accepts the password', str_contains($body, 'receive_otp.php') || str_contains($body, 'window.location'), "http=$status");

$otpRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT otpCode AS otp, otpPurpose AS otp_purpose FROM user WHERE userID = $adminID"));
check('the one-time code is stored hashed, not in clear text', str_starts_with((string) ($otpRow['otp'] ?? ''), '$2y$') && ($otpRow['otp_purpose'] ?? '') === 'signin');

// The code travels by email, not the database: seed a known hash for a fixed
// code instead of reading the secret out of the row.
$otp = '424242';
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
$seed = mysqli_prepare($conn, "UPDATE user SET otpCode = ?, otpPurpose = 'signin', otpExpiresAt = DATE_ADD(NOW(), INTERVAL 5 MINUTE), otpAttempts = 0 WHERE userID = ?");
mysqli_stmt_bind_param($seed, 'si', $otpHash, $adminID);
mysqli_stmt_execute($seed);
mysqli_stmt_close($seed);

[$status, $body] = http('POST', "$base/auth/admin/login_verify.php", ['otp' => $otp, 'csrf_token' => $loginToken]);
check('step two accepts the code', str_contains($body, 'dashboard.php'), "http=$status");

[$status, $body] = http('GET', "$base/admin/dashboard.php");
check('the dashboard renders for the admin', $status === 200 && str_contains($body, 'Dashboard'), "http=$status");
$csrf = csrf_from($body);
check('the dashboard ships a CSRF token', $csrf !== '');

// --------------------------------------------------------- payment records

echo "Payment records\n";

[$status, $body] = http('GET', "$base/admin/payment_records.php");
check('the payment-records page renders for the admin', $status === 200 && str_contains($body, 'Payment records'), "http=$status");
check('the page separates valid and invalid payments', str_contains($body, 'Valid payments') && str_contains($body, 'Invalid payments'));

// ------------------------------------------------------- service edit page

echo "Service edit page\n";

[$status, $body] = http('GET', "$base/admin/services_update.php?id=$serviceID");
check('a valid service id renders the edit form', $status === 200 && str_contains($body, '<h1>Update service</h1>'), "http=$status");

[$status, $body] = http('GET', "$base/admin/services_update.php?id=" . urlencode("999' OR '1'='1"));
check('an injected id is cast, not queried', !str_contains($body, '<h1>Update service</h1>') && str_contains($body, 'services_list.php'), "http=$status");
check('the injected id does not produce a database error', !str_contains($body, 'mysqli') && !str_contains($body, 'Fatal error'));

// ---------------------------------------------------------- transitions

echo "Status transitions\n";

[$status] = http('POST', "$base/admin/actions/pending_service.php", ['id' => $paidID, 'csrf_token' => $csrf]);
check('a paid booking can be checked in', status_of($conn, $paidID) === 'Pending Service', status_of($conn, $paidID));

[$status] = http('POST', "$base/admin/actions/pending_service.php", ['id' => $doneID, 'csrf_token' => $csrf]);
check('a completed booking cannot be rewound to pending', status_of($conn, $doneID) === 'Available for Pickup', status_of($conn, $doneID));

[$status] = http('POST', "$base/admin/actions/done_service.php", ['id' => $workID, 'csrf_token' => $csrf]);
check('an in-progress booking can be completed', status_of($conn, $workID) === 'Available for Pickup', status_of($conn, $workID));

[$status, $body] = http('POST', "$base/admin/actions/done_service.php", ['id' => $workID, 'csrf_token' => $csrf]);
check('completing twice is refused', status_of($conn, $workID) === 'Available for Pickup' && !str_contains($body, 'Fatal error'), "http=$status");

// ---------------------------------------------------------------- done

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
