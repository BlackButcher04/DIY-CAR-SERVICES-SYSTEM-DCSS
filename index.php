<?php
    require_once __DIR__ . '/app/security.php';
    dcss_session_start();
    include('app/connection.php');
    require_once __DIR__ . '/app/ui.php';
    $customize_sql = "SELECT * FROM customize";
    $sql_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($sql_execute);

    $services_sql = "
        SELECT s.servicesID, s.service_name, s.image, s.description, s.deposit,
               (SELECT AVG(f.rating)
                  FROM feedback f
                  INNER JOIN booking_service bs ON bs.bookingID = f.bookingID
                 WHERE bs.servicesID = s.servicesID AND f.rating IS NOT NULL) AS avg_rating,
               (SELECT COUNT(*)
                  FROM feedback f
                  INNER JOIN booking_service bs ON bs.bookingID = f.bookingID
                 WHERE bs.servicesID = s.servicesID AND f.rating IS NOT NULL) AS review_count
          FROM services s
         ORDER BY (review_count > 0) DESC, COALESCE(avg_rating, 0) DESC, review_count DESC, s.servicesID ASC
         LIMIT 3";
    $execute_services = mysqli_query($conn, $services_sql);

    $reviews_sql = "
        SELECT f.feedbackID, f.rating, f.comment, f.createdAt,
               COALESCE(NULLIF(TRIM(CONCAT_WS(' ', u.firstName, u.lastName)), ''), 'Guest') AS reviewer_name,
               (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                  FROM booking_service bs
                  INNER JOIN services s ON s.servicesID = bs.servicesID
                 WHERE bs.bookingID = f.bookingID) AS service_name
          FROM feedback f
          LEFT JOIN user u ON u.userID = f.customerID
         WHERE f.rating IS NOT NULL AND f.bookingID IS NOT NULL
         ORDER BY f.rating DESC, f.createdAt DESC, f.feedbackID DESC
         LIMIT 3";
    $execute_reviews = mysqli_query($conn, $reviews_sql);
    $reviews = [];
    while ($review = mysqli_fetch_assoc($execute_reviews)) {
        $reviews[] = $review;
    }
    $has_reviews = count($reviews) > 0;

    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');
    $logo = substr($customize['logo'], 3);
    $banner = substr($customize['banner'] ?? '', 3);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($customize['webtitle']) ?> · Car service & repair</title>
    <meta name="description" content="Book car servicing, brake, suspension and transmission work at <?= htmlspecialchars($customize['webtitle']) ?>.">
    <link rel="shortcut icon" href="<?= htmlspecialchars($logo) ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dcss.css">
    <?= dcss_theme_head() ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
    <script src="assets/js/dcss.js" defer></script>
</head>
<body class="site" style="--brand: <?= $brand ?>; --brand-soft: color-mix(in srgb, <?= $brand ?> 10%, #fff); --brand-line: color-mix(in srgb, <?= $brand ?> 24%, #fff);">

<a class="skip-link" href="#services">Skip to content</a>

<header class="site-nav">
    <div class="inner">
        <a class="brand" href="index.php">
            <img src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>">
            <span><?= htmlspecialchars($customize['webtitle']) ?></span>
        </a>
        <nav class="links">
            <a href="#services">Services</a>
            <a href="#how">How it works</a>
            <a href="#reviews">Reviews</a>
            <a href="#contact">Contact</a>
            <a href="UserManual.pdf" target="_blank" rel="noopener">User manual</a>
        </nav>
        <div class="nav-actions">
            <?= dcss_theme_toggle() ?>
            <a class="btn btn-ghost btn-sm" href="auth/login.php">Log in</a>
            <a class="btn btn-primary btn-sm" href="auth/signup.php">Book a service</a>
        </div>
    </div>
</header>

<section class="hero">
    <div>
        <span class="eyebrow"><i data-lucide="map-pin" style="width:13px;height:13px"></i> <?= htmlspecialchars($customize['garage_location'] ?? 'Local workshop') ?></span>
        <h1>Car service,<br><span class="accent">booked in minutes.</span></h1>
        <p class="lede">Choose a service, pick a slot and pay the deposit online. Track every job from drop-off to pickup — no phone calls, no guesswork.</p>
        <div class="cta">
            <a class="btn btn-primary btn-lg" href="auth/signup.php">Book your first service</a>
            <a class="btn btn-soft btn-lg" href="auth/login.php">I have an account</a>
        </div>
        <div class="proof">
            <div><b>9am–5pm</b>Workshop hours</div>
            <div><b><?= htmlspecialchars($customize['garage_phone']) ?></b>Call us</div>
            <div><b>Deposit</b>Secure payment</div>
        </div>
    </div>
    <div class="hero-shot">
        <img src="assets/img/hero-dashboard.png" alt="Customer dashboard preview" width="960" height="629" loading="eager">
    </div>
</section>

<section class="section" id="services">
    <div class="head">
        <span class="section-title">What we do</span>
        <h2 style="margin-top:10px"><?= $has_reviews ? 'Top-rated services' : 'Servicing that keeps you moving' ?></h2>
        <p><?= $has_reviews ? 'The three services our customers rate highest, with their latest average rating.' : 'Fixed-price packages, inspected and signed off by the workshop team. Book any of these online in under two minutes.' ?></p>
    </div>
    <div class="svc-grid">
        <?php while ($service = mysqli_fetch_array($execute_services)): ?>
            <article class="svc">
                <div class="art"><img src="<?= htmlspecialchars(substr($service['image'], 3)) ?>" alt="<?= htmlspecialchars($service['service_name']) ?>" loading="lazy"></div>
                <div class="body">
                    <h3><?= htmlspecialchars($service['service_name']) ?></h3>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                    <?php if ((int) $service['review_count'] > 0): ?>
                        <div class="svc-rating">
                            <span class="stars" aria-label="Average rating <?= number_format((float) $service['avg_rating'], 1) ?> out of 5"><?= dcss_stars((int) round((float) $service['avg_rating'])) ?></span>
                            <span class="small muted"><?= number_format((float) $service['avg_rating'], 1) ?> · <?= (int) $service['review_count'] ?> review<?= (int) $service['review_count'] === 1 ? '' : 's' ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="meta">
                        <span class="muted">From</span>
                        <b><?= dcss_money($service['deposit']) ?> deposit</b>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</section>

<div class="steps-band" id="how">
    <div class="section">
        <div class="head">
            <span class="section-title">How it works</span>
            <h2 style="margin-top:10px">Three steps to a serviced car</h2>
        </div>
        <div class="how-grid">
            <div class="how">
                <span class="n">1</span>
                <h3>Pick a service and slot</h3>
                <p>Choose the job your car needs, add the vehicle and select an available time that suits you.</p>
            </div>
            <div class="how">
                <span class="n">2</span>
                <h3>Pay the deposit</h3>
                <p>Secure your booking with the listed deposit. The balance is settled at collection.</p>
            </div>
            <div class="how">
                <span class="n">3</span>
                <h3>Drop off and track</h3>
                <p>Bring the car in at your slot. Watch the job move from pending to in progress to done.</p>
            </div>
        </div>
    </div>
</div>

<div class="quote-band">
    <div class="section">
        <div>
            <h2>Kept your car on the road for years.</h2>
            <p>We are a neighbourhood workshop: the same team inspects, repairs and hands back your keys. No call centres, no upsell scripts.</p>
            <div class="row" style="margin-top:24px;gap:14px">
                <a class="btn btn-brand btn-lg" href="auth/signup.php">Create an account</a>
                <a class="btn btn-lg" href="#contact" style="background:transparent;border-color:#33333f;color:#fff">Talk to the workshop</a>
            </div>
        </div>
        <div class="quote">
            “Booked a brake inspection on my lunch break, dropped the car the next morning and had it back the same day.”
            <div class="who">
                <span class="avatar">JH</span>
                <div><b style="color:#fff">J*** H***</b><div class="tiny" style="color:#8f8fa0">Verified customer</div></div>
            </div>
        </div>
    </div>
</div>

<section class="section" id="reviews">
    <div class="head">
        <span class="section-title">Customer reviews</span>
        <h2 style="margin-top:10px">What drivers say</h2>
        <p>Reviews come from customers after a completed service. Names are masked for privacy.</p>
    </div>
    <?php if (!$has_reviews): ?>
        <div class="card card-pad"><p class="small muted">No customer reviews yet. Be the first to rate a completed service.</p></div>
    <?php else: ?>
        <div class="review-grid">
            <?php foreach ($reviews as $review): ?>
                <article class="card card-pad review-card">
                    <div class="stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= dcss_stars($review['rating']) ?></div>
                    <p class="review-text"><?= nl2br(htmlspecialchars(mb_strimwidth((string) $review['comment'], 0, 260, '…', 'UTF-8'))) ?></p>
                    <div class="row-between review-meta">
                        <div>
                            <b><?= htmlspecialchars($review['reviewer_name'] === 'Guest' ? 'Guest' : dcss_mask_name($review['reviewer_name'])) ?></b>
                            <div class="small muted"><?= htmlspecialchars($review['service_name']) ?></div>
                        </div>
                        <span class="small muted"><?= $review['createdAt'] ? htmlspecialchars(date('M Y', strtotime($review['createdAt']))) : '' ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section" id="contact">
    <div class="head">
        <span class="section-title">Contact</span>
        <h2 style="margin-top:10px">Find the workshop</h2>
        <p>Share a message with the workshop, or call us directly during opening hours.</p>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px" class="contact-grid">
        <form action="feedback.php" method="POST" class="card card-pad">
            <?= dcss_csrf_field() ?>
            <div class="stack">
                <div class="field"><label for="f-comment">Message</label><textarea id="f-comment" name="comment" placeholder="Tell us about the car or the service you need…" required></textarea></div>
                <div class="row-between">
                    <span class="small muted">Signed-in customers can also send feedback from their account.</span>
                    <button class="btn btn-primary" type="submit" name="send">Send message</button>
                </div>
            </div>
        </form>
        <div class="stack">
            <div class="map-card"><div id="map"></div></div>
            <div class="card card-pad">
                <div class="stack" style="gap:12px">
                    <div class="row"><i data-lucide="phone" style="color:var(--ink-3);width:17px;height:17px"></i><a class="link" href="tel:<?= htmlspecialchars($customize['garage_phone']) ?>"><?= htmlspecialchars($customize['garage_phone']) ?></a></div>
                    <div class="row"><i data-lucide="mail" style="color:var(--ink-3);width:17px;height:17px"></i><a class="link" href="mailto:<?= htmlspecialchars($customize['garage_email']) ?>"><?= htmlspecialchars($customize['garage_email']) ?></a></div>
                    <div class="row"><i data-lucide="map-pin" style="color:var(--ink-3);width:17px;height:17px"></i><span class="small"><?= htmlspecialchars($customize['garage_location'] ?? '') ?></span></div>
                    <div class="row"><i data-lucide="clock" style="color:var(--ink-3);width:17px;height:17px"></i><span class="small">Mon–Sat, 9:00am – 5:00pm</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="site-foot">
    <div class="inner">
        <div class="row">
            <img src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>" style="width:30px;height:30px;border-radius:8px;object-fit:contain">
            <span>© <?= date('Y') ?> <?= htmlspecialchars($customize['webtitle']) ?></span>
        </div>
        <div class="row">
            <a href="auth/login.php">Customer login</a>
            <a href="auth/admin/login.php">Admin</a>
            <a href="UserManual.pdf" target="_blank" rel="noopener">User manual</a>
        </div>
    </div>
</footer>

<script>
    (function () {
        var lat = <?= (float) ($customize['latitude'] ?? 3.0738) ?>, lng = <?= (float) ($customize['longitude'] ?? 101.5183) ?>;
        var el = document.getElementById('map');
        if (!el || !window.L) return;
        var map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        L.circleMarker([lat, lng], { radius: 9, weight: 3, color: '<?= $brand ?>', fillColor: '<?= $brand ?>', fillOpacity: .9 }).addTo(map);
    })();
</script>
</body>
</html>
