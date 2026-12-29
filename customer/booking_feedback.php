<?php
    ob_start(); // the guards below redirect after the shared chrome is loaded
    include('header.php');

    $customerID = (int) $_SESSION['customerID'];
    $bookingID = (int) ($_GET['bookingID'] ?? 0);
    if ($bookingID < 1) {
        header('Location: previous_booking_record.php');
        exit;
    }

    $sql = "
        SELECT booking.bookingID, booking.booking_date, booking.booking_time, booking.status,
               Vehicle.plate_number, Vehicle.brand, Vehicle.model, Vehicle.mac_year,
               feedback.rating AS feedback_rating, feedback.comment AS feedback_comment,
               feedback.createdAt AS feedback_created_at,
               (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
                  FROM booking_service bs
                  INNER JOIN services s ON s.servicesID = bs.servicesID
                 WHERE bs.bookingID = booking.bookingID) AS service_name
        FROM booking
        INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
        LEFT JOIN feedback ON feedback.bookingID = booking.bookingID AND feedback.rating IS NOT NULL
        WHERE booking.bookingID = ? AND Vehicle.customerID = ?
        LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $bookingID, $customerID);
    mysqli_stmt_execute($stmt);
    $booking = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$booking) {
        $_SESSION['message_error'] = 'We could not find that booking.';
        header('Location: previous_booking_record.php');
        exit;
    }

    $completed = in_array($booking['status'], ['Available for Pickup', 'Completed', 'Done'], true);
    if (!$completed) {
        $_SESSION['message_error'] = 'You can leave feedback once the service is complete.';
        header('Location: previous_booking_record.php');
        exit;
    }

    $has_feedback = $booking['feedback_rating'] !== null;
?>

<div class="page-head">
    <div>
        <h1>Rate this service</h1>
        <p>Your feedback helps the workshop improve and helps other drivers choose.</p>
    </div>
    <a class="btn btn-ghost" href="previous_booking_record.php"><i data-lucide="arrow-left"></i> Back to previous bookings</a>
</div>

<div style="display:grid;grid-template-columns:1.2fr 1fr;gap:18px" class="booking-split">
    <section class="card">
        <div class="card-head"><h2>Service details</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Services</dt><dd><?= htmlspecialchars($booking['service_name']) ?></dd>
                <dt>Vehicle</dt><dd><?= htmlspecialchars($booking['brand'] . ' ' . $booking['model'] . ' ' . $booking['mac_year']) ?> · <?= htmlspecialchars($booking['plate_number']) ?></dd>
                <dt>Schedule</dt><dd><?= htmlspecialchars($booking['booking_date']) ?> · <?= htmlspecialchars($booking['booking_time']) ?></dd>
                <dt>Status</dt><dd><span class="badge <?= dcss_status_class($booking['status']) ?>"><?= htmlspecialchars($booking['status']) ?></span></dd>
            </dl>
        </div>
    </section>

    <section class="card" style="align-self:start">
        <div class="card-head"><h2><?= $has_feedback ? 'Your feedback' : 'Leave feedback' ?></h2></div>
        <?php if ($has_feedback): ?>
            <div class="card-body stack">
                <div class="stars stars-lg" aria-label="<?= (int) $booking['feedback_rating'] ?> out of 5 stars"><?= dcss_stars($booking['feedback_rating']) ?></div>
                <p><?= nl2br(htmlspecialchars($booking['feedback_comment'])) ?></p>
                <p class="small muted">Submitted <?= htmlspecialchars($booking['feedback_created_at']) ?></p>
                <a class="btn btn-ghost" href="previous_booking_record.php">Back to previous bookings</a>
            </div>
        <?php else: ?>
            <form action="actions/booking_feedback_submit.php" method="post" class="card-body stack" style="gap:14px">
<?= dcss_csrf_field() ?>
                <input type="hidden" name="bookingID" value="<?= (int) $booking['bookingID'] ?>">

                <fieldset class="field rating-fieldset">
                    <legend>Your rating</legend>
                    <div class="rating-options">
                        <?php for ($stars = 1; $stars <= 5; $stars++): ?>
                            <label class="rating-option" title="<?= $stars ?> out of 5">
                                <input type="radio" name="rating" value="<?= $stars ?>" required>
                                <span class="rating-star" aria-hidden="true">★</span>
                                <span class="rating-num"><?= $stars ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <p class="small muted">1 = Poor · 5 = Excellent</p>
                </fieldset>

                <div class="field">
                    <label for="comment">Your comment</label>
                    <textarea id="comment" name="comment" rows="5" minlength="5" maxlength="2000" placeholder="Tell us how the service went..." required></textarea>
                </div>
                <button class="btn btn-primary" type="submit" name="submit_feedback">Submit feedback</button>
            </form>
        <?php endif; ?>
    </section>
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
    }
    mysqli_close($conn);
?>
</body>
</html>
