<?php
    include('header.php');
    $customerID = (int) $_SESSION['customerID'];
    $sql = "
        SELECT booking.bookingID, booking.pay_amount, booking.booking_date, booking.booking_time, booking.status,
               car.plate_number, car.brand, car.model, car.mac_year, services.service_name
        FROM booking
        INNER JOIN car ON booking.carID = car.carID
        INNER JOIN services ON booking.servicesID = services.servicesID
        WHERE booking.status IN ('Available for Pickup','Completed','Done')
          AND booking.customerID = $customerID
        ORDER BY booking.booking_date DESC";
    $rows = mysqli_query($conn, $sql);
    $count = mysqli_num_rows($rows);
?>

<div class="page-head">
    <div>
        <h1>Previous bookings</h1>
        <p>Jobs the workshop has finished and released.</p>
    </div>
</div>

<section class="card">
    <?php if ($count === 0): ?>
        <div class="empty">
            <div class="glyph"><i data-lucide="history"></i></div>
            <h3>No history yet</h3>
            <p>Completed services will be listed here for your records.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Service</th><th>Vehicle</th><th>Date</th><th>Time</th><th class="num">Paid</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_array($rows)): ?>
                        <tr>
                            <td class="cell-main"><?= htmlspecialchars($row['service_name']) ?></td>
                            <td>
                                <div><?= htmlspecialchars($row['brand'] . ' ' . $row['model'] . ' ' . $row['mac_year']) ?></div>
                                <div class="small muted"><?= htmlspecialchars($row['plate_number']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($row['booking_date']) ?></td>
                            <td class="small"><?= htmlspecialchars($row['booking_time']) ?></td>
                            <td class="num"><?= dcss_money($row['pay_amount']) ?></td>
                            <td><span class="badge <?= dcss_status_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

</main>
</div>
</div>
<?php mysqli_close($conn); ?>
</body>
</html>
