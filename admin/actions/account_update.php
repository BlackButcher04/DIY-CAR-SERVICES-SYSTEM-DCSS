<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    include("../../app/connection.php");

  dcss_require_post("../account_settings.php"); // POST + CSRF, or redirect back
    
    # menyemak kewujudan data POST
    if(isset($_POST['update']) && $_SERVER["REQUEST_METHOD"] == "POST")
    {
        # grab dataPOST
        $id      =  mysqli_real_escape_string($conn,$_SESSION['adminID']);
        $fname   =  mysqli_real_escape_string($conn,$_POST['fname']);
        $lname   =  mysqli_real_escape_string($conn,$_POST['lname']);
        $email   =  mysqli_real_escape_string($conn,$_POST['email']);
        $phone   =  mysqli_real_escape_string($conn,$_POST['phone']);

        # sql for update
        $update_sql="UPDATE user
                    SET     firstName  = '$fname',
                            lastName  = '$lname',
                            email  = '$email',
                            phoneNo  = '$phone'
                    WHERE   userID  = '$id' AND userType IN ('Admin','Subadmin')";

        # verify the sql execution
        if(mysqli_query($conn,$update_sql))
        {
            # info update successful
            $_SESSION['message_ok'] = "Personal Information update Successfully.";
            require_once __DIR__ . '/../../app/audit.php';
            dcss_audit_session($conn, 'update', 'staff_account', (int)$id);
            echo "<script>
                    window.location.href = '../account_settings.php';
                </script>";
        }
        else
        {
            # info update unsuccesful
            $_SESSION['message_error'] = "Personal Information update Unuccessfully.";
            error_log("account_update: " . mysqli_error($conn));
            die("<script>alert('Could not save your details. Please try again.');window.history.back();</script>");
            echo "<script>
                    window.location.href = '../account_settings.php';
                </script>";
        }
    }
    mysqli_close($conn);
?>
