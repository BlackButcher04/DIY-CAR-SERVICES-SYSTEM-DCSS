<?php
include('header.php');
if (empty($_GET['id']) || empty($_SESSION['customerID'])) {
    die("<script>alert('Invalid Access');
    window.location.href = '../auth/logout.php';</script>");
}
$id = (int) $_GET['id'];
$user = (int) $_SESSION['customerID']; // identity comes from the session, never the URL
$stmt = mysqli_prepare($conn, "SELECT * FROM Vehicle WHERE vehicleID = ? AND customerID = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $user);
mysqli_stmt_execute($stmt);
$vehicle = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
mysqli_close($conn);
if (!$vehicle) {
    die("<script>alert('Invalid Access');
    window.location.href = 'vehicle_list.php';</script>");
}

$brands = ['Chery','Haval','Audi','BMW','Mercedes-Benz','Porsche','Volkswagen','Honda','Lexus','Mazda','Mitsubishi','Nissan','Subaru','Suzuki','Toyota','Hyundai','Kia','Perodua','Proton','Volvo','Chevrolet','Ford','Others'];
$mileages = ['0 - 20,000','20,001 - 40,000','40,001 - 60,000','60,001 - 80,000','80,001 - 100,000','100,001 - 120,000','120,001 - 140,000','140,001 - 160,000','160,001 - 180,000','180,001++'];
?>

<div class="page-head">
    <div>
        <h1>Edit vehicle</h1>
        <p><?= htmlspecialchars($vehicle['plate_number'] ?? '') ?> · <?= htmlspecialchars(($vehicle['brand'] ?? '') . ' ' . ($vehicle['model'] ?? '')) ?></p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="vehicle_list.php"><i data-lucide="arrow-left"></i> Back</a>
    </div>
</div>

<form action="actions/vehicle_update.php" method="POST" enctype="multipart/form-data" class="card card-pad" style="max-width:820px">
<?= dcss_csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $vehicle['vehicleID'] ?>">
    <div class="form-grid">
        <div class="field">
            <label for="plate_number">Plate number</label>
            <input class="input" type="text" name="plate_number" id="plate_number" value="<?= htmlspecialchars($vehicle['plate_number']) ?>" required>
        </div>
        <div class="field">
            <label for="brand">Brand</label>
            <select class="select" name="brand" id="brand">
                <?php foreach ($brands as $b): ?><option value="<?= $b ?>" <?= $vehicle['brand'] === $b ? 'selected' : '' ?>><?= $b ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="model">Model</label>
            <input class="input" type="text" name="model" id="model" value="<?= htmlspecialchars($vehicle['model']) ?>">
        </div>
        <div class="field">
            <label for="year">Year</label>
            <input class="input" type="text" name="year" id="year" value="<?= htmlspecialchars($vehicle['mac_year']) ?>">
        </div>
        <div class="field">
            <label for="mileage">Mileage</label>
            <select class="select" name="mileage" id="mileage">
                <option value="" disabled>Select range</option>
                <?php foreach ($mileages as $m): ?><option value="<?= $m ?>" <?= $vehicle['mileage'] === $m ? 'selected' : '' ?>><?= $m ?> km</option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="colour">Colour</label>
            <input class="input" type="text" name="colour" id="colour" value="<?= htmlspecialchars($vehicle['colour']) ?>">
        </div>
        <div class="field span-2">
            <label for="vehicleimg">Replace photo</label>
            <input class="input" type="file" name="vehicleimg" id="vehicleimg" accept="image/*">
            <span class="hint">Leave empty to keep the current photo.</span>
        </div>
    </div>
    <div class="row" style="margin-top:20px;justify-content:flex-end">
        <a class="btn btn-ghost" href="vehicle_list.php">Cancel</a>
        <button class="btn btn-primary" type="submit" name="update"><i data-lucide="check"></i> Save changes</button>
    </div>
</form>

</main>
</div>
</div>
</body>
</html>
