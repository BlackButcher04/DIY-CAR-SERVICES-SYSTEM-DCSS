<?php
    include('header.php');
    $brands = ['Chery','Haval','Audi','BMW','Mercedes-Benz','Porsche','Volkswagen','Honda','Lexus','Mazda','Mitsubishi','Nissan','Subaru','Suzuki','Toyota','Hyundai','Kia','Perodua','Proton','Volvo','Chevrolet','Ford','Others'];
    $mileages = ['0 - 20,000','20,001 - 40,000','40,001 - 60,000','60,001 - 80,000','80,001 - 100,000','100,001 - 120,000','120,001 - 140,000','140,001 - 160,000','160,001 - 180,000','180,001++'];
?>

<div class="page-head">
    <div>
        <h1>Add a vehicle</h1>
        <p>Register a car so you can book services for it.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="vehicle_list.php"><i data-lucide="arrow-left"></i> Back</a>
    </div>
</div>

<form action="actions/vehicle_add.php" method="POST" enctype="multipart/form-data" class="card card-pad" style="max-width:820px">
<?= dcss_csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="plate">Plate number</label>
            <input class="input" type="text" name="platenum" id="plate" placeholder="ABC 1234" required pattern="^[A-Za-z0-9 ]+$" title="Plate number can only contain letters and numbers." style="text-transform:uppercase">
            <span class="hint">Letters and numbers only.</span>
        </div>
        <div class="field">
            <label for="brand">Brand</label>
            <select class="select" name="brand" id="brand" required>
                <option value="" selected disabled>Select brand</option>
                <?php foreach ($brands as $b): ?><option value="<?= $b ?>"><?= $b ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="model">Model</label>
            <input class="input" type="text" name="model" id="model" placeholder="Myvi" required>
        </div>
        <div class="field">
            <label for="year">Year</label>
            <input class="input" type="number" min="1900" max="2099" name="year" id="year" placeholder="2019" required>
        </div>
        <div class="field">
            <label for="mileage">Mileage</label>
            <select class="select" name="mileage" id="mileage" required>
                <option value="" selected disabled>Select range</option>
                <?php foreach ($mileages as $m): ?><option value="<?= $m ?>"><?= $m ?> km</option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="colour">Colour</label>
            <input class="input" type="text" name="colour" id="colour" placeholder="White" required>
        </div>
        <div class="field span-2">
            <label for="vehicleimg">Vehicle photo</label>
            <input class="input" type="file" name="vehicleimg" id="vehicleimg" accept="image/*">
            <span class="hint">JPG or PNG. A clear side profile works best.</span>
        </div>
    </div>
    <div class="row" style="margin-top:20px;justify-content:flex-end">
        <a class="btn btn-ghost" href="vehicle_list.php">Cancel</a>
        <button class="btn btn-primary" type="submit" name="add"><i data-lucide="plus"></i> Add vehicle</button>
    </div>
</form>

</main>
</div>
</div>
</body>
</html>
