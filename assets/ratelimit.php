<?php
/**
 * Server-side rate limiting for OTP issuance and verification.
 *
 * The session throttle in security.php protects one browser; this protects an
 * address or an IP across every browser, which is what stops OTP bombing.
 * Window and lockout are evaluated by the database clock so a client cannot
 * dodge them by having a skewed clock.
 */

/**
 * Count one hit against $bucket. Returns true when the caller may proceed.
 *
 * The count, the window roll and the lockout are decided in a single UPDATE so
 * two concurrent requests cannot both read the same pre-increment value and
 * slip past the limit.
 */
function dcss_rate_limit(mysqli $conn, string $bucket, int $maxHits, int $window, int $lockout): bool
{
    $bucket = substr($bucket, 0, 190);

    // Create the row if it is new; a no-op when it already exists.
    $seed = mysqli_prepare($conn,
        "INSERT IGNORE INTO otp_throttle (bucket, hits, window_start) VALUES (?, 0, NOW())");
    mysqli_stmt_bind_param($seed, "s", $bucket);
    mysqli_stmt_execute($seed);
    mysqli_stmt_close($seed);

    // One statement decides everything, then we read the post-state back.
    // Wrapped in a transaction with a row lock so the value we read is the one
    // this request produced.
    mysqli_begin_transaction($conn);

    $stmt = mysqli_prepare($conn,
        "UPDATE otp_throttle
            SET locked_until = IF(hits + 1 > ?, DATE_ADD(NOW(), INTERVAL ? SECOND), locked_until),
                hits = IF(window_start < DATE_SUB(NOW(), INTERVAL ? SECOND), 1, hits + 1),
                window_start = IF(window_start < DATE_SUB(NOW(), INTERVAL ? SECOND), NOW(), window_start)
          WHERE bucket = ?"
    );
    mysqli_stmt_bind_param($stmt, "iiiis", $maxHits, $lockout, $window, $window, $bucket);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $read = mysqli_prepare($conn,
        "SELECT hits, (locked_until IS NOT NULL AND locked_until > NOW()) AS locked
           FROM otp_throttle WHERE bucket = ? FOR UPDATE");
    mysqli_stmt_bind_param($read, "s", $bucket);
    mysqli_stmt_execute($read);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($read));
    mysqli_stmt_close($read);

    mysqli_commit($conn);

    if (!$row) {
        return false; // could not track it, so refuse
    }

    // An expired lockout is cleared on the next hit rather than here, so the
    // window above already rolled it back to one.
    return (int) $row['locked'] === 0 && (int) $row['hits'] <= $maxHits;
}

/** Best-effort client IP for bucketing. */
function dcss_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}
