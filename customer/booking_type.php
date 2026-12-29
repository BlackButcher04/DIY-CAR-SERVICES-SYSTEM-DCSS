<?php
    include('header.php');
    $services_sql = "SELECT * FROM services";
    $execute_services = mysqli_query($conn, $services_sql);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !dcss_csrf_verify()) {
        http_response_code(403);
        die("<script>alert('Your session expired. Please try again.');window.location.href='vehicle_list.php';</script>");
    }

    if (empty($_POST)) {
        if (empty($_SESSION['car_selected'])) {
            echo "<script>alert('Choose a vehicle to continue.');window.location.href='vehicle_list.php';</script>";
            exit;
        }
    } else {
        $_SESSION['car_selected'] = (int) $_POST['id'];
    }

    // Scope the lookup to the signed-in customer: car_selected arrives from the
    // client, so a car they do not own must not become selectable.
    $stmt = mysqli_prepare($conn, "SELECT * FROM Vehicle WHERE vehicleID = ? AND customerID = ?");
    mysqli_stmt_bind_param($stmt, "ii", $_SESSION['car_selected'], $_SESSION['customerID']);
    mysqli_stmt_execute($stmt);
    $vehicle = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
    if (!$vehicle) {
        echo "<script>window.location.href='vehicle_list.php';</script>";
        exit;
    }
?>

<div class="steps">
    <span class="step is-active"><span class="n">1</span> Service</span>
    <span class="step-line"></span>
    <span class="step"><span class="n">2</span> Schedule</span>
    <span class="step-line"></span>
    <span class="step"><span class="n">3</span> Summary</span>
    <span class="step-line"></span>
    <span class="step"><span class="n">4</span> Payment</span>
</div>

<div class="page-head">
    <div>
        <h1>Which services does it need?</h1>
        <p><?= htmlspecialchars($vehicle['plate_number'] . ' · ' . $vehicle['brand'] . ' ' . $vehicle['model'] . ' ' . $vehicle['mac_year']) ?> · Select one or more services.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="vehicle_list.php"><i data-lucide="arrow-left"></i> Change vehicle</a>
    </div>
</div>

<form action="booking_schedule.php" method="POST">
    <?= dcss_csrf_field() ?>
    <div class="tile-grid" style="margin-bottom:20px">
        <?php while ($service = mysqli_fetch_array($execute_services)): ?>
            <label class="tile">
                <input type="checkbox" name="service[]" value="<?= (int) $service['servicesID'] ?>">
                <span class="tick"><i data-lucide="check"></i></span>
                <div class="thumb"><img src="<?= htmlspecialchars($service['image']) ?>" alt="" loading="lazy"></div>
                <div class="body">
                    <h3><?= htmlspecialchars($service['service_name']) ?></h3>
                    <p class="desc"><?= htmlspecialchars($service['description']) ?></p>
                    <div class="price"><?= dcss_money($service['deposit']) ?> <span>deposit · est. RM <?= htmlspecialchars($service['price_range']) ?></span></div>
                </div>
            </label>
        <?php endwhile; ?>
    </div>
    <div class="row" style="justify-content:flex-end">
        <a class="btn btn-ghost" href="home.php">Cancel</a>
        <button class="btn btn-primary" type="submit" name="schedule">Continue to schedule <i data-lucide="arrow-right"></i></button>
    </div>
</form>

</main>
</div>
</div>
<?php mysqli_close($conn); ?>
</body>
</html>
