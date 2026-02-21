<?php
    include('connection.php');
    $sql_query = "SELECT * FROM customize";
    $sql_execute = mysqli_query($conn, $sql_query);
    $customize = mysqli_fetch_array($sql_execute);
    
    $services_sql = "SELECT * FROM services LIMIT 4";
    $execute_services = mysqli_query($conn, $services_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="shortcut icon" href="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" type="image/x-icon">
    <title>DCSS @ <?php echo $customize['webtitle']; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/flowbite@2.5.2/dist/flowbite.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/flowbite@2.5.2/dist/flowbite.min.css"  rel="stylesheet" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&family=Raleway:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <!-- Maps -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <!-- Leaflet Routing Machine JS -->
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    <style>
        body, h1, h2, h3, h4, h5, h6 {
            font-family: "Mulish", sans-serif;
        }
        #map {
            height: 500px;
            width: 100%;
            transition: all 0.3s ease;
            border-radius: 12px; /* Rounded corners for the map */
        }
        .dropdown {
            display: none; /* Initially hidden */
            opacity: 0; /* Start with opacity 0 */
            transform: translateY(-10px); /* Slightly move it up */
            transition: opacity 0.3s ease, transform 0.3s ease; /* Transition for opacity and position */
        }

        .bgimg{
            
            filter: brightness(60%);
        }

        .dropdown.show {
            display: block; /* Show the dropdown */
            opacity: 2; /* Fade in */
            transform: translateY(0); /* Move to original position */
        }
        /* Add smooth scrolling to the page */
        html {
            scroll-behavior: smooth;
        }

        /* Add transition to all animated elements */
        [data-aos] {
            transition-timing-function: ease-in-out;
        }
        #loading-spinner {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.3s ease-out;
        }

        #loading-spinner.hidden {
            opacity: 0;
            pointer-events: none;
        }

        body {
            overflow: hidden; /* Prevent scrolling while loading */
        }

        body.loaded {
            overflow: auto; /* Re-enable scrolling after loading */
        }

    </style>
    <!-- JavaScript to handle map interaction -->
    <script>
        window.onload = function() {
            var latitude = "<?php echo $customize['latitude']; ?>";
            var longitude = "<?php echo $customize['longitude']; ?>";
            if (latitude && longitude) {
                var lat = parseFloat(latitude);
                var lon = parseFloat(longitude);
                // Initialize the map at the selected location
                var map = L.map('map').setView([lat, lon], 13);
                // Load OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                // Add a marker at the garage's location
                var marker = L.marker([lat, lon]).addTo(map)
                    .bindPopup("<?php echo $customize['webtitle']; ?>")
                    .openPopup();
                // "Get Directions" button functionality
                document.getElementById('directionsBtn').addEventListener('click', function() {
                    var directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lon}`;
                    window.open(directionsUrl, '_blank');
                });
            }
        };
    </script>
</head>
<body class="bg-gray-100">

    <div id="loading-spinner" role="status">
        <div class="flex items-center justify-center flex-col">
            <div class="animate-spin inline-block w-10 h-10 border-[3px] border-current border-t-transparent text-purple-600 rounded-full dark:text-purple-500" role="status" aria-label="loading">
                <span class="sr-only">Loading...</span>
            </div>
            <div class="mt-4 text-lg font-semibold text-purple-600 dark:text-purple-500">
                Loading...
            </div>
        </div>
    </div>
    
        <!-- Navbar -->
        <div class="w3-white dark:bg-gray-900 dark:border-gray-700" data-aos="fade-down" data-aos-duration="900"> <!-- Rounded bottom corners -->
            <div class="max-w-screen-xl flex flex-wrap items-center justify-between mx-auto p-3"> <!-- Adjusted padding -->
                <div class="flex items-center space-x-3 rtl:space-x-reverse">
                    <?php if (!empty($customize['logo'])): ?>
                        <img src="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" alt="Logo Image" class=" w-20 rounded-lg"> <!-- Adjusted logo size -->
                    <?php endif; ?>
                    <a href="index.php" class="self-center text-xl md:text-2xl font-semibold whitespace-nowrap "><?= $customize['webtitle']; ?></a> <!-- Adjusted font size -->
                </div>
                <div class="flex md:order-2 ml-auto"> <!-- Added ml-auto to push buttons to the right -->
                    <button id="hamburger" class="md:hidden flex items-center text-gray-500 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                        </svg>
                    </button>
                    <div class="hidden md:flex space-x-4"> <!-- Adjusted space between buttons -->
                        <a href="login.php" class="text-white bg-gradient-to-r from-purple-500 via-purple-600 to-purple-700 hover:bg-gradient-to-br focus:ring-4 focus:outline-none focus:ring-purple-300 dark:focus:ring-purple-800 font-medium rounded-lg text-sm px-5 py-2.5 text-center me-2 mb-2">Log in</a> <!-- Adjusted button padding -->
                        <a href="signup.php" class="text-white bg-gradient-to-r from-purple-500 via-purple-600 to-purple-700 hover:bg-gradient-to-br focus:ring-4 focus:outline-none focus:ring-purple-300 dark:focus:ring-purple-800 font-medium rounded-lg text-sm px-5 py-2.5 text-center me-2 mb-2">Sign Up</a> <!-- Adjusted button padding -->
                        <a href="UserManual.pdf" target="_blank" class="text-white bg-gradient-to-r from-purple-500 via-purple-600 to-purple-700 hover:bg-gradient-to-br focus:ring-4 focus:outline-none focus:ring-purple-300 dark:focus:ring-purple-800 font-medium rounded-lg text-sm px-5 py-2.5 text-center me-2 mb-2">User Manual</a> <!-- Adjusted button padding -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Dropdown Menu -->
        <div id="dropdown" class="dropdown md:hidden">
            <a href="login.php" class="block text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-8 py-2.5 me-2 mb-2 ml-2 mr-2 mt-2 dark:bg-blue-600 dark:hover:bg-blue-700 focus:outline-none dark:focus:ring-blue-900">Log in</a>
            <a href="signup.php" class="block text-white bg-purple-700 hover:bg-purple-800 focus:ring-4 focus:ring-purple-300 font-medium rounded-lg text-sm px-8 py-2.5 mb-2 ml-2 mr-2 dark:bg-purple-600 dark:hover:bg-purple-700 dark:focus:ring-purple-900">Sign Up</a>
        </div>
    
        <!-- Header -->
        <header class="relative" data-aos="fade-up" data-aos-duration="1200">
            <img class="bgimg w-full rounded-t-lg" src="<?= htmlspecialchars(substr($customize['banner'], 3)); ?>" width="1500" height="800"> <!-- Rounded top corners -->
            <div class="absolute inset-0 flex items-center justify-center">
                    <h1 class="text-4xl text-white text-center" data-aos="fade-up" data-aos-duration="900">
                        <mark class="px-2 text-white w3-<?= $customize['colour']; ?> rounded dark:w3-<?= $customize['colour']; ?> p-2 opacity-75 rounded-lg"><b>DCSS</b></mark> <!-- Rounded corners -->
                        <span class="text-2xl font-normal text-white-500 lg:text-4xl opacity-75 dark:text-white-400"><?php echo $customize['webtitle']; ?></span>
                    </h1>
            </div>
        </header>
        
        <!-- Page content -->
        <div class="max-w-7xl mx-auto px-4 py-8">
            <!-- About Section -->
            <div class="max-w p-6 bg-white border border-gray-200 rounded-lg shadow dark:bg-gray-800 dark:border-gray-700" data-aos="fade-up" data-aos-duration="900">
                <h3 class="mb-2 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white border-white">About</h3>
                <p class="mb-3 font-normal text-gray-700 dark:text-gray-400"><?= $customize['description']; ?></p>
            </div>
            <br>
            <!-- Project Section -->
            <div class="text-center" data-aos="fade-up" data-aos-duration="900">
                <h2 class="border-b border-gray-300 pb-2 text-2xl">Services Provided</h2>
                <div class="my-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <?php 
                    while($service = mysqli_fetch_array($execute_services)){
                        $service_id = 'service_' . preg_replace('/[^A-Za-z0-9]/', '_', $service['service_name']);
                        echo "
                            <div class='p-2 max-w-sm bg-white border border-gray-200 rounded-lg shadow dark:bg-gray-800 dark:border-gray-700 service-card' data-aos='fade-up' data-aos-duration='900'> <!-- Added service-card class here -->
                                <div class='mb-2 text-center'>
                                    <img src='".htmlspecialchars(substr($service['image'], 3))."' alt='Service Image' class='w-full h-48 object-cover rounded-lg'> <!-- Rounded corners -->
                                </div>
                                <b class='mb-2 text-2xl font-bold tracking-tight text-gray-900 dark:text-white'>".$service['service_name']."</b><br>
                                <b class='mb-3 font-normal text-gray-700 dark:text-gray-400'>Price Range(RM):</b> <b class='mb-3 font-normal text-gray-700 dark:text-gray-400'>".$service['price_range']."</b><br>
                                <b class='mb-3 font-normal text-gray-700 dark:text-gray-400'>Deposit(RM):</b> <b class='mb-3 font-normal text-gray-700 dark:text-gray-400'>".$service['deposit']."</b><br><br>
                                <button id=\"$service_id\" class=\"relative inline-flex items-center justify-center p-0.5 mb-2 me-2 overflow-hidden text-sm font-medium text-gray-900 rounded-lg group bg-gradient-to-br from-purple-600 to-blue-500 group-hover:from-purple-600 group-hover:to-blue-500 hover:text-white dark:text-white focus:ring-4 focus:outline-none focus:ring-blue-300 dark:focus:ring-blue-800\" 
                                data-title='".htmlspecialchars($service['service_name'])."' 
                                data-description='".htmlspecialchars($service['description'])."'><span class='relative px-5 py-2.5 transition-all ease-in duration-75 bg-white dark:bg-gray-900 rounded-md group-hover:bg-opacity-0'>Learn More</span></button> <!-- Rounded corners -->
                            </div>";
                    };
                    ?>
                </div>

            </div>
            <!-- Modal -->
            <div id="id01" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 hidden">
                <div class="block max-w-sm p-6 bg-white border border-gray-200 rounded-lg shadow hover:bg-gray-100 dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700 relative">
                    <span onclick="document.getElementById('id01').style.display='none'" class="absolute top-2 right-2 cursor-pointer text-2xl hover:-translate-y-1 hover:scale-110 duration-300">&times;</span>
                    <h3 id="modal-service-name" class="mb-2 text-2xl font-bold tracking-tight text-gray-900 dark:text-white"></h3>
                    <p id="modal-description" class="font-normal text-gray-700 dark:text-gray-400"></p>
                    <br>
                </div>
            </div>
            <!-- Contact Us -->
            <div class="py-8" data-aos="fade-up" data-aos-duration="900">
                <h3 class="my-4 border-b border-gray-300 pb-2 text-2xl">Connect with us</h3>
                <p>Let's get in touch and talk about your next services.</p>
                <form action="feedback.php" method="POST" class="max-w p-6 bg-white border border-gray-200 rounded-lg shadow dark:bg-gray-800 dark:border-gray-700">
                    <input class="bg-gray-50 border mb-2 border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" type="text" placeholder="Name" required name="name"> <!-- Rounded corners -->
                    <input class="bg-gray-50 border mb-2 border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" type="email" placeholder="Email" required name="email"> <!-- Rounded corners -->
                    <input class="bg-gray-50 border mb-2 border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" type="text" placeholder="Subject" required name="subject"> <!-- Rounded corners -->
                    <textarea class="bg-gray-50 border mb-2 border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder="Comment" required name="comment"></textarea> <!-- Rounded corners -->
                    <button class="relative inline-flex items-center justify-center p-0.5 me-2 overflow-hidden text-sm font-medium text-gray-900 rounded-lg group bg-gradient-to-br from-green-400 to-blue-600 group-hover:from-green-400 group-hover:to-blue-600 hover:text-white dark:text-white focus:ring-4 focus:outline-none focus:ring-green-200 dark:focus:ring-green-800" type="submit" name="send">
                        <i class="fas fa-paper-plane"></i> <span class="relative px-5 py-2.5 transition-all ease-in duration-75 bg-white dark:bg-gray-900 rounded-md group-hover:bg-opacity-0">SEND MESSAGE</span>
                    </button> <!-- Rounded corners -->
                </form>
            </div>
            <!-- Image of location/map -->
            <div class="py-8" data-aos="fade-up" data-aos-duration="900">
                <h3 class="border-b border-gray-300 pb-2 text-2xl my-4">Our Location</h3>
                <div class="max-w bg-white border border-gray-200 rounded-lg shadow dark:bg-gray-800 dark:border-gray-700 p-6"> <!-- Combined card style -->
                    <div class="flex flex-col md:flex-row md:space-x-4"> <!-- Flex container for layout -->
                        <!-- Map Section -->
                        <div class="md:w-1/2 mb-4 md:mb-0"> <!-- Added margin bottom for spacing on small screens -->
                            <div id="map" class="z-10 rounded-lg shadow-md h-64"> <!-- Ensure the map has a height -->
                                <!-- Map will be initialized here -->
                            </div>
                        </div>
                        <!-- Contact Info Section -->
                        <div class="md:w-1/2" data-aos="fade-up" data-aos-duration="900" >
                            <div class="flex flex-col items-start space-y-4"> <!-- Adjusted to flex vertically for better layout -->
                                <?php if (!empty($customize['logo'])): ?>
                                    <img src="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" alt="Logo Image" class="w-24 rounded-lg"> <!-- Rounded corners -->
                                <?php endif; ?>
                                <!-- Text Information -->
                                <p class="mb-2 text-2xl font-bold tracking-tight text-gray-900 dark:text-white"><?php echo $customize['webtitle']; ?></p>
                                <p class="mb-3 font-normal text-xl text-gray-700 dark:text-gray-400">Location: <a class="text-indigo-600 cursor-pointer transition duration-300 hover:text-indigo-400" id="directionsBtn"><?php echo $customize['garage_location']; ?></a></p>
                                <p class="mb-3 font-normal text-xl text-gray-700 dark:text-gray-400">Email: <a href="mailto:<?php echo $customize['garage_email']; ?>" class="text-indigo-600 transition duration-300 hover:text-indigo-400"><?php echo $customize['garage_email']; ?></a></p>
                                <p class="mb-3 font-normal text-xl text-gray-700 dark:text-gray-400">Phone: <a href="tel:<?php echo $customize['garage_phone']; ?>" class="text-indigo-600 transition duration-300 hover:text-indigo-400"><?php echo $customize['garage_phone']; ?></a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            
        </div>     
        <!-- Footer -->
        <footer class="w3-<?= $customize['colour']; ?> rounded-lg mt-2 dark:bg-gray-800" data-aos="fade-up" data-aos-duration="900"> <!-- Ensure full width -->
            <div class="mx-auto w-full max-w-screen-xl p-4 py-6 lg:py-8">   
                <div class="md:flex md:justify-between ">
                    <div class="mb-6 md:mb-0 flex items-center" >
                        <?php if (!empty($customize['logo'])): ?>
                            <img src="<?= htmlspecialchars(substr($customize['logo'], 3)); ?>" alt="Logo Image" class="w-24 rounded-lg"> <!-- Rounded corners -->
                        <?php endif; ?>
                        <div>
                            <span class="self-center ml-2 text-xl font-semibold whitespace-nowrap dark:text-white"><?php echo $customize['webtitle']; ?></span>
                            <p class="p-2">Thanks for choosing our service!</p>
                        </div>
                            
                    </div>
                </div>
                <hr class="my-6 border-gray-200 sm:mx-auto dark:border-white-700 lg:my-8" />
                <p class="block text-sm text-white-500 sm:text-center dark:text-white-400">Powered by DCSS - DIY Car Services System. All Rights Reserved.</p>

            </div>
        </footer>
</body>
</html>
<?php 
mysqli_close($conn);
?>
<script>

     // Function to hide spinner and show content
     function hideSpinner() {
            const spinner = document.getElementById('loading-spinner');
            const body = document.body;
            
            // Add hidden class to fade out spinner
            spinner.classList.add('hidden');
            // Add loaded class to body to enable scrolling
            body.classList.add('loaded');
            
            // Remove spinner from DOM after fade out
            setTimeout(() => {
                spinner.style.display = 'none';
            }, 300);
        }

        // Show spinner when page starts loading
        document.onreadystatechange = function() {
            if (document.readyState !== 'complete') {
                document.querySelector('#loading-spinner').style.display = 'flex';
                document.body.classList.remove('loaded');
            }
        };

        // Hide spinner when page and resources are fully loaded
        window.addEventListener('load', function() {
            hideSpinner();
        });

        // Add error handling to hide spinner if loading takes too long
        setTimeout(hideSpinner, 10000); // 10 second timeout

    // Initialize AOS with custom settings
    AOS.init({
        duration: 1000,            // Animation duration in milliseconds
        easing: 'ease-in-out',    // Animation timing function
        once: false,              // Whether animation should happen only once
        mirror: true,             // Whether elements should animate out while scrolling past them
        anchorPlacement: 'top-bottom' // Defines which position of the element regarding to window should trigger the animation
    });

    // Track scroll direction
    let lastScrollTop = 0;

    window.addEventListener('scroll', function() {
        let currentScroll = window.pageYOffset || document.documentElement.scrollTop;
        
        // Get all elements with AOS attributes
        const animatedElements = document.querySelectorAll('[data-aos]');
        
        animatedElements.forEach(element => {
            // Check scroll direction
            if (currentScroll > lastScrollTop) {
                // Scrolling DOWN
                element.setAttribute('data-aos', 'fade-up');
            } else {
                // Scrolling UP
                element.setAttribute('data-aos', 'fade-down');
            }
            
            // Refresh AOS to apply new animation
            AOS.refresh();
        });
        
        // Update last scroll position
        lastScrollTop = currentScroll <= 0 ? 0 : currentScroll;
    });

    // Add event listeners for each "Learn More" button
    const buttons = document.querySelectorAll('button[id^="service_"]'); // Match the ID prefix correctly
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            const description  = this.getAttribute('data-description');
            const service_name = this.getAttribute('data-title'); // Get the service name (if you change the HTML structure)
            document.getElementById('modal-service-name').innerText = service_name; // Set service name in modal
            document.getElementById('modal-description').innerText = description; // Update modal content
            document.getElementById('id01').style.display = 'flex'; // Show the modal
            document.getElementById('id01').classList.remove('hidden');
        });
    });

    // JavaScript to toggle the dropdown menu
    const hamburger = document.getElementById('hamburger');
    const dropdown = document.getElementById('dropdown');

    hamburger.addEventListener('click', function() {
        dropdown.classList.toggle('show'); // Add or remove the show class
    });

     AOS.init();
</script>
  