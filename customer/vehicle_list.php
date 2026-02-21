<?php
    include('header.php');
    ?>
        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">
            <div class="w3-container">
                <div class="w3-round-large w3-margin w3-container w3-padding w3-card w3-<?php echo $customize['colour']; ?>">
                    <div class="w3-row">
                        <div class="w3-half">
                            <h3><button class="w3-button w3-margin w3-round-large w3-border w3-large w3-left w3-hide-large" onclick="sideOpen()">&#9776;</button>Vehicle List</h3>
                            
                        </div>
                        <div class="w3-half">
                            <div class="w3-container w3-right">
                                <h5>Welcome, <?php echo $users['fname']; ?></h5>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card-2">
                    <!--Vehicle List -->
                    <div class="w3-row">
                        <div class="w3-third"><h2>Add your vehicle</h2></div>
                        <div class="w3-rest">
                            <a class="w3-button w3-margin w3-right w3-round-large w3-<?php echo $customize['colour']; ?>" href="vehicle_add.php">
                            <i class="material-icons w3-large">add</i> Add New</a>
                        </div>
                    </div>
                    
                    <table id="studentsTable" width='100%' class='display w3-border'>
                        <thead>
                            <tr class='w3-<?php echo $customize['colour']; ?>'>
                                <th >Plate Number</th>
                                <th >Image</th>
                                <th >Brand</th>
                                <th >Model</th>
                                <th >Mileage</th>
                                <th >Year</th>
                                <th >Colour</th>
                                <th width="40%" class="w3-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $id = $_SESSION['customerID'];
                                $car_sql = "SELECT * FROM car where customerID = '$id'";
                                $car_execute = mysqli_query($conn, $car_sql);

                                while($car = mysqli_fetch_array($car_execute)){
                                    echo"
                                        <tr>
                                            <td>".$car['plate_number']."</td>
                                            <td><img src='".htmlspecialchars($car['image'])."' width='100'></td>
                                            <td>".$car['brand']."</td>
                                            <td>".$car['model']."</td>
                                            <td>".$car['mileage']."</td>
                                            <td>".$car['mac_year']."</td>
                                            <td>".$car['colour']."</td>

                                            <td style='width: 200px; text-align: center; padding: 0;'>
                                                <div style='display: flex; justify-content: center; gap: 10px; margin: 0;'>
                                                    <form action='booking_type.php' method='post'>
                                                        <input type='hidden' name='id' value='".htmlspecialchars($car['carID'])."'>
                                                        <button class='w3-button w3-round-large w3-".htmlspecialchars($customize['colour'])."' type='submit' name='book'>
                                                            Book
                                                        </button>
                                                    </form>
                                                
                                                    <a class='w3-button w3-round-large w3-green' 
                                                    href='vehicle_update.php?id=".$car['carID']."&user=".$_SESSION['customerID']."'>
                                                    <i class='material-icons w3-large'>edit</i></a>
                                                    
                                                    <a class='w3-button w3-round-large w3-red ' 
                                                    href='vehicle_delete.php?id=".$car['carID']."&user=".$_SESSION['customerID']."'
                                                    Onclick=\"return confirm('Do you want to delete the vehicle ".$car['plate_number']." ?')\" >
                                                    <i class='material-icons w3-large'>delete</i></a>

                                                </div>
                                            </td>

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

