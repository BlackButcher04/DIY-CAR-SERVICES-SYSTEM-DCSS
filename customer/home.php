<?php
    include('header.php');
    unset($_SESSION['car_selected']);
    unset($_SESSION['service_selected']);
    

    $id = $_SESSION['customerID'];

    $vehicle_sql = "SELECT * FROM car where customerID = $id";
    $vehicle_execute = mysqli_query($conn, $vehicle_sql);

?>

<!-- Page Content -->
<div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">
    <div class="w3-container">
        <div class="w3-round-large w3-margin w3-container w3-padding w3-card w3-<?php echo $customize['colour']; ?>">
            <div class="w3-row">
                <div class="w3-half">
                    <h3><button class="w3-button w3-margin w3-round-large w3-border w3-large w3-left w3-hide-large" onclick="sideOpen()">&#9776;</button>Welcome to <?php echo $customize['webtitle'].", ".$users['fname']; ?></h3>
                </div>
                <div class="w3-half">
                    <div class="w3-container">
                    </div>
                </div>
            </div>
        </div>
    
        <div class="w3-margin w3-white w3-container w3-border w3-round-large w3-padding w3-card-2">
            <div class="w3-content w3-padding w3-section w3-margin-bottom" style="max-width: 1800px;">
                <img class="mySlides" src="<?= htmlspecialchars($customize['ads_banner1']); ?>" style="width:100%; height:280px;">
                <img class="mySlides" src="<?= htmlspecialchars($customize['ads_banner2']); ?>" style="width:100%; height:280px;">
                <img class="mySlides" src="<?= htmlspecialchars($customize['ads_banner3']); ?>" style="width:100%; height:280px;">
            </div>

            <!--Upcomming Booking List -->
            <div class="w3-container w3-border w3-round w3-margin w3-padding">
                <div class="w3-border-bottom w3-margin-bottom"><h3>Up Comming Booking</h3></div>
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
                            $customerID = mysqli_real_escape_string($conn, $_SESSION['customerID']);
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
                                booking.status,
                                booking.customerID
                            FROM booking
                            INNER JOIN car ON booking.carID = car.carID
                            INNER JOIN services ON booking.servicesID = services.servicesID
                            WHERE (booking.status = 'Book Successful' OR booking.status = 'Pending Service' or booking.status = 'In Progress Service') 
                            AND booking.customerID = '$customerID'";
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

            <div class="w3-row w3-border w3-round w3-margin">
                <div class="w3-border-bottom w3-margin">
                    <div class="w3-row">
                        <div class="w3-half">
                            <h3>Your Vehicle</h3>
                        </div>
                        <div class="w3-half">
                            <div class="w3-container w3-right">
                                <a class="w3-button w3-round-large w3-border w3-border-<?php echo $customize['colour']; ?>" href="vehicle_add.php">
                                    <i class="material-icons w3-large">add</i> Add New Vehicle</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="w3-row">
                    <div class="w3-quarter w3-container"></div>
                    <div class="w3-half w3-round-large w3-margin ">
                        
                        <?php while($vehicle = mysqli_fetch_assoc($vehicle_execute)){ ?>
                            <form action="booking_type.php" method="post">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($vehicle['carID']);?>">
                                <div class="w3-container w3-margin">
                                    <div class="w3-half">
                                        <div class="w3-container w3-padding">
                                            <img class='w3-round' src="<?= htmlspecialchars($vehicle['image']); ?>" alt="Your Vehicle Image" style='width:100%; height:160px;'>
                                        </div>
                                    </div>
                                    <div class="w3-half">
                                        <div class="w3-container w3-padding w3-center">
                                            <h4><?php echo htmlspecialchars($vehicle['plate_number']);?></h4>
                                            <?php echo htmlspecialchars($vehicle['brand']." ".$vehicle['model']." ".$vehicle['mac_year']);?><br><br>
                                            <button class="w3-button w3-margin-bottom w3-round w3-<?php echo htmlspecialchars($customize['colour']); ?>" type="submit" name="book">
                                                Book a Service
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php };?>
                    </div>
                    <div class="w3-quarter w3-container"></div>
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

<script>
    var myIndex = 0;
    carousel();

    function carousel() {
    var i;
    var x = document.getElementsByClassName("mySlides");
    for (i = 0; i < x.length; i++) {
        x[i].style.display = "none";  
    }
    myIndex++;
    if (myIndex > x.length) {myIndex = 1}    
    x[myIndex-1].style.display = "block";  
    setTimeout(carousel, 2000); // Change image every 2 seconds
    }
</script>