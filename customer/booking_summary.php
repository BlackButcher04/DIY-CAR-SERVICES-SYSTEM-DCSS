<?php
    include('header.php');
    require_once __DIR__ . '/../app/booking.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !dcss_csrf_verify()) {
        http_response_code(403);
        die("<script>alert('Your session expired. Please try again.');window.location.href='booking_schedule.php';</script>");
    }

    if (isset($_POST['next'])) {
        $_SESSION['date_selected'] = mysqli_real_escape_string($conn, $_POST['date']);
        $_SESSION['time_selected'] = mysqli_real_escape_string($conn, $_POST['time']);
    }
    if (empty($_SESSION['date_selected']) || empty($_SESSION['time_selected'])) {
        echo "<script>window.location.href='booking_schedule.php';</script>";
        exit;
    }

    $vehicle_sql = "SELECT * FROM Vehicle WHERE vehicleID = " . (int) $_SESSION['car_selected'];
    $vehicle = mysqli_fetch_array(mysqli_query($conn, $vehicle_sql));
    $selected = dcss_booking_load_services($conn, $_SESSION['service_selected'] ?? []);
    if (!$selected['ok']) {
        $_SESSION['message_error'] = $selected['message'];
        echo "<script>window.location.href='booking_type.php';</script>";
        exit;
    }
    $_SESSION['service_selected'] = $selected['ids'];
    $services = $selected['services'];
    $service_names = implode(', ', array_column($services, 'service_name'));
    $price_ranges = implode(', ', array_map(static fn($service) => 'RM ' . $service['price_range'], $services));
    $customer_sql = "SELECT * FROM user WHERE userID = " . (int) $_SESSION['customerID'] . " AND userType = 'Customer'";
    $customer = mysqli_fetch_array(mysqli_query($conn, $customer_sql));
    $customer_name = trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? ''));
?>

<div class="steps">
    <span class="step is-done"><span class="n">✓</span> Service</span>
    <span class="step-line"></span>
    <span class="step is-done"><span class="n">✓</span> Schedule</span>
    <span class="step-line"></span>
    <span class="step is-active"><span class="n">3</span> Summary</span>
    <span class="step-line"></span>
    <span class="step"><span class="n">4</span> Payment</span>
</div>

<div class="page-head">
    <div>
        <h1>Review your booking</h1>
        <p>Check the details below, then continue to secure payment.</p>
    </div>
</div>

<form action="actions/booking_payment.php" method="POST">
<?= dcss_csrf_field() ?>
    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px" class="booking-split">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Contact details</h2></div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="field span-2">
                            <label for="name">Full name</label>
                            <input id="name" type="text" name="name" value="<?= htmlspecialchars($customer_name) ?>" required>
                        </div>
                        <div class="field">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" value="<?= htmlspecialchars($customer['email']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="phone">Phone</label>
                            <input id="phone" type="tel" name="phone" value="<?= htmlspecialchars($customer['phoneNo']) ?>" required>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Job details</h2></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Services</dt><dd><?= htmlspecialchars($service_names) ?></dd>
                        <dt>Vehicle</dt><dd><?= htmlspecialchars($vehicle['plate_number'] . ' · ' . $vehicle['brand'] . ' ' . $vehicle['model']) ?></dd>
                        <dt>Schedule</dt><dd><?= htmlspecialchars($_SESSION['date_selected']) ?> · <?= htmlspecialchars($_SESSION['time_selected']) ?></dd>
                        <dt>Price range</dt><dd><?= htmlspecialchars($price_ranges) ?></dd>
                        <dt>Payment</dt><dd>toyyibPay (FPX / card)</dd>
                    </dl>
                </div>
            </section>
        </div>

        <aside class="card" style="align-self:start">
            <div class="card-head"><h2>Pay now</h2></div>
            <div class="card-body stack" style="gap:12px">
                <?php foreach ($services as $service): ?>
                    <div class="row-between"><span class="small muted"><?= htmlspecialchars($service['service_name']) ?> deposit</span><span class="strong"><?= dcss_money($service['deposit']) ?></span></div>
                <?php endforeach; ?>
                <div class="row-between"><span class="small muted">Balance at pickup</span><span>Estimated</span></div>
                <hr class="divider">
                <div class="row-between"><span class="strong">Total today</span><span style="font-size:22px;font-weight:680;letter-spacing:-.02em"><?= dcss_money($selected['amount']) ?></span></div>
                <button class="btn btn-brand btn-lg btn-block" type="submit" name="book" style="margin-top:6px">Proceed to payment</button>
                <a class="btn btn-ghost btn-block" href="booking_schedule.php"><i data-lucide="arrow-left"></i> Back to schedule</a>
                <p class="tiny muted" style="text-align:center">You will be redirected to toyyibPay to complete the deposit.</p>
            </div>
        </aside>
    </div>
</form>

</main>
</div>
</div>
<?php mysqli_close($conn); ?>
</body>
</html>
