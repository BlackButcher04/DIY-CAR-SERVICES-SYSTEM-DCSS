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
    <title>Create account · <?= htmlspecialchars($customize['webtitle']) ?></title>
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
            <h2>Your car,<br>looked after.</h2>
            <p>Create an account to book services, track repairs and keep your full service history in one place.</p>
        </blockquote>
        <div class="foot">
            <div><b>2 min</b>To get started</div>
            <div><b>Free</b>No booking fees</div>
            <div><b>9–5</b>Open daily</div>
        </div>
    </aside>

    <main class="auth-panel">
        <div class="auth-form">
            <?= dcss_theme_toggle("theme-toggle auth-theme") ?>
            <a class="auth-back" href="../index.php"><i data-lucide="arrow-left" style="width:15px;height:15px"></i> Back to website</a>
            <div class="head">
                <span class="auth-badge"><i data-lucide="user-plus" style="width:13px;height:13px"></i> New customer</span>
                <h1 style="margin-top:12px">Create your account</h1>
                <p>Register your details to book your first service.</p>
            </div>

            <form action="signup_process.php" method="post">
                <?= dcss_csrf_field() ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="firstName">First name</label>
                        <input id="firstName" type="text" name="firstName" placeholder="Ahmad" required>
                    </div>
                    <div class="field">
                        <label for="lastName">Last name</label>
                        <input id="lastName" type="text" name="lastName" placeholder="Rahman" required>
                    </div>
                    <div class="field span-2">
                        <label for="email">Email address</label>
                        <input id="email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required>
                    </div>
                    <div class="field span-2">
                        <label for="phone">Phone number</label>
                        <input id="phone" type="tel" name="phone" placeholder="012 345 6789" autocomplete="tel" required>
                    </div>
                    <div class="field">
                        <label for="pwd">Password</label>
                        <input id="pwd" type="password" name="pass" placeholder="Min. 8 characters" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="At least 8 characters with an uppercase letter, a lowercase letter and a number." autocomplete="new-password" required>
                        <span class="hint">8+ characters, upper & lowercase, one number.</span>
                    </div>
                    <div class="field">
                        <label for="cfpass">Confirm password</label>
                        <input id="cfpass" type="password" name="cfpass" placeholder="Repeat password" autocomplete="new-password" required>
                    </div>
                </div>
                <button class="btn btn-brand btn-lg btn-block" type="submit" name="signup">Create account</button>
            </form>

            <p class="alt">Already have an account? <a class="link" href="login.php">Sign in</a></p>
        </div>
    </main>
</div>
</body>
</html>
