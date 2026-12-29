<?php
    include('header.php');
?>

<div class="page-head">
    <div>
        <h1>Feedback</h1>
        <p>Tell the workshop how your service went, or ask about something you booked.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="previous_booking_record.php"><i data-lucide="history"></i> Previous bookings</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px" class="booking-split">
    <section class="card">
        <div class="card-head"><h2>Send feedback</h2></div>
        <form action="actions/feedback_submit.php" method="post" class="card-body stack">
<?= dcss_csrf_field() ?>
            <div class="row" style="gap:12px">
                <span class="avatar"><?= dcss_initials($users['firstName'] ?? '', $users['lastName'] ?? '') ?></span>
                <div>
                    <div class="strong"><?= htmlspecialchars(trim(($users['firstName'] ?? '') . ' ' . ($users['lastName'] ?? ''))) ?></div>
                    <div class="small muted"><?= htmlspecialchars($users['email'] ?? '') ?></div>
                </div>
            </div>
            <div class="field">
                <label for="feedback-comment">Message</label>
                <textarea id="feedback-comment" name="comment" rows="7" placeholder="Tell us about your service experience…" required></textarea>
            </div>
            <div class="row" style="justify-content:flex-end">
                <button class="btn btn-primary" type="submit" name="send"><i data-lucide="send"></i> Send feedback</button>
            </div>
        </form>
    </section>

    <section class="card" style="align-self:start">
        <div class="card-head"><h2>How it works</h2></div>
        <div class="card-body stack">
            <p class="small muted">Your message is stored with your account so the workshop can follow up with you.</p>
            <p class="small muted">It appears alongside messages from the public contact form in the admin dashboard.</p>
        </div>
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
