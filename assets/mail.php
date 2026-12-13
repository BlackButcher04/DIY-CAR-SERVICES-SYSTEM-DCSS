<?php
/**
 * Sends a one-time code by email.
 *
 * Settings come from assets/mailer.php — the ones saved in Admin → Email
 * settings, or the DCSS_SMTP_* environment when that page is empty. When mail
 * is not configured the code is written to the error log instead of being
 * shown to the visitor: a code in the response is a code anyone can read.
 */
require_once __DIR__ . '/mailer.php';

function dcss_send_otp_email(mysqli $conn, string $email, string $otp, string $subject = 'Your OTP code'): bool
{
    $cfg = dcss_mail_settings($conn);

    if (!dcss_mail_configured($cfg)) {
        // Local development: no mail transport configured.
        error_log("dcss_send_otp_email: SMTP not configured; OTP for {$email} is {$otp}");
        return false;
    }

    $body = "Your code is {$otp}. It expires in 10 minutes.\n\n"
        . "If you did not request this, ignore this message.";

    return dcss_send_mail($conn, $email, $subject, $body, $cfg)['ok'];
}
