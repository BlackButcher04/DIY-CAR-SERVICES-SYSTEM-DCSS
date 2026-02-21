<?php
    include('header_admin.php');

    $record_sql = "SELECT* FROM customize";      
    $record_execute = mysqli_query($conn, $record_sql);
    $record = mysqli_fetch_assoc($record_execute);

    // Retrieve stored data
    $stored_days = explode(",", $record['off_days']);
    $stored_times = explode(",", $record['available_times']);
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
                    <form action="operations_settings_save.php" method="POST" enctype="multipart/form-data">
                        <div class="w3-row">
                            <div class="w3-quarter w3-margin-left">
                                <h2>Operations Settings</h2>
                                <p> You can set business operations mode here.</p>
                            </div>
                            <div class="w3-rest">
                                <!--Reset button-->
                                <button onclick="return confirm('Do you want to Reset Settings?')" class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?> w3-right w3-margin" type="submit" name="reset">
                                    <i class="material-icons w3-large">restart_alt</i> Reset</button>
                                <!--Save button-->
                                <button onclick="return confirm('Do you want to Save Settings?')" class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?> w3-right w3-margin-top w3-margin-bottom" type="submit" name="save">
                                    <i class="material-icons w3-large">save</i> Save Settings</button>
                            </div>
                        </div>
                    
                    <!--Form-->
                        <!--Hidden Value-->
                        <input type="hidden" name="id" value="<?php echo $record['customizeID']; ?>" >
                        <!--Side by Side-->
                        <div class="w3-row w3-border w3-round w3-margin">
                            <div class="w3-quarter w3-container"></div>
                            <div class="w3-half">
                                <!--Container-->
                                <div class="w3-container w3-padding w3-border w3-round w3-margin">

                                    <!--Side by Side-->
                                    <div class="w3-row">
                                        <h4><b>1. Operation Session</b></h4><br>

                                        <div class="w3-half">

                                        <!--Booking Available Day-->
                                            <h6>Off Day</h6>
                                            <input class="w3-check" type="checkbox" name="day[]" value="1" <?php if(in_array('1', $stored_days)) echo 'checked'; ?>> <b>Monday</b> <br>
                                            <input class="w3-check" type="checkbox" name="day[]" value="2" <?php if(in_array('2', $stored_days)) echo 'checked'; ?>> <b>Tuesday</b> <br>
                                            <input class="w3-check" type="checkbox" name="day[]" value="3" <?php if(in_array('3', $stored_days)) echo 'checked'; ?>> <b>Wednesday</b> <br>
                                            <input class="w3-check" type="checkbox" name="day[]" value="4" <?php if(in_array('4', $stored_days)) echo 'checked'; ?>> <b>Thursday</b> <br>
                                            <input class="w3-check" type="checkbox" name="day[]" value="5" <?php if(in_array('5', $stored_days)) echo 'checked'; ?>> <b>Friday</b> <br>
                                            <input class="w3-check" type="checkbox" name="day[]" value="6" <?php if(in_array('6', $stored_days)) echo 'checked'; ?>> <b>Saturday</b> <br>
                                            <input class="w3-check" type="checkbox" name="day[]" value="7" <?php if(in_array('7', $stored_days)) echo 'checked'; ?>> <b>Sunday</b> <br>
                                            <br>

                                        </div>

                                        <div class="w3-half">

                                            <!--Booking Available Time-->
                                            <h6>Booking Session</h6>
                                            <input class="w3-check" type="checkbox" name="time[]" value="8.00 a.m. - 9.00 a.m." <?php if(in_array('8.00 a.m. - 9.00 a.m.', $stored_times)) echo 'checked'; ?>> <b>8.00 a.m. - 9.00 a.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="9.00 a.m. - 10.00 a.m." <?php if(in_array('9.00 a.m. - 10.00 a.m.', $stored_times)) echo 'checked'; ?>> <b>9.00 a.m. - 10.00 a.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="10.00 a.m. - 11.00 a.m." <?php if(in_array('10.00 a.m. - 11.00 a.m.', $stored_times)) echo 'checked'; ?>> <b>10.00 a.m. - 11.00 a.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="11.00 a.m. - 12.00 p.m." <?php if(in_array('11.00 a.m. - 12.00 p.m.', $stored_times)) echo 'checked'; ?>> <b>11.00 a.m. - 12.00 p.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="12.00 p.m. - 1.00 p.m." <?php if(in_array('12.00 p.m. - 1.00 p.m.', $stored_times)) echo 'checked'; ?>> <b>12.00 p.m. - 1.00 p.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="1.00 p.m. - 2.00 p.m." <?php if(in_array('1.00 p.m. - 2.00 p.m.', $stored_times)) echo 'checked'; ?>> <b>1.00 p.m. - 2.00 p.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="2.00 p.m. - 3.00 p.m." <?php if(in_array('2.00 p.m. - 3.00 p.m.', $stored_times)) echo 'checked'; ?>> <b>2.00 p.m. - 3.00 p.m</b>. <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="3.00 p.m. - 4.00 p.m." <?php if(in_array('3.00 p.m. - 4.00 p.m.', $stored_times)) echo 'checked'; ?>> <b>3.00 p.m. - 4.00 p.m.</b> <br>
                                            <input class="w3-check" type="checkbox" name="time[]" value="4.00 p.m. - 5.00 p.m." <?php if(in_array('4.00 p.m. - 5.00 p.m.', $stored_times)) echo 'checked'; ?>> <b>4.00 p.m. - 5.00 p.m.</b> <br>
                                            <br>

                                        </div>

                                    </div>  
                                </div>
                                
                                <!--Booking number limit-->
                                <div class="w3-container w3-padding w3-border w3-round w3-margin">
                                    <h4><b>2. Booking Number Limit</b></h4><br>
                                    <h6>Booking Limit per Day</h6>
                                    <input class="w3-input w3-border w3-round" type = "number" name="limit" 
                                    value = "<?php echo $record['car_limit']; ?>"><br>
                                </div>
                            </div>
                            <div class="w3-quarter w3-container"></div>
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