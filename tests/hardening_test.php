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

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../assets/booking.php';
require_once __DIR__ . '/../assets/payments.php';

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
    $sql = "SELECT customerID FROM customer WHERE email = '$email'";
    $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
    if ($row) {
        $cid = (int) $row['customerID'];
        mysqli_query($conn, "DELETE FROM booking WHERE customerID = $cid");
        mysqli_query($conn, "DELETE FROM car WHERE customerID = $cid");
        mysqli_query($conn, "DELETE FROM customer WHERE customerID = $cid");
    }
    mysqli_query($conn, "UPDATE customize SET car_limit = '" . mysqli_real_escape_string($conn, (string) $originalLimit) . "'");
};
register_shutdown_function($cleanup);
$cleanup();

mysqli_query($conn, "INSERT INTO customer (fname, lname, pass, phone, email) VALUES ('Hardening', 'Test', 'x', '000', '$email')");
$customerID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO car (plate_number, brand, model, mac_year, colour, mileage, image, customerID) VALUES ('TEST 1', 'Test', 'Car', '2020', 'Black', '0', '', $customerID)");
$carID = (int) mysqli_insert_id($conn);

$serviceRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT servicesID FROM services ORDER BY servicesID LIMIT 1'));
if (!$serviceRow) {
    fwrite(STDERR, "No services row to anchor the test booking.\n");
    exit(1);
}
$serviceID = (int) $serviceRow['servicesID'];
$times = dcss_booking_times($customize);
if (!$times) {
    fwrite(STDERR, "customize.available_times is empty.\n");
    exit(1);
}

$dateA = date('Y-m-d', strtotime('+10 days'));
$dateB = date('Y-m-d', strtotime('+11 days'));

// ------------------------------------------------------- slot reservation

echo "Slot reservation\n";

// A wide daily limit so only the slot constraint can refuse the second try.
mysqli_query($conn, "UPDATE customize SET car_limit = '10'");
$wide = array_merge($customize, ['car_limit' => '10']);

$first = dcss_booking_reserve($conn, $wide, $carID, $serviceID, $customerID, $dateA, $times[0], '300.00');
check('a free slot is reserved', $first['ok'], $first['message']);

$again = dcss_booking_reserve($conn, $wide, $carID, $serviceID, $customerID, $dateA, $times[0], '300.00');
check('the same slot cannot be reserved twice', !$again['ok'] && $again['code'] === 'duplicate', $again['code']);
mysqli_query($conn, "UPDATE customize SET car_limit = '" . mysqli_real_escape_string($conn, (string) $originalLimit) . "'");

// ----------------------------------------------------------------- settle

echo "Payment verification\n";

$bill = 'TESTBILL' . $first['bookingID'];
dcss_booking_attach_bill($conn, $first['bookingID'], $bill);

$unverified = dcss_toyyib_settle($conn, ['secret_key' => ''], $bill);
check('a bill with no gateway credentials is not settled', !$unverified['ok']);
check('the booking stays unpaid after an unverified settle', booking_status($conn, $first['bookingID']) === 'Book Unsuccessful (Unpaid)');

$unknown = dcss_toyyib_settle($conn, $customize, 'NO-SUCH-BILL');
check('an unknown bill is refused', !$unknown['ok'] && $unknown['bookingID'] === null);

mysqli_query($conn, "UPDATE booking SET status = 'Book Successful' WHERE bookingID = " . $first['bookingID']);
$already = dcss_toyyib_settle($conn, $customize, $bill);
check('an already settled booking reports success without changing it', $already['ok'] && $already['changed'] === 0);
check('the settled booking is untouched', booking_status($conn, $first['bookingID']) === 'Book Successful');

// --------------------------------------------------------------- capacity

echo "Daily capacity\n";

mysqli_query($conn, "UPDATE customize SET car_limit = '1'");
$tight = array_merge($customize, ['car_limit' => '1']);
$filled = dcss_booking_reserve($conn, $tight, $carID, $serviceID, $customerID, $dateB, $times[0], '300.00');
check('the first booking on the day succeeds', $filled['ok'], $filled['message']);
$second = dcss_booking_reserve($conn, $tight, $carID, $serviceID, $customerID, $dateB, $times[1], '300.00');
check('a second booking on a full day is refused', !$second['ok'] && $second['code'] === 'full', $second['code'] ?? '');
mysqli_query($conn, "UPDATE customize SET car_limit = '" . mysqli_real_escape_string($conn, (string) $originalLimit) . "'");

// ------------------------------------------------------ forged endpoints

echo "Forged payment links (HTTP)\n";

$forgedBill = 'FORGED-0001';
mysqli_query(
    $conn,
    "INSERT INTO booking (carID, servicesID, bill_num, pay_amount, booking_date, booking_time, status, customerID)
     VALUES ($carID, $serviceID, '$forgedBill', '300.00', '" . date('Y-m-d', strtotime('+12 days')) . "', '" . mysqli_real_escape_string($conn, $times[0]) . "', 'Book Unsuccessful (Unpaid)', $customerID)"
);
$forgedID = (int) mysqli_insert_id($conn);

[$status, $body] = request('GET', "$base/customer/current-booking-record.php?billcode=$forgedBill&status_id=1");
check('the legacy forged return URL no longer settles a booking', booking_status($conn, $forgedID) === 'Book Unsuccessful (Unpaid)', "http=$status");
check('the forged call does not delete the booking', booking_status($conn, $forgedID) !== null);

[$status, $body] = request('POST', "$base/payment_callback.php", ['billcode' => $forgedBill, 'status_id' => '1']);
check('an unverified callback answers PENDING, not OK', trim($body) === 'PENDING', trim($body));
check('an unverified callback leaves the booking unpaid', booking_status($conn, $forgedID) === 'Book Unsuccessful (Unpaid)');

// ------------------------------------------------------------------ done

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
