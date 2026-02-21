<?php
    include('header_admin.php');
    $id = $_GET['id'];

    $service_sql = "SELECT* FROM services
                    where servicesID = '$id'";

    $service_execute = mysqli_query($conn, $service_sql);

    $service = mysqli_fetch_array($service_execute);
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
                            <h2>Update service</h2>
                            <form action="services_update_process.php" method="POST" enctype="multipart/form-data">
                                <!--You may start edit form here-->
                                <input type="hidden" name="id" value="<?php echo $service['servicesID']; ?>" >

                                <label>Service Name</label>
                                <input class="w3-input w3-border w3-round" type="text" name="service_name" value="<?PHP echo $service['service_name']; ?>" ><br>

                                <label>Photo Upload</label><br>
                                <input class="w3-input w3-border w3-round" type="file" name="service_image"><br>

                                <label>Service Description (max 50 words)</label>
                                <textarea class="w3-input w3-border w3-round" data-max-words="50" data-announce="true" rows="8" name="des"><?PHP echo $service['description']; ?></textarea><br>

                                <label>Price Range</label>
                                <input class="w3-input w3-border w3-round" type="text" name="price_range" value="<?PHP echo $service['price_range']; ?>"><br>

                                <label>Deposit</label>
                                <input class="w3-input w3-border w3-round" type="text" name="deposit" value="<?PHP echo $service['deposit']; ?>"><br>

                                <!--Button segment-->
                                <div class="w3-right">
                                    <button class="w3-btn w3-round-large w3-<?php echo $customize['colour']; ?>" type="submit" name="update">
                                        <i class="material-icons w3-large">update</i> update</button>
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
</script>