<?php
/**
 * One-time web installer.
 *
 * A fresh clone has no database yet. This page reads the database settings from
 * the server environment / project-root .env, creates the database when it is
 * missing, imports database/dcss.sql (empty schema) and database/seed.sql (the
 * single neutral `customize` row), then asks for the first admin account.
 *
 * As soon as an admin exists the installer refuses to do anything and points
 * at the login page. It never prints credentials or configuration values.
 */
require_once __DIR__ . '/app/security.php';
require_once __DIR__ . '/app/env.php';
dcss_session_start();

$host = getenv('DCSS_DB_HOST') ?: 'localhost';
$user = getenv('DCSS_DB_USER') ?: 'root';
$pass = getenv('DCSS_DB_PASS');
if ($pass === false) {
    $pass = 'root';
}
$name = getenv('DCSS_DB_NAME') ?: 'dcss';

$error  = '';
$done   = false;
$locked = false;

/** Run a .sql file (schema/seed) through mysqli_multi_query. */
function dcss_install_run_sql(mysqli $db, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . basename($path));
    }
    if (!$db->multi_query($sql)) {
        throw new RuntimeException($db->error);
    }
    do {
        $res = $db->store_result();
        if ($res instanceof mysqli_result) {
            $res->free();
        }
    } while ($db->more_results() && $db->next_result());
    if ($db->errno) {
        throw new RuntimeException($db->error);
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    $error = 'DCSS_DB_NAME may only contain letters, digits and underscores.';
    $locked = true;
} else {
    try {
        $db = mysqli_connect($host, $user, $pass);

        // Create the database on first run (the DB user needs CREATE rights).
        $like = $db->real_escape_string($name);
        $exists = $db->query("SHOW DATABASES LIKE '$like'")->num_rows > 0;
        if (!$exists) {
            $db->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        }
        $db->select_db($name);

        // Schema missing → import both files. Present → only make sure the seed row exists.
        $hasAdminTable = $db->query("SHOW TABLES LIKE 'admin'")->num_rows > 0;
        $hasCustomize  = $db->query("SHOW TABLES LIKE 'customize'")->num_rows > 0;
        if (!$hasAdminTable) {
            dcss_install_run_sql($db, __DIR__ . '/database/dcss.sql');
            dcss_install_run_sql($db, __DIR__ . '/database/seed.sql');
        } elseif ($hasCustomize) {
            $rows = (int) $db->query('SELECT COUNT(*) AS n FROM customize')->fetch_assoc()['n'];
            if ($rows === 0) {
                dcss_install_run_sql($db, __DIR__ . '/database/seed.sql');
            }
        }

        $adminCount = (int) $db->query('SELECT COUNT(*) AS n FROM admin')->fetch_assoc()['n'];

        if ($adminCount > 0) {
            $locked = true; // already installed — nothing to do here any more
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!dcss_csrf_verify()) {
                $error = 'Your session expired. Reload the page and try again.';
            } else {
                $email    = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
                $fname    = trim((string) ($_POST['fname'] ?? ''));
                $lname    = trim((string) ($_POST['lname'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                $confirm  = (string) ($_POST['confirm'] ?? '');

                if ($email === false) {
                    $error = 'Enter a valid admin email address.';
                } elseif ($fname === '' || $lname === '' || mb_strlen($fname) > 100 || mb_strlen($lname) > 100) {
                    $error = 'Enter the admin first and last name.';
                } elseif (strlen($password) < 8
                    || !preg_match('/[a-z]/', $password)
                    || !preg_match('/[A-Z]/', $password)
                    || !preg_match('/\d/', $password)) {
                    $error = 'Use at least 8 characters with an uppercase letter, a lowercase letter and a number.';
                } elseif ($password !== $confirm) {
                    $error = 'The two passwords do not match.';
                } else {
                    // Re-check just before writing: another tab may have finished first.
                    $adminCount = (int) $db->query('SELECT COUNT(*) AS n FROM admin')->fetch_assoc()['n'];
                    if ($adminCount > 0) {
                        $locked = true;
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("INSERT INTO user (firstName, lastName, email, password, phoneNo, userType) VALUES (?, ?, ?, ?, '', 'Admin')");
                        $stmt->bind_param('ssss', $fname, $lname, $email, $hash);
                        $stmt->execute();
                        $stmt->close();
                        $newAdminID = (int) $db->insert_id;
                        $stmt = $db->prepare("INSERT INTO admin (userID) VALUES (?)");
                        $stmt->bind_param('i', $newAdminID);
                        $stmt->execute();
                        $stmt->close();
                        // Sign the new admin in directly: a sign-in code can only be
                        // emailed once SMTP is configured, which happens in the console.
                        dcss_login_reset();
                        dcss_session_regenerate();
                        $_SESSION['adminID'] = $newAdminID;
                        $_SESSION['userID']  = $newAdminID;
                        $_SESSION['userType'] = 'Admin';
                        $_SESSION['email']   = $email;
                        $_SESSION['status']  = 'Admin';
                        $_SESSION['lname']   = $lname;
                        $_SESSION['fname']   = $fname;
                        $_SESSION['firstName'] = $fname;
                        $_SESSION['message_ok'] = "Login Successfully! Welcome, $lname";
                        $done = true;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('install.php: ' . $e->getMessage());
        $error = 'The database could not be prepared. Check DCSS_DB_HOST / DCSS_DB_USER / DCSS_DB_PASS / DCSS_DB_NAME in .env, '
            . 'make sure MySQL is running, and that the database user may create the database (or create it beforehand). '
            . 'If you prefer, import database/dcss.sql and database/seed.sql manually — see README.';
    }
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install · DCSS</title>
    <link rel="stylesheet" href="assets/css/dcss.css">
    <script src="assets/js/dcss.js" defer></script>
</head>
<body style="--brand:#4f46e5;">
<div class="auth" style="grid-template-columns:1fr">
    <main class="auth-panel" style="background:var(--bg)">
        <div class="auth-form">
            <div class="head">
                <span class="auth-badge"><i data-lucide="database" style="width:13px;height:13px"></i> Setup</span>
                <h1 style="margin-top:12px">Install DCSS</h1>
            </div>

            <?php if ($error !== ''): ?>
                <div class="notice notice-bad" style="margin-bottom:16px">
                    <i data-lucide="alert-triangle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($done): ?>
                <div class="notice notice-info" style="margin-bottom:16px">
                    <i data-lucide="check-circle"></i>
                    <span>The database is ready, your admin account exists and you are signed in. This installer is now closed.</span>
                </div>
                <p>Next: in the admin console open <strong>Email settings</strong> (SMTP, so future sign-in codes can be emailed)
                   and <strong>Payment gateway</strong> (your toyyibPay key and category code).</p>
                <a class="btn btn-brand btn-lg btn-block" href="admin/dashboard.php">Open the admin console</a>

            <?php elseif ($locked): ?>
                <div class="notice notice-info" style="margin-bottom:16px">
                    <i data-lucide="lock"></i>
                    <span>DCSS is already installed. The one-time installer does not run again.</span>
                </div>
                <a class="btn btn-brand btn-lg btn-block" href="auth/login.php">Go to sign in</a>
                <p class="alt">Admin console: <a class="link" href="auth/admin/login.php">auth/admin/login.php</a></p>

            <?php else: ?>
                <p>Your database is connected and the tables are ready. Create the first admin account — you will use it to
                   configure the workshop, services, payment gateway and email settings.</p>
                <form action="install.php" method="post" autocomplete="off">
                    <?= dcss_csrf_field() ?>
                    <div class="form-grid">
                        <div class="field span-2">
                            <label for="i-email">Admin email</label>
                            <input id="i-email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required>
                        </div>
                        <div class="field">
                            <label for="i-fname">First name</label>
                            <input id="i-fname" type="text" name="fname" placeholder="First name" required>
                        </div>
                        <div class="field">
                            <label for="i-lname">Last name</label>
                            <input id="i-lname" type="text" name="lname" placeholder="Last name" required>
                        </div>
                        <div class="field">
                            <label for="i-pass">Password</label>
                            <input id="i-pass" type="password" name="password" placeholder="Min. 8 characters" autocomplete="new-password" required>
                            <span class="hint">8+ characters, uppercase, lowercase and a number.</span>
                        </div>
                        <div class="field">
                            <label for="i-confirm">Confirm password</label>
                            <input id="i-confirm" type="password" name="confirm" placeholder="Repeat password" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button class="btn btn-brand btn-lg btn-block" type="submit" style="margin-top:6px">Finish setup</button>
                </form>
                <p class="alt">Prefer the command line? See <code>database/README.md</code>.</p>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
