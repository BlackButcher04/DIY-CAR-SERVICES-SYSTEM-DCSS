<?php
require_once __DIR__ . '/../../app/security.php';
require_once __DIR__ . '/../../app/otp.php';
dcss_session_start();
include "../../app/connection.php";
    require_once __DIR__ . '/../../app/access.php';
require_once __DIR__ . '/../../app/ui.php';

#Retrieve data of design set by garage from database
$customize_sql = "SELECT * FROM customize";
$customize_execute = mysqli_query($conn, $customize_sql);
$customize = mysqli_fetch_array($customize_execute);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !dcss_csrf_verify()) {
    http_response_code(403);
    die("<script>alert('Your session expired. Request a new code.');
    window.location.href='forgot_password.php';</script>");
}

if (isset($_POST['email']) && isset($_POST['otp'])) {
    $email = $_POST['email'];
    $otp = $_POST['otp'];

    // Expiry, attempt cap and single use are enforced inside the helper.
    $resetStaff = dcss_staff_by_email($conn, $email);
    if (dcss_staff_allowed($resetStaff) && dcss_consume_otp($conn, strtolower($resetStaff['userType']), $email, (string) $otp, purpose: 'reset')) {
        // OTP consumed: bind the verified identity to the session so the reset
        // form cannot name another account.
        $_SESSION['admin_reset_email'] = $email;
        $stmt2 = mysqli_prepare($conn, "UPDATE user SET otpCode = NULL WHERE email = ? AND userType IN ('Admin','Subadmin')");
        mysqli_stmt_bind_param($stmt2, "s", $email);

        if (mysqli_stmt_execute($stmt2)) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New admin password · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= htmlspecialchars('../../' . substr($customize['logo'], 3)) ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/dcss.css">
    <?= dcss_theme_head() ?>
    <script src="../../assets/js/dcss.js" defer></script>
</head>
<body style="--brand: <?= dcss_brand($customize['colour'] ?? 'deep-purple') ?>;">
<div class="auth" style="grid-template-columns:1fr">
    <main class="auth-panel" style="background:var(--bg)">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="login.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to admin sign in</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="lock-keyhole" style="width:13px;height:13px"></i> Step 3 of 3</span>
                <h1 style="margin-top:12px">Set a new admin password</h1>
                <p>Choose a strong password for the workshop console.</p>
            </div>
            <form action="update_password.php" method="post">
                <?= dcss_csrf_field() ?>
                <div class="field">
                    <label for="new_password">New password</label>
                    <input type="password" name="new_password" id="new_password" placeholder="Min. 8 characters" autocomplete="new-password" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm new password</label>
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Repeat password" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Change password</button>
            </form>
        </div>
    </main>
</div>
</body>
</html>
<?php
        } else {
            die("<script>
                    alert('Could not verify the code. Please try again.');
                    window.location.href='login.php';
                </script>");
        }
    } else {
        die("<script>
                alert('Invalid OTP. Please try again.');
                window.history.back();
            </script>");
    }
} else {
    die("<script>
            alert('Email and Password are required.');
            window.location.href='login.php';
        </script>");
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
