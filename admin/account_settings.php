<?php
    include('header.php');

    # Retrieve data of admin
    $adminID = $_SESSION['adminID'];
    $admin_sql = "SELECT * FROM user WHERE userID = '$adminID' AND userType IN ('Admin','Subadmin')";
    $admin_execute = mysqli_query($conn, $admin_sql);
    $admin = mysqli_fetch_array($admin_execute);
?>

<div class="page-head">
    <div>
        <h1>Account settings</h1>
        <p>Manage your personal information and account security.</p>
    </div>
</div>

<div class="booking-split" style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px;align-items:start">
    <section class="card">
        <div class="card-head"><h2>Personal information</h2><i data-lucide="user-round" class="muted"></i></div>
        <form action="actions/account_update.php" method="post" class="card-body stack">
<?= dcss_csrf_field() ?>
            <div class="row" style="gap:14px;margin-bottom:4px">
                <span class="avatar-lg"><?= dcss_initials($admin['firstName'], $admin['lastName']) ?></span>
                <div>
                    <div class="strong" style="font-size:16px"><?= htmlspecialchars(trim($admin['firstName'] . ' ' . $admin['lastName'])) ?></div>
                    <div class="small muted">Administrator</div>
                </div>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="fname">First name</label>
                    <input id="fname" type="text" name="fname" value="<?= htmlspecialchars($admin['firstName']) ?>">
                </div>
                <div class="field">
                    <label for="lname">Last name</label>
                    <input id="lname" type="text" name="lname" value="<?= htmlspecialchars($admin['lastName']) ?>">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="text" name="email" value="<?= htmlspecialchars($admin['email']) ?>">
                </div>
                <div class="field">
                    <label for="phone">Phone number</label>
                    <input id="phone" type="text" name="phone" value="<?= htmlspecialchars($admin['phoneNo']) ?>">
                </div>
            </div>
            <div class="row" style="justify-content:flex-end">
                <button class="btn btn-primary" type="submit" name="update"><i data-lucide="save"></i> Update profile</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head"><h2>Account security</h2><i data-lucide="lock-keyhole" class="muted"></i></div>
        <form action="actions/password_reset.php" method="post" class="card-body stack">
<?= dcss_csrf_field() ?>
            <div class="field">
                <label for="current">Current password</label>
                <input id="current" type="password" name="current" autocomplete="current-password" required>
            </div>
            <div class="field">
                <label for="new">New password</label>
                <input id="new" type="password" name="new" autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="confirm">Confirm password</label>
                <input id="confirm" type="password" name="confirm" autocomplete="new-password" required>
            </div>
            <button class="btn btn-soft" type="submit" name="update"><i data-lucide="key-round"></i> Reset password</button>
        </form>
    </section>
</div>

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
