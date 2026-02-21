<?php
    include('header.php');

    if(empty($_GET['id']) || empty($_GET['user']))
    {
        die ("<script>alert('Invalid Access'); 
        window.location.href = '../logout.php';
        </script>");
    }
    $id = $_GET['id'];
    $user = $_GET['user'];

    $vehicle_update = "SELECT * FROM car
                    where carID = '$id' and customerID = '$user'";
    
    $execute_update = mysqli_query($conn, $vehicle_update);

    $vehicle = mysqli_fetch_array($execute_update);

    mysqli_close($conn);

?>
        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">

            <div class="w3-container">
                
            </div>

            <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card-2">
                <div class="w3-row">
                    <div class="w3-quarter w3-container">
                        <a href="vehicle_list.php"><i class="material-icons w3-margin">arrow_back</i></a>
                    </div>
                    <div class="w3-half w3-container w3-border w3-padding w3-round-large">
                        <!--multipart/form-data pass image dlm upload php -->
                        <h2>Update vehicle</h2>
                        <form action="vehicle_update_process.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo $vehicle['carID']; ?>" >
                            <input type="hidden" name="user" value="<?php echo $vehicle['customerID']; ?>" >

                            <label>Plate Number</label>
                            <input class="w3-input w3-border w3-round" type="text" name="plate_number" value="<?php echo $vehicle['plate_number']; ?>"><br>
                            
                            <label>Brand</label>
                            <select class="w3-input w3-border w3-round" name="brand" id="brand">

                                <optgroup label="China Cars">
                                    <option value="Chery" <?php if ($vehicle['brand'] === 'Chery') echo 'selected'; ?>>Chery</option>
                                    <option value="Haval" <?php if ($vehicle['brand'] === 'Haval') echo 'selected'; ?>>Haval</option>
                                </optgroup>

                                <optgroup label="German Cars">
                                    <option value="Audi" <?php if ($vehicle['brand'] === 'Audi') echo 'selected'; ?>>Audi</option>
                                    <option value="BMW" <?php if ($vehicle['brand'] === 'BMW') echo 'selected'; ?>>BMW</option>
                                    <option value="Mercedes-Benz" <?php if ($vehicle['brand'] === 'Mercedes-Benz') echo 'selected'; ?>>Mercedes-Benz</option>
                                    <option value="Porsche" <?php if ($vehicle['brand'] === 'Porsche') echo 'selected'; ?>>Porsche</option>
                                    <option value="Volkswagen" <?php if ($vehicle['brand'] === 'Volkswagen') echo 'selected'; ?>>Volkswagen</option>
                                </optgroup>

                                <optgroup label="Japan Cars">
                                    <option value="Honda" <?php if ($vehicle['brand'] === 'Honda') echo 'selected'; ?>>Honda</option>
                                    <option value="Lexus" <?php if ($vehicle['brand'] === 'Lexus') echo 'selected'; ?>>Lexus</option>
                                    <option value="Mazda" <?php if ($vehicle['brand'] === 'Mazda') echo 'selected'; ?>>Mazda</option>
                                    <option value="Mitsubishi" <?php if ($vehicle['brand'] === 'Mitsubishi') echo 'selected'; ?>>Mitsubishi</option>
                                    <option value="Nissan" <?php if ($vehicle['brand'] === 'Nissan') echo 'selected'; ?>>Nissan</option>
                                    <option value="Subaru" <?php if ($vehicle['brand'] === 'Subaru') echo 'selected'; ?>>Subaru</option>
                                    <option value="Suzuki" <?php if ($vehicle['brand'] === 'Suzuki') echo 'selected'; ?>>Suzuki</option>
                                    <option value="Toyota" <?php if ($vehicle['brand'] === 'Toyota') echo 'selected'; ?>>Toyota</option>
                                </optgroup>

                                <optgroup label="Korea Cars">
                                    <option value="Hyundai" <?php if ($vehicle['brand'] === 'Hyundai') echo 'selected'; ?>>Hyundai</option>
                                    <option value="Kia" <?php if ($vehicle['brand'] === 'Kia') echo 'selected'; ?>>Kia</option>
                                </optgroup>
                                <optgroup label="Malaysia Cars">
                                    <option value="Perodua" <?php if ($vehicle['brand'] === 'Perodua') echo 'selected'; ?>>Perodua</option>
                                    <option value="Proton" <?php if ($vehicle['brand'] === 'Proton') echo 'selected'; ?>>Proton</option>
                                </optgroup>

                                <optgroup label="Sweden Cars">
                                    <option value="Volvo" <?php if ($vehicle['brand'] === 'Volvo') echo 'selected'; ?>>Volvo</option>
                                </optgroup>

                                <optgroup label="American Cars">
                                    <option value="Chevrolet" <?php if ($vehicle['brand'] === 'Chevrolet') echo 'selected'; ?>>Chevrolet</option>
                                    <option value="Ford" <?php if ($vehicle['brand'] === 'Ford') echo 'selected'; ?>>Ford</option>
                                </optgroup>

                                <option value="Others" <?php if ($vehicle['brand'] === 'Others') echo 'selected'; ?>>Others</option>

                            </select><br>
                            
                            <label>Model</label>
                            <input class="w3-input w3-border w3-round" type = "text" name="model" value="<?php echo $vehicle['model']; ?>"><br>

                            <label>Year</label><br>
                            <input class="w3-input w3-border w3-round" type="text" name="year" value="<?php echo $vehicle['mac_year']; ?>"><br>
                            
                            <label>Mileage(KM)</label>
                            <select class="w3-input w3-border w3-round" name="mileage" id="mileage">
                                <option value="" selected disabled>-- Select --</option>
                                    <option value="0 - 20,000" <?php if ($vehicle['mileage'] === '0 - 20,000') echo 'selected'; ?>>0 - 20,000</option>
                                    <option value="20,001 - 40,000" <?php if ($vehicle['mileage'] === '20,001 - 40,000') echo 'selected'; ?>>20,001 - 40,000</option>
                                    <option value="40,001 - 60,000" <?php if ($vehicle['mileage'] === '40,001 - 60,000') echo 'selected'; ?>>40,001 - 60,000</option>
                                    <option value="60,001 - 80,000" <?php if ($vehicle['mileage'] === '60,001 - 80,000') echo 'selected'; ?>>60,001 - 80,000</option>
                                    <option value="80,001 - 100,000" <?php if ($vehicle['mileage'] === '80,001 - 100,000') echo 'selected'; ?>>80,001 - 100,000</option>
                                    <option value="100,001 - 120,000" <?php if ($vehicle['mileage'] === '100,001 - 120,0000') echo 'selected'; ?>>100,001 - 120,000</option>
                                    <option value="120,001 - 140,000" <?php if ($vehicle['mileage'] === '120,001 - 140,000') echo 'selected'; ?>>120,001 - 140,000</option>
                                    <option value="140,001 - 160,000" <?php if ($vehicle['mileage'] === '140,001 - 160,000') echo 'selected'; ?>>140,001 - 160,000</option>
                                    <option value="160,001 - 180,000" <?php if ($vehicle['mileage'] === '160,001 - 180,000') echo 'selected'; ?>>160,001 - 180,000</option>
                                    <option value="180,001++" <?php if ($vehicle['mileage'] === '180,001++') echo 'selected'; ?>>180,001++</option>
                            </select><br>

                            <label>Colour</label>
                            <input class="w3-input w3-border w3-round" type = "text" name="colour" value="<?php echo $vehicle['colour']; ?>"><br>
                            
                            <label>Car Image</label><br>
                            <input class="w3-input w3-border w3-round" type="file" name="vehicleimg"><br>

                            <div class="w3-right">
                                <button class="w3-button w3-round-large w3-<?php echo $customize['colour']; ?>" type="submit" name="update">
                                    <i class="material-icons w3-large">update</i> Update</button>
                                <button class="w3-button w3-round-large w3-border w3-border-<?php echo $customize['colour']; ?>" type="reset">Reset</button>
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