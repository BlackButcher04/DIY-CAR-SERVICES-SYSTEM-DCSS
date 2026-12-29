<?php
    include('header.php');
    $customerID = (int) $_SESSION['customerID'];
    $sql = "
        SELECT booking.bookingID, payment.depositAmount, payment.paymentStatus, booking.booking_date, booking.booking_time, booking.status,
               feedback.feedbackID, feedback.rating AS feedback_rating,
               Vehicle.plate_number, Vehicle.brand, Vehicle.model, Vehicle.mac_year,
               (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                  FROM booking_service bs
                  INNER JOIN services s ON s.servicesID = bs.servicesID
                 WHERE bs.bookingID = booking.bookingID) AS service_name
        FROM booking
        INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
        INNER JOIN payment ON payment.bookingID = booking.bookingID
        LEFT JOIN feedback ON feedback.bookingID = booking.bookingID AND feedback.rating IS NOT NULL
        WHERE booking.status IN ('Available for Pickup','Completed','Done')
          AND Vehicle.customerID = $customerID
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
                    <tr><th>Service</th><th>Vehicle</th><th>Date</th><th>Time</th><th class="num">Deposit</th><th>Payment</th><th>Status</th><th>Feedback</th></tr>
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
                            <td class="num"><?= dcss_money($row['depositAmount']) ?></td>
                            <td><span class="badge <?= dcss_payment_class($row['paymentStatus']) ?>"><?= htmlspecialchars($row['paymentStatus']) ?></span></td>
                            <td><span class="badge <?= dcss_status_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                            <td>
                                <?php if ($row['feedback_rating'] !== null): ?>
                                    <span class="stars" title="<?= (int) $row['feedback_rating'] ?> out of 5"><?= dcss_stars($row['feedback_rating']) ?></span>
                                    <a class="link small" href="booking_feedback.php?bookingID=<?= (int) $row['bookingID'] ?>">View</a>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-soft" href="booking_feedback.php?bookingID=<?= (int) $row['bookingID'] ?>">Leave feedback</a>
                                <?php endif; ?>
                            </td>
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
