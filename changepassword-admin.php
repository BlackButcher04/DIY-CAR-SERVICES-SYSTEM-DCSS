<?php
include "connection.php"; // Include your database connection file

#Retrieve data of design set by garage from database
$customize_sql = "SELECT * FROM customize";
$customize_execute = mysqli_query($conn, $customize_sql);
$customize = mysqli_fetch_array($customize_execute);

// Check if the email and OTP are set in the GET request
if (isset($_POST['email']) && isset($_POST['otp'])) {
    $email = $_POST['email'];
    $otp = $_POST['otp'];

    // Check if the OTP is valid
    $stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE email = ? AND otp = ?");
    mysqli_stmt_bind_param($stmt, "ss", $email, $otp);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // If OTP is valid
    if (mysqli_num_rows($result) > 0) {

        $otp = null;

        $stmt2 = mysqli_prepare($conn, "UPDATE customer SET otp = ?  WHERE email = ?");
        mysqli_stmt_bind_param($stmt2, "ss", $otp, $email);

        if (mysqli_stmt_execute($stmt2)) {

        // OTP is valid, show the password change form
?>
       <!DOCTYPE html>
        <html lang="en">
        <head>
        <link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Change Password</title>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.2/css/bulma.min.css">
            <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
            <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
            <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
            <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
            
            <style>
                body, h1, h2, h3, h4, h5, h6 {
                    font-family: "Manrope", sans-serif;
                } 
                .hero{
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    overflow-y: auto;
                    min-height: auto;
                }
                .form-container {
                    width: 100%;
                    max-width: 900px;
                    margin: 0 auto;
                }
                .card{
                    width: 100%;
                    padding: 2rem;
                    max-width: 900px;
                }
                .field {
                    margin-bottom: 1.5rem;
                }
                .input-field {
                    margin-bottom: 1.5rem;
                }
                label {
                    display: block;
                    margin-bottom: 0.5rem;
                    font-weight: 500;
                }
            </style>
        </head>
        <body class="w3-<?php echo $customize['colour']; ?>">
            <section class="hero is-fullheight">
                <div class="form-container">
                    <div class="w3-container w3-white w3-round w3-card w3-padding" data-aos="fade-up">
                        <form id="changePasswordForm" action="updatepassword-admin.php" method="post" class="card">
                            <section class="section" data-aos="fade-up">
                                <h2 class="title">Forgot Password</h2>
                                <p>Change your password here</p>
                            </section>
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                            <div class="field" data-aos="fade-up">
                                <label for="new_password">New Password</label>
                                <input type="password" name="new_password" id="new_password" class="input" required>
                            </div>
                            <div class="input-field" data-aos="fade-up">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="input" required>
                            </div>
                            <div class="buttons" data-aos="fade-up">
                                <input type="submit" class="button is-link is-outlined" value="Change Password">
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Make sure to load AOS.js before initializing -->
            <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
            <script>
                // Initialize AOS
                document.addEventListener('DOMContentLoaded', function() {
                    AOS.init({
                        once: true, // Whether animation should happen only once
                        duration: 900,
                        easing: 'ease-in-out'
                    });
                });
            </script>
        </body>
        </html>
        <?php
        } else {
            die("<script>
                    alert('Error reset OTP.". mysqli_error($conn)."');
                    window.location.href='login.php';
                </script>");
        } 
    } else {
        die("<script>
                alert('Invalid OTP. Please try again.');
                window.history.back()';
            </script>");
    } 
} else {
    die("<script>
            alert('Email and Password are required.');
            window.location.href='login.php';
        </script>");
}


// Close the database connection
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
  