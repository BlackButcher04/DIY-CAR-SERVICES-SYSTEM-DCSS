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
 * @param string $bucket  e.g. "otp:issue:email:user@example.com"
 * @param int    $maxHits allowed hits per window
 * @param int    $window  window length in seconds
 * @param int    $lockout seconds to refuse once the limit is passed
 */
function dcss_rate_limit(mysqli $conn, string $bucket, int $maxHits, int $window, int $lockout): bool
{
    $bucket = substr($bucket, 0, 190);

    // Refuse immediately while locked out.
    $stmt = mysqli_prepare($conn, "SELECT locked_until FROM otp_throttle WHERE bucket = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $bucket);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($row && $row['locked_until'] !== null) {
        $still = mysqli_fetch_assoc(mysqli_query(
            $conn,
            "SELECT (locked_until > NOW()) AS locked FROM otp_throttle WHERE bucket = '" . mysqli_real_escape_string($conn, $bucket) . "'"
        ));
        if ((int) ($still['locked'] ?? 0) === 1) {
            return false;
        }
        // Lockout expired: start a fresh window.
        $reset = mysqli_prepare($conn, "UPDATE otp_throttle SET hits = 0, window_start = NOW(), locked_until = NULL WHERE bucket = ?");
        mysqli_stmt_bind_param($reset, "s", $bucket);
        mysqli_stmt_execute($reset);
        mysqli_stmt_close($reset);
    }

    // Start or roll the window, then take a hit atomically.
    $upsert = mysqli_prepare($conn,
        "INSERT INTO otp_throttle (bucket, hits, window_start)
              VALUES (?, 1, NOW())
         ON DUPLICATE KEY UPDATE
              hits = IF(window_start < DATE_SUB(NOW(), INTERVAL ? SECOND), 1, hits + 1),
              window_start = IF(window_start < DATE_SUB(NOW(), INTERVAL ? SECOND), NOW(), window_start)"
    );
    mysqli_stmt_bind_param($upsert, "sii", $bucket, $window, $window);
    mysqli_stmt_execute($upsert);
    mysqli_stmt_close($upsert);

    $current = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT hits FROM otp_throttle WHERE bucket = '" . mysqli_real_escape_string($conn, $bucket) . "'"
    ));
    $hits = (int) ($current['hits'] ?? 0);

    if ($hits > $maxHits) {
        $lock = mysqli_prepare($conn, "UPDATE otp_throttle SET locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE bucket = ?");
        mysqli_stmt_bind_param($lock, "is", $lockout, $bucket);
        mysqli_stmt_execute($lock);
        mysqli_stmt_close($lock);
        return false;
    }

    return true;
}

/** Best-effort client IP for bucketing. */
function dcss_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}
