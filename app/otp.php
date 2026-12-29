<?php
/**
 * One-time codes: issue, check liveness, consume.
 *
 * Codes are stored as password hashes (password_hash), never in clear text: a
 * database read or a leaked dump must not yield a usable code.
 *
 * Each code also carries a purpose ("signin" for admin sign-in, "reset" for a
 * password reset). A code issued for one flow is refused by the consumer of
 * another, so an admin reset code cannot complete sign-in step 2 — or the
 * other way round. An empty purpose means "no purpose recorded" and is only
 * used by tests and by pre-purpose rows.
 */

/**
 * True when the address (or the address + purpose) already holds a code that
 * has not expired.
 *
 * Used to decide whether a resend is worth sending. It is the address-wide
 * limit, and it is self-limiting: it caps one inbox at one message per code
 * window without ever blocking delivery, because whoever asks while a code is
 * live can already use that code.
 */
function dcss_otp_role(string $role): ?string
{
    $normalized = strtolower(trim($role));
    if ($normalized === 'admin') return 'Admin';
    if ($normalized === 'subadmin') return 'Subadmin';
    if ($normalized === 'customer') {
        return 'Customer';
    }
    return null;
}

function dcss_otp_live(mysqli $conn, string $role, string $email, string $purpose = ''): bool
{
    $roleValue = dcss_otp_role($role);
    if ($roleValue === null) {
        return false;
    }
    $purposeValue = $purpose === '' ? null : $purpose;
    $stmt = mysqli_prepare(
        $conn,
        "SELECT (otpCode IS NOT NULL AND otpExpiresAt IS NOT NULL AND otpExpiresAt > NOW()) AS live
           FROM user
          WHERE email = ?
            AND userType = ?
            AND (? IS NULL OR otpPurpose = ?)
          LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "ssss", $email, $roleValue, $purposeValue, $purposeValue);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $row !== null && (int) $row['live'] === 1;
}

/**
 * Writes a hashed OTP for an email and stamps its expiry.
 *
 * @param string $purpose 'signin' or 'reset' for production callers; '' only
 *                        for tests and legacy rows.
 */
function dcss_issue_otp(mysqli $conn, string $role, string $email, int $ttlSeconds = 600, string $purpose = ''): ?string
{
    $roleValue = dcss_otp_role($role);
    if ($roleValue === null) {
        return null;
    }
    $otp   = (string) random_int(100000, 999999);
    $hash  = password_hash($otp, PASSWORD_DEFAULT); // a 6-digit code is small, so use a slow salted hash
    $purposeValue = $purpose === '' ? null : $purpose;

    // otpAttempts is deliberately NOT reset while a live code is in force: it
    // is the brute-force budget for that window, and a re-issue must not hand
    // out fresh guesses.
    //
    // Order matters: MySQL evaluates SET left to right, so otpAttempts has to
    // read otpExpiresAt *before* that column is overwritten. Assigning it
    // last made it compare against the new (always future) expiry, so the
    // counter never reset and a capped address was locked out permanently.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE user
            SET otpAttempts = IF(otpExpiresAt IS NULL OR otpExpiresAt < NOW(), 0, otpAttempts),
                otpCode = ?,
                otpPurpose = ?,
                otpExpiresAt = DATE_ADD(NOW(), INTERVAL ? SECOND)
          WHERE email = ? AND userType = ?"
    );
    mysqli_stmt_bind_param($stmt, "ssiss", $hash, $purposeValue, $ttlSeconds, $email, $roleValue);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $otp;
}

/**
 * Consumes an OTP. Returns true only when the code is unexpired, still within
 * the attempt budget, matches the stored hash, and (when the stored code has a
 * purpose) was issued for the same purpose. Every rejected attempt counts.
 */
function dcss_consume_otp(mysqli $conn, string $role, string $email, string $otp, int $maxAttempts = 5, string $purpose = ''): bool
{
    $roleValue = dcss_otp_role($role);
    if ($roleValue === null) {
        return false;
    }

    // Expiry is judged by the database clock: PHP and MySQL can sit in
    // different timezones, and comparing across them made codes outlive
    // their window.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT otpCode AS otp, otpAttempts AS otp_attempts, otpPurpose AS otp_purpose,
                (otpExpiresAt IS NULL OR otpExpiresAt < NOW()) AS expired
           FROM user WHERE email = ? AND userType = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "ss", $email, $roleValue);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row || empty($row['otp'])) {
        return false;
    }
    if ((int) $row['expired'] === 1) {
        // A lapsed window always restores the budget, or the address would
        // stay locked out for good.
        $lapsed = mysqli_prepare($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0, otpPurpose = NULL WHERE email = ? AND userType = ?");
        mysqli_stmt_bind_param($lapsed, "ss", $email, $roleValue);
        mysqli_stmt_execute($lapsed);
        mysqli_stmt_close($lapsed);
        return false;
    }
    // A code issued for one flow must not complete another flow.
    $codePurpose = (string) ($row['otp_purpose'] ?? '');
    if ($codePurpose !== '' && !hash_equals($codePurpose, $purpose)) {
        return false;
    }
    if ((int) $row['otp_attempts'] >= $maxAttempts) {
        return false;
    }

    if (!password_verify($otp, (string) $row['otp'])) {
        $burn = mysqli_prepare($conn, "UPDATE user SET otpAttempts = otpAttempts + 1 WHERE email = ? AND userType = ?");
        mysqli_stmt_bind_param($burn, "ss", $email, $roleValue);
        mysqli_stmt_execute($burn);
        mysqli_stmt_close($burn);
        return false;
    }

    // Single use: clear it before the caller acts on the success.
    $clear = mysqli_prepare($conn, "UPDATE user SET otpCode = NULL, otpExpiresAt = NULL, otpAttempts = 0, otpPurpose = NULL WHERE email = ? AND userType = ?");
    mysqli_stmt_bind_param($clear, "ss", $email, $roleValue);
    mysqli_stmt_execute($clear);
    mysqli_stmt_close($clear);

    return true;
}
