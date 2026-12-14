<?php
    require_once __DIR__ . '/../app/security.php';
    dcss_session_start();
    include('../app/connection.php');
    require_once __DIR__ . '/../app/ui.php';
    $customize_sql = "SELECT * FROM customize";
    $sql_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($sql_execute);
    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');
    $logo = htmlspecialchars($customize['logo']);
    $banner = htmlspecialchars(substr($customize['banner'] ?? '', 3));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify code · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= $logo ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dcss.css">
    <?= dcss_theme_head() ?>
    <script src="../assets/js/dcss.js" defer></script>
</head>
<body style="--brand: <?= $brand ?>; --brand-soft: color-mix(in srgb, <?= $brand ?> 10%, #fff); --brand-line: color-mix(in srgb, <?= $brand ?> 24%, #fff);">
<div class="auth">
    <aside class="auth-visual">
        <div class="bg" style="background-image:url('<?= $banner ?>')"></div>
        <div class="shade"></div>
        <div class="brandline">
            <img src="<?= $logo ?>" alt="">
            <span><?= htmlspecialchars($customize['webtitle']) ?></span>
        </div>
        <blockquote>
            <h2>Almost there.</h2>
            <p>Confirm the code and choose a new password.</p>
        </blockquote>
        <div class="foot">
            <div><b>9–5</b>Open daily</div>
            <div><b><?= htmlspecialchars($customize['garage_phone']) ?></b>Call the workshop</div>
        </div>
    </aside>
    <main class="auth-panel">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="../index.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to website</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="key-round" style="width:13px;height:13px"></i> Password reset</span>
                <h1 style="margin-top:12px">Forgot your password?</h1>
                <p>Enter the email on your account and we will send a one-time code.</p>
            </div>            <form action="change_password.php" method="post">
                <?= dcss_csrf_field() ?>
                <input type="hidden" name="email" value="<?= htmlspecialchars($_GET['email'] ?? '') ?>">
                <div class="field">
                    <label for="otp">One-time code</label>
                    <input id="otp" type="text" name="otp" placeholder="000000" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required style="letter-spacing:.3em;font-size:18px;font-weight:650;text-align:center">
                </div>
                <button class="btn btn-brand btn-lg btn-block" type="submit" name="submit">Verify code</button>
            </form>
            <p class="alt">Wrong email? <a class="link" href="forgot_password.php">Start again</a></p>
        </div>
    </main>
</div>
</body>
</html>
