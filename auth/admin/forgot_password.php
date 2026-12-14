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
    <title>Admin password reset · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= $logo ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/dcss.css">
    <?= dcss_theme_head() ?>
    <script src="../../assets/js/dcss.js" defer></script>
</head>
<body style="--brand: <?= $brand ?>; --brand-soft: color-mix(in srgb, <?= $brand ?> 10%, #fff); --brand-line: color-mix(in srgb, <?= $brand ?> 24%, #fff);">
<div class="auth">
    <aside class="auth-visual">
        <div class="bg" style="background-image:url('<?= $banner ?>')"></div>
        <div class="shade"></div>
        <div class="brandline">
            <img src="<?= $logo ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>">
            <span><?= htmlspecialchars($customize['webtitle']) ?></span>
        </div>
        <blockquote>
            <h2>Secure access<br>to the console.</h2>
            <p>Admin passwords protect customer records and workshop operations. Reset takes two minutes.</p>
        </blockquote>
        <div class="foot">
            <div><b>OTP</b>Verified reset</div>
            <div><b><?= htmlspecialchars($customize['garage_email']) ?></b>Support</div>
        </div>
    </aside>
    <main class="auth-panel">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="login.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to admin sign in</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="shield-alert" style="width:13px;height:13px"></i> Admin recovery</span>
                <h1 style="margin-top:12px">Reset admin password</h1>
                <p>Enter your admin email to receive a one-time code.</p>
            </div>
            <form action="otp.php" method="post">
                <?= dcss_csrf_field() ?>
                <div class="field">
                    <label for="email">Admin email</label>
                    <div class="field-icon">
                        <i data-lucide="mail"></i>
                        <input id="email" type="email" name="email" placeholder="admin@workshop.com" autocomplete="email" required>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit" name="submit">Send one-time code</button>
            </form>
            <p class="alt"><a class="link" href="login.php">Cancel and return to sign in</a></p>
        </div>
    </main>
</div>
</body>
</html>
