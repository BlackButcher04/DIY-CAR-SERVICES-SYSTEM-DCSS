<?php
    include('header.php');
    
    $services_sql = "SELECT * FROM services";
    $execute_services = mysqli_query($conn, $services_sql);
    
    if(empty($_POST)){
        if(!empty($_SESSION['car_selected']))
        {
            $_SESSION['car_selected'] = $_SESSION['car_selected'];
        } else {
            echo "
                <script>
                    alert('Invalid Access. Please login again.');
                    window.location.href='../logout.php';
                </script>
                ";
        }
        
    }else{
        $_SESSION['car_selected'] = mysqli_real_escape_string($conn, $_POST['id']);
    }

    $vehicle_sql = "SELECT * FROM car where carID = '".$_SESSION['car_selected']."'";
    $vehicle_execute = mysqli_query($conn, $vehicle_sql);
    $vehicle = mysqli_fetch_array($vehicle_execute);
?>
        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">

            <div class="w3-container"></div>

            <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card-2">
                <div class="w3-row">
                    <div class="w3-col w3-container" style="width:100px">
                        <a href="home.php"><i class="material-icons w3-margin">close</i></a>
                    </div>
                    <div class="w3-rest w3-container">
                        <form action="booking_schedule.php" method="POST" enctype="multipart/form-data"><!--multipart/form-data pass image dlm upload php -->
                            <div class="w3-row">
                                <div class="w3-quarter"><h3 class="w3-margin">Service Provided</h3></div>
                            </div>
                            <div class="w3-container w3-padding w3-margin-bottom w3-round-large w3-border">
                                <h6>Car Selected: <b><?php echo $vehicle['plate_number']." (".$vehicle['brand']." ".$vehicle['model']." ".$vehicle['mac_year'].")"; ?></b></h6>
                            </div>
                            <div class="w3-row w3-border w3-round-large w3-padding">
                                <div class="w3-container">
                                    <h4>1. Select a Service</h4>
                                </div>
                                <?php 
                                    while($service = mysqli_fetch_array($execute_services)){
                                        $service_id = 'service_' . preg_replace('/[^A-Za-z0-9]/', '_', $service['service_name']);
                                        echo "
                                        <div class='w3-quarter w3-margin-bottom'>
                                            <label class='service-card w3-round-large w3-card w3-padding'>
                                                <input type='radio' id='scrollRadio' name='service' value='".$service['servicesID']."' required>
                                                <div class='w3-margin-bottom'>
                                                    <img class='w3-round-large' src='".htmlspecialchars($service['image'])."' alt='Service Image' style='width:100%; height:150px; object-fit:cover;'>
                                                </div>
                                                <b>".$service['service_name']."</b><br>
                                                Price Range (RM): <b>".$service['price_range']."</b><br>
                                                Deposit (RM): <b>".$service['deposit']."</b><br>
                                                
                                            </label>
                                                <div class='w3-container w3-margin-bottom w3-center '>
                                                    <button id='$service_id' class='w3-round w3-button w3-".$customize['colour']."' 
                                                        data-title       ='".htmlspecialchars($service['service_name'])."'
                                                        data-description ='".htmlspecialchars($service['description'])."'>Read More</button>
                                                </div>
                                        </div>";
                                    };
                                ?>
                            </div>
                            <div id="id01" class="w3-modal">
                                <div class="w3-modal-content w3-animate-bottom w3-round-large">
                                    <div class="w3-container ">
                                        <span onclick="document.getElementById('id01').style.display='none'" class="w3-button w3-xxlarge w3-display-topright">&times;</span><br>
                                        <h3 class="w3-border-bottom" id="modal-service-name"></h3>
                                        <p id="modal-description"></p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                // JavaScript to handle the scroll behavior
                                    document.querySelectorAll('input[name="service"]').forEach(radio => {
                                    radio.addEventListener('change', function () {
                                        if (this.checked) {
                                            // Scroll to the bottom of the page
                                            window.scrollTo({
                                                top: document.body.scrollHeight,
                                                behavior: 'smooth' // Smooth scrolling
                                            });
                                        }
                                    });
                                });
                            </script>
                            <div class="w3-container w3-margin">
                                <button class="w3-button w3-margin w3-right w3-round w3-<?php echo $customize['colour']; ?>" type="submit" name="schedule"> 
                                <i class="material-icons w3-large">arrow_forward</i> Next</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
<?php 
    mysqli_close($conn); 
?>
<script>
    // Add event listeners for each "Learn More" button
    const buttons = document.querySelectorAll('button[id^="service_"]'); // Match the ID prefix correctly
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            event.preventDefault();
            const description  = this.getAttribute('data-description');
            const service_name = this.getAttribute('data-title'); // Get the service name (if you change the HTML structure)
            document.getElementById('modal-service-name').innerText = service_name; // Set service name in modal
            document.getElementById('modal-description').innerText = description; // Update modal content
            document.getElementById('id01').style.display = 'block'; // Show the modal
        });
    });

    
</script>