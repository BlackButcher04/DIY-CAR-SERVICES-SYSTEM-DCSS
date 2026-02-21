<?php
    include('header.php');

    if(isset($_POST['next']))
    {
        $_SESSION['date_selected'] = mysqli_real_escape_string($conn, $_POST['date']);
        $_SESSION['time_selected'] = mysqli_real_escape_string($conn, $_POST['time']);
    } else {
        echo "
            <script>
                alert('Invalid Access. Please login again.');
                window.location.href='../logout.php';
            </script>
            ";
    }

    $vehicle_sql = "SELECT * FROM car where carID = '".$_SESSION['car_selected']."'";
    $vehicle_execute = mysqli_query($conn, $vehicle_sql);
    $vehicle = mysqli_fetch_array($vehicle_execute);

    $service_sql = "SELECT * FROM services where servicesID = '".$_SESSION['service_selected']."'";
    $service_execute = mysqli_query($conn, $service_sql);
    $service = mysqli_fetch_array($service_execute);

    $customer_sql = "SELECT * FROM customer where customerID = '".$_SESSION['customerID']."'";
    $customer_execute = mysqli_query($conn, $customer_sql);
    $customer = mysqli_fetch_array($customer_execute);

?>
        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">

            <div class="w3-container"></div>

            <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card-2">
                <div class="w3-row">
                    <div class="w3-quarter w3-container">
                        <a href="home.php"><i class="material-icons w3-margin">close</i></a>
                    </div>
                    <div class="w3-half w3-container">
                        <!--multipart/form-data pass image dlm upload php -->
                        <h3>Your Booking Summary</h3><br>
                        <form action="booking_payment.php" method="POST" enctype="multipart/form-data">
                            <div class="w3-container w3-padding w3-margin-bottom w3-round-large w3-border">
                                <h4>Customer Information</h4>
                                <label>1. Customer Name</label>
                                <input class="w3-input w3-border w3-round" type="text" name="name" value="<?php echo $customer['fname']." ". $customer['lname'];?>" required><br>

                                <label>2. Customer Email</label>
                                <input class="w3-input w3-border w3-round" type="email" name="email" value="<?php echo $customer['email'];?>" required><br>

                                <label>3. Customer Phone Number</label>
                                <input class="w3-input w3-border w3-round" type="text" name="phone" value="<?php echo $customer['phone'];?>" required><br>
                            </div>
                            <div class="w3-container w3-padding w3-margin-top w3-margin-bottom w3-round-large w3-border">
                                <h4>Booking Information</h4>

                                <table class="w3-table w3-striped">
                                    <tr>
                                        <td><b>Service Selected:</b></td>
                                        <td class="w3-right"><?php echo htmlspecialchars($service['service_name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><b>Price Range:</b></td>
                                        <td class="w3-right">RM <?php echo htmlspecialchars($service['price_range']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><b>Deposit:</b></td>
                                        <td class="w3-right">RM <?php echo number_format($service['deposit'], 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td><b>Car Selected:</b></td>
                                        <td class="w3-right"><?php echo htmlspecialchars($vehicle['plate_number'] . " (" . $vehicle['brand'] . " " . $vehicle['model'] . ")"); ?></td>
                                    </tr>
                                    <tr>
                                        <td><b>Schedule:</b></td>
                                        <td class="w3-right"><?php echo $_SESSION['date_selected'] . " at " . $_SESSION['time_selected']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><b>Payment Method:</b></td>
                                        <td class="w3-right">toyyibPay</td>
                                    </tr>
                                    <tr>
                                        <td></td>
                                        <td class="w3-right" colspan="1"><h4>Total Payment: RM <?php echo number_format($service['deposit'], 2); ?></h4></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="w3-margin-top w3-right">
                                <a class="w3-button w3-margin-bottom w3-round w3-border w3-border-<?php echo htmlspecialchars($customize['colour']); ?>" href="booking_schedule.php">
                                    <i class="material-icons w3-large">arrow_back</i> Previous
                                </a>
                                <button class="w3-button w3-margin-bottom w3-round w3-<?php echo htmlspecialchars($customize['colour']); ?>" type="submit" name="book">
                                    <i class="material-icons w3-large">arrow_forward</i> Proceed with toyyibPay
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="w3-quarter w3-container">
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
<?php mysqli_close($conn); ?>