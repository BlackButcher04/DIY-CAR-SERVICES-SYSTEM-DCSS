<?php
    require_once __DIR__ . '/../app/security.php';
    dcss_session_start();
    include('../app/connection.php');
    require_once __DIR__ . '/../app/ui.php';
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
    <title>Sign in · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= htmlspecialchars($customize['logo']) ?>" type="image/x-icon">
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
        <div class="bg" style="background-image:url('<?= htmlspecialchars(substr($customize['banner'] ?? '', 3)) ?>')"></div>
        <div class="shade"></div>
        <div class="brandline">
            <img src="<?= htmlspecialchars($customize['logo']) ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>">
            <span><?= htmlspecialchars($customize['webtitle']) ?></span>
        </div>
        <blockquote>
            <h2>Book the service.<br>We handle the rest.</h2>
            <p>Pick a slot, drop your car, and follow every job from booking to pickup — all in one place.</p>
        </blockquote>
        <div class="foot">
            <div><b>9–5</b>Open daily</div>
            <div><b>Same day</b>Most jobs</div>
            <div><b><?= htmlspecialchars($customize['garage_phone']) ?></b>Call the workshop</div>
        </div>
    </aside>

    <main class="auth-panel">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="../index.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to website</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="shield-check" style="width:13px;height:13px"></i> Customer portal</span>
                <h1 style="margin-top:12px">Welcome back</h1>
                <p>Sign in to manage your vehicles and bookings.</p>
            </div>

            <form action="login_process.php" method="post">
                <?= dcss_csrf_field() ?>
                <div class="field">
                    <label for="email">Email address</label>
                    <div class="field-icon">
                        <i data-lucide="mail"></i>
                        <input id="email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required>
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
                    <label class="check"><input type="checkbox" name="remember"> Keep me signed in</label>
                    <a class="link small" href="forgot_password.php">Forgot password?</a>
                </div>
                <button class="btn btn-brand btn-lg btn-block" type="submit" name="login">Sign in</button>
            </form>

            <p class="alt">New here? <a class="link" href="signup.php">Create an account</a></p>
            <hr class="divider" style="margin:22px 0">
            <p class="alt" style="margin-top:0"><a class="link" href="admin/login.php">Sign in as workshop admin</a></p>
        </div>
    </main>
</div>
</body>
</html>
