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
                    <h3>Services List</h3>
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

                    <div class = "w3-half"><h2>Services Added Here</h2></div>

                    <div class = "w3-half">
                        <a class="w3-button w3-margin w3-right w3-round-large w3-<?php echo $customize['colour']; ?>" href="services_add.php">
                        <i class="material-icons w3-large">add</i> Add New</a>
                    </div>

                </div>

                <!--Vehicle List -->
                <table id="studentsTable" width='100%' class='display w3-border'>
                    <thead>
                        <tr class='w3-<?php echo $customize['colour']; ?>'>
                            <th>Services</th>
                            <th width="10%">Image</th>
                            <th width="20%">Description</th>
                            <th width="15%">Price Range (RM)</th>
                            <th width="15%">Deposit (RM)</th>
                            <th width="18%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            # Query the services list
                            $services_query ="SELECT * FROM services";

                            # Execute the query
                            $services_execute = mysqli_query($conn,$services_query);

                            # Fill the data by sql query
                            while($services = mysqli_fetch_array($services_execute))
                            {
                                echo"
                                <tr>
                                    <td>".$services['service_name']."</td>
                                    <td><img src='".htmlspecialchars($services['image'])."' width='100'></td>
                                    <td>".$services['description']."</td>
                                    <td>".$services['price_range']."</td>
                                    <td>".$services['deposit']."</td>

                                    <td>
                                    
                                        <a class='w3-button w3-round-large w3-green' 
                                        href='services_update.php?id=".$services['servicesID']."'>
                                        <i class='material-icons w3-large'>edit</i></a>
                                        
                                        <a class='w3-button w3-round-large w3-red ' 
                                        href='services_delete.php?id=".$services['servicesID']."'
                                        Onclick=\"return confirm('Do you want to delete the services ".$services['service_name']."?')\" >
                                        <i class='material-icons w3-large'>delete</i></a>
                                    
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