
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
    <title>Sign Up</title>
    <link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.2/css/bulma.min.css">
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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
            justify-content: center; /* Horizontally center */
        }

        .img-container img {
            max-width: 100%; /* Ensure the image fits within its container */
            max-height: 100%; /* Ensure the image stays inside the container */
            object-fit: contain; /* Maintain aspect ratio and fit image inside container */
        }
    </style>
</head>
<body class="w3-<?php echo $customize['colour']; ?>">
    <section class="hero is-fullheight" data-aos="fade-down" data-aos-duration="800" data-aos-easing="ease-in-out-sine">
            <div class="w3-half">
                <div class="w3-margin w3-container w3-white w3-round-large w3-card w3-padding">
                    <div class="w3-row">
                        <div class="w3-half">
                            <div class="w3-container w3-center w3-margin">
                                <img src="<?= htmlspecialchars(substr($customize['logo'],3)); ?>" width="180" height="100">
                            </div>
                        </div>
                        <div class="w3-half">
                            <br>
                            <h3 class="w3-margin-left w3-margin-bottom">Welcome New User! <br>Sign Up Here.</h3>
                        </div>
                    </div>

                        <form action="signup_process.php" method="post" class="needs-validation card" novalidate data-aos="fade-down" data-aos-duration="1000" data-aos-easing="ease-in-out-sine">
                            
                            <div class="field">
                                <p class="control has-icons-left has-icons-right">
                                    <input class="input form-control" type="text" name="firstName" placeholder="First Name" required>
                                    <span class="icon is-small is-left">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                        Don't leave blank.
                                    </div>

                                </p>
                            </div>
                            <div class="field">
                                <p class="control has-icons-left has-icons-right">
                                    <input class="input form-control" type="text" name="lastName" placeholder="Last Name" required>
                                    <span class="icon is-small is-left">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                        Don't leave blank.
                                    </div>

                                </p>
                            </div>
                            <div class="field">
                                <p class="control has-icons-left has-icons-right">
                                    <input class="input form-control" type="email" name="email" placeholder="Email" required>
                                    <span class="icon is-small is-left">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                Please provide a valid email.
                            </div>
                                </p>
                            </div>
                            <div class="field">
                                <p class="control has-icons-left has-icons-right">
                                    <input class="input form-control" type="text" name="phone" placeholder="Phone" required>
                                    <span class="icon is-small is-left">
                                        <i class="fas fa-phone"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                Please provide a valid phone number.
                            </div>
                                </p>
                            </div>
                            <div class="field">
                                <p class="control has-icons-left has-icons-right">
                                    <input class="input form-control" type="password" id="pwd" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" name="pass" placeholder="Password" required>
                                    <span class="icon is-small is-left">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                        Invalid password.
                                    </div>
                                    <!--Message-->
                                    <div class="w3-container w3-padding w3-animate-top" id="message" style="display:none;">
                                        <p id="letter" class="invalid"> Lowercase letter.</p>
                                        <p id="capital" class="invalid"> Capital(uppercase) letter.</p>
                                        <p id="number" class="invalid"> Numeric number (0-9).</p>
                                        <p id="length" class="invalid"> Minimum 8 characters.</p>
                                    </div>
                                </p>
                            </div>
                            <div class="field">
                                <p class="control has-icons-left has-icons-right">
                                    <input class="input form-control" type="password" name="cfpass" placeholder="Confirm Password" id="invalidCheck" required>
                                    <span class="icon is-small is-left">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <div class="invalid-feedback">
                                        Password doesn't match.
                                    </div>
                                </p>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="" id="invalidCheck" required>
                                <label class="form-check-label has-text-left" for="invalidCheck">
                                    Agree to <a class="w3-text-indigo" href="http://">Terms & Condition</a>.
                                </label>
                                <div class="invalid-feedback">
                                    You must agree before submitting.
                                </div>
                            </div>
                            <div class="w3-center w3-margin">
                                <input class="button is-link is-outlined is-fullwidth" type="submit" name="signup" value="Sign Up"> <br>
                                <input class="button is-danger is-outlined is-fullwidth" type="reset" value="Reset"><br><br>
                                Already have an account? <a class="w3-text-indigo" href="login.php">Let's Start</a>
                            </div>
                        </form>
                    </div>
        </div>
    </section>
    </body>
</html>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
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

    //declare variable
    let myInput = document.getElementById("pwd");
    let letter = document.getElementById("letter");
    let capital = document.getElementById("capital")
    let number = document.getElementById("number")
    let length = document.getElementById("length")
    
    // when the user clicks on the password feild, show the message box
    myInput.onfocus=function(){
        document.getElementById("message").style.display = "block";
    }

    // when the user clicks outside the password field, hide the message box
    myInput.onblur = function(){
        document.getElementById("message").style.display = "none";
    }

    // when the user starts to type somethings inside the password field
    myInput.onkeyup = function(){
        // validate lowercase letter
        let lowerCaseLetters = /[a-z]/g;
        if(myInput.value.match(lowerCaseLetters)){
            letter.classList.remove("invalid")
            letter.classList.add("valid")
        }else{
            letter.classList.remove("valid")
            letter.classList.add("invalid")
        }
        
        //validate capital letters
        let upperCaseLetters = /[A-Z]/g;
        if(myInput.value.match(upperCaseLetters)){
            capital.classList.remove("invalid")
            capital.classList.add("valid")
        }else{
            capital.classList.remove("valid")
            capital.classList.add("invalid")
        }

        //validate capital letters
        let numbers = /[0-9]/g;
        if(myInput.value.match(numbers)){
            number.classList.remove("invalid")
            number.classList.add("valid")
        }else{
            number.classList.remove("valid")
            number.classList.add("invalid")
        }
        
        //validate capital letters
        if(myInput.value.length>=8){
            length.classList.remove("invalid")
            length.classList.add("valid")
        }else{
            length.classList.remove("valid")
            length.classList.add("invalid")
        }
    }
    AOS.init();
</script>

<style>
    /*add green text color and checkmark when the requirement are correct*/
    .valid {
        color: green;

    }

    /*add red text color and x when the requirement are incorrect*/
    .invalid {
        color: red;
        
    }

    .valid:before {
        position: relative;
        /*left: -35px;*/
        content: "\2713";
    }

    .invalid:before {
        position: relative;
        /*left: -35px;*/
        content: "\2716";
    }
</style>

