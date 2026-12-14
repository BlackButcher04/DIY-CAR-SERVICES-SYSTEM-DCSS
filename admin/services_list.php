<?php
    include('header.php');
?>

<div class="page-head">
    <div>
        <h1>Service catalogue</h1>
        <p>Manage the service packages offered by your workshop.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="services_add.php"><i data-lucide="plus"></i> Add service</a>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <h2>Services</h2>
        <span class="pill"><i data-lucide="wrench"></i> Workshop catalogue</span>
    </div>
    <div class="table-wrap">
        <table class="table" data-table>
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Image</th>
                    <th>Description</th>
                    <th>Price range</th>
                    <th class="num">Deposit</th>
                    <th class="num">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    # Query the services list
                    $services_query ="SELECT * FROM services";

                    # Execute the query
                    $services_execute = mysqli_query($conn,$services_query);

                    # Fill the data by sql query
                    while($services = mysqli_fetch_array($services_execute))
                    {
                ?>
                    <tr>
                        <td><span class="cell-main"><?= htmlspecialchars($services['service_name']) ?></span></td>
                        <td><img src="<?= htmlspecialchars($services['image']) ?>" alt="<?= htmlspecialchars($services['service_name']) ?>" width="100" height="64" style="object-fit:cover;border-radius:8px" loading="lazy"></td>
                        <td><?= htmlspecialchars($services['description']) ?></td>
                        <td><?= htmlspecialchars($services['price_range']) ?></td>
                        <td class="num"><?= htmlspecialchars($services['deposit']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm btn-soft btn-icon" href="services_update.php?id=<?= htmlspecialchars($services['servicesID']) ?>" aria-label="Edit <?= htmlspecialchars($services['service_name']) ?>"><i data-lucide="pencil"></i></a>
                                <form method="POST" action="actions/services_delete.php" onsubmit="return confirm('Delete this service?')">
                                    <?= dcss_csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $services['servicesID'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger btn-icon" aria-label="Delete <?= htmlspecialchars($services['service_name']) ?>"><i data-lucide="trash-2"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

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
