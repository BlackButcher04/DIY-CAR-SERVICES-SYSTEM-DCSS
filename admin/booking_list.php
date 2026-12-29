<?php
    include('header.php');
?>

<div class="page-head">
    <div>
        <h1>Current bookings</h1>
        <p>Active and upcoming workshop jobs.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="past_booking_list.php"><i data-lucide="history"></i> Previous bookings</a>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <h2>Booking records</h2>
        <span class="pill"><i data-lucide="activity"></i> Active jobs</span>
    </div>
    <div class="table-wrap">
        <table class="table" data-table>
            <thead>
                <tr>
                    <th>Plate number</th>
                    <th>Brand &amp; model</th>
                    <th>Service</th>
                    <th class="num">Deposit</th>
                    <th>Payment</th>
                    <th>Time</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    # Query the booking list
                    $query_bookinglist = "
                    SELECT
                        Vehicle.model,
                        Vehicle.brand,
                        Vehicle.mac_year,
                        Vehicle.plate_number,
                        (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                           FROM booking_service bs
                           INNER JOIN services s ON s.servicesID = bs.servicesID
                          WHERE bs.bookingID = booking.bookingID) AS service_name,
                        payment.depositAmount AS pay_amount,
                        payment.paymentStatus,
                        booking.booking_time,
                        booking.booking_date,
                        booking.status
                    FROM booking
                    INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
                    INNER JOIN payment ON payment.bookingID = booking.bookingID
                    WHERE booking.status = 'Book Successful' OR booking.status = 'In Progress Service' OR booking.status = 'Pending Service'";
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
                        <td><span class="badge <?= dcss_payment_class($list['paymentStatus']) ?>"><?= htmlspecialchars($list['paymentStatus']) ?></span></td>
                        <td><?= htmlspecialchars($list['booking_time']) ?></td>
                        <td><?= htmlspecialchars($list['booking_date']) ?></td>
                        <td><span class="badge <?= dcss_status_class($list['status']) ?>"><?= htmlspecialchars($list['status']) ?></span></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

</main>
</div>
</div>
<script src="../assets/js/dcss.js"></script>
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
