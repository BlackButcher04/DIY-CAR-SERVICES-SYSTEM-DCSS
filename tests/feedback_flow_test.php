<?php
/**
 * Service-feedback regressions: a customer can review a completed booking
 * once, cannot review someone else's booking, and invalid input is refused.
 *
 *   php tests/feedback_flow_test.php
 *
 * Needs the app served (default http://127.0.0.1:8080, override with
 * DCSS_BASE_URL) and the database reachable with the app's credentials.
 */

$base = rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$failures = 0;
$jar = tempnam(sys_get_temp_dir(), 'dcss-feedback-jar-');

require_once __DIR__ . '/../app/connection.php';
require_once __DIR__ . '/../app/booking.php';

function fb_http(string $method, string $url, array $post = []): array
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
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return [$status, (string) $body, $location];
}

function fb_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
    if (!$ok) {
        $failures++;
    }
}

function fb_csrf(string $html): string
{
    return preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m) ? $m[1] : '';
}

function fb_count(mysqli $conn, int $bookingID): int
{
    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS c FROM feedback WHERE bookingID = ?');
    mysqli_stmt_bind_param($stmt, 'i', $bookingID);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (int) ($row['c'] ?? 0);
}

// ---------------------------------------------------------------- fixtures

$email = 'feedback-test@example.invalid';
$otherEmail = 'feedback-other@example.invalid';
$password = 'FeedbackTest123!';

$cleanup = static function () use ($conn, $email, $otherEmail, $jar): void {
    foreach ([$email, $otherEmail] as $address) {
        $stmt = mysqli_prepare($conn, 'SELECT userID FROM user WHERE email = ? AND userType = \'Customer\'');
        mysqli_stmt_bind_param($stmt, 's', $address);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($row) {
            mysqli_query($conn, 'DELETE FROM user WHERE userID = ' . (int) $row['userID']);
        }
    }
    if (is_file($jar)) {
        @unlink($jar);
    }
};
register_shutdown_function($cleanup);
$cleanup();

$hash = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));
foreach ([$email => 'Feedback', $otherEmail => 'Other'] as $address => $firstName) {
    mysqli_query($conn, "INSERT INTO user (firstName, lastName, email, password, phoneNo, userType)
                         VALUES ('$firstName', 'Test', '$address', '$hash', '000', 'Customer')");
    $id = (int) mysqli_insert_id($conn);
    mysqli_query($conn, "INSERT INTO customer (userID) VALUES ($id)");
    if ($address === $email) {
        $customerID = $id;
    } else {
        $otherCustomerID = $id;
    }
}

mysqli_query($conn, "INSERT INTO Vehicle (plate_number, brand, model, mac_year, colour, mileage, image, customerID)
                     VALUES ('FB 1', 'Test', 'Car', '2020', 'Blue', '0', '', $customerID)");
$vehicleID = (int) mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO Vehicle (plate_number, brand, model, mac_year, colour, mileage, image, customerID)
                     VALUES ('FB 2', 'Test', 'Car', '2020', 'Red', '0', '', $otherCustomerID)");
$otherVehicleID = (int) mysqli_insert_id($conn);

$customize = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT * FROM customize LIMIT 1')) ?: [];
$wide = array_merge($customize, ['car_limit' => '99']);
$service = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT servicesID FROM services ORDER BY servicesID LIMIT 1'));
$serviceID = (int) ($service['servicesID'] ?? 0);
$times = dcss_booking_times($wide);
if ($serviceID < 1 || !$times) {
    fwrite(STDERR, "A service and an available time slot are needed for the feedback tests.\n");
    exit(1);
}

$dateA = date('Y-m-d', strtotime('+40 days'));
$dateB = date('Y-m-d', strtotime('+41 days'));
$booking = dcss_booking_reserve($conn, $wide, $vehicleID, [$serviceID], $dateA, $times[0]);
$otherBooking = dcss_booking_reserve($conn, $wide, $otherVehicleID, [$serviceID], $dateB, $times[0]);
if (!$booking['ok'] || !$otherBooking['ok']) {
    fwrite(STDERR, "Could not create feedback test bookings: " . ($booking['message'] ?? '') . ' ' . ($otherBooking['message'] ?? '') . "\n");
    exit(1);
}
$bookingID = (int) $booking['bookingID'];
$otherBookingID = (int) $otherBooking['bookingID'];

// -------------------------------------------------------------- customer auth

echo "Customer sign in\n";

[, $loginPage] = fb_http('GET', "$base/auth/login.php");
$loginToken = fb_csrf($loginPage);
[$status] = fb_http('POST', "$base/auth/login_process.php", [
    'email' => $email,
    'pass' => $password,
    'login' => 'Sign in',
    'csrf_token' => $loginToken,
]);
fb_check('the customer is signed in', $status === 200, "http=$status");

// -------------------------------------------------------- payment records

echo "Customer payment records\n";

[$status, $paymentPage] = fb_http('GET', "$base/customer/payment_records.php");
fb_check('the customer payment records page renders', $status === 200 && str_contains($paymentPage, 'Payment records'), "http=$status");
fb_check('the customer sees their own Invalid/Pending Payment record',
    str_contains($paymentPage, 'cell-main">#' . $bookingID . '<')
    && str_contains($paymentPage, 'Invalid')
    && str_contains($paymentPage, 'Pending Payment'));
fb_check('the payment record includes method, bill number and date columns',
    str_contains($paymentPage, '<th>Method</th>')
    && str_contains($paymentPage, '<th>Bill number</th>')
    && str_contains($paymentPage, '<th>Paid at</th>'));
fb_check('the customer does not see another customer\'s payment record',
    !str_contains($paymentPage, 'cell-main">#' . $otherBookingID . '<'));

// ---------------------------------------------------------- completed guard

echo "Completed-booking guard\n";

[$status] = fb_http('GET', "$base/customer/booking_feedback.php?bookingID=$bookingID");
fb_check('a pending booking redirects out of the feedback form', $status === 302, "http=$status");

mysqli_query($conn, "UPDATE booking SET status = 'Available for Pickup' WHERE bookingID = $bookingID");
mysqli_query($conn, "UPDATE payment SET paymentStatus = 'Valid' WHERE bookingID = $bookingID");
mysqli_query($conn, "UPDATE booking SET status = 'Available for Pickup' WHERE bookingID = $otherBookingID");
mysqli_query($conn, "UPDATE payment SET paymentStatus = 'Valid' WHERE bookingID = $otherBookingID");

[$status, $page] = fb_http('GET', "$base/customer/booking_feedback.php?bookingID=$bookingID");
$fbToken = fb_csrf($page);
fb_check('a completed booking renders the feedback form', $status === 200 && str_contains($page, 'name="rating"'), "http=$status");
fb_check('the feedback form ships a CSRF token', $fbToken !== '');

// ------------------------------------------------------------ invalid input

echo "Validation and ownership\n";

[$status] = fb_http('POST', "$base/customer/actions/booking_feedback_submit.php", [
    'bookingID' => $bookingID,
    'rating' => 0,
    'comment' => 'An invalid zero-star attempt.',
    'csrf_token' => $fbToken,
]);
fb_check('a rating below one is refused', $status === 302 && fb_count($conn, $bookingID) === 0, "http=$status");

[$status] = fb_http('POST', "$base/customer/actions/booking_feedback_submit.php", [
    'bookingID' => $otherBookingID,
    'rating' => 5,
    'comment' => 'Trying to review a booking I do not own.',
    'csrf_token' => $fbToken,
]);
fb_check('another customer\'s booking cannot be reviewed', $status === 302 && fb_count($conn, $otherBookingID) === 0, "http=$status");

// ------------------------------------------------------------- happy path

echo "Submit feedback\n";

$comment = 'Excellent service from the feedback regression test.';
[$status] = fb_http('POST', "$base/customer/actions/booking_feedback_submit.php", [
    'bookingID' => $bookingID,
    'rating' => 5,
    'comment' => $comment,
    'csrf_token' => $fbToken,
]);
fb_check('a valid completed-booking review is accepted', $status === 302, "http=$status");

$stmt = mysqli_prepare($conn, 'SELECT customerID, rating, comment FROM feedback WHERE bookingID = ?');
mysqli_stmt_bind_param($stmt, 'i', $bookingID);
mysqli_stmt_execute($stmt);
$saved = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
fb_check('the review is stored with its rating, comment and customer link',
    $saved
    && (int) $saved['customerID'] === $customerID
    && (int) $saved['rating'] === 5
    && ($saved['comment'] ?? '') === $comment);

[$status, $page] = fb_http('GET', "$base/customer/booking_feedback.php?bookingID=$bookingID");
fb_check('the feedback page now shows the saved comment', $status === 200 && str_contains($page, $comment), "http=$status");

[$status] = fb_http('POST', "$base/customer/actions/booking_feedback_submit.php", [
    'bookingID' => $bookingID,
    'rating' => 4,
    'comment' => 'A second review should not be accepted.',
    'csrf_token' => $fbToken,
]);
fb_check('a booking cannot receive a second review', $status === 302 && fb_count($conn, $bookingID) === 1, "http=$status");

// ---------------------------------------------------------------- done

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
