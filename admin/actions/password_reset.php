<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../account_settings.php"); // POST + CSRF, or redirect back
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
        $id             =  mysqli_real_escape_string($conn,$_SESSION['adminID']);
        $current_pass   =  $_POST['current'];
        $new_pass       =  mysqli_real_escape_string($conn,$_POST['new']);
        $confirm_pass   =  mysqli_real_escape_string($conn,$_POST['confirm']);

        $findpass_sql   =  "SELECT pass FROM admin WHERE adminID  = '$id'";
        $findpass_query =  mysqli_query($conn,$findpass_sql);
        $findpass       =  mysqli_fetch_array($findpass_query);
        $password       = $findpass['pass'];

        if (password_verify($current_pass, $password)){
            if ($new_pass == $confirm_pass) {
                $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
                # sql for update
                $update_sql="UPDATE admin 
                            SET     pass  = '$hashed_password'
                            WHERE   adminID  = '$id'";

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
                    error_log("password_reset(admin): " . mysqli_error($conn));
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

                
    }
    mysqli_close($conn);
?>