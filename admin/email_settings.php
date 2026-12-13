<?php
    include('header_admin.php');
    require_once __DIR__ . '/../assets/mailer.php';

    $cfg    = dcss_mail_settings($conn);
    $row    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mail_settings WHERE id = 1"));
    $stored = $row !== null;
    $hasPassword = $stored && (string) ($row['password_enc'] ?? '') !== '';
    $encryptedAtRest = dcss_mail_key() !== null;
?>

<div class="page-head">
    <div>
        <h1>Email settings</h1>
        <p>Where one-time codes and pickup notices are sent from.</p>
    </div>
</div>

<?php if ($cfg['source'] === 'db' && dcss_mail_configured($cfg)): ?>
    <div class="notice notice-info" style="margin-bottom:16px">
        <i data-lucide="check-circle"></i>
        <span>Using the settings saved on this page. The <code>DCSS_SMTP_*</code> environment is ignored while a host is set here.</span>
    </div>
<?php elseif ($cfg['source'] === 'db'): ?>
    <div class="notice notice-warn" style="margin-bottom:16px">
        <i data-lucide="alert-triangle"></i>
        <span>Saved, but incomplete: a host, username and password are all required before mail is sent.</span>
    </div>
<?php elseif ($cfg['source'] === 'env'): ?>
    <div class="notice notice-info" style="margin-bottom:16px">
        <i data-lucide="terminal"></i>
        <span>Currently using the <code>DCSS_SMTP_*</code> environment. Save this form to take over from it.</span>
    </div>
<?php else: ?>
    <div class="notice notice-warn" style="margin-bottom:16px">
        <i data-lucide="alert-triangle"></i>
        <span>Mail is not configured — one-time codes are written to the PHP error log instead of being emailed.</span>
    </div>
<?php endif; ?>

<?php if ($hasPassword && !$encryptedAtRest): ?>
    <div class="notice notice-warn" style="margin-bottom:16px">
        <i data-lucide="shield-off"></i>
        <span>The SMTP password is stored unencrypted because <code>DCSS_MAIL_KEY</code> is not set. Set it in the environment to encrypt the stored password.</span>
    </div>
<?php endif; ?>

<section class="card" style="max-width:880px">
    <div class="card-head">
        <h2>Outgoing mail</h2>
        <span class="pill"><i data-lucide="mail"></i> SMTP</span>
    </div>

    <form action="email_settings_save.php" method="POST" autocomplete="off">
<?= dcss_csrf_field() ?>
        <div class="card-body stack">
            <div class="form-grid">
                <div class="field">
                    <label for="host">SMTP host</label>
                    <input id="host" type="text" name="host" value="<?= htmlspecialchars((string) $cfg['host']) ?>" placeholder="smtp.gmail.com" required>
                    <span class="hint">Hostname or IP of the mail server.</span>
                </div>
                <div class="field">
                    <label for="port">Port</label>
                    <input id="port" type="number" name="port" min="1" max="65535" value="<?= (int) $cfg['port'] ?>" required>
                    <span class="hint">587 for STARTTLS, 465 for SSL.</span>
                </div>
                <div class="field">
                    <label for="secure">Security</label>
                    <select id="secure" name="secure">
                        <option value="tls"<?= $cfg['secure'] === 'tls' ? ' selected' : '' ?>>STARTTLS (587)</option>
                        <option value="ssl"<?= $cfg['secure'] === 'ssl' ? ' selected' : '' ?>>SSL (465)</option>
                        <option value="none"<?= $cfg['secure'] === 'none' ? ' selected' : '' ?>>None</option>
                    </select>
                </div>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" value="<?= htmlspecialchars((string) $cfg['username']) ?>" placeholder="you@gmail.com" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" value="" autocomplete="new-password"
                           placeholder="<?= $hasPassword ? 'Saved — leave blank to keep it' : 'App password from your mail provider' ?>">
                    <span class="hint">Write-only: the saved password is never shown again.</span>
                </div>
                <div class="field">
                    <label for="from_email">From address</label>
                    <input id="from_email" type="email" name="from_email" value="<?= htmlspecialchars((string) $cfg['from_email']) ?>" placeholder="Same as the username if left empty">
                </div>
                <div class="field">
                    <label for="from_name">From name</label>
                    <input id="from_name" type="text" name="from_name" value="<?= htmlspecialchars($cfg['source'] === 'db' ? (string) $cfg['from_name'] : '') ?>" placeholder="<?= htmlspecialchars((string) $cfg['from_name']) ?>">
                </div>
            </div>

            <?php if ($stored && !empty($row['updated_at'])): ?>
                <p class="hint">Last saved <?= htmlspecialchars((string) $row['updated_at']) ?>.</p>
            <?php endif; ?>
        </div>

        <div class="card-foot row" style="justify-content:space-between">
            <div class="row" style="gap:8px">
                <button class="btn btn-soft" type="submit" name="action" value="clear"
                        onclick="return confirm('Clear the saved mail settings and fall back to the environment?')">
                    <i data-lucide="rotate-ccw"></i> Clear
                </button>
                <button class="btn btn-soft" type="submit" name="action" value="test">
                    <i data-lucide="send"></i> Send test email
                </button>
            </div>
            <button class="btn btn-primary" type="submit" name="action" value="save">
                <i data-lucide="save"></i> Save settings
            </button>
        </div>
    </form>
</section>

</main>
</div>
</div>
<script src="../assets/js/dcss.js"></script>
<?php mysqli_close($conn); ?>
<?php
    if (isset($_SESSION['message_error'])) {
        echo "<script>Swal.fire({icon:'error',title:'Mail settings',text:'" . htmlspecialchars($_SESSION['message_error']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    } elseif (isset($_SESSION['message_ok'])) {
        echo "<script>Swal.fire({icon:'success',title:'Mail settings',text:'" . htmlspecialchars($_SESSION['message_ok']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    } else {
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    }
?>
</body>
</html>
