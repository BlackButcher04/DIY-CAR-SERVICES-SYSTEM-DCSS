<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include('../../app/connection.php');
    require_once __DIR__ . '/../../app/ui.php';
    $customize_sql = "SELECT * FROM customize";
    $sql_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($sql_execute);
    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');
    $logo = htmlspecialchars('../../' . substr($customize['logo'], 3));
    $banner = htmlspecialchars(substr($customize['banner'] ?? '', 3));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify admin code · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= $logo ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/dcss.css">
    <?= dcss_theme_head() ?>
    <script src="../../assets/js/dcss.js" defer></script>
</head>
<body style="--brand: <?= $brand ?>; --brand-soft: color-mix(in srgb, <?= $brand ?> 10%, #fff); --brand-line: color-mix(in srgb, <?= $brand ?> 24%, #fff);">
<div class="auth" style="grid-template-columns:1fr">
    <main class="auth-panel" style="background:var(--bg)">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="forgot_password.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Use a different email</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="shield-check" style="width:13px;height:13px"></i> Step 2 of 3</span>
                <h1 style="margin-top:12px">Enter the admin code</h1>
                <p>We sent a six-digit code to your admin email.</p>
            </div>
            <form action="change_password.php" method="post">
                <?= dcss_csrf_field() ?>
                <input type="hidden" name="email" value="<?= htmlspecialchars($_GET['email'] ?? '') ?>">
                <div class="field">
                    <label for="otp">One-time code</label>
                    <input id="otp" type="text" name="otp" placeholder="000000" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required style="letter-spacing:.3em;font-size:18px;font-weight:650;text-align:center">
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit" name="submit">Verify code</button>
            </form>
        </div>
    </main>
</div>
</body>
</html>
