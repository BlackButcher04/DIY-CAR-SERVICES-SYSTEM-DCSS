<?php
/**
 * Hardening regressions: slot reservation, daily capacity, and payment
 * verification. No framework: run it directly.
 *
 *   php tests/hardening_test.php
 *
 * Needs the app served (default http://127.0.0.1:8080, override with
 * DCSS_BASE_URL) and the database reachable with the app's credentials.
 * Creates one throwaway customer, car and booking, and removes them again.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;

require_once __DIR__ . '/../app/connection.php';
require_once __DIR__ . '/../app/booking.php';
require_once __DIR__ . '/../app/payments.php';

function request(string $method, string $url, array $post = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 20,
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

function booking_status(mysqli $conn, int $bookingID): ?string
{
    $stmt = mysqli_prepare($conn, 'SELECT status FROM booking WHERE bookingID = ?');
    mysqli_stmt_bind_param($stmt, 'i', $bookingID);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row['status'] ?? null;
}

// ---------------------------------------------------------------- fixtures

$email = 'hardening-test@example.invalid';
$customize = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT * FROM customize LIMIT 1')) ?: [];
$originalLimit = $customize['car_limit'] ?? '1';

$cleanup = static function () use ($conn, $email, $originalLimit): void {
    $sql = "SELECT userID FROM user WHERE email = '$email' AND userType = 'Customer'";
    $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
    if ($row) {
        mysqli_query($conn, "DELETE FROM user WHERE userID = " . (int) $row['userID']);
    }
    mysqli_query($conn, "UPDATE customize SET car_limit = '" . mysqli_real_escape_string($conn, (string) $originalLimit) . "'");
};
register_shutdown_function($cleanup);
$cleanup();

mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES ('Hardening', 'Test', '$email', 'x', '000', 'Customer')");
$customerID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO customer (userID) VALUES ($customerID)");
mysqli_query($conn, "INSERT INTO Vehicle (plate_number, brand, model, mac_year, colour, mileage, image, customerID) VALUES ('TEST 1', 'Test', 'Car', '2020', 'Black', '0', '', $customerID)");
$vehicleID = (int) mysqli_insert_id($conn);

$serviceRows = [];
$serviceResult = mysqli_query($conn, 'SELECT servicesID, deposit FROM services ORDER BY servicesID LIMIT 2');
while ($row = mysqli_fetch_assoc($serviceResult)) {
    $serviceRows[] = $row;
}
if (count($serviceRows) < 2) {
    fwrite(STDERR, "Two services rows are needed for the booking tests.\n");
    exit(1);
}
$serviceID = (int) $serviceRows[0]['servicesID'];
$secondServiceID = (int) $serviceRows[1]['servicesID'];
$firstDeposit = (float) $serviceRows[0]['deposit'];
$secondDeposit = (float) $serviceRows[1]['deposit'];
$times = dcss_booking_times($customize);
if (!$times) {
    fwrite(STDERR, "customize.available_times is empty.\n");
    exit(1);
}

$dateA = date('Y-m-d', strtotime('+10 days'));
$dateB = date('Y-m-d', strtotime('+11 days'));
$dateC = date('Y-m-d', strtotime('+13 days'));

// ------------------------------------------------------- slot reservation

echo "Slot reservation\n";

// A wide daily limit so only the slot constraint can refuse the second try.
mysqli_query($conn, "UPDATE customize SET car_limit = '10'");
$wide = array_merge($customize, ['car_limit' => '10']);

$first = dcss_booking_reserve($conn, $wide, $vehicleID, [$serviceID], $dateA, $times[0]);
check('a free slot is reserved', $first['ok'], $first['message']);

$again = dcss_booking_reserve($conn, $wide, $vehicleID, [$serviceID], $dateA, $times[0]);
check('the same slot cannot be reserved twice', !$again['ok'] && $again['code'] === 'duplicate', $again['code']);
mysqli_query($conn, "UPDATE customize SET car_limit = '" . mysqli_real_escape_string($conn, (string) $originalLimit) . "'");

echo "Multi-service booking\n";

$multi = dcss_booking_reserve($conn, $wide, $vehicleID, [$serviceID, $secondServiceID], $dateC, $times[0]);
check('a booking can reserve two services', $multi['ok'], $multi['message']);
if ($multi['ok']) {
    $multiID = (int) $multi['bookingID'];
    $sum = $firstDeposit + $secondDeposit;
    $paymentRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT depositAmount FROM payment WHERE bookingID = $multiID"));
    check(
        'the payment deposit is the sum of the service deposits',
        abs((float) ($paymentRow['depositAmount'] ?? 0) - $sum) < 0.005,
        (string) ($paymentRow['depositAmount'] ?? '')
    );
    $lineCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM booking_service WHERE bookingID = $multiID"));
    check('both service lines are stored', (int) ($lineCount['c'] ?? 0) === 2);
}

// ----------------------------------------------------------------- settle

echo "Payment verification\n";

$bill = 'TESTBILL' . $first['bookingID'];
dcss_booking_attach_bill($conn, $first['bookingID'], $bill);

$unverified = dcss_toyyib_settle($conn, ['secret_key' => ''], $bill);
check('a bill with no gateway credentials is not settled', !$unverified['ok']);
check('the booking stays at Pending Payment after an unverified settle', booking_status($conn, $first['bookingID']) === 'Pending Payment');

$unknown = dcss_toyyib_settle($conn, $customize, 'NO-SUCH-BILL');
check('an unknown bill is refused', !$unknown['ok'] && $unknown['bookingID'] === null);

mysqli_query($conn, "UPDATE booking SET status = 'Book Successful' WHERE bookingID = " . $first['bookingID']);
mysqli_query($conn, "UPDATE payment SET paymentStatus = 'Valid' WHERE bookingID = " . $first['bookingID']);
$already = dcss_toyyib_settle($conn, $customize, $bill);
check('an already settled booking reports success without changing it', $already['ok'] && $already['changed'] === 0);
check('the settled booking is untouched', booking_status($conn, $first['bookingID']) === 'Book Successful');

// --------------------------------------------------------------- capacity

echo "Daily capacity\n";

mysqli_query($conn, "UPDATE customize SET car_limit = '1'");
$tight = array_merge($customize, ['car_limit' => '1']);
$filled = dcss_booking_reserve($conn, $tight, $vehicleID, [$serviceID], $dateB, $times[0]);
check('the first booking on the day succeeds', $filled['ok'], $filled['message']);
$second = dcss_booking_reserve($conn, $tight, $vehicleID, [$serviceID], $dateB, $times[1]);
check('a second booking on a full day is refused', !$second['ok'] && $second['code'] === 'full', $second['code'] ?? '');
mysqli_query($conn, "UPDATE customize SET car_limit = '" . mysqli_real_escape_string($conn, (string) $originalLimit) . "'");

// ------------------------------------------------------ forged endpoints

echo "Forged payment links (HTTP)\n";

$forgedBill = 'FORGED-0001';
mysqli_query(
    $conn,
    "INSERT INTO booking (vehicleID, booking_date, booking_time, status)
     VALUES ($vehicleID, '" . date('Y-m-d', strtotime('+12 days')) . "', '" . mysqli_real_escape_string($conn, $times[0]) . "', 'Pending Payment')"
);
$forgedID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO booking_service (bookingID, servicesID) VALUES ($forgedID, $serviceID)");
mysqli_query($conn, "INSERT INTO payment (bookingID, billNum, depositAmount, paymentStatus) VALUES ($forgedID, '$forgedBill', $firstDeposit, 'Invalid')");

[$status, $body] = request('GET', "$base/customer/current_booking_record.php?billcode=$forgedBill&status_id=1");
check('the legacy forged return URL no longer settles a booking', booking_status($conn, $forgedID) === 'Pending Payment', "http=$status");
check('the forged call does not delete the booking', booking_status($conn, $forgedID) !== null);

[$status, $body] = request('POST', "$base/payment_callback.php", ['billcode' => $forgedBill, 'status_id' => '1']);
check('an unverified callback answers PENDING, not OK', trim($body) === 'PENDING', trim($body));
check('an unverified callback leaves the booking at Pending Payment', booking_status($conn, $forgedID) === 'Pending Payment');

// ------------------------------------------------------------------ done

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
