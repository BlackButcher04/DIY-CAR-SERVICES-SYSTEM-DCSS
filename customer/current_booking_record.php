<?php
    include('header.php');
    unset($_SESSION['car_selected'], $_SESSION['service_selected']);

    // toyyibPay sends the customer back here with ?billcode=...; the status it
    // reports is only a hint. dcss_toyyib_settle() verifies the bill with the
    // gateway and updates the booking once — it never deletes a booking, so a
    // forged or replayed link cannot destroy paid work or fake a payment.
    if (isset($_GET['billcode'])) {
        require_once __DIR__ . '/../app/payments.php';
        $returned = dcss_toyyib_settle($conn, $customize, (string) $_GET['billcode']);
        if ($returned['ok']) {
            $_SESSION['message_ok'] = $returned['message'];
        } else {
            $_SESSION['message_error'] = $returned['message'];
        }
    }

    $customerID = (int) $_SESSION['customerID'];
    $sql = "
        SELECT booking.bookingID, payment.depositAmount, payment.paymentStatus, booking.booking_date, booking.booking_time, booking.status,
               Vehicle.plate_number, Vehicle.brand, Vehicle.model, Vehicle.mac_year,
               (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                  FROM booking_service bs
                  INNER JOIN services s ON s.servicesID = bs.servicesID
                 WHERE bs.bookingID = booking.bookingID) AS service_name
        FROM booking
        INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
        INNER JOIN payment ON payment.bookingID = booking.bookingID
        WHERE booking.status IN ('Pending Payment','Book Successful','Pending Service','In Progress Service')
          AND Vehicle.customerID = $customerID
        ORDER BY booking.booking_date ASC, booking.booking_time ASC";
    $rows = mysqli_query($conn, $sql);
    $count = mysqli_num_rows($rows);
?>

<div class="page-head">
    <div>
        <h1>Upcoming service</h1>
        <p>Bookings that are paid, scheduled or currently in the workshop.</p>
    </div>
    <div class="actions"><a class="btn btn-primary" href="booking_type.php"><i data-lucide="calendar-plus"></i> Book a service</a></div>
</div>

<section class="card">
    <?php if ($count === 0): ?>
        <div class="empty">
            <div class="glyph"><i data-lucide="calendar-clock"></i></div>
            <h3>Nothing scheduled</h3>
            <p>When you book a service it will appear here with its live status.</p>
            <a class="btn btn-primary" href="booking_type.php">Book a service</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Service</th><th>Vehicle</th><th>Date</th><th>Time</th><th class="num">Deposit</th><th>Payment</th><th>Status</th></tr>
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
<?php
    if (isset($_SESSION['message_error'])) {
        echo "<script>Swal.fire({icon:'info',title:'Payment status',text:'" . htmlspecialchars($_SESSION['message_error']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    } elseif (isset($_SESSION['message_ok'])) {
        echo "<script>Swal.fire({icon:'success',title:'Booking confirmed',text:'" . htmlspecialchars($_SESSION['message_ok']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    }
    mysqli_close($conn);
?>
</body>
</html>
