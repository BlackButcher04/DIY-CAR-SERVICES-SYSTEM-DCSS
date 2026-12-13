<?php
/**
 * Booking rules: the configured slots, closed days, daily capacity, and an
 * atomic "reserve a slot" that the payment step uses.
 *
 * The schedule page still disables dates in the browser for convenience, but
 * nothing here depends on that: the reserve runs inside a transaction and the
 * unique key on (booking_date, booking_time) makes a double booking impossible.
 */

/** Statuses that mean "this booking is live": it occupies a slot and counts to capacity. */
const DCSS_LIVE_STATUSES = [
    'Book Successful',
    'Pending Service',
    'In Progress Service',
    'Available for Pickup',
];

/** Slots exactly as the admin configured them, e.g. "9.00 a.m. - 10.00 a.m.". */
function dcss_booking_times(array $customize): array
{
    $times = array_map('trim', explode(',', (string) ($customize['available_times'] ?? '')));
    return array_values(array_filter($times, static fn($t) => $t !== ''));
}

/** Weekday numbers (0 = Sunday) the workshop is closed. */
function dcss_booking_off_days(array $customize): array
{
    $days = array_map('trim', explode(',', (string) ($customize['off_days'] ?? '')));
    $days = array_filter($days, static fn($d) => $d !== '' && ctype_digit($d));
    return array_values($days);
}

/** How many live bookings one day may hold. Always at least one. */
function dcss_booking_daily_limit(array $customize): int
{
    $limit = (int) ($customize['car_limit'] ?? 0);
    return $limit > 0 ? $limit : 1;
}

/** True when $date is a real calendar date in Y-m-d form. */
function dcss_booking_valid_date(string $date): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/**
 * Validate a requested date and slot against the workshop settings.
 * Returns an error message, or null when the pair is acceptable.
 */
function dcss_booking_validate_slot(array $customize, string $date, string $time): ?string
{
    if (!dcss_booking_valid_date($date)) {
        return 'Choose a valid date.';
    }
    if ($date < date('Y-m-d')) {
        return 'That date has already passed.';
    }
    if (in_array((string) date('w', strtotime($date)), dcss_booking_off_days($customize), true)) {
        return 'The workshop is closed that day.';
    }
    if (!in_array($time, dcss_booking_times($customize), true)) {
        return 'Choose a time slot from the list.';
    }
    return null;
}

/**
 * Reserve a slot for a customer and return the new booking id.
 *
 * The row is created as unpaid with no bill number. The caller either attaches
 * a bill (dcss_booking_attach_bill) or releases the row (dcss_booking_release)
 * when the gateway refuses.
 *
 * @return array{ok:bool,code:string,message:string,bookingID:?int}
 *         code is one of: ok, full, duplicate, invalid, error
 */
function dcss_booking_reserve(
    mysqli $conn,
    array $customize,
    int $carID,
    int $serviceID,
    int $customerID,
    string $date,
    string $time,
    string $amount
): array {
    $limit = dcss_booking_daily_limit($customize);
    $live  = "'" . implode("','", array_map([$conn, 'real_escape_string'], DCSS_LIVE_STATUSES)) . "'";

    try {
        mysqli_begin_transaction($conn);

        // A slot is taken by a live booking, or by a checkout created in the last
        // 30 minutes that has not been abandoned yet. That window stops two
        // customers paying at the same moment from overshooting the day, while a
        // genuinely abandoned checkout frees its place afterwards.
        // The index on (booking_date, booking_time) turns this into a range lock
        // that also blocks a concurrent insert for the same date.
        $stmt = mysqli_prepare(
            $conn,
            "SELECT bookingID FROM booking
              WHERE booking_date = ?
                AND (status IN ($live)
                     OR (status = 'Book Unsuccessful (Unpaid)'
                         AND created_at >= (NOW() - INTERVAL 30 MINUTE)))
              FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 's', $date);
        mysqli_stmt_execute($stmt);
        $used = mysqli_num_rows(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($used >= $limit) {
            mysqli_rollback($conn);
            return ['ok' => false, 'code' => 'full', 'message' => 'That day is fully booked. Pick another date.', 'bookingID' => null];
        }

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO booking (carID, servicesID, pay_amount, booking_date, booking_time, status, customerID)
             VALUES (?, ?, ?, ?, ?, 'Book Unsuccessful (Unpaid)', ?)"
        );
        mysqli_stmt_bind_param($stmt, 'iisssi', $carID, $serviceID, $amount, $date, $time, $customerID);
        mysqli_stmt_execute($stmt);
        $bookingID = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return ['ok' => true, 'code' => 'ok', 'message' => '', 'bookingID' => $bookingID];
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conn);
        if ((int) $e->getCode() === 1062) {
            return ['ok' => false, 'code' => 'duplicate', 'message' => 'That time slot was just taken. Pick another slot.', 'bookingID' => null];
        }
        error_log('dcss_booking_reserve: ' . $e->getMessage());
        return ['ok' => false, 'code' => 'error', 'message' => 'We could not save the booking. Please try again.', 'bookingID' => null];
    }
}

/** Attach the gateway bill to a reserved row. */
function dcss_booking_attach_bill(mysqli $conn, int $bookingID, string $billcode): bool
{
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE booking SET bill_num = ? WHERE bookingID = ? AND status = 'Book Unsuccessful (Unpaid)' AND bill_num IS NULL"
    );
    mysqli_stmt_bind_param($stmt, 'si', $billcode, $bookingID);
    mysqli_stmt_execute($stmt);
    $ok = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    return $ok;
}

/** Drop a reserved row that never reached the gateway. */
function dcss_booking_release(mysqli $conn, int $bookingID): void
{
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM booking WHERE bookingID = ? AND status = 'Book Unsuccessful (Unpaid)' AND bill_num IS NULL"
    );
    mysqli_stmt_bind_param($stmt, 'i', $bookingID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Counts used by the schedule page: live bookings per date, and the taken slots.
 *
 * @return array{0:array<string,int>,1:array<string,bool>} [date => count, "date|slot" => true]
 */
function dcss_booking_usage(mysqli $conn): array
{
    $live = "'" . implode("','", array_map([$conn, 'real_escape_string'], DCSS_LIVE_STATUSES)) . "'";
    $result = mysqli_query(
        $conn,
        "SELECT booking_date, booking_time FROM booking
          WHERE status IN ($live)
             OR (status = 'Book Unsuccessful (Unpaid)'
                 AND created_at >= (NOW() - INTERVAL 30 MINUTE))"
    );

    $dates = [];
    $slots = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $date = (string) $row['booking_date'];
        $dates[$date] = ($dates[$date] ?? 0) + 1;
        $slots[$date . '|' . $row['booking_time']] = true;
    }
    return [$dates, $slots];
}
