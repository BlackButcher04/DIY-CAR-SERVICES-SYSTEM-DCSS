<?php
    include('header_admin.php');
    mysqli_close($conn);
?>

<div class="page-head">
    <div>
        <h1>Add a service</h1>
        <p>Create a new package for customers to book.</p>
    </div>
    <div class="actions">
        <a class="btn btn-soft" href="services_list.php"><i data-lucide="arrow-left"></i> Back to services</a>
    </div>
</div>

<section class="card" style="max-width:920px">
    <div class="card-head">
        <h2>Service details</h2>
        <span class="pill">New package</span>
    </div>
    <form action="services_add_process.php" method="POST" enctype="multipart/form-data" class="needs-validation card-body stack" novalidate>
<?= dcss_csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="servicename">Service name</label>
                <input id="servicename" type="text" name="service_name" required>
                <div class="hint">Must fill.</div>
            </div>
            <div class="field">
                <label for="serviceimg">Photo upload</label>
                <input id="serviceimg" type="file" name="serviceimg" accept="image/*">
                <div class="hint">Choose an image to represent this service.</div>
            </div>
            <div class="field span-2">
                <label for="service-preview">Image preview</label>
                <img id="service-preview" class="hide" alt="Selected service preview" style="width:100%;max-height:260px;object-fit:cover;border-radius:10px">
                <div id="service-preview-empty" class="empty" style="padding:22px">
                    <div class="glyph"><i data-lucide="image"></i></div>
                    <p>No image selected.</p>
                </div>
            </div>
            <div class="field span-2">
                <label for="description">Service description (max 50 words)</label>
                <textarea id="description" class="textarea" rows="8" data-max-words="50" name="des" data-announce="true" required></textarea>
                <div class="hint">Must fill.</div>
            </div>
            <div class="field">
                <label for="range">Price range (RM)</label>
                <input id="range" type="text" name="price_range" required>
                <div class="hint">Must fill.</div>
            </div>
            <div class="field">
                <label for="deposit">Deposit (RM)</label>
                <input id="deposit" type="text" name="deposit" required>
                <div class="hint">Must fill.</div>
            </div>
        </div>
        <div class="row" style="justify-content:flex-end">
            <button class="btn btn-soft" type="reset">Reset</button>
            <button class="btn btn-primary" type="submit" name="add"><i data-lucide="plus"></i> Add service</button>
        </div>
    </form>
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
?>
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

    const serviceImage = document.getElementById('serviceimg');
    const servicePreview = document.getElementById('service-preview');
    const servicePreviewEmpty = document.getElementById('service-preview-empty');
    serviceImage.addEventListener('change', () => {
        const file = serviceImage.files[0];
        if (!file) return;
        servicePreview.src = URL.createObjectURL(file);
        servicePreview.classList.remove('hide');
        servicePreviewEmpty.classList.add('hide');
    });
    document.querySelector('form').addEventListener('reset', () => {
        servicePreview.classList.add('hide');
        servicePreviewEmpty.classList.remove('hide');
    });

    (() => {
        'use strict';
        const forms = document.querySelectorAll('.needs-validation');
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
</script>
</body>
</html>
