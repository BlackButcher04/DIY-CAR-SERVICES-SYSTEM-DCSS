<?php
    require_once __DIR__ . '/assets/security.php';
    dcss_session_start();
    include('connection.php');
    require_once __DIR__ . '/assets/ui.php';
    $customize_sql = "SELECT * FROM customize";
    $sql_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($sql_execute);
    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');
    $logo = htmlspecialchars(substr($customize['logo'], 3));
    $banner = htmlspecialchars(substr($customize['banner'] ?? '', 3));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= $logo ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dcss.css">
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.454.0/dist/umd/lucide.min.js"></script>
    <script src="assets/js/dcss.js" defer></script>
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
            <h2>Back on the road,<br>faster.</h2>
            <p>Reset your password and get straight back to booking.</p>
        </blockquote>
        <div class="foot">
            <div><b>9–5</b>Open daily</div>
            <div><b><?= htmlspecialchars($customize['garage_phone']) ?></b>Call the workshop</div>
        </div>
    </aside>
    <main class="auth-panel">
        <div class="auth-form">
            <a class="auth-back" href="index.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to website</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="key-round" style="width:13px;height:13px"></i> Password reset</span>
                <h1 style="margin-top:12px">Forgot your password?</h1>
                <p>Enter the email on your account and we will send a one-time code.</p>
            </div>            <form action="otp-cus.php" method="post">
                <?= dcss_csrf_field() ?>
                <div class="field">
                    <label for="email">Email address</label>
                    <div class="field-icon">
                        <i data-lucide="mail"></i>
                        <input id="email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required>
                    </div>
                </div>
                <button class="btn btn-brand btn-lg btn-block" type="submit" name="submit">Send one-time code</button>
            </form>
            <p class="alt">Remembered it? <a class="link" href="login.php">Back to sign in</a></p>
        </div>
    </main>
</div>
</body>
</html>
