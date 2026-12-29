<?php
    include('header.php');
    $customerID = (int) $_SESSION['customerID'];
    $customer_sql = "SELECT * FROM user WHERE userID = $customerID AND userType = 'Customer'";
    $customer_execute = mysqli_query($conn, $customer_sql);
    $users = mysqli_fetch_array($customer_execute);
?>

<div class="page-head">
    <div>
        <h1>Account settings</h1>
        <p>Keep your contact details current so the workshop can reach you.</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px" class="booking-split">
    <section class="card">
        <div class="card-head"><h2>Profile</h2></div>
        <form action="actions/account_update.php" method="post" class="card-body stack">
<?= dcss_csrf_field() ?>
            <div class="row" style="gap:14px;margin-bottom:4px">
                <span class="avatar-lg"><?= dcss_initials($users['firstName'], $users['lastName']) ?></span>
                <div>
                    <div class="strong" style="font-size:16px"><?= htmlspecialchars(trim($users['firstName'] . ' ' . $users['lastName'])) ?></div>
                    <div class="small muted">Customer since <?= date('Y') ?></div>
                </div>
            </div>
            <div class="form-grid">
                <div class="field"><label for="fname">First name</label><input id="fname" type="text" name="fname" value="<?= htmlspecialchars($users['firstName']) ?>" required></div>
                <div class="field"><label for="lname">Last name</label><input id="lname" type="text" name="lname" value="<?= htmlspecialchars($users['lastName']) ?>" required></div>
                <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= htmlspecialchars($users['email']) ?>" required></div>
                <div class="field"><label for="phone">Phone</label><input id="phone" type="tel" name="phone" value="<?= htmlspecialchars($users['phoneNo']) ?>" required></div>
            </div>
            <div class="row" style="justify-content:flex-end"><button class="btn btn-primary" type="submit" name="update">Save profile</button></div>
        </form>
    </section>

    <section class="card" style="align-self:start">
        <div class="card-head"><h2>Password</h2></div>
        <form action="actions/password_reset.php" method="post" class="card-body stack">
<?= dcss_csrf_field() ?>
            <div class="field"><label for="current">Current password</label><input id="current" type="password" name="current" autocomplete="current-password" required></div>
            <div class="field"><label for="new">New password</label><input id="new" type="password" name="new" autocomplete="new-password" required></div>
            <div class="field"><label for="confirm">Confirm new password</label><input id="confirm" type="password" name="confirm" autocomplete="new-password" required></div>
            <button class="btn btn-soft" type="submit" name="update">Reset password</button>
        </form>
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
