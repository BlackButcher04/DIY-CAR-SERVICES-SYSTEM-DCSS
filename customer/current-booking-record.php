<?php
    include('header.php');
    unset($_SESSION['car_selected'], $_SESSION['service_selected']);

    // ToyyibPay return: settle the pending booking.
    if (isset($_GET['status_id'])) {
        $bill_num = mysqli_real_escape_string($conn, $_GET['billcode'] ?? '');
        if ((int) $_GET['status_id'] === 1) {
            mysqli_query($conn, "UPDATE booking SET status = 'Book Successful' WHERE bill_num = '$bill_num'");
            $_SESSION['message_ok'] = "Thank you! Your payment was successful.";
        } else {
            mysqli_query($conn, "DELETE FROM booking WHERE bill_num = '$bill_num'");
            $_SESSION['message_error'] = "Payment failed or was cancelled. Please try again.";
        }
    }

    $customerID = (int) $_SESSION['customerID'];
    $sql = "
        SELECT booking.bookingID, booking.pay_amount, booking.booking_date, booking.booking_time, booking.status,
               car.plate_number, car.brand, car.model, car.mac_year, services.service_name
        FROM booking
        INNER JOIN car ON booking.carID = car.carID
        INNER JOIN services ON booking.servicesID = services.servicesID
        WHERE booking.status IN ('Book Successful','Pending Service','In Progress Service')
          AND booking.customerID = $customerID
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
                    <tr><th>Service</th><th>Vehicle</th><th>Date</th><th>Time</th><th class="num">Deposit</th><th>Status</th></tr>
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
<?php
    if (isset($_SESSION['message_error'])) {
        echo "<script>Swal.fire({icon:'error',title:'Payment unsuccessful',text:'" . htmlspecialchars($_SESSION['message_error']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    } elseif (isset($_SESSION['message_ok'])) {
        echo "<script>Swal.fire({icon:'success',title:'Booking confirmed',text:'" . htmlspecialchars($_SESSION['message_ok']) . "',confirmButtonText:'OK'});</script>";
        unset($_SESSION['message_error'], $_SESSION['message_ok']);
    }
    mysqli_close($conn);
?>
</body>
</html>
