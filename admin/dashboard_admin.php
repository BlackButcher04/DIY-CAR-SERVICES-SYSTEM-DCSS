<?php
    include('header_admin.php');
    
    if(empty($_SESSION))
    {
        die ("<script>alert('Error.'); 
        window.location.href = '../index.php';
        </script>");
    };

    // Set timezone to Malaysia
    date_default_timezone_set('Asia/Kuala_Lumpur');

    // Get the current date and time
    $currentDateTime = date('Y-m-d H:i:s');

    $count_booking = "SELECT COUNT(*)
                FROM booking
                WHERE status = 'Book Successful' OR status = 'Pending Service' OR status = 'In Progress Service'";
    $execute_count1 = mysqli_query($conn, $count_booking);
    $result1 = mysqli_fetch_array($execute_count1);

    $count_services = "SELECT COUNT(*)
                FROM services";
    $execute_count2 = mysqli_query($conn, $count_services);
    $result2 = mysqli_fetch_array($execute_count2);


    $count_customer = "SELECT COUNT(*)
                FROM customer";
    $execute_count3 = mysqli_query($conn, $count_customer);
    $result3 = mysqli_fetch_array($execute_count3);

?>


<!-- Page Content -->
    <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">
        <div class="w3-container">
            <div class="w3-round-large w3-margin w3-container w3-padding w3-card w3-<?php echo $customize['colour']; ?>">
                <button class="w3-button w3-round-large w3-border w3-xlarge w3-left w3-hide-large" onclick="sideOpen()">&#9776;</button>
                <div class="w3-row">
                    <div class="w3-half">
                        <h3>Dashboard Admin</h3>
                    </div>
                    <div class="w3-half">
                        <div class="w3-right">
                            <h5>Welcome, <?php echo $admin['lname']." (".$admin['status'].")";?></h5>
                        </div>
                    </div>
                </div>
            </div>

            <!--Content-->
            <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card">
                <h4 id="currentDateTime"><?php echo $currentDateTime; ?></h4>
                <div class="w3-row w3-margin-bottom" >
                    <div class="w3-third">
                        <div class="w3-container w3-round-large w3-padding w3-margin w3-card w3-<?php echo $customize['colour']; ?>" >
                            <p>Total Booking</p>
                            <h3><?php echo $result1[0];?> Bookings</h3>
                        </div>
                    </div>
                    <div class="w3-third">
                        <div class="w3-container w3-round-large w3-padding w3-margin w3-card w3-<?php echo $customize['colour']; ?>">
                            <p>Total Services</p>
                            <h3><?php echo $result2[0];?> Services</h3>
                        </div>
                    </div>
                    <div class="w3-third">
                        <div class="w3-container w3-round-large w3-padding w3-margin w3-card w3-<?php echo $customize['colour']; ?>">
                            <p>Total Users</p>
                            <h3><?php echo $result3[0];?> Users</h3>
                        </div>
                    </div>
                </div>
                <div class="w3-bar w3-<?php echo $customize['colour']; ?> w3-round">
                    <button class="w3-bar-item w3-button" onclick="openCity('booking')">Booking</button>
                    <!--<button class="w3-bar-item w3-button" onclick="openCity('rank')">Service Rank</button>-->
                    <button class="w3-bar-item w3-button" onclick="openCity('feedback')">Feedback</button>
                </div>

                <!--Booking-->
                <div id="booking" class="w3-container w3-padding item"> 
                    <h2>Newest booking!</h2>
                    <p>Here are the Latest Booking list. To view Past Booking record, please click <a class="w3-text-indigo" href="past_booking_list.php">Here</a>.</p>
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
                                <th class="w3-center">Operation</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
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
                                WHERE booking.status = 'Book Successful' OR booking.status = 'In Progress Service' OR booking.status = 'Pending Service'";
                                # Execute the query
                                $execute_bookinglist = mysqli_query($conn,$query_bookinglist);

                                # Fill the data queried
                                while($list = mysqli_fetch_array($execute_bookinglist))
                                {
                                    if ($list['status'] == "Book Successful") {
                                        $pending_disabled = '';
                                        $inprogress_disabled = 'disabled';
                                        $done_disabled = 'disabled';
                                    } else if ($list['status'] == "Pending Service") {
                                        $pending_disabled = 'disabled';
                                        $inprogress_disabled = '';
                                        $done_disabled = 'disabled';
                                    } else if ($list['status'] == "In Progress Service") {
                                        $pending_disabled = 'disabled';
                                        $inprogress_disabled = 'disabled';
                                        $done_disabled = '';
                                    }

                                    echo"
                                    <tr>
                                        <td>".$list['plate_number']."</td>
                                        <td>".$list['brand']." ".$list['model']." ".$list['mac_year']."</td>
                                        <td>".$list['service_name']."</td>
                                        <td>".$list['pay_amount']."</td>
                                        <td>".$list['booking_time']."</td>
                                        <td>".$list['booking_date']."</td>
                                        <td>".$list['status']."</td>
                                        <td style='width: 200px; text-align: center; padding: 0;'>
                                            <div style='display: flex; justify-content: center; gap: 10px; margin: 0;'>
                                                <form method='POST' action='pending_service.php'>
                                                    <input type='hidden' name='id' value='".$list['bookingID']."'>
                                                    <button type='submit' class='w3-button w3-round-large w3-blue' $pending_disabled>Check In</button>
                                                </form>
                                                <form method='POST' action='in-progress_service.php'>
                                                    <input type='hidden' name='id' value='".$list['bookingID']."'>
                                                    <button type='submit' class='w3-button w3-round-large w3-green' $inprogress_disabled>Start</button>
                                                </form>
                                                <form method='POST' action='done_service.php'>
                                                    <input type='hidden' name='id' value='".$list['bookingID']."'>
                                                    <button type='submit' class='w3-button w3-round-large w3-red' $done_disabled>End</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            ?>
                        </tbody>
                    </table>
                </div>

                <!--Rank
                <div id="rank" class="w3-container item" style="display:none">
                    <h2>Service Rank</h2>
                    <p>top service every month</p> 
                </div>-->

                <!--Feedback-->
                <div id="feedback" class="w3-container w3-padding item" style="display:none">
                    <h2>Feedback</h2>
                    <p>Feedback from customer</p>
                    <!--Vehicle List -->
                    <table id="studentsTable2" width='100%' class='display w3-border'>
                        <thead>
                            <tr class='w3-<?php echo $customize['colour']; ?>'>
                                <th>No.</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Comment</th>
                                <th>Date</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $count = 1;
                                # Query the services list
                                $feedback_query ="SELECT * FROM feedback";

                                # Execute the query
                                $feedback_execute = mysqli_query($conn,$feedback_query);

                                # Fill the data by sql query
                                while($feedback = mysqli_fetch_array($feedback_execute))
                                {
                                    echo"
                                    <tr>
                                        <td>".$count++."</td>
                                        <td>".$feedback['name']."</td>
                                        <td>".$feedback['email']."</td>
                                        <td>".$feedback['subject']."</td>
                                        <td>".$feedback['comment']."</td>
                                        <td>".$feedback['comment_date']."</td>
                                        <td>".$feedback['comment_time']."</td>
                                    </tr>";
                                }
                            ?>
                        </tbody>
                    </table>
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

    function openCity(itemName) {
        var i;
        var x = document.getElementsByClassName("item");
        for (i = 0; i < x.length; i++) {
            x[i].style.display = "none";  
        }
        document.getElementById(itemName).style.display = "block";  
    }

    // Function to update the time every second
    function updateTime() {
        var now = new Date();
        var year = now.getFullYear();
        var month = ("0" + (now.getMonth() + 1)).slice(-2);
        var day = ("0" + now.getDate()).slice(-2);
        var hours = ("0" + now.getHours()).slice(-2);
        var minutes = ("0" + now.getMinutes()).slice(-2);
        var seconds = ("0" + now.getSeconds()).slice(-2);
        
        var currentDateTime = year + "-" + month + "-" + day + " " + hours + ":" + minutes + ":" + seconds;
        
        document.getElementById('currentDateTime').innerHTML = currentDateTime;
    }

    // Update the time every second
    setInterval(updateTime, 1000);
</script>
