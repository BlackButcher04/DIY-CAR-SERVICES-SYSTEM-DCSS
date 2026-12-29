<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../vehicle_list.php"); // POST + CSRF, or redirect back


    # rejected unless a customer is signed in and the vehicle belongs to them
    if (empty($_SESSION['customerID'])) {
        die("<script>alert('Invalid Access');window.location.href = '../../auth/logout.php';</script>");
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

        // Validated, whitelisted and randomly named — see app/security.php.
        // Returns null when no new image was chosen, which leaves the old one alone.
        $target_file_image = dcss_save_upload($image) ?? '';

        # sql for update
        $data_update="UPDATE Vehicle
                        SET plate_number = '$plate_number',
                            brand        = '$brand',
                            model        = '$model',
                            mac_year     = '$year',
                            mileage      = '$mileage',
                            colour       = '$colour',
                            image        = IF('$target_file_image' = '', image, '$target_file_image')
                        WHERE vehicleID = '$id' and customerID = '$user'";

            
        # verify the sql execution
        if(mysqli_query($conn,$data_update))
        {
            # data update successful
            $_SESSION['message_ok'] = "Vehicle update Successfully.";
            require_once __DIR__ . '/../../app/audit.php';
            dcss_audit_session($conn, 'update', 'vehicle', (int)$id);
            echo "<script>
                    window.location.href = '../vehicle_list.php';
                </script>";
        }
        else
        {
            # data update unsuccesful
            $_SESSION['message_error'] = "Vehicle update Unsuccessfully.";
            error_log("vehicle_update: " . mysqli_error($conn));
            echo "<script>
                    window.history.back();
                </script>";
        }
    } else {
        echo "
            <script>
                alert('Invalid Access.');
                window.location.href='../../auth/logout.php';
            </script>
            ";
    }
    mysqli_close($conn);
?>
