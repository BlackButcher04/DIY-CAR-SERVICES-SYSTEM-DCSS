<?php
    include('header.php');

    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Error.');
        window.location.href = '../index.php';
        </script>");
    };

    // Set timezone to Malaysia
    date_default_timezone_set('Asia/Kuala_Lumpur');

    // Get the current date and time
    $currentDateTime = date('Y-m-d H:i:s');

    $count_booking = "SELECT COUNT(*)
                FROM booking
                WHERE status = 'Book Successful' OR status = 'Pending Service' OR status = 'In Progress Service'";
    $execute_count1 = mysqli_query($conn, $count_booking);
    $result1 = mysqli_fetch_array($execute_count1);

    $count_services = "SELECT COUNT(*)
                FROM services";
    $execute_count2 = mysqli_query($conn, $count_services);
    $result2 = mysqli_fetch_array($execute_count2);

    $count_customer = "SELECT COUNT(*)
                FROM customer";
    $execute_count3 = mysqli_query($conn, $count_customer);
    $result3 = mysqli_fetch_array($execute_count3);

    $count_completed = "SELECT COUNT(*) FROM booking WHERE status = 'Available for Pickup'";
    $execute_count4 = mysqli_query($conn, $count_completed);
    $result4 = mysqli_fetch_array($execute_count4);
?>

<div class="page-head">
    <div>
        <h1>Workshop overview</h1>
        <p>Welcome back, <?= htmlspecialchars($admin['lastName']) ?>. Here is what needs attention.</p>
    </div>
    <div class="actions">
        <span class="pill"><i data-lucide="clock-3"></i> <span id="currentDateTime"><?= htmlspecialchars($currentDateTime) ?></span></span>
    </div>
</div>

<div class="kpi-grid" style="margin-bottom:18px">
    <div class="kpi">
        <div class="k"><span>Active bookings</span><i data-lucide="calendar-clock"></i></div>
        <div class="v"><?= (int) $result1[0] ?></div>
        <div class="s">Booked, checked in or in progress</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Ready for pickup</span><i data-lucide="circle-check-big"></i></div>
        <div class="v"><?= (int) $result4[0] ?></div>
        <div class="s">Completed jobs awaiting collection</div>
    </div>
    <div class="kpi">
        <div class="k"><span>Service catalogue</span><i data-lucide="wrench"></i></div>
        <div class="v"><?= (int) $result2[0] ?></div>
        <div class="s"><?php if ($staffCan('services_crud')): ?><a class="link" href="services_list.php">Manage services</a><?php endif; ?></div>
    </div>
    <div class="kpi">
        <div class="k"><span>Registered customers</span><i data-lucide="users"></i></div>
        <div class="v"><?= (int) $result3[0] ?></div>
        <div class="s">Customer accounts</div>
    </div>
</div>

<div class="stack" style="gap:18px">
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Recent bookings</h2>
                <p class="small muted">Move each job through the workshop workflow.</p>
            </div>
            <?php if ($staffCan('bookings')): ?><a class="btn btn-sm btn-soft" href="past_booking_list.php"><i data-lucide="history"></i> Previous bookings</a><?php endif; ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Service</th>
                        <th>Deposit</th>
                        <th>Schedule</th>
                        <th>Status</th>
                        <th class="num">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        # Query the booking list
                        $query_bookinglist = "
                        SELECT
                            booking.bookingID,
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
                            // One action per row: only the next workflow step is possible.
                            $next = [
                                'Book Successful'      => ['actions/pending_service.php', 'Check in'],
                                'Pending Service'      => ['actions/in_progress_service.php', 'Start'],
                                'In Progress Service'  => ['actions/done_service.php', 'End'],
                            ][$list['status']] ?? null;
                    ?>
                        <tr>
                            <td>
                                <div class="cell-main"><?= htmlspecialchars($list['plate_number']) ?></div>
                                <div class="small muted"><?= htmlspecialchars($list['brand'] . ' ' . $list['model'] . ' ' . $list['mac_year']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($list['service_name']) ?></td>
                            <td class="num"><?= dcss_money($list['pay_amount']) ?><div style="margin-top:4px"><span class="badge <?= dcss_payment_class($list['paymentStatus']) ?>"><?= htmlspecialchars($list['paymentStatus']) ?></span></div></td>
                            <td>
                                <div><?= htmlspecialchars($list['booking_date']) ?></div>
                                <div class="small muted"><?= htmlspecialchars($list['booking_time']) ?></div>
                            </td>
                            <td><span class="badge <?= dcss_status_class($list['status']) ?>"><?= htmlspecialchars($list['status']) ?></span></td>
                            <td>
                                <?php if ($next && $staffCan('bookings')): ?>
                                <form method="POST" action="<?= $next[0] ?>">
                                    <?= dcss_csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($list['bookingID']) ?>">
                                    <button type="submit" class="btn btn-sm btn-primary"><?= $next[1] ?></button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="form-grid" style="align-items:start">
        <section class="card card-pad">
            <div class="section-title">Quick actions</div>
            <div class="list" style="margin:10px -22px -22px">
<?php if ($staffCan('bookings')): ?><a class="list-row" href="booking_list.php">
                    <span class="lead"><i data-lucide="calendar-days"></i></span>
                    <span class="grow"><span class="title">Current bookings</span><span class="sub" style="display:block">Review active and upcoming jobs</span></span>
                    <i data-lucide="chevron-right"></i>
                </a>
<?php endif; ?>
<?php if ($staffCan('services_crud')): ?>
                <a class="list-row" href="services_add.php">
                    <span class="lead"><i data-lucide="plus"></i></span>
                    <span class="grow"><span class="title">Add a service</span><span class="sub" style="display:block">Create a service package</span></span>
                    <i data-lucide="chevron-right"></i>
                </a>
<?php endif; ?>
<?php if ($staffCan('website_preferences')): ?>
                <a class="list-row" href="website_preferences.php">
                    <span class="lead"><i data-lucide="palette"></i></span>
                    <span class="grow"><span class="title">Website preferences</span><span class="sub" style="display:block">Update branding and storefront content</span></span>
                    <i data-lucide="chevron-right"></i>
                </a>
<?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Customer feedback</h2>
                <i data-lucide="message-square-text" class="muted"></i>
            </div>
            <div class="table-wrap">
                <table class="table" data-table>
                    <thead>
                        <tr><th>Customer</th><th>Feedback</th><th>Received</th></tr>
                    </thead>
                    <tbody>
                        <?php
                            $feedback_query = "SELECT f.*, u.firstName, u.lastName, u.email
                                FROM feedback f
                                LEFT JOIN user u ON u.userID = f.customerID
                                ORDER BY f.feedbackID DESC";
                            $feedback_execute = mysqli_query($conn, $feedback_query);
                            while ($feedback = mysqli_fetch_array($feedback_execute)) {
                                $feedback_name = trim(($feedback['firstName'] ?? '') . ' ' . ($feedback['lastName'] ?? ''));
                                if ($feedback_name === '') {
                                    $feedback_name = 'Guest';
                                }
                        ?>
                            <tr>
                                <td>
                                    <div class="cell-main"><?= htmlspecialchars($feedback_name) ?></div>
                                    <div class="small muted"><?= htmlspecialchars($feedback['email'] ?? '') ?></div>
                                </td>
                                <td>
                                    <?php if ($feedback['rating'] !== null): ?>
                                        <div class="stars" aria-label="<?= (int) $feedback['rating'] ?> out of 5 stars"><?= dcss_stars($feedback['rating']) ?></div>
                                    <?php endif; ?>
                                    <div class="small muted"><?= htmlspecialchars($feedback['comment']) ?></div>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($feedback['createdAt'] ?? '') ?></div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

</main>
</div>
</div>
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
<script src="../assets/js/dcss.js"></script>
<script>
    document.querySelectorAll('.actions button[disabled]').forEach(function (button) {
        button.closest('form').addEventListener('submit', function (event) {
            if (event.submitter === button || !event.submitter) event.preventDefault();
        });
    });

    // Function to update the time every second
    function updateTime() {
        var now = new Date();
        var year = now.getFullYear();
        var month = ("0" + (now.getMonth() + 1)).slice(-2);
        var day = ("0" + now.getDate()).slice(-2);
        var hours = ("0" + now.getHours()).slice(-2);
        var minutes = ("0" + now.getMinutes()).slice(-2);
        var seconds = ("0" + now.getSeconds()).slice(-2);
        var currentDateTime = year + "-" + month + "-" + day + " " + hours + ":" + minutes + ":" + seconds;
        document.getElementById('currentDateTime').innerHTML = currentDateTime;
    }
    setInterval(updateTime, 1000);
</script>
</body>
</html>
