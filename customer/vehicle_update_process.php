<?php
    session_start();
    include("../connection.php");


    # rejected unless a customer is signed in and the vehicle belongs to them
    if (empty($_SESSION['customerID'])) {
        die("<script>alert('Invalid Access');window.location.href = '../logout.php';</script>");
    }

    # menyemak kewujudan data POST
    if($_SERVER["REQUEST_METHOD"] == "POST")
    {
        # grab dataPOST
        $id           =  (int) $_POST['id'];
        $user         =  (int) $_SESSION['customerID']; // never trust a posted owner ID
        $plate_number =  mysqli_real_escape_string($conn,$_POST['plate_number']);
        $brand        =  mysqli_real_escape_string($conn,$_POST['brand']);
        $model        =  mysqli_real_escape_string($conn,$_POST['model']);
        $year         =  mysqli_real_escape_string($conn,$_POST['year']);
        $mileage      =  mysqli_real_escape_string($conn,$_POST['mileage']);
        $colour       =  mysqli_real_escape_string($conn,$_POST['colour']);

        $image = $_FILES['vehicleimg'];

        // Directory to upload the file
        $target_dir = "../images/";
        $target_file_image = '';
        
        # Check if an image is uploaded
        if (!empty($image['name'])) {
            $target_file_image = $target_dir . basename($image["name"]);
            
            # Move the uploaded file to the target directory
            if (move_uploaded_file($image['tmp_name'], $target_file_image)) {
                # File successfully uploaded
            } else {
                echo "<script>alert('Sorry, there was an error uploading the file.');</script>";
            }
        }

        # sql for update
        $data_update="UPDATE car 
                        SET plate_number = '$plate_number',
                            brand        = '$brand',
                            model        = '$model',
                            mac_year     = '$year',
                            mileage      = '$mileage',
                            colour       = '$colour',
                            image        = IF('$target_file_image' = '', image, '$target_file_image')
                        WHERE carID = '$id' and customerID = '$user'";

            
        # verify the sql execution
        if(mysqli_query($conn,$data_update))
        {
            # data update successful
            $_SESSION['message_ok'] = "Vehicle update Successfully.";
            echo "<script>
                    window.location.href = 'vehicle_list.php';
                </script>";
        }
        else
        {
            # data update unsuccesful
            $_SESSION['message_error'] = "Vehicle update Unsuccessfully.";
            echo "Error: " . mysqli_error($conn);
            echo "<script>
                    window.history.back();
                </script>";
        }
    } else {
        echo "
            <script>
                alert('Invalid Access.');
                window.location.href='../logout.php';
            </script>
            ";
    }
    mysqli_close($conn);
?>