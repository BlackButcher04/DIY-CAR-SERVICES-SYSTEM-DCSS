<?php
    include('header_admin.php');

    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Error.');
        window.location.href = '../index.php';
        </script>");
    };

    $record_sql = "SELECT* FROM customize";
    $record_execute = mysqli_query($conn, $record_sql);
    $record = mysqli_fetch_assoc($record_execute);
?>

<form action="website_preferences_save.php" method="POST" enctype="multipart/form-data">
<?= dcss_csrf_field() ?>
    <div class="page-head">
        <div>
            <h1>Website preferences</h1>
            <p>Update your workshop branding, contact details and promotional images.</p>
        </div>
        <div class="actions">
            <button onclick="return confirm('Do you want to Reset Design?')" class="btn btn-soft" type="submit" name="reset"><i data-lucide="rotate-ccw"></i> Reset</button>
            <button onclick="return confirm('Do you want to Save Design?')" class="btn btn-primary" type="submit" name="save"><i data-lucide="save"></i> Save design</button>
        </div>
    </div>

    <input type="hidden" name="id" value="<?= htmlspecialchars($record['customizeID']) ?>">
    <input type="hidden" name="old_logo" value="<?= htmlspecialchars($record['logo']) ?>">
    <input type="hidden" name="old_banner" value="<?= htmlspecialchars($record['banner']) ?>">
    <input type="hidden" name="old_ads1" value="<?= htmlspecialchars($record['ads_banner1']) ?>">
    <input type="hidden" name="old_ads2" value="<?= htmlspecialchars($record['ads_banner2']) ?>">
    <input type="hidden" name="old_ads3" value="<?= htmlspecialchars($record['ads_banner3']) ?>">

    <div class="stack" style="gap:18px">
        <div class="form-grid" style="align-items:start">
            <section class="card">
                <div class="card-head"><h2>Website design</h2><i data-lucide="palette" class="muted"></i></div>
                <div class="card-body form-grid">
                    <div class="field span-2">
                        <label for="web-title">Page title</label>
                        <input id="web-title" type="text" name="title" value="<?= htmlspecialchars($record['webtitle']) ?>">
                    </div>
                    <div class="field span-2">
                        <label for="web-description">Business description (max 150 words)</label>
                        <textarea id="web-description" class="textarea" name="des" data-max-words="150" data-announce="true" rows="10"><?= htmlspecialchars(trim($record['description'])) ?></textarea>
                    </div>
                    <div class="field span-2">
                        <label for="theme-colour">Theme colour</label>
                        <select id="theme-colour" name="colour">
                            <option value="deep-purple" <?php if ($record['colour'] === 'deep-purple') echo 'selected'; ?>>Deep Purple</option>
                            <option value="indigo" <?php if ($record['colour'] === 'indigo') echo 'selected'; ?>>Indigo</option>
                            <option value="cyan" <?php if ($record['colour'] === 'cyan') echo 'selected'; ?>>Cyan</option>
                            <option value="teal" <?php if ($record['colour'] === 'teal') echo 'selected'; ?>>Teal</option>
                            <option value="green" <?php if ($record['colour'] === 'green') echo 'selected'; ?>>Green</option>
                        </select>
                    </div>
                    <div class="field span-2">
                        <label for="logo-upload">Logo upload</label>
                        <div class="hint">Recommended image resolution: 500 × 500 px.</div>
                        <?php if (!empty($record['logo'])): ?>
                            <img src="<?= htmlspecialchars($record['logo']) ?>" alt="Current logo" width="100" height="100" style="object-fit:contain;border-radius:10px">
                        <?php endif; ?>
                        <input id="logo-upload" type="file" name="logo" accept="image/*">
                    </div>
                    <div class="field span-2">
                        <label for="banner-upload">Background image upload (index.php)</label>
                        <?php if (!empty($record['banner'])): ?>
                            <img src="<?= htmlspecialchars($record['banner']) ?>" alt="Current background" width="100" style="border-radius:8px">
                        <?php endif; ?>
                        <input id="banner-upload" type="file" name="banner" accept="image/*">
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Contact information</h2><i data-lucide="map-pin" class="muted"></i></div>
                <div class="card-body form-grid">
                    <div class="field">
                        <label for="garage-phone">Phone number</label>
                        <input id="garage-phone" type="text" name="phone" value="<?= htmlspecialchars($record['garage_phone']) ?>">
                    </div>
                    <div class="field">
                        <label for="garage-email">Email address</label>
                        <input id="garage-email" type="text" name="email" value="<?= htmlspecialchars($record['garage_email']) ?>">
                    </div>
                    <div class="field span-2">
                        <label for="garage-address">Address</label>
                        <input id="garage-address" type="text" name="address" value="<?= htmlspecialchars($record['garage_location']) ?>">
                    </div>
                    <div class="span-2 notice notice-info">
                        <i data-lucide="info"></i>
                        <div>Coordinates position your workshop on the customer map. <a class="link" href="LatitudeLongitudeManual.pdf" target="blank">Read the coordinate guide.</a></div>
                    </div>
                    <div class="field">
                        <label for="latitude">Latitude</label>
                        <input id="latitude" type="text" name="latitude" value="<?= htmlspecialchars($record['latitude']) ?>">
                    </div>
                    <div class="field">
                        <label for="longitude">Longitude</label>
                        <input id="longitude" type="text" name="longitude" value="<?= htmlspecialchars($record['longitude']) ?>">
                    </div>
                </div>
            </section>
        </div>

        <section class="card">
            <div class="card-head">
                <div><h2>Advertisement banners</h2><p class="small muted">Recommended image resolution: 1200 × 280 px.</p></div>
                <i data-lucide="images" class="muted"></i>
            </div>
            <div class="card-body">
                <div class="notice notice-info" style="margin-bottom:16px"><i data-lucide="info"></i><div>Upload all three banners to keep every promotional slot filled.</div></div>
                <div class="form-grid">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="field">
                            <label for="ads<?= $i ?>">Advertisement <?= $i ?></label>
                            <?php if (!empty($record['ads_banner' . $i])): ?>
                                <img src="<?= htmlspecialchars($record['ads_banner' . $i]) ?>" alt="Current advertisement <?= $i ?>" width="100" style="border-radius:8px">
                            <?php endif; ?>
                            <input id="ads<?= $i ?>" type="file" name="ads<?= $i ?>" accept="image/*">
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </section>

        <div class="row" style="justify-content:flex-end">
            <button onclick="return confirm('Do you want to Reset Design?')" class="btn btn-soft" type="submit" name="reset"><i data-lucide="rotate-ccw"></i> Reset</button>
            <button onclick="return confirm('Do you want to Save Design?')" class="btn btn-primary" type="submit" name="save"><i data-lucide="save"></i> Save design</button>
        </div>
    </div>
</form>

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
</script>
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
