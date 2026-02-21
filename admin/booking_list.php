<?php
    include('header_admin.php');
?>

    <!-- Page Content -->
    <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">
        <div class="w3-container">
            <div class="w3-round-large w3-margin w3-container w3-padding w3-card w3-<?php echo $customize['colour']; ?>">
                <button class="w3-button w3-round-large w3-border w3-xlarge w3-left w3-hide-large" onclick="sideOpen()">&#9776;</button>
                <div class="w3-row">
                    <div class="w3-half">
                        <h3>Booking Record</h3>
                    </div>
                    <div class="w3-half">
                        <div class="w3-right">
                            <h5>Welcome, <?php echo $admin['lname']." (".$admin['status'].")";?></h5>
                        </div>
                    </div>
                </div>
            </div>

            <div class="w3-margin w3-padding w3-white w3-container w3-border w3-round w3-padding w3-card">
                <!--Vehicle List -->
                <h2 class="w3-padding">Current Booking</h2><br>
                <table id="studentsTable" width='100%' class='display w3-border'>
                    <thead>
                        <tr class='w3-<?php echo $customize['colour']; ?>'>
                            <th>Plate Number</th>
                            <th>Brand & Model</th>
                            <th>Services</th>
                            <th>Deposit Paid (RM)</th>
                            <th>Time</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            # Query the booking list
                            $query_bookinglist = "
                            SELECT 
                                car.model,
                                car.brand,
                                car.mac_year,
                                car.plate_number, 
                                services.service_name, 
                                booking.pay_amount, 
                                booking.booking_time, 
                                booking.booking_date, 
                                booking.status
                            FROM booking
                            INNER JOIN car ON booking.carID = car.carID
                            INNER JOIN services ON booking.servicesID = services.servicesID
                            WHERE booking.status = 'Book Successful' OR booking.status = 'In Progress Service' OR booking.status = 'Pending Service'";
                            # Execute the query
                            $execute_bookinglist = mysqli_query($conn,$query_bookinglist);

                            # Fill the data queried
                            while($list = mysqli_fetch_array($execute_bookinglist))
                            {
                                echo"
                                <tr>
                                    <td>".$list['plate_number']."</td>
                                    <td>".$list['brand']." ".$list['model']." ".$list['mac_year']."</td>
                                    <td>".$list['service_name']."</td>
                                    <td>".$list['pay_amount']."</td>
                                    <td>".$list['booking_time']."</td>
                                    <td>".$list['booking_date']."</td>
                                    <td>".$list['status']."</td>
                                </tr>";
                            }
                        ?>
                    </tbody>
                </table>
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

