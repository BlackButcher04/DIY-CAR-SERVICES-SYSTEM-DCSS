<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../account_settings.php"); // POST + CSRF, or redirect back

    # menyemak kewujudan data POST
    if(isset($_POST['update']) && $_SERVER["REQUEST_METHOD"] == "POST")
    {
        # grab dataPOST
        $id      =  mysqli_real_escape_string($conn,$_SESSION['customerID']);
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
                    WHERE   userID  = '$id' AND userType = 'Customer'";

        # verify the sql execution
        if(mysqli_query($conn,$update_sql))
        {
            # Service update successful
            $_SESSION['message_ok'] = "Personal Information update Successfully.";
            require_once __DIR__ . '/../../app/audit.php';
            dcss_audit_session($conn, 'update', 'customer', (int)$id);
            echo "<script>
                    window.location.href = '../account_settings.php';
                </script>";
        }
        else
        {
            # Service update unsuccesful
            $_SESSION['message_error'] = "Personal Information update Unuccessfully.";
            error_log("account_update(customer): " . mysqli_error($conn));
            die("<script>alert('Could not save your details. Please try again.');window.history.back();</script>");
            echo "<script>
                    window.location.href = '../account_settings.php';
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
