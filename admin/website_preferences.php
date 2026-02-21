<?php
    include('header_admin.php');

    if(empty($_SESSION))
    {
        die ("<script>alert('Error.'); 
        window.location.href = '../index.php';
        </script>");
    };

    $record_sql = "SELECT* FROM customize";      
    $record_execute = mysqli_query($conn, $record_sql);
    $record = mysqli_fetch_assoc($record_execute);
?>

        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main animate-bottom">
            <div class="w3-container">
                <div class="w3-round-large w3-margin w3-container w3-padding w3-card w3-<?php echo $customize['colour']; ?>">
                    <button class="w3-button w3-round-large w3-border w3-xlarge w3-left w3-hide-large" onclick="sideOpen()">&#9776;</button>
                    <div class="w3-row">
                        <div class="w3-half">
                            <h3>Web Page Customization</h3>
                        </div>
                        <div class="w3-half">
                            <div class="w3-right">
                                <h5>Welcome, <?php echo $admin['lname']." (".$admin['status'].")";?></h5>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card">
                    <div class="w3-row">
                    <form action="website_preferences_save.php" method="POST" enctype="multipart/form-data">
                        <div class="w3-quarter w3-margin-left">
                            <h2>Website Preferences</h2>
                            <p> You can set up your web page here.</p>
                        </div>
                        <div class="w3-rest">
                            <!--Reset button-->
                            <button onclick="return confirm('Do you want to Reset Design?')" class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?> w3-right w3-margin" type="submit" name="reset">
                                <i class="material-icons w3-large">restart_alt</i> Reset</button>
                            <!--Save button-->
                            <button onclick="return confirm('Do you want to Save Design?')" class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?> w3-right w3-margin-top w3-margin-bottom" type="submit" name="save">
                                <i class="material-icons w3-large">save</i> Save Design</button>
                        </div>

                    </div>
                    
                    <!--Form-->
                        <!--Hidden Value-->
                        <input type="hidden" name="id" value="<?php echo $record['customizeID']; ?>" >
                        <input type="hidden" name="old_logo" value="<?php echo $record['logo']; ?>" >
                        <input type="hidden" name="old_banner" value="<?php echo $record['banner']; ?>" >
                        <input type="hidden" name="old_ads1" value="<?php echo $record['ads_banner1']; ?>" >
                        <input type="hidden" name="old_ads2" value="<?php echo $record['ads_banner2']; ?>" >
                        <input type="hidden" name="old_ads3" value="<?php echo $record['ads_banner3']; ?>" >

                        <!--Side by Side-->
                        <div class="w3-row">
                            <div class="w3-half ">
                                <div class="w3-container w3-padding w3-border w3-round w3-margin">
                                    <h4><b>1. Website Design</b></h4><br>
                                    <h6>Page Title</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="title" value = "<?php echo $record['webtitle']; ?>"><br>
                                    
                                    <h6>Business Description (max 150 words)</h6>
                                    <textarea class="w3-input w3-border w3-round" name="des" data-max-words="150" data-announce="true" rows="12"><?PHP echo htmlspecialchars(trim($record['description'])); ?>
                                    </textarea><br>

                                    <h6>Theme Colour</h6>
                                    <select class="w3-input w3-border w3-round" name="colour">
                                        <option value="deep-purple" <?php if ($record['colour'] === 'deep-purple') echo 'selected'; ?>>Deep Purple</option>
                                        <option value="indigo" <?php if ($record['colour'] === 'indigo') echo 'selected'; ?>>Indigo</option>
                                        <option value="cyan" <?php if ($record['colour'] === 'cyan') echo 'selected'; ?>>Cyan</option>
                                        <option value="teal" <?php if ($record['colour'] === 'teal') echo 'selected'; ?>>Teal</option>
                                        <option value="green" <?php if ($record['colour'] === 'green') echo 'selected'; ?>>Green</option>
                                    </select> <br>

                                    <h6>Logo Upload</h6>
                                    <p><b>Image resolution required: </b> Width:500px, Height: 500px </p>
                                    <!-- Show the current image -->
                                    <div class="w3-row">
                                        <div class="w3-quarter">
                                            <?php if (!empty($record['logo'])): ?>
                                                <img src="<?= htmlspecialchars($record['logo']); ?>" alt="Logo Image" width="100">
                                            <?php endif; ?>
                                        </div>
                                        <div class="w3-rest">
                                            <input class="w3-input w3-border w3-round" type="file" name="logo">
                                        </div>
                                    </div><br>

                                    <h6>Background Image Upload (index.php)</h6>
                                    <!-- Show the current image -->
                                    <div class="w3-row">
                                        <div class="w3-quarter">
                                            <?php if (!empty($record['banner'])): ?>
                                                <img src="<?= htmlspecialchars($record['banner']); ?>" alt="Banner Image" width="100">
                                            <?php endif; ?>
                                        </div>
                                        <div class="w3-rest">
                                            <input class="w3-input w3-border w3-round" type="file" name="banner">
                                        </div>

                                    </div> <br>
                                    
                                </div>

                            </div>

                            <!--Side by Side-->
                            <div class="w3-half">
                                <!--Contact Infomation-->
                                <div class="w3-container w3-padding w3-border w3-round w3-margin">

                                    <h4><b>2. Contact Information</b></h4><br>

                                    <h6>Phone Number</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="phone" 
                                    value = "<?php echo $record['garage_phone']; ?>"><br>

                                    <h6>Email Address</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="email" value = "<?php echo $record['garage_email']; ?>"><br>

                                    <h6>Address</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="address" value = "<?php echo $record['garage_location']; ?>"><br>
                                    
                                    <h4><b>Latitude & Longitude</b><a class="w3-button" href="LatitudeLongitudeManual.pdf" target="blank"><i class="material-icons w3-xlarge">info</i></a></h4>

                                    <h6>Latitude</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" id="latitude" name="latitude" value = "<?php echo $record['latitude']; ?>"><br>
                                    
                                    <h6>Longitude</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" id="longitude" name="longitude" value = "<?php echo $record['longitude']; ?>"><br>
                                </div>

                                <!--Advertisement-->
                                <div class="w3-container w3-padding w3-border w3-round w3-margin">

                                    <h4><b>3. Advertisement Banner</b></h4>
                                    <p><b>Notes: </b>It's better to upload all of the Advertisement Banner.</p>
                                    <p><b>Image resolution required: </b> Width:1200px, Height: 280px </p>

                                    <h6>Advertisement 1</h6>
                                    <div class="w3-row">
                                        <div class="w3-quarter">
                                            <?php if (!empty($record['ads_banner1'])): ?>
                                                <img src="<?= htmlspecialchars($record['ads_banner1']); ?>" alt="Ads1 Image" width="100">
                                            <?php endif; ?>
                                        </div>
                                        <div class="w3-rest">
                                            <input class="w3-input w3-border w3-round" type="file" name="ads1">
                                        </div>
                                    <div> <br>

                                    <h6>Advertisement 2</h6>
                                    <div class="w3-row">
                                        <div class="w3-quarter">
                                            <?php if (!empty($record['ads_banner2'])): ?>
                                                <img src="<?= htmlspecialchars($record['ads_banner2']); ?>" alt="Ads2 Image" width="100">
                                            <?php endif; ?>
                                        </div>
                                        <div class="w3-rest">
                                            <input class="w3-input w3-border w3-round" type="file" name="ads2">
                                        </div>
                                    <div> <br>

                                    <h6>Advertisement 3</h6>
                                    <div class="w3-row">
                                        <div class="w3-quarter">
                                            <?php if (!empty($record['ads_banner3'])): ?>
                                                <img src="<?= htmlspecialchars($record['ads_banner3']); ?>" alt="Ads3 Image" width="100">
                                            <?php endif; ?>
                                        </div>
                                        <div class="w3-rest">
                                            <input class="w3-input w3-border w3-round" type="file" name="ads3">
                                        </div>
                                    <div> <br>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>    
        </div>
    </body>
</html>

<script>
    // Get all textareas that have a word limit
    document.querySelectorAll('textarea[data-max-words]').forEach(textarea => {
        // Remember the word limit for the current textarea
        let maxWords = parseInt(textarea.getAttribute('data-max-words') || 0);

        // Add an event listener to test for input changes
        textarea.addEventListener('input', e => {
            let target = e.currentTarget;

            // Get the current text and split it by spaces to get word count
            let words = target.value.trim().split(/\s+/).filter(word => word.length > 0).length;

            // If the word count exceeds the limit, stop further input
            if (words > maxWords) {
                target.value = target.value.split(/\s+/).slice(0, maxWords).join(" ");
                alert('Word Limit Reached');
            }
        });
    });
    /////////////////////////////////////////////////////////////////////////////////////////////////////////
    // Initialize Flatpickr
    flatpickr("#datepicker", {
        minDate: "today", // Disable past dates
        disable: [
            function(date) {
                // Disable Fridays (5 = Friday)
                return (date.getDay() === 5);
            }
        ],
        dateFormat: "Y-m-d", // Customize the date format
    });
    ////////////////////////////////////////////////////////////////////////////////////////////////////////////
    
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