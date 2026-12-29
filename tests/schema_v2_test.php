<?php
/**
 * User-centred schema regression checks. Read-only, no server required.
 *
 *   php tests/schema_v2_test.php
 *
 * Run against the migrated database (or a fresh install from database/dcss.sql).
 */

require_once __DIR__ . '/../app/connection.php';

$failures = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) {
        echo "  PASS  $name\n";
        return;
    }
    $failures++;
    echo "  FAIL  $name" . ($detail !== '' ? "  ($detail)" : '') . "\n";
}

function scalar(mysqli $conn, string $sql): mixed
{
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_row($result);
    return $row[0] ?? null;
}

function index_columns(mysqli $conn, string $table, string $index): array
{
    $sql = "SELECT COLUMN_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = '$table'
              AND INDEX_NAME = '$index'
            ORDER BY SEQ_IN_INDEX";
    $result = mysqli_query($conn, $sql);
    $columns = [];
    while ($row = mysqli_fetch_row($result)) {
        $columns[] = $row[0];
    }
    return $columns;
}

$tables = [];
$columns = [];
$result = mysqli_query(
    $conn,
    "SELECT TABLE_NAME, COLUMN_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()"
);
while ($row = mysqli_fetch_assoc($result)) {
    $table = strtolower($row['TABLE_NAME']);
    $tables[$table] = true;
    $columns[$table][$row['COLUMN_NAME']] = true;
}

echo "User-centred schema\n";

$requiredTables = ['user', 'customer', 'admin', 'Vehicle', 'services', 'booking', 'booking_service', 'payment',
                   'feedback', 'customize', 'otp_throttle', 'mail_settings'];
foreach ($requiredTables as $table) {
    check("table $table exists", isset($tables[strtolower($table)]));
}
check('legacy car table is gone', !isset($tables['car']));

foreach (['userID', 'firstName', 'lastName', 'email', 'password', 'phoneNo', 'userType',
          'otpCode', 'otpExpiresAt', 'otpAttempts', 'otpPurpose'] as $column) {
    check("user.$column exists", isset($columns['user'][$column]));
}

check('email is unique per role', index_columns($conn, 'user', 'uniq_user_email_role') === ['email', 'userType']);
check('customer is a thin userID-only subtype', array_keys($columns['customer'] ?? []) === ['userID']);
$staffColumns = array_keys($columns['admin'] ?? []);
sort($staffColumns);
check('admin stores staff identity and access status', $staffColumns === ['access_status', 'userID']);

$removed = [
    'admin' => ['passkey', 'status'],
    'customer' => ['address'],
    'services' => ['adminID'],
    'booking' => ['customerID', 'servicesID', 'notes', 'bill_num', 'pay_amount', 'totalAmount'],
    'feedback' => ['comment_date', 'comment_time', 'name', 'email', 'subject'],
    'booking_service' => ['servicePrice'],
];
foreach ($removed as $table => $oldColumns) {
    foreach ($oldColumns as $column) {
        check("$table.$column is gone", !isset($columns[$table][$column]));
    }
}

foreach (['bookingID', 'vehicleID', 'booking_date', 'booking_time', 'status',
          'created_at'] as $column) {
    check("booking.$column exists", isset($columns['booking'][$column]));
}
foreach (['bookingID', 'servicesID'] as $column) {
    check("booking_service.$column exists", isset($columns['booking_service'][$column]));
}
check('booking_service primary key is bookingID + servicesID',
    index_columns($conn, 'booking_service', 'PRIMARY') === ['bookingID', 'servicesID']);

foreach (['paymentID', 'bookingID', 'billNum', 'depositAmount', 'paymentMethod',
          'paymentStatus', 'paymentDate'] as $column) {
    check("payment.$column exists", isset($columns['payment'][$column]));
}
check('one payment per booking', index_columns($conn, 'payment', 'uniq_payment_booking') === ['bookingID']);
check('bill numbers are unique', index_columns($conn, 'payment', 'uniq_payment_bill') === ['billNum']);
check('booking slot is unique', index_columns($conn, 'booking', 'uniq_booking_slot') === ['booking_date', 'booking_time']);

foreach (['feedbackID', 'customerID', 'bookingID', 'comment', 'rating', 'createdAt'] as $column) {
    check("feedback.$column exists", isset($columns['feedback'][$column]));
}
check('one review per booking', index_columns($conn, 'feedback', 'uniq_feedback_booking') === ['bookingID']);
foreach (['ads_banner1', 'ads_banner2', 'ads_banner3'] as $column) {
    check("customize.$column exists", isset($columns['customize'][$column]));
}

echo "\nData relationships\n";

check('every Customer user has a customer row', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM user u LEFT JOIN customer c ON c.userID = u.userID
     WHERE u.userType = 'Customer' AND c.userID IS NULL"
) === 0);
check('every Admin or Subadmin user has an admin row', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM user u LEFT JOIN admin a ON a.userID = u.userID
     WHERE u.userType IN ('Admin', 'Subadmin') AND a.userID IS NULL"
) === 0);
check('every subtype row belongs to the matching role', (int) scalar(
    $conn,
    "SELECT
       (SELECT COUNT(*) FROM customer c LEFT JOIN user u ON u.userID = c.userID
        WHERE u.userID IS NULL OR u.userType <> 'Customer')
     + (SELECT COUNT(*) FROM admin a LEFT JOIN user u ON u.userID = a.userID
        WHERE u.userID IS NULL OR u.userType NOT IN ('Admin', 'Subadmin'))"
) === 0);
check('every booking has exactly one payment row', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM booking b LEFT JOIN payment p ON p.bookingID = b.bookingID
     WHERE p.paymentID IS NULL"
) === 0);
check('no payment exists without a booking', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM payment p LEFT JOIN booking b ON b.bookingID = p.bookingID
     WHERE b.bookingID IS NULL"
) === 0);
check('every booking has at least one service line', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM booking b
      LEFT JOIN booking_service bs ON bs.bookingID = b.bookingID
     WHERE bs.bookingID IS NULL"
) === 0);
check('every booking_service row has a booking and a service', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM booking_service bs
      LEFT JOIN booking b ON b.bookingID = bs.bookingID
      LEFT JOIN services s ON s.servicesID = bs.servicesID
     WHERE b.bookingID IS NULL OR s.servicesID IS NULL"
) === 0);
check('reviews are only linked to completed bookings', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM feedback f
      INNER JOIN booking b ON b.bookingID = f.bookingID
     WHERE b.status <> 'Available for Pickup'"
) === 0);
check('feedback ratings are between 1 and 5', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM feedback WHERE rating IS NOT NULL AND (rating < 1 OR rating > 5)"
) === 0);
check('payment status is Valid or Invalid', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM payment WHERE paymentStatus NOT IN ('Valid','Invalid')"
) === 0);
check('payment deposit equals the sum of its service deposits', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM (
       SELECT b.bookingID
         FROM booking b
         INNER JOIN payment p ON p.bookingID = b.bookingID
         INNER JOIN booking_service bs ON bs.bookingID = b.bookingID
         INNER JOIN services s ON s.servicesID = bs.servicesID
        GROUP BY b.bookingID, p.depositAmount
       HAVING ABS(SUM(COALESCE(s.deposit, 0)) - p.depositAmount) > 0.005
     ) mismatched"
) === 0);
check('every vehicle belongs to a customer', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM Vehicle c LEFT JOIN customer cu ON cu.userID = c.customerID
     WHERE c.customerID IS NOT NULL AND cu.userID IS NULL"
) === 0);
check('no old migration staging tables remain', (int) scalar(
    $conn,
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE '\\_v1\\_%'"
) === 0);

echo "\n" . ($failures === 0 ? "All checks passed.\n" : "$failures check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
