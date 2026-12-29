<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../account_settings.php"); // POST + CSRF, or redirect back

    # menyemak kewujudan data POST
    if(isset($_POST['update']) && $_SERVER["REQUEST_METHOD"] == "POST")
    {
        # grab dataPOST
        $id             =  mysqli_real_escape_string($conn,$_SESSION['customerID']);
        $current_pass   =  $_POST['current'];
        $new_pass       =  mysqli_real_escape_string($conn,$_POST['new']);
        $confirm_pass   =  mysqli_real_escape_string($conn,$_POST['confirm']);

        $findpass_sql   =  "SELECT password FROM user WHERE userID = '$id' AND userType = 'Customer'";
        $findpass_query =  mysqli_query($conn,$findpass_sql);
        $findpass       =  mysqli_fetch_array($findpass_query);
        $password       = $findpass['password'];

        if (password_verify($current_pass, $password)){
            if ($new_pass == $confirm_pass) {
                $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
                # sql for update
                $update_sql="UPDATE user
                            SET     password  = '$hashed_password'
                            WHERE   userID  = '$id' AND userType = 'Customer'";

                # verify the sql execution
                if(mysqli_query($conn,$update_sql))
                {
                    # password update successful
                    $_SESSION['message_ok'] = "Your password reset Successfully.";
                    echo "<script>
                            window.location.href = '../account_settings.php';
                        </script>";
                }
                else
                {
                    # password update unsuccesful
                    $_SESSION['message_error'] = "Your password reset Unuccessfully.";
                    error_log("password_reset(customer): " . mysqli_error($conn));
                    die("<script>alert('Could not update the password.');window.location.href='../account_settings.php';</script>");
                    echo "<script>
                            window.location.href = '../account_settings.php';
                        </script>";
                }
            } else {
                # password update unsuccesful
                $_SESSION['message_error'] = "Please confirm the new password.";
                echo "<script>
                        window.location.href = '../account_settings.php';
                    </script>";
            }
        } else {
            # password update unsuccesful
            $_SESSION['message_error'] = "Incorrect current password.";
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
