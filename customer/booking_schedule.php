<?php
    include('header.php');

    if (empty($_POST)) {
        if (empty($_SESSION['service_selected'])) {
            echo "<script>alert('Choose a service first.');window.location.href='booking_type.php';</script>";
            exit;
        }
    } else {
        $_SESSION['service_selected'] = (int) $_POST['service'];
    }

    $vehicle_sql = "SELECT * FROM car WHERE carID = " . (int) $_SESSION['car_selected'];
    $vehicle = mysqli_fetch_array(mysqli_query($conn, $vehicle_sql));
    $service_sql = "SELECT * FROM services WHERE servicesID = " . (int) $_SESSION['service_selected'];
    $service = mysqli_fetch_array(mysqli_query($conn, $service_sql));
    if (!$vehicle || !$service) {
        echo "<script>window.location.href='booking_type.php';</script>";
        exit;
    }

    $stored_days = array_filter(array_map('trim', explode(',', (string) $customize['off_days'])));
    $stored_times = array_filter(array_map('trim', explode(',', (string) $customize['available_times'])));

    $booking_limit = (int) $customize['car_limit'];
    $booked_dates = [];
    $bookings_result = mysqli_query($conn, "SELECT booking_date, COUNT(*) AS booking_count FROM booking GROUP BY booking_date");
    while ($row = mysqli_fetch_assoc($bookings_result)) {
        $booked_dates[$row['booking_date']] = (int) $row['booking_count'];
    }
?>

<div class="steps">
    <span class="step is-done"><span class="n">✓</span> Service</span>
    <span class="step-line"></span>
    <span class="step is-active"><span class="n">2</span> Schedule</span>
    <span class="step-line"></span>
    <span class="step"><span class="n">3</span> Summary</span>
    <span class="step-line"></span>
    <span class="step"><span class="n">4</span> Payment</span>
</div>

<div class="page-head">
    <div>
        <h1>Pick a date and time</h1>
        <p>Available slots depend on the workshop schedule and daily booking limit.</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px" class="booking-split">
    <form action="booking_summary.php" method="POST" class="card">
<?= dcss_csrf_field() ?>
        <div class="card-head"><h2>Schedule</h2></div>
        <div class="card-body stack">
            <div class="field">
                <label for="datepicker">Service date</label>
                <input class="input no-flatpickr" type="date" name="date" id="datepicker" required>
                <span class="hint">Closed days and fully booked dates are disabled.</span>
            </div>
            <div class="field">
                <label for="bookingTime">Time slot</label>
                <select class="select" id="bookingTime" name="time" required>
                    <option value="" disabled selected>Select a time slot</option>
                    <?php foreach ($stored_times as $times): ?>
                        <option value="<?= htmlspecialchars($times) ?>"><?= htmlspecialchars($times) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="notice notice-info">
                <i data-lucide="info"></i>
                <span>Drop the car off at the start of your slot. Most jobs are ready the same day.</span>
            </div>
        </div>
        <div class="card-foot row" style="justify-content:space-between">
            <a class="btn btn-ghost" href="booking_type.php"><i data-lucide="arrow-left"></i> Back</a>
            <button class="btn btn-primary" name="next" type="submit">Review booking <i data-lucide="arrow-right"></i></button>
        </div>
    </form>

    <aside class="card" style="align-self:start">
        <div class="card-head"><h2>Your selection</h2></div>
        <div class="card-body stack" style="gap:14px">
            <div class="row" style="gap:12px">
                <img src="<?= htmlspecialchars($vehicle['image']) ?>" alt="" style="width:74px;height:54px;object-fit:cover;border-radius:9px">
                <div>
                    <div class="strong"><?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']) ?></div>
                    <div class="small muted"><?= htmlspecialchars($vehicle['plate_number']) ?> · <?= htmlspecialchars($vehicle['mac_year']) ?></div>
                </div>
            </div>
            <hr class="divider">
            <div class="row-between">
                <span class="small muted">Service</span>
                <span class="strong"><?= htmlspecialchars($service['service_name']) ?></span>
            </div>
            <div class="row-between">
                <span class="small muted">Price range</span>
                <span>RM <?= htmlspecialchars($service['price_range']) ?></span>
            </div>
            <div class="row-between">
                <span class="small muted">Deposit due now</span>
                <span class="strong"><?= dcss_money($service['deposit']) ?></span>
            </div>
        </div>
    </aside>
</div>

</main>
</div>
</div>
<script>
    var bookedDates = <?= json_encode($booked_dates) ?>;
    var bookingLimit = <?= $booking_limit ?: 1 ?>;
    var storedDays = <?= json_encode(array_values($stored_days)) ?>;
    flatpickr('#datepicker', {
        minDate: 'today',
        dateFormat: 'Y-m-d',
        disable: [function (date) {
            var key = flatpickr.formatDate(date, 'Y-m-d');
            var isToday = key === flatpickr.formatDate(new Date(), 'Y-m-d');
            var isOffDay = storedDays.indexOf(date.getDay().toString()) !== -1;
            var isFull = (bookedDates[key] || 0) >= bookingLimit;
            return isToday || isOffDay || isFull;
        }]
    });
</script>
<?php mysqli_close($conn); ?>
</body>
</html>
