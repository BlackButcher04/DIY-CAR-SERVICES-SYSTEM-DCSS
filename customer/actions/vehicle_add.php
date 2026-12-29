<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../vehicle_add.php"); // POST + CSRF, or redirect back

    # menyemak kewujudan data POST
    if(isset($_POST['add']))
    {
        # grab dataPOST
        $platenum  =  mysqli_real_escape_string($conn,$_POST['platenum']);
        $brand     =  mysqli_real_escape_string($conn,$_POST['brand']);
        $model     =  mysqli_real_escape_string($conn,$_POST['model']);
        $year      =  mysqli_real_escape_string($conn,$_POST['year']);
        $mileage   =  mysqli_real_escape_string($conn,$_POST['mileage']);
        $colour    =  mysqli_real_escape_string($conn,$_POST['colour']);
        $customerID =  $_SESSION['customerID'];
        $image      =  $_FILES['vehicleimg'];

        // Validated, whitelisted and randomly named — see app/security.php.
        $stored_image = dcss_save_upload($image);
        $query = "INSERT INTO Vehicle (plate_number, brand, model, mac_year, mileage, colour, image, customerID) values (?,?,?,?,?,?,?,?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssssssss", $platenum, $brand, $model, $year, $mileage, $colour, $stored_image, $customerID);

            if (mysqli_stmt_execute($stmt)) {
                require_once __DIR__ . '/../../app/audit.php';
                dcss_audit_session($conn, 'create', 'vehicle', mysqli_insert_id($conn));
                # Vehicle add successful
                $_SESSION['message_ok'] = "Vehicle add Successfully.";
                echo "<script>
                        window.location.href = '../vehicle_list.php';
                    </script>";
            } else {
                # Vehicle add unsuccessful
                $_SESSION['message_error'] = "Vehicle add Unsuccessfully.";
                error_log("vehicle_add: " . mysqli_error($conn));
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
