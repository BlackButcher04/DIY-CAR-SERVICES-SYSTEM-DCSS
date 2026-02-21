<?php
    include('header_admin.php');

    # Retrieve data of admin 
    $adminID = $_SESSION['adminID'];
    $admin_sql = "SELECT * FROM admin WHERE adminID = $adminID";
    $admin_execute = mysqli_query($conn, $admin_sql);
    $admin = mysqli_fetch_array($admin_execute);
?>

        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">
            <div class="w3-container">
                <div class="w3-round-large w3-margin w3-container w3-padding w3-card w3-<?php echo $customize['colour']; ?>">
                    <button class="w3-button w3-round-large w3-border w3-xlarge w3-left w3-hide-large" onclick="sideOpen()">&#9776;</button>
                    <div class="w3-row">
                        <div class="w3-half">
                            <h3>Account Settings</h3>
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
                        
                            <div class="w3-quarter w3-margin-left">
                                <h2>Account Preferences</h2>
                                <p> You can update your information here.</p>
                            </div>
                            <div class="w3-rest"></div>

                    </div>
                    
                    <!--Form-->

                    <!--Side by Side-->
                    <div class="w3-row">
                        <div class="w3-half">
                            <div class="w3-container w3-padding w3-border w3-round w3-margin">
                                <form action="account_update.php" method="post">
                                    <h4><b>Personal Information</b></h4>
                                    <h6>First Name</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="fname" value = "<?php echo $admin['fname']; ?>"><br>

                                    <h6>Last Name</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="lname" value = "<?php echo $admin['lname']; ?>"><br>

                                    <h6>Email</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="email" value = "<?php echo $admin['email']; ?>"><br>
                                    
                                    <h6>Phone Number</h6>
                                    <input class="w3-input w3-border w3-round" type = "text" name="phone" value = "<?php echo $admin['phone']; ?>">
                                    
                                    <input class="w3-button w3-margin w3-right w3-round-large w3-<?php echo $customize['colour']; ?>" type="submit" value="Update" name="update">
                                </form>
                            </div>
                        </div>

                        <!--Side by Side-->
                        <div class="w3-half">

                            <!--Container-->
                            <div class="w3-container w3-padding w3-border w3-round w3-margin">

                                <h4><b>Account Security</b></h4>

                                <form action="password_reset.php" method="post">
                                    <h6>Current Password</h6>
                                    <input class="w3-input w3-border w3-round" type="password" name="current"  required><br>
                                    
                                    <h6>New Password</h6>
                                    <input class="w3-input w3-border w3-round" type="password" name="new"  required><br>

                                    <h6>Confirm Password</h6>
                                    <input class="w3-input w3-border w3-round" type="password" name="confirm" required>

                                    <input class="w3-button w3-margin w3-right w3-round-large w3-<?php echo $customize['colour']; ?>" type="submit" value="Reset Password" name="update"><br><br>
                                </form>
                            </div>

                        </div>

                    </div>

                </div>
            </div>
        </div>
    </body>
</html> 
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