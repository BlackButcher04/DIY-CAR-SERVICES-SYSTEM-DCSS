<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../operations_settings.php"); // POST + CSRF, or redirect back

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
        $limit        = mysqli_real_escape_string($conn, $_POST['limit']);

        // Process day[] and time[]
        $days = isset($_POST['day']) ? implode(",", $_POST['day']) : '';
        $times = isset($_POST['time']) ? implode(",", $_POST['time']) : '';

        // Reset to Default
        if(isset($_POST['reset']))
        {
            $limit        =  "Not set";
            $days         =  "Not Set";
            $times        =  "Not Set";

            // Prepared SQL statement for updating the 'customize' table
            $customize_sql = "UPDATE customize 
                            SET off_days = ?, 
                                available_times = ?, 
                                car_limit = ?
                            WHERE customizeID = ?";

            // Prepare the SQL statement
            $stmt = mysqli_prepare($conn, $customize_sql);

            // Bind parameters to the prepared statement (s = string, i = integer, d = double)
            mysqli_stmt_bind_param($stmt, "sssi", 
                $days, 
                $times, 
                $limit, 
                $id
            );

            // Execute the query
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['message_ok'] = "Settings reset successfully.";
                echo "<script>
                        window.location.href = '../operations_settings.php';
                    </script>";
            } else {
                $_SESSION['message_error'] = "Error resting settings: " . mysqli_error($conn);
                echo "<script>
                        window.location.href = '../operations_settings.php';
                    </script>";
            }
        }

        
        // Update the Design
        if (isset($_POST['save'])) {
    
            // Prepared SQL statement for updating the 'customize' table
            $customize_sql = "UPDATE customize 
                                SET off_days = ?, 
                                    available_times = ?, 
                                    car_limit = ?
                                WHERE customizeID = ?";

            $stmt = mysqli_prepare($conn, $customize_sql);
            mysqli_stmt_bind_param($stmt, "sssi", 
                $days, 
                $times, 
                $limit, 
                $id 
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['message_ok'] = "Settings update successfully.";
                echo "<script>window.location.href = '../operations_settings.php';</script>";
            } else {
                $_SESSION['message_error'] = "Error updating settings: " . mysqli_error($conn);
                echo "<script>window.location.href = '../operations_settings.php';</script>";
            }
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    mysqli_close($conn);
?>