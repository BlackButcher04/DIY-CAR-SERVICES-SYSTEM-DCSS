<?php
    # memulakan fungsi session_start bagi membolehkan pembolehubah super global
    # session digunakan 
    session_start();
    if(empty($_SESSION))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }


    include("../connection.php");

    # Retrieve data of design set by garage from database
    $customize_sql = "SELECT * FROM customize";
    $customize_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($customize_execute);

    # Retrieve data of customer
    $customerID = $_SESSION['customerID'];
    $customer_sql = "SELECT * FROM customer WHERE customerID = $customerID";
    $customer_execute = mysqli_query($conn, $customer_sql);
    $users = mysqli_fetch_array($customer_execute);
    
?>
<!DOCTYPE html>
<html>
    <link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
    <title>Welcome to <?php echo $customize['webtitle']; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?= htmlspecialchars($customize['logo']); ?>">
    
    <!--bootstrap-->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" integrity="sha384-0pUGZvbkm6XF6gxjEnlmuGrJXVbNuzT9qBBavbLwCsOGabYfZo0T0to5eqruptLy" crossorigin="anonymous"></script>
    
    <!--w3.css-->
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">

    <!--GoogleMeterialIcon-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">

    <!--GoogleFont-->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&family=Raleway:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <!--JavaScript-->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">

    <!--DataTable-->
    <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css">

    <!--Sweet Alert-->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Flatpickr CSS (Airbnb theme) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <!-- Flatpickr JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <style>
        body, h1, h2, h3, h4, h5, h6  {
            font-family: "Mulish", sans-serif;
        }
        .material-icons {vertical-align:-14%}

        .mySlides {display:none;}

        /*///////////////////////////////////////////////*/ 

        /* Service Card Container */
        .service-card {
            position: relative;
            display: inline-block;
            width: 250px; /* Set a fixed width for consistency */
            margin: 10px;
            border: 2px solid #ddd; /* Light border for the card */
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Light shadow */
            cursor: pointer;
            background-color: #f7f7f7; /* Light background color */
        }

        /* Image inside the service card */
        .service-card img {
            width: 100%;
            height: 200px;
            transition: filter 0.3s ease;
            filter: brightness(100%); /* Initial darkening of the image */
        }


        /* Radio button styling */
        .service-card input[type="radio"] {
            position: absolute;
            opacity: 0; /* Hide radio button */
            cursor: pointer;
        }

        /* Change background color of the entire service-card label when the radio button is checked */
        .service-card input[type="radio"]:checked:before {
            background-color: #3498db; /* Set the desired background color */
            color: white; /* Optional: change text color for contrast */
            border-color: #3498db; /* Change border color when selected */
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.2); /* Stronger shadow on select */
            transform: translateY(-5px); /* Slight lift on select */
        }

        /* Ensure the image inside the card is affected as well */
        .service-card input[type="radio"]:checked + div img {
            filter: brightness(20%); /* Remove darkening effect */
        }

        /* Highlight the entire service-card when selected */
        .service-card input[type="radio"]:checked + label {
            background-color: #3498db !important; /* Background color change on selection */
            color: white;
        }



        /*///////////////////////////////////////////////*/ 

        /* Center the loader */
        #loader {
            position: absolute;
            left: 50%;
            top: 50%;
            z-index: 1;
            width: 120px;
            height: 120px;
            margin: -76px 0 0 -76px;
            border: 16px solid #f3f3f3;
            border-radius: 50%;
            border-top: 16px solid #3498db;
            -webkit-animation: spin 2s linear infinite;
            animation: spin 2s linear infinite;
        }

        @-webkit-keyframes spin {
        0% { -webkit-transform: rotate(0deg); }
        100% { -webkit-transform: rotate(360deg); }
        }

        @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
        }

        /* Add animation to "page content" */
        .animate-bottom {
            position: relative;
            -webkit-animation-name: animatebottom;
            -webkit-animation-duration: 1s;
            animation-name: animatebottom;
            animation-duration: 1s;
        }

        @-webkit-keyframes animatebottom {
            from { bottom:-100px; opacity:0 } 
            to { bottom:0px; opacity:1 }
        }

        @keyframes animatebottom { 
            from{ bottom:-100px; opacity:0 } 
            to{ bottom:0; opacity:1 }
        }

        #side {
            display: none;
        }

        /* Sidebar for smaller screens */
        @media (max-width: 768px) {
            #side {
                display: none;
                position: fixed;
                width: 100%;
                height: 100%;
                z-index: 1000;
                overflow-y: auto;
            }

            .w3-main {
                margin-left: 0 !important;
            }
        }

        /* Sidebar for larger screens */
        @media (min-width: 769px) {
            #side {
                display: block;
                position: fixed;
                width: 15%;
                height: 100%;
            }

            .w3-main {
                margin-left: 15%;
            }
        }

        /*///////////////////////////////////////////////*/ 
        table.dataTable thead th {
            margin-top: 10px;
        }
        .dataTables_wrapper .dataTables_length {
            float: left;
            margin-bottom: 30px;
        }

    </style>

    <script>
        var myVar;

        function myFunction() {
        myVar = setTimeout(showPage, 800);
        }
        /////////////////////////////////////////////////////////////
        
        document.addEventListener("DOMContentLoaded", function () {
            setTimeout(() => {
                document.getElementById("loader").style.display = "none";
                document.getElementById("side").style.display = "block";
                document.getElementById("side2").style.display = "block";
            }, 800);
        });

        //////////////////////////////////////////////////////////////

        $(document).ready(function() {
            $('#studentsTable').DataTable(
                {
                    responsive: true
                }
            ); // Initialize DataTable
        });
        $(document).ready(function() {
            $('#studentsTable2').DataTable(
                {
                    responsive: true
                }
            ); // Initialize DataTable
        });
        //////////////////////////////////////////////////////////////

        function MenuFunc() {
            var x = document.getElementById("dropMenu");
            if (x.className.indexOf("w3-show") == -1) {
                x.className += " w3-show";
                x.previousElementSibling.className += " w3-<?php echo $customize['colour']; ?>";
            } else { 
                x.className = x.className.replace(" w3-show", "");
                x.previousElementSibling.className = 
                x.previousElementSibling.className.replace(" w3-<?php echo $customize['colour']; ?>", "");
            }
        }

        function sideOpen() {
            document.getElementById("side").style.display = "block";
        }

        function sideClose() {
            document.getElementById("side").style.display = "none";
        }
    </script>
    
    <body onload="myFunction()"  style="margin:0;">

        <div id="loader"></div>

        <!-- Sidebar -->
        <div class="w3-sidebar w3-collapse w3-animate-left w3-card w3-<?php echo $customize['colour']; ?> w3-bar-block" id="side" style="width:235px;left:0;">
            <button class="w3-bar-item w3-button w3-large w3-hide-large" onclick="sideClose()">Close &times;</button>
            <div class="w3-bar-item">
                <div class="w3-container w3-center">
                    <img src="<?= htmlspecialchars($customize['logo']); ?>" alt="DCSS" width="50%">
                </div>
            </div>
            <p class="w3-bar-item w3-center"><?php echo $customize['webtitle'];?></p>
            <hr class="w3-margin">
            <a href="home.php" class="w3-bar-item w3-button w3-round"><i class="material-icons w3-large">home</i> Home</a>
            <a href="vehicle_list.php" class="w3-bar-item w3-button w3-round"><i class="material-icons w3-large">directions_car</i> Vehicle List</a>
            <a href="#" class="w3-bar-item w3-button w3-round" onclick="MenuFunc()">
                <i class="material-icons w3-large">checklist</i> Services Booking <i class="material-icons w3-large">arrow_drop_down</i></a>
                <div id="dropMenu" class="w3-hide w3-white w3-card">
                    <a href="current-booking-record.php" class="w3-bar-item w3-button">Up Coming Service</a>
                    <a href="previous-booking-record.php" class="w3-bar-item w3-button">Previous Booking</a>
                </div>
            <hr class="w3-margin">
            <a href="account_settings.php" class="w3-bar-item w3-button w3-round"><i class="material-icons w3-large">settings</i> Account Settings</a>
            <a href="../logout.php" onclick="return confirm('Are you want to logout?')" class="w3-bar-item w3-button w3-round"><i class="material-icons w3-large">logout</i> Log Out</a>
        </div>