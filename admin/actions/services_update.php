<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../services_list.php"); // POST + CSRF, or redirect back
    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }

    # menyemak kewujudan data POST
    if(isset($_POST['update']) && $_SERVER["REQUEST_METHOD"] == "POST")
    {
        # grab dataPOST
        $id      =  mysqli_real_escape_string($conn,$_POST['id']);
        $sname   =  mysqli_real_escape_string($conn,$_POST['service_name']);
        $des     =  mysqli_real_escape_string($conn,$_POST['des']);
        $price   =  mysqli_real_escape_string($conn,$_POST['price_range']);
        $deposit =  mysqli_real_escape_string($conn,$_POST['deposit']);

        $image = $_FILES['service_image'];

        // Validated, whitelisted and randomly named — see app/security.php.
        // Returns null when no new image was chosen, which leaves the old one alone.
        $target_file_image = dcss_save_upload($image) ?? '';

        $update_sql= "";

        # sql for update
        $update_sql="UPDATE services 
                    SET     service_name  = '$sname',
                            image         = IF('$target_file_image' = '', image, '$target_file_image'),
                            description   = '$des',
                            price_range   = '$price',
                            deposit       = '$deposit'
                    WHERE   servicesID    = '$id'";

        # verify the sql execution
        if(mysqli_query($conn,$update_sql))
        {
            # Service update successful
            $_SESSION['message_ok'] = "Service update Successfully.";
            require_once __DIR__ . '/../../app/audit.php';
            dcss_audit_session($conn, 'update', 'service', (int)$id);
            echo "<script>
                    window.location.href = '../services_list.php';
                </script>";
        }
        else
        {
            # Service update unsuccesful
            $_SESSION['message_error'] = "Service update Unuccessfully.";
            error_log("services_update: " . mysqli_error($conn));
            die("<script>alert('Could not save the service.');window.location.href='../services_list.php';</script>");
            echo "<script>
                    window.location.href = '../services_list.php';
                </script>";
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    mysqli_close($conn);
?>
