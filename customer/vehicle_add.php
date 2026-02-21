<?php
    include('header.php');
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
                        <h2>Add your vehicle</h2>
                        <form action="vehicle_add_process.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <div>
                                <label for="plate" class="form-label">Plate Number</label>
                                <input class="form-control" type="text" name="platenum" id="plate" required pattern="^[A-Za-z0-9]+$" 
                                title="Plate number can only contain letters and numbers.">
                                <div class="invalid-feedback">
                                    Plate number can only contain letters and numbers.
                                </div><br>
                            </div>
                            <div>
                                <label for="brand" class="form-label">Brand</label>
                                <select class="form-select" name="brand" id="brand" required>
                                    <option value="" selected disabled>-- Select --</option>
                                    <optgroup label="China Cars">
                                        <option value="Chery">Chery</option>
                                        <option value="Haval">Haval</option>
                                    </optgroup>

                                    <optgroup label="German Cars">
                                        <option value="Audi">Audi</option>
                                        <option value="BMW">BMW</option>
                                        <option value="Mercedes-Benz" >Mercedes-Benz</option>
                                        <option value="Porsche">Porsche</option>
                                        <option value="Volkswagen">Volkswagen</option>
                                    </optgroup>

                                    <optgroup label="Japan Cars">
                                        <option value="Honda">Honda</option>
                                        <option value="Lexus">Lexus</option>
                                        <option value="Mazda">Mazda</option>
                                        <option value="Mitsubishi">Mitsubishi</option>
                                        <option value="Nissan">Nissan</option>
                                        <option value="Subaru">Subaru</option>
                                        <option value="Suzuki">Suzuki</option>
                                        <option value="Toyota">Toyota</option>
                                    </optgroup>

                                    <optgroup label="Korean Cars">
                                        <option value="Hyundai">Hyundai</option>
                                        <option value="Kia">Kia</option>
                                    </optgroup>
                                    <optgroup label="Malaysia Cars">
                                        <option value="Perodua">Perodua</option>
                                        <option value="Proton">Proton</option>
                                    </optgroup>

                                    <optgroup label="Sweden Cars">
                                        <option value="Volvo">Volvo</option>
                                    </optgroup>

                                    <optgroup label="American Cars">
                                        <option value="Chevrolet">Chevrolet</option>
                                        <option value="Ford">Ford</option>
                                    </optgroup>

                                    <option value="Others">Others</option>
                                </select>
                                <div class="invalid-feedback">
                                    Choose a brand.
                                </div><br>
                            </div>
                            <div>
                                <label for="model" class="form-label">Model</label>
                                <input class="form-control" type="text" id="model" name="model" required>
                                <div class="invalid-feedback">
                                    Write a Model.
                                </div><br>
                            </div>
                            <div>
                                <label for="year" class="form-label">Year</label><br>
                                <input class="form-control" type="number" min="1900" max="2099" name="year" id="year" required>
                                <div class="invalid-feedback">
                                    Fill the year.
                                </div><br>
                            </div>
                            <div>
                                <label for="mileage" class="form-label">Mileage(KM)</label>
                                <select class="form-select" name="mileage" id="mileage" required>
                                    <option value="" selected disabled>-- Select --</option>
                                        <option value="0 - 20,000">0 - 20,000</option>
                                        <option value="20,001 - 40,000">20,001 - 40,000</option>
                                        <option value="40,001 - 60,000">40,001 - 60,000</option>
                                        <option value="60,001 - 80,000">60,001 - 80,000</option>
                                        <option value="80,001 - 100,000">80,001 - 100,000</option>
                                        <option value="100,001 - 120,000">100,001 - 120,000</option>
                                        <option value="120,001 - 140,000">120,001 - 140,000</option>
                                        <option value="140,001 - 160,000">140,001 - 160,000</option>
                                        <option value="160,001 - 180,000">160,001 - 180,000</option>
                                        <option value="180,001++">180,001++</option>
                                </select>
                                <div class="invalid-feedback">
                                    Choose a mileage.
                                </div><br>
                            </div>
                            <div>
                                <label for="colour" class="form-label">Colour</label>
                                <input class="form-control" type="text" name="colour" id="colour" required>
                                <div class="invalid-feedback">
                                    Fill a colour.
                                </div><br>
                            </div>
                            <label>Car Image</label><br>
                            <input class="w3-input w3-border w3-round" type="file" name="vehicleimg"><br>

                            <div class="w3-right">
                                <button class="w3-btn w3-round-large w3-<?php echo $customize['colour']; ?>" type="submit" name="add">
                                    <i class="material-icons w3-large">add</i> Add</button>
                                <button class="w3-btn w3-round-large w3-border w3-border-<?php echo $customize['colour']; ?>" type="reset">Reset</button>
                            </div>

                        </form>
                    </div>
                    <script>
                        (() => {
                            'use strict';

                            const form = document.querySelector('form');
                            form.addEventListener('submit', event => {
                                const plateInput = document.getElementById('plate');
                                const platePattern = /^[A-Za-z0-9]+$/;

                                if (!platePattern.test(plateInput.value)) {
                                    event.preventDefault();
                                    plateInput.classList.add('is-invalid');
                                } else {
                                    plateInput.classList.remove('is-invalid');
                                }
                            });
                        })();
                    </script>
                    <div class="w3-quarter w3-container">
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
    } else if (isset($_SESSION['message_ok'])){
        echo"<script>
        Swal.fire({
            icon: 'success',
            title: 'Successful',
            text: '".htmlspecialchars($_SESSION['message_ok'])."',
            confirmButtonText: 'OK' 
        });
        </script>";
        unset($_SESSION['message_ok']);
    } else {
        unset($_SESSION['message_error']);
        unset($_SESSION['message_ok']);
    }
    mysqli_close($conn);
?>  

<script>
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (() => {
    'use strict'

    // Fetch all the forms we want to apply custom Bootstrap validation styles to
    const forms = document.querySelectorAll('.needs-validation')

    // Loop over them and prevent submission
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
        if (!form.checkValidity()) {
            event.preventDefault()
            event.stopPropagation()
        }

        form.classList.add('was-validated')
        }, false)
    })
    })()
</script>