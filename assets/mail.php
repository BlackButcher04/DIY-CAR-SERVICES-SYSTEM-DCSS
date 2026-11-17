<?php
/**
 * Sends a one-time code by email.
 *
 * Returns true when the message was handed to SMTP. When SMTP is not
 * configured the code is written to the error log instead of being shown to
 * the visitor — a code in the response is a code anyone can read.
 */
function dcss_send_otp_email(mysqli $conn, string $email, string $otp, string $subject = 'Your OTP code'): bool
{
    $host = getenv('DCSS_SMTP_HOST') ?: '';
    $user = getenv('DCSS_SMTP_USER') ?: '';
    $pass = getenv('DCSS_SMTP_PASS') ?: '';
    $from = getenv('DCSS_SMTP_FROM') ?: $user;

    if ($host === '' || $user === '' || $pass === '') {
        // Local development: no mail transport configured.
        error_log("dcss_send_otp_email: SMTP not configured; OTP for {$email} is {$otp}");
        return false;
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    $titleRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT webtitle FROM customize LIMIT 1"));
    $title    = $titleRow['webtitle'] ?? 'Workshop';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $user;
        $mail->Password   = $pass;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) (getenv('DCSS_SMTP_PORT') ?: 587);

        $mail->setFrom($from, $title);
        $mail->addAddress($email);
        $mail->Subject = $subject;
        $mail->Body    = "Your code is {$otp}. It expires in 10 minutes.\n\n"
            . "If you did not request this, ignore this message.";

        // A slow or unreachable SMTP host must not pin a web worker.
        $mail->Timeout      = 10;
        $mail->Timelimit    = 15;
        $mail->SMTPKeepAlive = false;

        $mail->send();
        return true;
    } catch (Throwable $e) {
        error_log('dcss_send_otp_email: ' . $mail->ErrorInfo);
        return false;
    }
}
