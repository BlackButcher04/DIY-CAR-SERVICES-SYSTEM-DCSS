<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../payment_account.php"); // POST + CSRF, or redirect back
    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }

    # menyemak kewujudan data POST
    if(!empty($_POST))
    {
        # grab dataPOST
        $id           = $_POST['id'];
        $secretKey        = mysqli_real_escape_string($conn, $_POST['secretKey']);
        $cateCode        = mysqli_real_escape_string($conn, $_POST['cateCode']);

        // Reset to Default
        if(isset($_POST['reset']))
        {
            $secretKey        =  "Not set";
            $cateCode         =  "Not Set";

            // Prepared SQL statement for updating the 'customize' table
            $customize_sql = "UPDATE customize 
                            SET secret_key = ?, 
                                category_code = ?
                            WHERE customizeID = ?";

            // Prepare the SQL statement
            $stmt = mysqli_prepare($conn, $customize_sql);

            // Bind parameters to the prepared statement (s = string, i = integer, d = double)
            mysqli_stmt_bind_param($stmt, "ssi", 
                $secretKey, 
                $cateCode, 
                $id
            );

            // Execute the query
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['message_ok'] = "Payment gateway infomation reset successfully.";
                echo "<script>
                        window.location.href = '../payment_account.php';
                    </script>";
            } else {
                $_SESSION['message_error'] = "Error resting settings: " . mysqli_error($conn);
                echo "<script>
                        window.location.href = '../payment_account.php';
                    </script>";
            }
        }

        
        // Update the Design
        if (isset($_POST['save'])) {
    
            // Prepared SQL statement for updating the 'customize' table
            $customize_sql = "UPDATE customize 
                                SET secret_key = ?, 
                                    category_code = ?
                                WHERE customizeID = ?";

            $stmt = mysqli_prepare($conn, $customize_sql);
            mysqli_stmt_bind_param($stmt, "ssi", 
                $secretKey, 
                $cateCode, 
                $id 
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['message_ok'] = "Payment gateway infomation update successfully.";
                echo "<script>window.location.href = '../payment_account.php';</script>";
            } else {
                $_SESSION['message_error'] = "Error updating settings: " . mysqli_error($conn);
                echo "<script>window.location.href = '../payment_account.php';</script>";
            }
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    mysqli_close($conn);
?>