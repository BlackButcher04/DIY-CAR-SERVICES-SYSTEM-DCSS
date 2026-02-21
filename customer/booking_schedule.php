<?php
    include('header.php');

    if(empty($_POST)){
        if(!empty($_SESSION['service_selected']))
        {
            $_SESSION['service_selected'] = $_SESSION['service_selected'];
        } else {
            echo "
                <script>
                    alert('Invalid Access. Please login again.');
                    window.location.href='../logout.php';
                </script>
                ";
        }
    }else{
        $_SESSION['service_selected'] = mysqli_real_escape_string($conn, $_POST['service']);
    }

    $vehicle_sql = "SELECT * FROM car where carID = '".$_SESSION['car_selected']."'";
    $vehicle_execute = mysqli_query($conn, $vehicle_sql);
    $vehicle = mysqli_fetch_array($vehicle_execute);

    $service_sql = "SELECT * FROM services where servicesID = '".$_SESSION['service_selected']."'";
    $service_execute = mysqli_query($conn, $service_sql);
    $service = mysqli_fetch_array($service_execute);

    $stored_days = explode(",", $customize['off_days']);
    $stored_times = explode(",", $customize['available_times']);

    // Fetch the booking limit set by the admin
    $limit_sql = "SELECT car_limit FROM customize LIMIT 1";
    $limit_result = mysqli_query($conn, $limit_sql);
    $limit_row = mysqli_fetch_assoc($limit_result);
    $booking_limit = $limit_row['car_limit'];

    // Fetch the number of bookings per date
    $bookings_sql = "SELECT booking_date, COUNT(*) as booking_count FROM booking GROUP BY booking_date";
    $bookings_result = mysqli_query($conn, $bookings_sql);

    // Create an associative array to store dates and their booking counts
    $booked_dates = [];
    while ($row = mysqli_fetch_assoc($bookings_result)) {
        $booked_dates[$row['booking_date']] = $row['booking_count'];
    }

    $booked_dates_json = json_encode($booked_dates);
?>
        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">

            <div class="w3-container">
            </div>

            <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card-2">
                <div class="w3-row">
                    <div class="w3-col w3-container" style="width:200px">
                        <a href="home.php"><i class="material-icons w3-margin">close</i></a>
                    </div>
                    <div class="w3-col w3-container" style="width:800px">
                        <!--multipart/form-data pass image dlm upload php -->
                        <h3>Service Schedule</h3>
                        <div class="w3-container w3-padding w3-margin-bottom w3-round-large w3-border">
                            <h6>Car Selected: <b><?php echo $vehicle['plate_number']." (".$vehicle['brand']." ".$vehicle['model']." ".$vehicle['mac_year'].")"; ?></b></h6>
                        </div>
                        <div class="w3-container w3-padding w3-margin-bottom w3-round-large w3-border">
                            <h6>Service Selected: <b><?php echo $service['service_name']; ?></b></h6>
                        </div>
                        <div class="w3-container w3-padding w3-margin-bottom w3-round-large w3-border">
                            <form action="booking_summary.php" method="POST" enctype="multipart/form-data">

                                <h6>1. Date</h6>
                                <input class="w3-input w3-border w3-round" type="date" name="date" id="datepicker" required><br>

                                <h6>2. Available Time</h6>
                                <select class="w3-input w3-border w3-round" id="bookingTime" name="time" required>
                                    <option value="" disabled selected>Select a time slot</option>
                                    <?php 
                                        foreach($stored_times as $times){
                                            $times = trim($times);
                                            echo "<option value='".$times."'>".$times."</option>";
                                        };
                                    ?>
                                </select><br>
                        </div>
                                <div class="w3-margin w3-right">
                                    <a class="w3-button w3-round-large w3-border w3-border-<?php echo $customize['colour']; ?>" href="booking_type.php">
                                    <i class="material-icons w3-large">arrow_back</i> Previous</a>
                                    <button class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?>" name="next" type="submit">
                                        <i class="material-icons w3-large">arrow_forward</i> Next
                                    </button>
                                </div>
                            </form>
                    </div>
                    <div class="w3-col w3-container" style="width:100px"> 
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Parse the PHP array of booked dates into JavaScript
            var bookedDates = JSON.parse('<?php echo $booked_dates_json; ?>');
            var bookingLimit = <?php echo $booking_limit; ?>;
            var storedDays = JSON.parse('<?php echo json_encode($stored_days); ?>');

            // Initialize Flatpickr with custom logic to disable fully booked days
            flatpickr("#datepicker", {
                minDate: "today",
                disable: [
                    function(date) {
                        // Format the date as Y-m-d (same as in PHP)
                        var formattedDate = flatpickr.formatDate(date, "Y-m-d");

                        // Disable if the date is today
                        var isToday = formattedDate === flatpickr.formatDate(new Date(), "Y-m-d");

                        // Check if the day is in the off-days array
                        var isOffDay = storedDays.includes(date.getDay().toString());

                        // Check if the date is fully booked
                        var isFullyBooked = bookedDates[formattedDate] >= bookingLimit;

                        // Disable the date if it's an off-day or fully booked
                        return isToday || isOffDay || isFullyBooked;
                    }
                ],
                dateFormat: "Y-m-d",
            });
        </script>
    </body>
</html>
<?php mysqli_close($conn); ?>