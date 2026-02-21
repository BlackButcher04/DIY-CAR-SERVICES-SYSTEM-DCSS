
<?php
    //access file connection
    include('connection.php');

    #Retrieve data of design set by garage from database
    $customize_sql = "SELECT * FROM customize";
    $customize_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($customize_execute);

    $email = $_GET['email'];
    $pass = $_GET['request'];

    //close data base
    mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Verification</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.2/css/bulma.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- SweetAlert CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@10/dist/sweetalert2.min.css">
    
    <style>
        body, h1, h2, h3, h4, h5, h6 {
            font-family: "Manrope", sans-serif;
        } 
        .hero {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .form-container {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }
        .card {
            width: 100%;
            padding: 2rem;
            max-width: 900px;
        }
        .field {
            margin-bottom: 1.5rem;
        }
        .input-field:hover label {
            color: green;
            transition: color 0.3s ease;
        }
        .input-field input:focus {
            color: green;
            border-color: green;
        }
        .input-field input:focus + label {
            color: green;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .section {
            padding: 1.5rem 0;
        }
    </style>
</head>
<body class="w3-<?php echo $customize['colour']; ?>">
    <section class="hero">
        <div class="form-container">
            <div class="w3-container w3-white w3-round w3-card w3-padding" data-aos="fade-up">
                <form id="otpForm" action="login-admin-process.php" method="post" class="card">
                    <section class="section" data-aos="fade-up">
                        <h2 class="title">Enter OTP</h2>
                        <p>Your OTP sent!</p>
                    </section>
                    <div class="field input-field" data-aos="fade-up">
                        <label for="otp">Enter Your OTP</label>
                        <input type="hidden" name="email" value="<?php echo $email;?>">
                        <input type="hidden" name="pass" value="<?php echo $pass;?>">
                        <input type="text" id="email" name="otp" class="input" required>
                    </div>
                    <div class="buttons" data-aos="fade-up"> 
                        <input type="submit" name="submit" class="button is-primary is-outlined" value="Confirm">
                    </div>
                </form>
            </div>
        </div>
    </section>
    
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>
    
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>
    
    <script>
        // Initialize AOS
        document.addEventListener('DOMContentLoaded', function() {
            AOS.init({
                once: true,
                duration: 900,
                easing: 'ease-in-out'
            });
        });

        
    </script>
    
</body>
</html>