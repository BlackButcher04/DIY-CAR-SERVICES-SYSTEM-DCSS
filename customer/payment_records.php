<?php
    include('header.php');
    $customerID = (int) $_SESSION['customerID'];

    $totals_sql = "SELECT COUNT(*) AS total,
                          COALESCE(SUM(CASE WHEN payment.paymentStatus = 'Valid' THEN 1 ELSE 0 END), 0) AS valid_count,
                          COALESCE(SUM(CASE WHEN payment.paymentStatus = 'Invalid' THEN 1 ELSE 0 END), 0) AS invalid_count,
                          COALESCE(SUM(CASE WHEN payment.paymentStatus = 'Valid' THEN payment.depositAmount ELSE 0 END), 0) AS collected
                     FROM payment
                     INNER JOIN booking ON booking.bookingID = payment.bookingID
                     INNER JOIN Vehicle ON Vehicle.vehicleID = booking.vehicleID
                    WHERE Vehicle.customerID = $customerID";
    $totals = mysqli_fetch_array(mysqli_query($conn, $totals_sql));

    $payments_sql = "
        SELECT payment.paymentID, payment.depositAmount, payment.paymentStatus, payment.paymentMethod,
               payment.billNum, payment.paymentDate,
               booking.bookingID, booking.booking_date, booking.booking_time, booking.status AS bookingStatus,
               Vehicle.plate_number, Vehicle.brand, Vehicle.model, Vehicle.mac_year,
               (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                  FROM booking_service bs
                  INNER JOIN services s ON s.servicesID = bs.servicesID
                 WHERE bs.bookingID = booking.bookingID) AS service_name
          FROM payment
          INNER JOIN booking ON booking.bookingID = payment.bookingID
          INNER JOIN Vehicle ON Vehicle.vehicleID = booking.vehicleID
         WHERE Vehicle.customerID = $customerID
         ORDER BY payment.paymentID DESC";
    $payments = mysqli_query($conn, $payments_sql);
?>

<div class="page-head">
    <div>
        <h1>Payment records</h1>
        <p>Your booking deposits and the payment gateway's confirmation.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="previous_booking_record.php"><i data-lucide="history"></i> Previous bookings</a>
    </div>
</div>

<div class="kpi-grid" style="margin-bottom:18px">
    <div class="kpi">
        <div class="k"><span>Payment records</span><i data-lucide="receipt-text"></i></div>
        <div class="v"><?= (int) $totals['total'] ?></div>
        <div class="s">All your booking deposits</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Valid payments</span><i data-lucide="circle-check-big"></i></div>
        <div class="v"><?= (int) $totals['valid_count'] ?></div>
        <div class="s">Confirmed by the payment gateway</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Invalid payments</span><i data-lucide="circle-alert"></i></div>
        <div class="v"><?= (int) $totals['invalid_count'] ?></div>
        <div class="s">Not confirmed by the gateway</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Deposits paid</span><i data-lucide="wallet"></i></div>
        <div class="v"><?= dcss_money($totals['collected']) ?></div>
        <div class="s">Sum of valid deposits</div>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <div>
            <h2>Your booking payments</h2>
            <p class="small muted">Invalid means the gateway has not confirmed the payment. Blank method, bill number and date mean no successful payment yet.</p>
        </div>
        <span class="pill"><i data-lucide="credit-card"></i> Payment records</span>
    </div>
    <div class="table-wrap">
        <table class="table" data-table>
            <thead>
                <tr>
                    <th>Booking</th>
                    <th>Vehicle</th>
                    <th>Service</th>
                    <th class="num">Amount</th>
                    <th>Payment</th>
                    <th>Method</th>
                    <th>Bill number</th>
                    <th>Paid at</th>
                    <th>Booking status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_array($payments)): ?>
                    <tr>
                        <td>
                            <div class="cell-main">#<?= (int) $row['bookingID'] ?></div>
                            <div class="small muted"><?= htmlspecialchars($row['booking_date']) ?> · <?= htmlspecialchars($row['booking_time']) ?></div>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($row['plate_number']) ?></div>
                            <div class="small muted"><?= htmlspecialchars($row['brand'] . ' ' . $row['model'] . ' ' . $row['mac_year']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($row['service_name']) ?></td>
                        <td class="num"><?= dcss_money($row['depositAmount']) ?></td>
                        <td><span class="badge <?= dcss_payment_class($row['paymentStatus']) ?>"><?= htmlspecialchars($row['paymentStatus']) ?></span></td>
                        <td><?= htmlspecialchars(($row['paymentMethod'] ?? '') !== '' ? $row['paymentMethod'] : '—') ?></td>
                        <td><?= htmlspecialchars(($row['billNum'] ?? '') !== '' ? $row['billNum'] : '—') ?></td>
                        <td><?= htmlspecialchars(($row['paymentDate'] ?? '') !== '' ? $row['paymentDate'] : '—') ?></td>
                        <td><span class="badge <?= dcss_status_class($row['bookingStatus']) ?>"><?= htmlspecialchars($row['bookingStatus']) ?></span></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>

</main>
</div>
</div>
<?php mysqli_close($conn); ?>
</body>
</html>
