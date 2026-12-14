<?php
/**
 * One place that resolves outgoing-mail settings and builds a configured
 * PHPMailer.
 *
 * Precedence: a host saved from Admin → Email settings wins; when that row is
 * empty the DCSS_SMTP_* environment is used. Either way callers get the same
 * shape, so the OTP sender and the "car is ready" email share one code path.
 *
 * The password is stored prefixed:
 *   enc:v1:<base64>  AES-256-GCM, key from DCSS_MAIL_KEY
 *   raw:<plain>      no DCSS_MAIL_KEY set; the settings page warns about it
 */

/** Load PHPMailer's autoloader once. */
function dcss_mail_autoload(): void
{
    require_once __DIR__ . '/../vendor/autoload.php';
}

/** 32-byte key derived from DCSS_MAIL_KEY, or null when it is not configured. */
function dcss_mail_key(): ?string
{
    $key = getenv('DCSS_MAIL_KEY');
    if ($key === false || $key === '') {
        return null;
    }
    return hash('sha256', $key, true);
}

/** Encrypt for storage. Returns the storable string. */
function dcss_mail_encrypt(string $plain): string
{
    $key = dcss_mail_key();
    if ($key === null) {
        return 'raw:' . $plain;
    }
    $iv     = random_bytes(12);
    $tag    = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) {
        error_log('dcss_mail_encrypt: encryption failed');
        return 'raw:' . $plain;
    }
    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

/** Decrypt a stored value; '' when it cannot be read. */
function dcss_mail_decrypt(string $stored): string
{
    if ($stored === '') {
        return '';
    }
    if (str_starts_with($stored, 'raw:')) {
        return substr($stored, 4);
    }
    if (!str_starts_with($stored, 'enc:v1:')) {
        // A value written before this format: treat it as plain text.
        return $stored;
    }
    $key = dcss_mail_key();
    if ($key === null) {
        error_log('dcss_mail_decrypt: stored password is encrypted but DCSS_MAIL_KEY is not set');
        return '';
    }
    $blob = base64_decode(substr($stored, 7), true);
    if ($blob === false || strlen($blob) < 29) {
        return '';
    }
    $iv     = substr($blob, 0, 12);
    $tag    = substr($blob, 12, 16);
    $cipher = substr($blob, 28);
    $plain  = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

/** Normalise the security mode. */
function dcss_mail_secure(string $value): string
{
    $value = strtolower(trim($value));
    return in_array($value, ['tls', 'ssl', 'none'], true) ? $value : 'tls';
}

/**
 * Effective settings.
 *
 * @return array{host:string,port:int,secure:string,username:string,password:string,
 *               from_email:string,from_name:string,source:string}
 *         source is db (saved on the page), env (DCSS_SMTP_*), or none.
 */
function dcss_mail_settings(mysqli $conn): array
{
    $cfg = [
        'host'       => '',
        'port'       => 587,
        'secure'     => 'tls',
        'username'   => '',
        'password'   => '',
        'from_email' => '',
        'from_name'  => '',
        'source'     => 'none',
    ];

    $row = null;
    try {
        $result = mysqli_query(
            $conn,
            'SELECT host, port, secure, username, password_enc, from_email, from_name FROM mail_settings WHERE id = 1'
        );
        $row = $result ? mysqli_fetch_assoc($result) : null;
    } catch (mysqli_sql_exception $e) {
        // The table is optional until the upgrade is applied.
        error_log('dcss_mail_settings: ' . $e->getMessage());
    }

    if ($row && (string) $row['host'] !== '') {
        $cfg['host']       = (string) $row['host'];
        $cfg['port']       = (int) $row['port'] ?: 587;
        $cfg['secure']     = dcss_mail_secure((string) $row['secure']);
        $cfg['username']   = (string) $row['username'];
        $cfg['password']   = dcss_mail_decrypt((string) ($row['password_enc'] ?? ''));
        $cfg['from_email'] = (string) $row['from_email'];
        $cfg['from_name']  = (string) $row['from_name'];
        $cfg['source']     = 'db';
    } else {
        $host = getenv('DCSS_SMTP_HOST');
        if ($host !== false && $host !== '') {
            $cfg['host']       = $host;
            $cfg['port']       = (int) (getenv('DCSS_SMTP_PORT') ?: 587);
            $cfg['username']   = (string) (getenv('DCSS_SMTP_USER') ?: '');
            $cfg['password']   = (string) (getenv('DCSS_SMTP_PASS') ?: '');
            $cfg['from_email'] = (string) (getenv('DCSS_SMTP_FROM') ?: $cfg['username']);
            $cfg['source']     = 'env';
        }
    }

    // The workshop name is a nicer default sender name than "Workshop".
    if ($cfg['from_name'] === '') {
        $title = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT webtitle FROM customize LIMIT 1'));
        $cfg['from_name'] = trim((string) ($title['webtitle'] ?? '')) ?: 'Workshop';
    }
    if ($cfg['from_email'] === '') {
        $cfg['from_email'] = $cfg['username'];
    }

    return $cfg;
}

/** True when a message can actually be sent. */
function dcss_mail_configured(array $cfg): bool
{
    return $cfg['host'] !== '' && $cfg['username'] !== '' && $cfg['password'] !== '';
}

/**
 * Build a configured PHPMailer from effective settings.
 * Short timeouts: a dead SMTP host must not pin a web worker.
 */
function dcss_mailer(array $cfg)
{
    dcss_mail_autoload();

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host     = $cfg['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $cfg['username'];
    $mail->Password = $cfg['password'];
    $mail->Port     = (int) $cfg['port'];

    if ($cfg['secure'] === 'ssl') {
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($cfg['secure'] === 'none') {
        $mail->SMTPSecure  = '';
        $mail->SMTPAutoTLS = false;
    } else {
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    }

    $mail->Timeout       = 10;
    $mail->Timelimit     = 15;
    $mail->SMTPKeepAlive = false;
    $mail->setFrom($cfg['from_email'] ?: $cfg['username'], $cfg['from_name'] ?: 'Workshop');

    return $mail;
}

/**
 * Send one plain-text message.
 *
 * @return array{ok:bool,error:string,source:string}
 */
function dcss_send_mail(mysqli $conn, string $to, string $subject, string $body, ?array $cfg = null): array
{
    $cfg ??= dcss_mail_settings($conn);

    if (!dcss_mail_configured($cfg)) {
        return ['ok' => false, 'error' => 'Mail is not configured yet.', 'source' => $cfg['source']];
    }

    try {
        $mail = dcss_mailer($cfg);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->send();
        return ['ok' => true, 'error' => '', 'source' => $cfg['source']];
    } catch (Throwable $e) {
        $error = $mail->ErrorInfo ?: $e->getMessage();
        error_log('dcss_send_mail: ' . $error);
        return ['ok' => false, 'error' => $error, 'source' => $cfg['source']];
    }
}
