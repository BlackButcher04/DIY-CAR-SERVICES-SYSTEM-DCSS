<?php
    include('header_admin.php');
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
                    <form action="payment_account_save.php" method="POST" enctype="multipart/form-data">
                        <div class="w3-half w3-margin-left">
                            <h2>Payment Gateway - toyyibPay.com</h2>
                            <p> The payment method provided by DCSS is toyyibPay payment gateway.
                            You can fill your toyyibPay account's information such as API Secret Key and Category Code.</p>
                        </div>
                        <div class="w3-rest">
                            <!--Reset button-->
                            <button onclick="return confirm('Do you want to Reset Payment Gateway information?')" class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?> w3-right w3-margin" type="submit" name="reset">
                                <i class="material-icons w3-large">restart_alt</i> Reset</button>
                            <!--Save button-->
                            <button onclick="return confirm('Do you want to Save Payment Gateway information?')" class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?> w3-right w3-margin-top w3-margin-bottom" type="submit" name="save">
                                <i class="material-icons w3-large">save</i> Save</button>
                        </div>

                    </div>
                    
                    <!--Form-->
                        <!--Hidden Value-->
                        <input type="hidden" name="id" value="<?php echo $record['customizeID']; ?>" >

                        <!--Side by Side-->
                        <div class="w3-row w3-border w3-round w3-margin">
                            <div class="w3-quarter w3-container"></div>
                            <!--Side by Side-->
                            <div class="w3-half">
                                <!--Booking number limit-->
                                <div class="w3-container">
                                    <div class="w3-container w3-padding w3-border w3-round w3-margin">
                                        <h4><b>1. toyyibPay Information</b></h4><br>
                                        <h6>API Secret Key</h6>
                                        <input class="w3-input w3-border w3-round" type = "password" name="secretKey" 
                                        value = "<?php echo $record['secret_key']; ?>"><br>

                                        <h6>Category Code</h6>
                                        <input class="w3-input w3-border w3-round" type = "password" name="cateCode" 
                                        value = "<?php echo $record['category_code']; ?>"><br>
                                    </div>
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