<?php
    include('header_admin.php');
    mysqli_close($conn);
?>

        <!-- Page Content -->
        <div style="margin-left:235px; display:none;" id="side2" class="w3-main w3-animate-bottom">
            <div class="w3-container">
                <div class="w3-margin w3-white w3-container w3-border w3-round w3-padding w3-card">
                    <div class="w3-row">
                        <div class="w3-quarter w3-container">
                            <a href="services_list.php"><i class="material-icons w3-margin">arrow_back</i></a>
                        </div>
                        <div class="w3-half w3-container">
                            <!--multipart/form-data pass image dlm upload php -->
                            <h2>Add a Service</h2>
                            <form action="services_add_process.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                                <div>
                                    <label for="servicename" class="form-label">Service Name</label>
                                    <input id="servicename" class="form-control" type="text" name="service_name" required>
                                    <div class="invalid-feedback">
                                        Must Fill.
                                    </div><br>
                                </div>    
                                <div>
                                    <label>Photo Upload</label><br>
                                    <input class="w3-input w3-border w3-round" type="file" name="serviceimg"><br>
                                </div>

                                <div><label for="description" class="form-label">Service Description (max 50 words)</label>
                                <textarea id="description" class="form-control" rows="8" data-max-words="50" name="des" data-announce="true" required></textarea>
                                <div class="invalid-feedback">
                                    Must Fill.
                                </div><br></div>
                                
                                <div><label for="range" class="form-label">Price Range (RM)</label>
                                <input id="range" class="form-control" type="text" name="price_range" required>
                                <div class="invalid-feedback">
                                    Must Fill.
                                </div><br></div>
                                
                                <div><label for="deposit" class="form-label">Deposit (RM)</label>
                                <input id="deposit" class="form-control" type="text" name="deposit" required>
                                <div class="invalid-feedback">
                                    Must Fill.
                                </div><br></div>
                                

                                <!--Button segment-->
                                <div class="w3-right">
                                    <button class="w3-btn w3-round-large w3-<?php echo $customize['colour']; ?>" type="submit" name="add">
                                        <i class="material-icons w3-large">add</i> Add</button>
                                    <button class="w3-btn w3-round-large w3-border w3-border-<?php echo $customize['colour']; ?>" type="reset">Reset</button>
                                </div>

                            </form>
                        </div>
                        <div class="w3-quarter w3-container">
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
?>  
<script>
    // Get all textareas that have a word limit
    document.querySelectorAll('textarea[data-max-words]').forEach(textarea => {
        // Remember the word limit for the current textarea
        let maxWords = parseInt(textarea.getAttribute('data-max-words') || 0);

        // Add an event listener to test for input changes
        textarea.addEventListener('input', e => {
            let target = e.currentTarget;

            // Get the current text and split it by spaces to get word count
            let words = target.value.trim().split(/\s+/).filter(word => word.length > 0).length;

            // If the word count exceeds the limit, stop further input
            if (words > maxWords) {
                target.value = target.value.split(/\s+/).slice(0, maxWords).join(" ");
                alert('Word Limit Reached');
            }
        });
    });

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
