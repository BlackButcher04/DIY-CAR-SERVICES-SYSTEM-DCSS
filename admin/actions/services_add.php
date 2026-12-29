<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../services_add.php"); // POST + CSRF, or redirect back

    # menyemak kewujudan data POST
    if(isset($_POST['add']))
    {
        # grab dataPOST
        $service_name  =  mysqli_real_escape_string($conn,$_POST['service_name']);
        $des           =  mysqli_real_escape_string($conn,$_POST['des']);
        $price_range   =  mysqli_real_escape_string($conn,$_POST['price_range']);
        $deposit       =  mysqli_real_escape_string($conn,$_POST['deposit']);

        $image = $_FILES['serviceimg'];

        # check the blank
        if(empty($service_name) or empty($des) or empty($price_range) or empty($deposit))
        {
            
            die("<script>alert('Please fill the blank');
            window.history.back();</script>");
            
        }

        // Validated, whitelisted and randomly named — see app/security.php.
        $stored_image = dcss_save_upload($image);

        $query = "INSERT INTO services (service_name,image,description,price_range,deposit) values (?,?,?,?,?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssss", $service_name, $stored_image, $des, $price_range, $deposit);

        if (mysqli_stmt_execute($stmt)) {
            require_once __DIR__ . '/../../app/audit.php';
            dcss_audit_session($conn, 'create', 'service', mysqli_insert_id($conn));
            # Service add successful
            $_SESSION['message_ok'] = "Service add Successfully.";
            echo "<script>
                    window.location.href = '../services_list.php';
                </script>";
        } else {
            error_log("services_add: " . mysqli_error($conn));
            $_SESSION['message_error'] = "Service add Unsuccessfully.";
            echo "<script>
                window.history.back();
            </script>";
        }

    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    mysqli_close($conn);
?>
