<?php
    include('header.php');
    unset($_SESSION['car_selected']);
    unset($_SESSION['service_selected']);

    $id = (int) $_SESSION['customerID'];

    $vehicle_sql = "SELECT * FROM Vehicle WHERE customerID = $id";
    $vehicle_execute = mysqli_query($conn, $vehicle_sql);
    $vehicle_count = mysqli_num_rows($vehicle_execute);

    $upcoming_sql = "
        SELECT Vehicle.model, Vehicle.brand, Vehicle.mac_year, Vehicle.plate_number,
               (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                  FROM booking_service bs
                  INNER JOIN services s ON s.servicesID = bs.servicesID
                 WHERE bs.bookingID = booking.bookingID) AS service_name,
               payment.depositAmount, payment.paymentStatus, booking.booking_time,
               booking.booking_date, booking.status
        FROM booking
        INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
        INNER JOIN payment ON payment.bookingID = booking.bookingID
        WHERE booking.status IN ('Pending Payment','Book Successful','Pending Service','In Progress Service')
          AND Vehicle.customerID = $id
        ORDER BY booking.booking_date ASC, booking.booking_time ASC";
    $upcoming = mysqli_query($conn, $upcoming_sql);
    $upcoming_count = mysqli_num_rows($upcoming);

    $done_sql = "SELECT COUNT(*) AS c FROM booking
                 INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
                 WHERE Vehicle.customerID = $id AND booking.status IN ('Available for Pickup','Completed','Done')";
    $done_count = (int) mysqli_fetch_assoc(mysqli_query($conn, $done_sql))['c'];
?>

<div class="page-head">
    <div>
        <h1>Good to see you, <?= htmlspecialchars($users['firstName']) ?>.</h1>
        <p>Here is what is happening with your cars and bookings.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="booking_type.php"><i data-lucide="calendar-plus"></i> Book a service</a>
    </div>
</div>

<div class="kpi-grid" style="margin-bottom:18px">
    <div class="kpi">
        <div class="k"><span>Upcoming bookings</span><i data-lucide="calendar-clock"></i></div>
        <div class="v"><?= $upcoming_count ?></div>
        <div class="s">Scheduled or in the workshop</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Vehicles</span><i data-lucide="car"></i></div>
        <div class="v"><?= $vehicle_count ?></div>
        <div class="s"><a class="link" href="vehicle_list.php">Manage vehicles</a></div>
    </div>
    <div class="kpi">
        <div class="k"><span>Services completed</span><i data-lucide="check-check"></i></div>
        <div class="v"><?= $done_count ?></div>
        <div class="s">Collected and closed jobs</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Workshop</span><i data-lucide="phone"></i></div>
        <div class="v" style="font-size:19px;letter-spacing:-.01em"><?= htmlspecialchars($customize['garage_phone']) ?></div>
        <div class="s">Mon–Sat, 9:00am – 5:00pm</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.55fr 1fr;gap:18px" class="home-split">
    <section class="card">
        <div class="card-head">
            <h2>Upcoming bookings</h2>
            <a class="link small" href="current_booking_record.php">View all</a>
        </div>
        <?php if ($upcoming_count === 0): ?>
            <div class="empty">
                <div class="glyph"><i data-lucide="calendar-plus"></i></div>
                <h3>No bookings yet</h3>
                <p>Pick a service and a slot — it takes about two minutes.</p>
                <a class="btn btn-primary" href="booking_type.php">Book a service</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Service</th><th>Vehicle</th><th>Date</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php $shown = 0; while ($row = mysqli_fetch_array($upcoming)): if ($shown++ >= 5) break; ?>
                            <tr>
                                <td>
                                    <div class="cell-main"><?= htmlspecialchars($row['service_name']) ?></div>
                                    <div class="small muted"><?= dcss_money($row['depositAmount']) ?> deposit · <span class="badge <?= dcss_payment_class($row['paymentStatus']) ?>"><?= htmlspecialchars($row['paymentStatus']) ?></span></div>
                                </td>
                                <td>
                                    <div class="cell-main"><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?></div>
                                    <div class="small muted"><?= htmlspecialchars($row['plate_number']) ?></div>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($row['booking_date']) ?></div>
                                    <div class="small muted"><?= htmlspecialchars($row['booking_time']) ?></div>
                                </td>
                                <td><span class="badge <?= dcss_status_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="stack" style="gap:18px">
        <?php
            $promoBanners = [
                ['field' => 'ads_banner1', 'title' => 'Service reminder', 'copy' => 'Keep your car on schedule — book the next maintenance slot.'],
                ['field' => 'ads_banner2', 'title' => 'Workshop update', 'copy' => 'See what is happening at the workshop this month.'],
                ['field' => 'ads_banner3', 'title' => 'Workshop update', 'copy' => 'More news and offers from the workshop.'],
            ];
            foreach ($promoBanners as $promo):
                if (empty($customize[$promo['field']])) {
                    continue;
                }
        ?>
            <a class="card promo" href="booking_type.php" style="overflow:hidden;display:block">
                <img src="<?= htmlspecialchars($customize[$promo['field']]) ?>" alt="Workshop promotion" width="1200" height="280" loading="lazy">
                <div class="card-body" style="padding:16px 18px">
                    <div class="strong"><?= htmlspecialchars($promo['title']) ?></div>
                    <p class="small muted" style="margin-top:4px"><?= htmlspecialchars($promo['copy']) ?></p>
                </div>
            </a>
        <?php endforeach; ?>

        <div class="card">
            <div class="card-head"><h2>Your vehicles</h2><a class="link small" href="vehicle_add.php">Add</a></div>
            <?php if ($vehicle_count === 0): ?>
                <div class="empty" style="padding:34px 20px">
                    <div class="glyph"><i data-lucide="car"></i></div>
                    <h3>No cars registered</h3>
                    <p>Add a vehicle to start booking services.</p>
                    <a class="btn btn-primary btn-sm" href="vehicle_add.php">Add vehicle</a>
                </div>
            <?php else: ?>
                <div class="list">
                    <?php mysqli_data_seek($vehicle_execute, 0); while ($vehicle = mysqli_fetch_assoc($vehicle_execute)): ?>
                        <form action="booking_type.php" method="post" class="list-row" style="gap:12px">
<?= dcss_csrf_field() ?>
                            <img src="<?= htmlspecialchars($vehicle['image']) ?>" alt="" style="width:56px;height:42px;object-fit:cover;border-radius:8px">
                            <div class="grow">
                                <div class="title"><?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']) ?></div>
                                <div class="sub"><?= htmlspecialchars($vehicle['plate_number']) ?> · <?= htmlspecialchars($vehicle['mac_year']) ?></div>
                            </div>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($vehicle['vehicleID']) ?>">
                            <button class="btn btn-sm btn-soft" type="submit" name="book">Book</button>
                        </form>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</main>
</div>
</div>
<?php
    if (isset($_SESSION['message_error'])) {
        echo "<script>Swal.fire({icon:'error',title:'Unsuccessful',text:'" . htmlspecialchars($_SESSION['message_error']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    } elseif (isset($_SESSION['message_ok'])) {
        echo "<script>Swal.fire({icon:'success',title:'Successful',text:'" . htmlspecialchars($_SESSION['message_ok']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    } else {
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    }
    mysqli_close($conn);
?>
</body>
</html>
