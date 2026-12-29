<?php
    include('header.php');
    $id = (int) $_SESSION['customerID'];
    $car_sql = "SELECT * FROM Vehicle WHERE customerID = $id";
    $car_execute = mysqli_query($conn, $car_sql);
    $count = mysqli_num_rows($car_execute);
?>

<div class="page-head">
    <div>
        <h1>My vehicles</h1>
        <p><?= $count ?> car<?= $count === 1 ? '' : 's' ?> registered to your account.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="vehicle_add.php"><i data-lucide="plus"></i> Add vehicle</a>
    </div>
</div>

<?php if ($count === 0): ?>
    <div class="card">
        <div class="empty">
            <div class="glyph"><i data-lucide="car"></i></div>
            <h3>No vehicles yet</h3>
            <p>Register your car so you can book services and keep its history in one place.</p>
            <a class="btn btn-primary" href="vehicle_add.php">Add your first vehicle</a>
        </div>
    </div>
<?php else: ?>
    <div class="vehicle-grid">
        <?php while ($car = mysqli_fetch_array($car_execute)): ?>
            <article class="vehicle">
                <div class="shot"><img src="<?= htmlspecialchars($car['image']) ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>" loading="lazy"></div>
                <div class="meta">
                    <span class="plate"><?= htmlspecialchars($car['plate_number']) ?></span>
                    <h3><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></h3>
                    <div class="specs">
                        <span><?= htmlspecialchars($car['mac_year']) ?></span>
                        <span><?= htmlspecialchars($car['colour']) ?></span>
                        <span><?= htmlspecialchars($car['mileage']) ?> km</span>
                    </div>
                    <div class="foot">
                        <form action="booking_type.php" method="post" class="grow">
                            <?= dcss_csrf_field() ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($car['vehicleID']) ?>">
                            <button class="btn btn-sm btn-brand btn-block" type="submit" name="book">Book service</button>
                        </form>
                        <a class="btn btn-sm btn-soft" href="vehicle_update.php?id=<?= (int) $car['vehicleID'] ?>" aria-label="Edit vehicle"><i data-lucide="pencil"></i></a>
                        <form method="POST" action="actions/vehicle_delete.php" onsubmit="return confirm('Delete this vehicle?')">
                            <?= dcss_csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $car['vehicleID'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" aria-label="Delete vehicle <?= htmlspecialchars($car['plate_number']) ?>"><i data-lucide="trash-2"></i></button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
<?php endif; ?>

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
