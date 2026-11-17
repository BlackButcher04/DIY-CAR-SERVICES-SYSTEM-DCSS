<?php
    include('header_admin.php');
    if(isset($_POST['search'])){
        $firstdate = mysqli_real_escape_string($conn, $_POST['from']);
        $seconddate = mysqli_real_escape_string($conn, $_POST['to']);
    } else {
        $firstdate = null;
        $seconddate = null;
    }
?>

<div class="page-head">
    <div>
        <h1>Previous bookings</h1>
        <p>Review completed service history and print a booking report.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="done_report.php?date1=<?= htmlspecialchars($firstdate ?? '') ?>&amp;date2=<?= htmlspecialchars($seconddate ?? '') ?>" target="_blank"><i data-lucide="printer"></i> Print report</a>
    </div>
</div>

<div class="stack" style="gap:18px">
    <section class="card card-pad no-flatpickr">
        <div class="row-between wrap" style="margin-bottom:16px">
            <div>
                <h2>Filter by service date</h2>
                <p class="small muted">Choose a start and end date to narrow the records.</p>
            </div>
            <?php if (isset($_POST['search'])): ?>
                <span class="pill"><i data-lucide="calendar-range"></i> <?= htmlspecialchars($firstdate) ?> to <?= htmlspecialchars($seconddate) ?></span>
            <?php endif; ?>
        </div>
        <form action="#" method="post" class="form-grid" style="grid-template-columns:1fr 1fr auto;align-items:end">
            <div class="field">
                <label for="datepicker">From</label>
                <input type="date" name="from" id="datepicker" value="<?= htmlspecialchars($firstdate ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="datepicker2">To</label>
                <input type="date" name="to" id="datepicker2" value="<?= htmlspecialchars($seconddate ?? '') ?>" required>
            </div>
            <button type="submit" name="search" class="btn btn-primary"><i data-lucide="search"></i> Search</button>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Completed booking records</h2>
            <span class="pill">Available for pickup</span>
        </div>
        <div class="table-wrap">
            <table class="table" data-table>
                <thead>
                    <tr>
                        <th>Plate number</th>
                        <th>Brand &amp; model</th>
                        <th>Service</th>
                        <th class="num">Deposit paid</th>
                        <th>Time</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        if(isset($_POST['search'])){
                            $firstdate = mysqli_real_escape_string($conn, $_POST['from']);
                            $seconddate = mysqli_real_escape_string($conn, $_POST['to']);
                            if(isset($firstdate) and isset($seconddate)){
                                # Query the booking list
                                $query_bookinglist = "
                                SELECT
                                    booking.bookingID,
                                    car.model,
                                    car.brand,
                                    car.mac_year,
                                    car.plate_number,
                                    services.service_name,
                                    booking.pay_amount,
                                    booking.booking_time,
                                    booking.booking_date,
                                    booking.status
                                FROM booking
                                INNER JOIN car ON booking.carID = car.carID
                                INNER JOIN services ON booking.servicesID = services.servicesID
                                WHERE booking.status = 'Available for Pickup'
                                AND (booking.booking_date BETWEEN '$firstdate' AND '$seconddate')";

                                # Execute the query
                                $execute_bookinglist = mysqli_query($conn,$query_bookinglist);

                                # Fill the data queried
                                while($list = mysqli_fetch_array($execute_bookinglist))
                                {
                    ?>
                        <tr>
                            <td><span class="cell-main"><?= htmlspecialchars($list['plate_number']) ?></span></td>
                            <td><?= htmlspecialchars($list['brand'] . ' ' . $list['model'] . ' ' . $list['mac_year']) ?></td>
                            <td><?= htmlspecialchars($list['service_name']) ?></td>
                            <td class="num"><?= dcss_money($list['pay_amount']) ?></td>
                            <td><?= htmlspecialchars($list['booking_time']) ?></td>
                            <td><?= htmlspecialchars($list['booking_date']) ?></td>
                            <td><span class="badge <?= dcss_status_class($list['status']) ?>"><?= htmlspecialchars($list['status']) ?></span></td>
                        </tr>
                    <?php
                                }
                            } else {
                                $_SESSION['message_error'] = "Please select a date";
                                header('Location:past_booking_list.php');
                            }
                        } else {
                            # Query the booking list
                            $query_bookinglist = "
                            SELECT
                                booking.bookingID,
                                car.model,
                                car.brand,
                                car.mac_year,
                                car.plate_number,
                                services.service_name,
                                booking.pay_amount,
                                booking.booking_time,
                                booking.booking_date,
                                booking.status
                            FROM booking
                            INNER JOIN car ON booking.carID = car.carID
                            INNER JOIN services ON booking.servicesID = services.servicesID
                            WHERE booking.status = 'Available for Pickup'";

                            # Execute the query
                            $execute_bookinglist = mysqli_query($conn,$query_bookinglist);

                            # Fill the data queried
                            while($list = mysqli_fetch_array($execute_bookinglist))
                            {
                    ?>
                        <tr>
                            <td><span class="cell-main"><?= htmlspecialchars($list['plate_number']) ?></span></td>
                            <td><?= htmlspecialchars($list['brand'] . ' ' . $list['model'] . ' ' . $list['mac_year']) ?></td>
                            <td><?= htmlspecialchars($list['service_name']) ?></td>
                            <td class="num"><?= dcss_money($list['pay_amount']) ?></td>
                            <td><?= htmlspecialchars($list['booking_time']) ?></td>
                            <td><?= htmlspecialchars($list['booking_date']) ?></td>
                            <td><span class="badge <?= dcss_status_class($list['status']) ?>"><?= htmlspecialchars($list['status']) ?></span></td>
                        </tr>
                    <?php
                            }
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

</main>
</div>
</div>
<script src="../assets/js/dcss.js"></script>
<script>
    document.querySelector('form').addEventListener('submit', function(e) {
        const fromDate = document.getElementById('datepicker').value;
        const toDate = document.getElementById('datepicker2').value;

        if (fromDate === "" || toDate === "") {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Date Range',
                text: 'Both dates must be selected.',
                confirmButtonText: 'OK'
            });
            return;
        }

        if (new Date(fromDate) > new Date(toDate)) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Date Range',
                text: 'The "From" date cannot be later than the "To" date.',
                confirmButtonText: 'OK'
            });
        }
    });
    flatpickr("#datepicker", {
        dateFormat: "Y-m-d"
    });

    flatpickr("#datepicker2", {
        dateFormat: "Y-m-d"
    });
</script>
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
    mysqli_close($conn);
?>
</body>
</html>
