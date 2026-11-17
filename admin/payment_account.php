<?php
    include('header_admin.php');
    $record_sql = "SELECT* FROM customize";
    $record_execute = mysqli_query($conn, $record_sql);
    $record = mysqli_fetch_assoc($record_execute);
?>

<div class="page-head">
    <div>
        <h1>Payment gateway</h1>
        <p>Configure where customer deposits are received.</p>
    </div>
</div>

<section class="card" style="max-width:820px">
    <div class="card-head">
        <h2>toyyibPay account</h2>
        <span class="pill"><i data-lucide="credit-card"></i> toyyibPay.com</span>
    </div>
    <form action="payment_account_save.php" method="POST" enctype="multipart/form-data">
<?= dcss_csrf_field() ?>
        <div class="card-body stack">
            <div class="notice notice-info"><i data-lucide="info"></i><div>Enter your toyyibPay API Secret Key and Category Code. These credentials are stored as password fields.</div></div>
            <input type="hidden" name="id" value="<?= htmlspecialchars($record['customizeID']) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="secret-key">API Secret Key</label>
                    <input id="secret-key" type="password" name="secretKey" value="<?= htmlspecialchars($record['secret_key']) ?>" autocomplete="off">
                </div>
                <div class="field">
                    <label for="category-code">Category Code</label>
                    <input id="category-code" type="password" name="cateCode" value="<?= htmlspecialchars($record['category_code']) ?>" autocomplete="off">
                </div>
            </div>
        </div>
        <div class="card-foot row" style="justify-content:flex-end">
            <button onclick="return confirm('Do you want to Reset Payment Gateway information?')" class="btn btn-soft" type="submit" name="reset"><i data-lucide="rotate-ccw"></i> Reset</button>
            <button onclick="return confirm('Do you want to Save Payment Gateway information?')" class="btn btn-primary" type="submit" name="save"><i data-lucide="save"></i> Save credentials</button>
        </div>
    </form>
</section>

</main>
</div>
</div>
<script src="../assets/js/dcss.js"></script>
<?php mysqli_close($conn); ?>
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
?>
</body>
</html>
