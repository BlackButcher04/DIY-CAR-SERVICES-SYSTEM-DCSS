<?php
/**
 * Writes an OTP for an email and stamps its 10-minute expiry.
 * Shared by the three OTP issuing endpoints.
 */
/**
 * True when the address already holds a code that has not expired.
 *
 * Used to decide whether a resend is worth sending. It is the address-wide
 * limit, and it is self-limiting: it caps one inbox at one message per code
 * window without ever blocking delivery, because whoever asks while a code is
 * live can already use that code.
 */
function dcss_otp_live(mysqli $conn, string $table, string $email): bool
{
    if (!in_array($table, ['admin', 'customer'], true)) {
        return false;
    }
    $stmt = mysqli_prepare(
        $conn,
        "SELECT (otp IS NOT NULL AND otp_expires_at IS NOT NULL AND otp_expires_at > NOW()) AS live
           FROM {$table} WHERE email = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $row !== null && (int) $row['live'] === 1;
}

function dcss_issue_otp(mysqli $conn, string $table, string $email, int $ttlSeconds = 600): ?string
{
    if (!in_array($table, ['admin', 'customer'], true)) {
        return null;
    }
    $otp = (string) random_int(100000, 999999);

    // otp_attempts is deliberately NOT reset while a live code is in force: it
    // is the brute-force budget for that window, and a re-issue must not hand
    // out fresh guesses.
    //
    // Order matters: MySQL evaluates SET left to right, so otp_attempts has to
    // read otp_expires_at *before* that column is overwritten. Assigning it
    // last made it compare against the new (always future) expiry, so the
    // counter never reset and a capped address was locked out permanently.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE {$table}
            SET otp_attempts = IF(otp_expires_at IS NULL OR otp_expires_at < NOW(), 0, otp_attempts),
                otp = ?,
                otp_expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND)
          WHERE email = ?"
    );
    mysqli_stmt_bind_param($stmt, "sis", $otp, $ttlSeconds, $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $otp;
}

/**
 * Consumes an OTP. Returns true only when the code is unexpired, still within
 * the attempt budget, and matches. Every rejected attempt counts.
 */
function dcss_consume_otp(mysqli $conn, string $table, string $email, string $otp, int $maxAttempts = 5): bool
{
    if (!in_array($table, ['admin', 'customer'], true)) {
        return false;
    }

    // Expiry is judged by the database clock: PHP and MySQL can sit in
    // different timezones, and comparing across them made codes outlive
    // their window.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT otp, otp_attempts,
                (otp_expires_at IS NULL OR otp_expires_at < NOW()) AS expired
           FROM {$table} WHERE email = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row || empty($row['otp'])) {
        return false;
    }
    if ((int) $row['expired'] === 1) {
        // A lapsed window always restores the budget, or the address would
        // stay locked out for good.
        $lapsed = mysqli_prepare($conn, "UPDATE {$table} SET otp = NULL, otp_expires_at = NULL, otp_attempts = 0 WHERE email = ?");
        mysqli_stmt_bind_param($lapsed, "s", $email);
        mysqli_stmt_execute($lapsed);
        mysqli_stmt_close($lapsed);
        return false;
    }
    if ((int) $row['otp_attempts'] >= $maxAttempts) {
        return false;
    }

    if (!hash_equals((string) $row['otp'], $otp)) {
        $burn = mysqli_prepare($conn, "UPDATE {$table} SET otp_attempts = otp_attempts + 1 WHERE email = ?");
        mysqli_stmt_bind_param($burn, "s", $email);
        mysqli_stmt_execute($burn);
        mysqli_stmt_close($burn);
        return false;
    }

    // Single use: clear it before the caller acts on the success.
    $clear = mysqli_prepare($conn, "UPDATE {$table} SET otp = NULL, otp_expires_at = NULL, otp_attempts = 0 WHERE email = ?");
    mysqli_stmt_bind_param($clear, "s", $email);
    mysqli_stmt_execute($clear);
    mysqli_stmt_close($clear);

    return true;
}
