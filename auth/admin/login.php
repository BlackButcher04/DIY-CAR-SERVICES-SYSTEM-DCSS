<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include('../../app/connection.php');
    require_once __DIR__ . '/../../app/ui.php';
    $customize_sql = "SELECT * FROM customize";
    $sql_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($sql_execute);
    mysqli_close($conn);
    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= htmlspecialchars('../../' . substr($customize['logo'], 3)) ?>" type="image/x-icon">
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
        <div class="bg" style="background-image:url('<?= htmlspecialchars(substr($customize['banner'] ?? '', 3)) ?>')"></div>
        <div class="shade"></div>
        <div class="brandline">
            <img src="<?= htmlspecialchars('../../' . substr($customize['logo'], 3)) ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>">
            <span><?= htmlspecialchars($customize['webtitle']) ?></span>
        </div>
        <blockquote>
            <h2>Run the workshop.<br>One console.</h2>
            <p>Bookings, service jobs, pricing and storefront settings — everything the garage needs, in one view.</p>
        </blockquote>
        <div class="foot">
            <div><b>Admin</b>Console access</div>
            <div><b>OTP</b>Two-step sign in</div>
            <div><b><?= htmlspecialchars($customize['garage_email']) ?></b>Support</div>
        </div>
    </aside>

    <main class="auth-panel">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="../../index.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to website</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="key-round" style="width:13px;height:13px"></i> Workshop admin</span>
                <h1 style="margin-top:12px">Admin sign in</h1>
                <p>Enter your credentials. We will email a one-time code.</p>
            </div>

            <form action="login_process.php" method="post">
                <?= dcss_csrf_field() ?>
                <div class="field">
                    <label for="email">Admin email</label>
                    <div class="field-icon">
                        <i data-lucide="mail"></i>
                        <input id="email" type="email" name="email" placeholder="admin@workshop.com" autocomplete="email" required>
                    </div>
                </div>
                <div class="field">
                    <label for="pass">Password</label>
                    <div class="field-icon" style="position:relative">
                        <i data-lucide="lock"></i>
                        <input id="pass" type="password" name="pass" placeholder="Your password" autocomplete="current-password" required style="padding-right:44px">
                        <button type="button" data-pw-toggle="pass" aria-label="Show password" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:transparent;padding:6px;cursor:pointer;color:var(--ink-3);display:grid;place-items:center">
                            <i data-lucide="eye" class="pw-eye"></i><i data-lucide="eye-off" class="pw-eye-off" style="display:none"></i>
                        </button>
                    </div>
                </div>
                <div class="row-between" style="margin-top:-2px">
                    <span class="small muted">Two-step verification is on</span>
                    <a class="link small" href="forgot_password.php">Forgot password?</a>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit" name="login">Continue</button>
            </form>

            <p class="alt"><a class="link" href="../login.php">← Customer sign in</a></p>
        </div>
    </main>
</div>
</body>
</html>
