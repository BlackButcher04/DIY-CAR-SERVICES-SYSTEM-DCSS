<?php
    include('header_admin.php');

    $record_sql = "SELECT* FROM customize";
    $record_execute = mysqli_query($conn, $record_sql);
    $record = mysqli_fetch_assoc($record_execute);

    // Retrieve stored data
    $stored_days = explode(",", $record['off_days']);
    $stored_times = explode(",", $record['available_times']);
?>

<form action="operations_settings_save.php" method="POST" enctype="multipart/form-data">
<?= dcss_csrf_field() ?>
    <div class="page-head">
        <div>
            <h1>Operations settings</h1>
            <p>Set your workshop availability and daily booking capacity.</p>
        </div>
        <div class="actions">
            <button onclick="return confirm('Do you want to Reset Settings?')" class="btn btn-soft" type="submit" name="reset"><i data-lucide="rotate-ccw"></i> Reset</button>
            <button onclick="return confirm('Do you want to Save Settings?')" class="btn btn-primary" type="submit" name="save"><i data-lucide="save"></i> Save settings</button>
        </div>
    </div>

    <input type="hidden" name="id" value="<?= htmlspecialchars($record['customizeID']) ?>">

    <div class="stack" style="gap:18px">
        <div class="form-grid" style="align-items:start">
            <section class="card">
                <div class="card-head"><h2>Off days</h2><i data-lucide="calendar-off" class="muted"></i></div>
                <div class="card-body stack">
                    <p class="small muted">Select the days your workshop does not accept bookings.</p>
                    <?php
                        $days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
                        foreach ($days as $value => $day):
                    ?>
                        <label class="check"><input type="checkbox" name="day[]" value="<?= $value ?>" <?php if(in_array((string) $value, $stored_days)) echo 'checked'; ?>> <?= $day ?></label>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Booking sessions</h2><i data-lucide="clock-3" class="muted"></i></div>
                <div class="card-body stack">
                    <p class="small muted">Select the time slots customers can book.</p>
                    <?php
                        $times = [
                            '8.00 a.m. - 9.00 a.m.', '9.00 a.m. - 10.00 a.m.', '10.00 a.m. - 11.00 a.m.',
                            '11.00 a.m. - 12.00 p.m.', '12.00 p.m. - 1.00 p.m.', '1.00 p.m. - 2.00 p.m.',
                            '2.00 p.m. - 3.00 p.m.', '3.00 p.m. - 4.00 p.m.', '4.00 p.m. - 5.00 p.m.'
                        ];
                        foreach ($times as $time):
                    ?>
                        <label class="check"><input type="checkbox" name="time[]" value="<?= $time ?>" <?php if(in_array($time, $stored_times)) echo 'checked'; ?>> <?= $time ?></label>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <section class="card">
            <div class="card-head"><h2>Booking number limit</h2><i data-lucide="gauge" class="muted"></i></div>
            <div class="card-body">
                <div class="field" style="max-width:360px">
                    <label for="booking-limit">Booking limit per day</label>
                    <input id="booking-limit" type="number" name="limit" value="<?= htmlspecialchars($record['car_limit']) ?>">
                    <div class="hint">Maximum number of vehicles accepted each day.</div>
                </div>
            </div>
        </section>

        <div class="row" style="justify-content:flex-end">
            <button onclick="return confirm('Do you want to Reset Settings?')" class="btn btn-soft" type="submit" name="reset"><i data-lucide="rotate-ccw"></i> Reset</button>
            <button onclick="return confirm('Do you want to Save Settings?')" class="btn btn-primary" type="submit" name="save"><i data-lucide="save"></i> Save settings</button>
        </div>
    </div>
</form>

</main>
</div>
</div>
<script src="../assets/js/dcss.js"></script>
<script>
    flatpickr("#datepicker", {
        minDate: "today",
        disable: [
            function(date) {
                return (date.getDay() === 5);
            }
        ],
        dateFormat: "Y-m-d",
    });
</script>
<?php mysqli_close($conn); ?>
<?php
    if (isset($_SESSION['message_error'])){
        echo"<script>
        Swal.fire({
            icon: 'error',
            title: 'Unsuccessful',
            text: '".htmlspecialchars($_SESSION['message_error'])."',
            confirmButtonText: 'OK'
        });
        </script>";
        unset($_SESSION['message_error']);
        unset($_SESSION['message_ok']);
    } else if (isset($_SESSION['message_ok'])){
        echo"<script>
        Swal.fire({
            icon: 'success',
            title: 'Successful',
            text: '".htmlspecialchars($_SESSION['message_ok'])."',
            confirmButtonText: 'OK'
        });
        </script>";
        unset($_SESSION['message_error']);
        unset($_SESSION['message_ok']);
    } else {
        unset($_SESSION['message_error']);
        unset($_SESSION['message_ok']);
    }
?>
</body>
</html>
