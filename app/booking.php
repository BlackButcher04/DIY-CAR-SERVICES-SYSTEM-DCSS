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
 * Load the services chosen at checkout, de-duplicated and validated.
 *
 * @param mixed $rawIDs a scalar service id or an array of ids (the form posts service[])
 * @return array{ok:bool,message:string,services:array,ids:array,totalCents:int,amount:string}
 */
function dcss_booking_load_services(mysqli $conn, $rawIDs): array
{
    $ids = [];
    foreach ((array) $rawIDs as $raw) {
        if (is_array($raw)) {
            continue;
        }
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            continue;
        }
        $ids[$id] = $id;
    }
    if (!$ids) {
        return ['ok' => false, 'message' => 'Choose at least one service.', 'services' => [], 'ids' => [], 'totalCents' => 0, 'amount' => '0.00'];
    }

    $ids = array_values($ids);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = mysqli_prepare($conn, "SELECT servicesID, service_name, price_range, deposit FROM services WHERE servicesID IN ($marks)");
    $types = str_repeat('i', count($ids));
    mysqli_stmt_bind_param($stmt, $types, ...$ids);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $found = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $found[(int) $row['servicesID']] = $row;
    }
    mysqli_stmt_close($stmt);

    if (count($found) !== count($ids)) {
        return ['ok' => false, 'message' => 'One of the selected services is no longer available. Choose again.', 'services' => [], 'ids' => [], 'totalCents' => 0, 'amount' => '0.00'];
    }

    $services = [];
    $totalCents = 0;
    foreach ($ids as $id) {
        $service = $found[$id];
        $cents = (int) round((float) ($service['deposit'] ?? 0) * 100);
        if ($cents <= 0) {
            return ['ok' => false, 'message' => 'A selected service has no deposit set. Please contact the workshop.', 'services' => [], 'ids' => [], 'totalCents' => 0, 'amount' => '0.00'];
        }
        $totalCents += $cents;
        $services[] = $service;
    }

    return [
        'ok' => true,
        'message' => '',
        'services' => $services,
        'ids' => $ids,
        'totalCents' => $totalCents,
        'amount' => number_format($totalCents / 100, 2, '.', ''),
    ];
}

/**
 * Reserve a slot and return the new booking id. One or more selected services
 * are stored as booking_service rows; the payment deposit is the exact sum of
 * those services' deposits.
 *
 * The booking row is created as Pending Payment and a payment row holds the amount, the
 * payment status and (later) the gateway bill number. The caller either
 * attaches a bill (dcss_booking_attach_bill) or releases the row
 * (dcss_booking_release) when the gateway refuses.
 *
 * @return array{ok:bool,code:string,message:string,bookingID:?int}
 *         code is one of: ok, full, duplicate, invalid, error
 */
function dcss_booking_reserve(
    mysqli $conn,
    array $customize,
    int $vehicleID,
    array $serviceIDs,
    string $date,
    string $time
): array {
    $selected = dcss_booking_load_services($conn, $serviceIDs);
    if (!$selected['ok']) {
        return ['ok' => false, 'code' => 'invalid', 'message' => $selected['message'], 'bookingID' => null];
    }
    $depositAmount = $selected['amount'];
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
                     OR (status = 'Pending Payment'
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
            "INSERT INTO booking (vehicleID, booking_date, booking_time, status)
             VALUES (?, ?, ?, 'Pending Payment')"
        );
        mysqli_stmt_bind_param($stmt, 'iss', $vehicleID, $date, $time);
        mysqli_stmt_execute($stmt);
        $bookingID = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO booking_service (bookingID, servicesID)
             VALUES (?, ?)"
        );
        foreach ($selected['services'] as $service) {
            $serviceID = (int) $service['servicesID'];
            mysqli_stmt_bind_param($stmt, 'ii', $bookingID, $serviceID);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO payment (bookingID, depositAmount, paymentStatus)
             VALUES (?, ?, 'Invalid')"
        );
        mysqli_stmt_bind_param($stmt, 'is', $bookingID, $depositAmount);
        mysqli_stmt_execute($stmt);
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
        "UPDATE payment p
           JOIN booking b ON b.bookingID = p.bookingID
            SET p.billNum = ?
          WHERE p.bookingID = ?
            AND p.paymentStatus = 'Invalid'
            AND p.billNum IS NULL
            AND b.status = 'Pending Payment'"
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
        "DELETE b FROM booking b
          WHERE b.bookingID = ?
            AND b.status = 'Pending Payment'
            AND NOT EXISTS (
                SELECT 1 FROM payment p
                 WHERE p.bookingID = b.bookingID AND p.billNum IS NOT NULL
            )"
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
             OR (status = 'Pending Payment'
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
