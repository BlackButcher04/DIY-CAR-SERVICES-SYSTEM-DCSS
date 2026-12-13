<?php
    include('header_admin.php');
    // Cast, then bind: the id came from the query string unescaped before.
    $id = (int) ($_GET['id'] ?? 0);

    $stmt = mysqli_prepare($conn, "SELECT * FROM services WHERE servicesID = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $service = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$service) {
        echo "<script>alert('That service no longer exists.');window.location.href='services_list.php';</script>";
        exit;
    }

    mysqli_close($conn);
?>

<div class="page-head">
    <div>
        <h1>Update service</h1>
        <p>Edit the details customers see for this service package.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="services_list.php"><i data-lucide="arrow-left"></i> Back to services</a>
    </div>
</div>

<section class="card" style="max-width:920px">
    <div class="card-head">
        <h2><?= htmlspecialchars($service['service_name']) ?></h2>
        <span class="pill">Service #<?= htmlspecialchars($service['servicesID']) ?></span>
    </div>
    <form action="services_update_process.php" method="POST" enctype="multipart/form-data" class="card-body stack">
<?= dcss_csrf_field() ?>
        <input type="hidden" name="id" value="<?= htmlspecialchars($service['servicesID']) ?>">
        <div class="form-grid">
            <div class="field">
                <label for="service_name">Service name</label>
                <input id="service_name" type="text" name="service_name" value="<?= htmlspecialchars($service['service_name']) ?>">
            </div>
            <div class="field">
                <label for="service_image">Photo upload</label>
                <input id="service_image" type="file" name="service_image" accept="image/*">
                <div class="hint">Leave empty to keep the current image.</div>
            </div>
            <div class="field span-2">
                <label for="service-preview">Image preview</label>
                <?php if (!empty($service['image'])): ?>
                    <img id="service-preview" src="<?= htmlspecialchars($service['image']) ?>" alt="<?= htmlspecialchars($service['service_name']) ?>" style="width:100%;max-height:260px;object-fit:cover;border-radius:10px">
                    <div id="service-preview-empty" class="empty hide" style="padding:22px"><p>No image available.</p></div>
                <?php else: ?>
                    <img id="service-preview" class="hide" alt="Selected service preview" style="width:100%;max-height:260px;object-fit:cover;border-radius:10px">
                    <div id="service-preview-empty" class="empty" style="padding:22px"><p>No image available.</p></div>
                <?php endif; ?>
            </div>
            <div class="field span-2">
                <label for="description">Service description (max 50 words)</label>
                <textarea id="description" class="textarea" data-max-words="50" data-announce="true" rows="8" name="des"><?= htmlspecialchars($service['description']) ?></textarea>
            </div>
            <div class="field">
                <label for="price_range">Price range</label>
                <input id="price_range" type="text" name="price_range" value="<?= htmlspecialchars($service['price_range']) ?>">
            </div>
            <div class="field">
                <label for="deposit">Deposit</label>
                <input id="deposit" type="text" name="deposit" value="<?= htmlspecialchars($service['deposit']) ?>">
            </div>
        </div>
        <div class="row" style="justify-content:flex-end">
            <button class="btn btn-soft" type="reset">Reset</button>
            <button class="btn btn-primary" type="submit" name="update"><i data-lucide="save"></i> Update service</button>
        </div>
    </form>
</section>

</main>
</div>
</div>
<script src="../assets/js/dcss.js"></script>
<script>
    document.querySelectorAll('textarea[data-max-words]').forEach(textarea => {
        let maxWords = parseInt(textarea.getAttribute('data-max-words') || 0);
        textarea.addEventListener('input', e => {
            let target = e.currentTarget;
            let words = target.value.trim().split(/\s+/).filter(word => word.length > 0).length;
            if (words > maxWords) {
                target.value = target.value.split(/\s+/).slice(0, maxWords).join(" ");
                alert('Word Limit Reached');
            }
        });
    });

    const serviceImage = document.getElementById('service_image');
    const servicePreview = document.getElementById('service-preview');
    const servicePreviewEmpty = document.getElementById('service-preview-empty');
    serviceImage.addEventListener('change', () => {
        const file = serviceImage.files[0];
        if (!file) return;
        servicePreview.src = URL.createObjectURL(file);
        servicePreview.classList.remove('hide');
        servicePreviewEmpty.classList.add('hide');
    });
</script>
</body>
</html>
