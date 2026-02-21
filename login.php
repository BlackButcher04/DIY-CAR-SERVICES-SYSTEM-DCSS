<!--Basic Login Page for customer-->
<?php
    //access file connection
    include('connection.php');

    #Retrieve data of design set by garage from database
    $customize_sql = "SELECT * FROM customize";
    $customize_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($customize_execute);


    //close data base
    mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.2/css/bulma.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&family=Raleway:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <!-- Custom Styles -->
    <style>
        body, h1, h2, h3, h4, h5, h6 {
            font-family: "Mulish", sans-serif;
        } 
        .hero{
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
            min-height: auto;
        }
        .card{
            width: 100%;
            padding: 2rem;
            max-width: 900px;
            text-align: center;
        }
        .img-container {
            display: flex;
            justify-content: center; /* Horizontally center */
            align-items: center;     /* Vertically center */
        }

        .img-container img {
            max-width: 100%; /* Ensure the image fits within its container */
            max-height: 100%; /* Ensure the image stays inside the container */
            object-fit: contain; /* Maintain aspect ratio and fit image inside container */
        }
    </style>
</head>

<body class="w3-<?php echo htmlspecialchars($customize['colour']); ?>">
    <!-- Main Login Section -->
    <section class="hero is-fullheight" data-aos="fade-up" data-aos-duration="900" data-aos-easing="ease-in-out-sine">
        <!-- White card containing the logo and form -->
        <div class="w3-margin w3-container w3-white w3-round-large w3-card w3-padding">
            <div class="w3-row">
                <!-- Logo Section -->
                <div class="w3-half">
                    <div class="w3-container">
                        <div class="w3-display-container img-container" style="height:400px;">
                            <img  src="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" class="centered-img" alt="Logo">
                        </div>
                    </div>
                </div>

                <!-- Login Form Section -->
                <div class="w3-half" data-aos="fade-up" data-aos-duration="900" data-aos-easing="ease-in-out-sine">
                    <form action="login_process.php" method="post" class="card">
                        <section class="section">
                            <h1 class="title">Login</h1>
                            <h2 class="subtitle">Login to your account to continue.</h2>
                        </section>

                        <!-- Email Field -->
                        <div class="field" data-aos="fade-up" data-aos-duration="900" data-aos-easing="ease-in-out-sine">
                            <div class="control has-icons-left">
                                <input class="input" type="email" placeholder="Email" name="email" required/>
                                <span class="icon is-left">
                                    <i class="fas fa-envelope"></i>
                                </span>
                            </div>
                        </div>

                        <!-- Password Field -->
                        <div class="field" data-aos="fade-up" data-aos-duration="900" data-aos-easing="ease-in-out-sine">
                            <div class="control has-icons-left">
                                <input class="input" type="password" placeholder="Password" name="pass" required />
                                <span class="icon is-left">
                                    <i class="fas fa-lock"></i>
                                </span>
                            </div>
                        </div>

                        <!-- Login and Forgot Password Buttons -->
                        <div class="buttons" data-aos="fade-up" data-aos-duration="900" data-aos-easing="ease-in-out-sine">
                            <a class="button is-ghost" href="forgotpassword.php">Forgot Password?</a>
                            <input type="submit" name="login" class="button is-success is-outlined is-fullwidth" value="Login">
                        </div>
                        
                        <!-- Sign Up and Admin Login Links -->
                        Don't have an account? <br>
                        <a class="button is-ghost" href="signup.php">Sign Up</a><br><br>
                        <a class="button is-link is-outlined" href="login-admin.php">Login as Admin</a>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- JavaScript for SweetAlert -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>
    <script>
        AOS.init();
    </script>
</body>
</html>
