<?php
    include('header.php');
    require_once __DIR__ . '/../app/booking.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !dcss_csrf_verify()) {
        http_response_code(403);
        die("<script>alert('Your session expired. Please try again.');window.location.href='booking_type.php';</script>");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $picked = dcss_booking_load_services($conn, $_POST['service'] ?? []);
        if (!$picked['ok']) {
            $_SESSION['message_error'] = $picked['message'];
            echo "<script>window.location.href='booking_type.php';</script>";
            exit;
        }
        $_SESSION['service_selected'] = $picked['ids'];
    }

    $selected = dcss_booking_load_services($conn, $_SESSION['service_selected'] ?? []);
    if (!$selected['ok']) {
        $_SESSION['message_error'] = $selected['message'];
        echo "<script>window.location.href='booking_type.php';</script>";
        exit;
    }
    $_SESSION['service_selected'] = $selected['ids'];
    $services = $selected['services'];
    $service_total = $selected['amount'];

    $vehicle_sql = "SELECT * FROM Vehicle WHERE vehicleID = " . (int) $_SESSION['car_selected'];
    $vehicle = mysqli_fetch_array(mysqli_query($conn, $vehicle_sql));
    if (!$vehicle) {
        echo "<script>window.location.href='booking_type.php';</script>";
        exit;
    }

    $stored_days   = dcss_booking_off_days($customize);
    $stored_times  = dcss_booking_times($customize);
    $booking_limit = dcss_booking_daily_limit($customize);

    // Capacity counts live bookings only: an abandoned checkout no longer
    // blocks the day, and taken slots are marked as such.
    [$booked_dates, $booked_slots] = dcss_booking_usage($conn);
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
                <span class="small muted">Services</span>
                <span class="strong"><?= count($services) ?> selected</span>
            </div>
            <?php foreach ($services as $service): ?>
                <div class="row-between">
                    <span class="small"><?= htmlspecialchars($service['service_name']) ?></span>
                    <span class="small">RM <?= htmlspecialchars($service['price_range']) ?></span>
                </div>
                <div class="row-between">
                    <span class="tiny muted">Deposit</span>
                    <span><?= dcss_money($service['deposit']) ?></span>
                </div>
            <?php endforeach; ?>
            <hr class="divider">
            <div class="row-between">
                <span class="small muted">Deposit due now</span>
                <span class="strong"><?= dcss_money($service_total) ?></span>
            </div>
        </div>
    </aside>
</div>

</main>
</div>
</div>
<script>
    var bookedDates = <?= json_encode($booked_dates) ?>;
    var bookedSlots = <?= json_encode($booked_slots) ?>;
    var timeOptions = <?= json_encode(array_values($stored_times)) ?>;
    var bookingLimit = <?= (int) $booking_limit ?>;
    var storedDays = <?= json_encode(array_values($stored_days)) ?>;

    // Rebuild the slot list for the chosen date and disable slots already taken.
    function refreshSlots() {
        var date = document.getElementById('datepicker').value;
        var select = document.getElementById('bookingTime');
        var previous = select.value;
        select.innerHTML = '<option value="" disabled selected>Select a time slot</option>';
        timeOptions.forEach(function (slot) {
            var taken = !!bookedSlots[date + '|' + slot];
            var option = document.createElement('option');
            option.value = slot;
            option.textContent = taken ? slot + ' — taken' : slot;
            option.disabled = taken;
            if (option.value === previous && !taken) { option.selected = true; }
            select.appendChild(option);
        });
    }

    flatpickr('#datepicker', {
        minDate: 'today',
        dateFormat: 'Y-m-d',
        onChange: refreshSlots,
        disable: [function (date) {
            var key = flatpickr.formatDate(date, 'Y-m-d');
            var isToday = key === flatpickr.formatDate(new Date(), 'Y-m-d');
            var isOffDay = storedDays.indexOf(date.getDay().toString()) !== -1;
            var isFull = (bookedDates[key] || 0) >= bookingLimit;
            return isToday || isOffDay || isFull;
        }]
    });
    document.getElementById('datepicker').addEventListener('change', refreshSlots);
</script>
<?php mysqli_close($conn); ?>
</body>
</html>
