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

            <div class="w3-margin w3-padding w3-white w3-container w3-border w3-round w3-card">
                <!--Previous Booking List -->
                <h2 class="w3-padding" >Previous Booking</h2>
                <p class="w3-margin-left">Please select two date to view the Previous Booking Record.</p>
                <div class="w3-container w3-border w3-round-large w3-margin-bottom w3-padding">
                    <div class="w3-row w3-margin" >
                        <h5 class="w3-margin-left">Search the record by date.</h5>
                        <form action="#" method="post">
                            <div class="w3-col" style="width:40%">
                                <div class="w3-container" >
                                    <label for="Start Day">From: </label>
                                    <input class="w3-input w3-border w3-round" type="date" name="from" id="datepicker" required>
                                </div>
                            </div>
                            <div class="w3-col" style="width:40%">
                                <div class="w3-container">
                                    <label for="Start Day">To: </label>
                                    <input class="w3-input w3-border w3-round" type="date" name="to" id="datepicker2" required>
                                </div>
                            </div>
                            <div class="w3-col" style="width:20%">
                                <div class="w3-container">
                                    <br><button type="submit" name="search" class='w3-button w3-round-large w3-blue' ><i class='material-icons w3-large'>search</i> Search</button>
                                </div>
                            </div>
                        </form>
                        
                    </div>
                    
                </div>
                <hr>
                <div class="w3-container w3-border w3-round-large w3-margin-bottom w3-padding">
                    <?php
                        if(isset($_POST['search'])){
                            $firstdate = mysqli_real_escape_string($conn, $_POST['from']);
                            $seconddate = mysqli_real_escape_string($conn, $_POST['to']);
                        } else {
                            $firstdate = null;
                            $seconddate = null;
                        }
                    ?>
                    <div class="w3-row w3-margin">
                        <h5 class="w3-margin-left">Selected Date</h5>
                        <div class="w3-col" style="width:40%">
                            <div class="w3-container" >
                                <h6>From:</h6>
                                <p><?php echo $firstdate;?></p>
                            </div>
                                
                        </div>
                        <div class="w3-col" style="width:40%">
                            <div class="w3-container" >
                                <h6>To: </h6>
                                <p><?php echo $seconddate;?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <table id="studentsTable" width='100%' class='display w3-border'>
                    <thead>
                        <tr class='w3-<?php echo $customize['colour']; ?>'>
                            <th>Plate Number</th>
                            <th>Brand & Model</th>
                            <th>Services</th>
                            <th>Deposit Paid (RM)</th>
                            <th>Time</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            if(isset($_POST['search'])){
                                $firstdate = mysqli_real_escape_string($conn, $_POST['from']);
                                $seconddate = mysqli_real_escape_string($conn, $_POST['to']);
                                if(isset($firstdate) and isset($seconddate)){
                                    # Query the booking list
                                    $query_bookinglist = "
                                    SELECT 
                                        booking.bookingID,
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
                                    WHERE booking.status = 'Available for Pickup'
                                    AND (booking.booking_date BETWEEN '$firstdate' AND '$seconddate')";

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
                                        </tr>";
                                    }
                                } else {
                                    $_SESSION['message_error'] = "Please select a date";
                                    header('Location:past_booking_list.php');
                                }
                            } else {
                                # Query the booking list
                                $query_bookinglist = "
                                SELECT 
                                    booking.bookingID,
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
                                WHERE booking.status = 'Available for Pickup'";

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
                                    </tr>";
                                }
                            }
                            
                        ?>
                    </tbody>
                </table>
                <a class='w3-button w3-round-large w3-green' href="done_report.php?date1=<?php echo $firstdate;?>&date2=<?php echo $seconddate;?>" target="_blank"><i class='material-icons w3-large'>print</i> Print</a>
            </div>
        </div>
    </div>
</body>
<script>
    document.querySelector('form').addEventListener('submit', function(e) {
        const fromDate = document.getElementById('datepicker').value;
        const toDate = document.getElementById('datepicker2').value;

        if (fromDate === "" || toDate === "") {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Date Range',
                text: 'Both dates must be selected.',
                confirmButtonText: 'OK'
            });
            return;
        }

        if (new Date(fromDate) > new Date(toDate)) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Date Range',
                text: 'The "From" date cannot be later than the "To" date.',
                confirmButtonText: 'OK'
            });
        }
        
    });
    // Initialize Flatpickr with custom logic to ensure required input
    flatpickr("#datepicker", {
        dateFormat: "Y-m-d"
    });

    flatpickr("#datepicker2", {
        dateFormat: "Y-m-d"
    });
</script>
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