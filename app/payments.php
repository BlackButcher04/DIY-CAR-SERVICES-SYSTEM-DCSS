<?php
/**
 * toyyibPay integration: create a bill, then verify and settle it exactly once.
 *
 * The browser is never trusted. Both the customer's return URL and toyyibPay's
 * server callback go through dcss_toyyib_settle(), which asks the gateway for
 * the transaction list and only moves the booking to "Book Successful" when the
 * gateway reports a paid status with the expected amount. A bill that cannot be
 * verified leaves the booking untouched and is logged; nothing is ever deleted.
 */

/** Host for the API calls and the redirect. */
function dcss_toyyib_host(): string
{
    return (getenv('DCSS_TOYYIB_SANDBOX') === '0') ? 'toyyibpay.com' : 'dev.toyyibpay.com';
}

/** Base URL used for the return and callback links. */
function dcss_site_url(): string
{
    return rtrim(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
}

/**
 * Create a bill for a deposit.
 *
 * @param array $customize  Row from `customize` (secret_key, category_code).
 * @param array $fields     billAmount (cents), billName, billDescription, billTo,
 *                          billEmail, billPhone, billExternalReferenceNo.
 * @return string|null      Bill code, or null when the gateway refused / was unreachable.
 */
function dcss_toyyib_create_bill(array $customize, array $fields): ?string
{
    if (empty($customize['secret_key']) || empty($customize['category_code'])) {
        error_log('dcss_toyyib_create_bill: gateway credentials are not configured');
        return null;
    }

    $payload = array_merge([
        'userSecretKey'           => $customize['secret_key'],
        'categoryCode'            => $customize['category_code'],
        'billName'                => 'Deposit Payment',
        'billDescription'         => 'Deposit payment',
        'billPriceSetting'        => 1,
        'billPayorInfo'           => 1,
        'billAmount'              => 0,
        'billReturnUrl'           => dcss_site_url() . '/customer/current_booking_record.php',
        'billCallbackUrl'         => dcss_site_url() . '/payment_callback.php',
        'billExternalReferenceNo' => 'DCSS-' . bin2hex(random_bytes(8)),
        'billTo'                  => '',
        'billEmail'               => '',
        'billPhone'               => '',
        'billSplitPayment'        => 0,
        'billSplitPaymentArgs'    => '',
        'billPaymentChannel'      => '0',
        'billContentEmail'        => 'Thank you for choosing our service!',
        'billChargeToCustomer'    => 1,
        'billExpiryDate'          => '',
        'billExpiryDays'          => 3,
    ], $fields);

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_POST, 1);
    curl_setopt($curl, CURLOPT_URL, 'https://' . dcss_toyyib_host() . '/index.php/api/createBill');
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($curl, CURLOPT_TIMEOUT, 15);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);

    $result = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error  = curl_error($curl);
    curl_close($curl);

    $decoded = json_decode((string) $result, true);
    if (is_array($decoded) && !empty($decoded[0]['BillCode'])) {
        return (string) $decoded[0]['BillCode'];
    }

    error_log(sprintf(
        'dcss_toyyib_create_bill: no bill code (http=%s, error=%s)',
        $status,
        $error ?: 'none'
    ));
    return null;
}

/**
 * Fetch the transactions recorded against a bill.
 *
 * @return array<int,array<string,mixed>>|null Null when the gateway cannot be
 *         asked or answers with something unexpected.
 */
function dcss_toyyib_transactions(array $customize, string $billcode): ?array
{
    if (empty($customize['secret_key']) || $billcode === '') {
        return null;
    }

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_POST, 1);
    curl_setopt($curl, CURLOPT_URL, 'https://' . dcss_toyyib_host() . '/index.php/api/getBillTransactions');
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($curl, CURLOPT_TIMEOUT, 15);
    curl_setopt($curl, CURLOPT_POSTFIELDS, [
        'billCode'  => $billcode,
        'secretKey' => $customize['secret_key'],
    ]);

    $result = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error  = curl_error($curl);
    curl_close($curl);

    $decoded = json_decode((string) $result, true);
    if ($status !== 200 || !is_array($decoded) || !is_array($decoded[0] ?? null)) {
        error_log(sprintf(
            'dcss_toyyib_transactions: unverified bill %s (http=%s, error=%s)',
            $billcode,
            $status,
            $error ?: 'none'
        ));
        return null;
    }

    return $decoded;
}

/**
 * Settle a booking from its bill code: verify with toyyibPay, then update once.
 *
 * @return array{ok:bool,changed:int,message:string,bookingID:?int}
 */
function dcss_toyyib_settle(mysqli $conn, array $customize, string $billcode): array
{
    $billcode = trim($billcode);
    if ($billcode === '' || strlen($billcode) > 64) {
        return ['ok' => false, 'changed' => 0, 'message' => 'That payment reference is not valid.', 'bookingID' => null];
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT b.bookingID, b.status, p.paymentStatus, p.depositAmount
           FROM booking b
           JOIN payment p ON p.bookingID = b.bookingID
          WHERE p.billNum = ?
          LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 's', $billcode);
    mysqli_stmt_execute($stmt);
    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$booking) {
        error_log('dcss_toyyib_settle: no booking for bill ' . $billcode);
        return ['ok' => false, 'changed' => 0, 'message' => 'We could not find that booking.', 'bookingID' => null];
    }
    $bookingID = (int) $booking['bookingID'];

    if ($booking['paymentStatus'] === 'Valid') {
        return ['ok' => true, 'changed' => 0, 'message' => 'Payment already confirmed. Thank you!', 'bookingID' => $bookingID];
    }

    $transactions = dcss_toyyib_transactions($customize, $billcode);
    if ($transactions === null) {
        return [
            'ok'      => false,
            'changed' => 0,
            'message' => 'We could not confirm the payment with the gateway yet. Your booking is saved — this page will update once it is confirmed.',
            'bookingID' => $bookingID,
        ];
    }

    // The newest paid transaction wins; toyyibPay reports status "1" for success.
    $paid = null;
    foreach ($transactions as $txn) {
        if (is_array($txn) && (string) ($txn['billpaymentStatus'] ?? '') === '1') {
            $paid = $txn;
            break;
        }
    }
    if ($paid === null) {
        return [
            'ok'      => false,
            'changed' => 0,
            'message' => 'The payment has not been completed yet. If you were charged, it will appear here shortly.',
            'bookingID' => $bookingID,
        ];
    }

    $expected = (float) $booking['depositAmount'];
    $received = isset($paid['billpaymentAmount']) ? (float) $paid['billpaymentAmount'] : null;
    if ($received === null || abs($received - $expected) > 0.01) {
        error_log(sprintf(
            'dcss_toyyib_settle: amount mismatch for bill %s (expected %.2f, gateway %s)',
            $billcode,
            $expected,
            $received === null ? 'missing' : $received
        ));
        return ['ok' => false, 'changed' => 0, 'message' => 'The amount paid did not match the deposit. Please contact the workshop.', 'bookingID' => $bookingID];
    }

    try {
        mysqli_begin_transaction($conn);

        $method = isset($paid['billpaymentMethod']) ? (string) $paid['billpaymentMethod'] : '';
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE payment
                SET paymentStatus = 'Valid',
                    paymentDate = COALESCE(paymentDate, NOW()),
                    paymentMethod = COALESCE(NULLIF(?, ''), paymentMethod)
              WHERE bookingID = ? AND paymentStatus = 'Invalid'"
        );
        mysqli_stmt_bind_param($stmt, 'si', $method, $bookingID);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE booking
                    SET status = 'Book Successful'
                  WHERE bookingID = ? AND status = 'Pending Payment'"
            );
            mysqli_stmt_bind_param($stmt, 'i', $bookingID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        mysqli_commit($conn);
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conn);
        error_log('dcss_toyyib_settle: could not record payment for booking ' . $bookingID . ': ' . $e->getMessage());
        return ['ok' => false, 'changed' => 0, 'message' => 'We could not record the payment. Please try again.', 'bookingID' => $bookingID];
    }

    if ($changed > 0) {
        error_log(sprintf('dcss_toyyib_settle: booking %d paid via bill %s', $bookingID, $billcode));
    }

    return ['ok' => true, 'changed' => max(0, $changed), 'message' => 'Thank you! Your payment was successful.', 'bookingID' => $bookingID];
}
