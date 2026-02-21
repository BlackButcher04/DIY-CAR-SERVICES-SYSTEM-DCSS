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
    <title>Admin Login</title>
    <link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" integrity="sha384-0pUGZvbkm6XF6gxjEnlmuGrJXVbNuzT9qBBavbLwCsOGabYfZo0T0to5eqruptLy" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.2/css/bulma.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&family=Raleway:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <style>
        body, h1, h2, h3, h4, h5, h6 {
            font-family: "Mulish", sans-serif;
        }
        .hero {
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
            min-height: auto;
        }
        .card {
            width: 100%;
            padding: 2rem;
            max-width: 900px;
        }
        .img-container {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .img-container img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
    </style>
</head>

<body class="w3-<?php echo $customize['colour']; ?>">

    <section class="hero is-fullheight" data-aos="fade-down" data-aos-duration="700" data-aos-easing="ease-in-out-sine">
        <div class="w3-half">
            <div class="w3-container w3-white w3-round-large w3-card w3-padding">
                <div class="w3-row">
                    <!-- Logo Section -->
                    <div class="w3-half">
                        <div class="w3-container">
                            <div class="w3-display-container img-container" style="height:300px;">
                                <img src="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" class="centered-img" alt="Logo">
                            </div>
                        </div>
                    </div>

                    <!-- Form Section -->
                    <div class="w3-half" data-aos="fade-down" data-aos-duration="900" data-aos-easing="ease-in-out-sine">
                        <form action="send-otp-admin-auth.php" method="post" class="needs-validation card" novalidate>
                            <section class="section">
                                <h2 class="title">Login as Admin</h2>
                                <marquee class="subtitle">Authorized User Access Only! Keep your information private and confidential.</marquee>
                            </section>

                            <!-- Email Input Field -->
                            <div class="field">
                                <div class="control has-icons-left">
                                    <input class="input" type="email" name="email" placeholder="Email" required>
                                    <span class="icon is-left">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                        Please provide a valid email.
                                    </div>
                                </div>
                            </div>

                            <!-- Password Input Field -->
                            <div class="field">
                                <div class="control has-icons-left">
                                    <input class="input" type="password" name="pass" placeholder="Password" required>
                                    <span class="icon is-left">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                        Please provide a valid password.
                                    </div>
                                </div>
                            </div>

                            <!-- Buttons -->
                            <div class="buttons">
                                <a class="button is-ghost" href="forgotpassword-admin.php">Forget Password?</a>
                                <input class="button is-success is-outlined is-fullwidth" type="submit" name="login" value="Login">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

</body>
</html>

<!-- JavaScript for form validation and AOS initialization -->
<script>
    (() => {
        'use strict';

        // Fetch all forms we want to apply custom Bootstrap validation styles to
        const forms = document.querySelectorAll('.needs-validation');

        // Loop over them and prevent submission if validation fails
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                form.classList.add('was-validated');
            }, false);
        });
    })();

    // Initialize AOS library
    AOS.init();
</script>
