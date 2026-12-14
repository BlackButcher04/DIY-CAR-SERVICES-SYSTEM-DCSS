<?php
    require_once __DIR__ . '/../../app/security.php';
    dcss_session_start();
    include("../../app/connection.php");

  dcss_require_post("../website_preferences.php"); // POST + CSRF, or redirect back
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
        $webtitle     = mysqli_real_escape_string($conn, $_POST['title']);
        $des          = mysqli_real_escape_string($conn, $_POST['des']);
        $colour       = mysqli_real_escape_string($conn, $_POST['colour']);
        $phone        = mysqli_real_escape_string($conn, $_POST['phone']);
        $email_garage = mysqli_real_escape_string($conn, $_POST['email']);
        $address      = mysqli_real_escape_string($conn, $_POST['address']);
        $longitude    = mysqli_real_escape_string($conn, $_POST['longitude']);
        $latitude     = mysqli_real_escape_string($conn, $_POST['latitude']);

        

        // Get file data
        $banner = $_FILES['banner'];
        $logo = $_FILES['logo'];
        $ads1 = $_FILES['ads1'];
        $ads2 = $_FILES['ads2'];
        $ads3 = $_FILES['ads3'];

        // Reset to Default
        if(isset($_POST['reset']))
        {
            
            $webtitle     =  "Your Website Name";
            $des          =  "Your Business description";
            $colour       =  "blue";
            $phone        =  "Not Set";
            $email_garage =  "Not Set";
            $address     =  "Not Set";
            $latitude     =  3.1341746097443157;
            $longitude    =  101.68603587353583;
            $logo_filename   = null ;  
            $banner_filename = null; 
            $ads1_filename   = null; 
            $ads2_filename   = null; 
            $ads3_filename   = null; 
        

            // Prepared SQL statement for updating the 'customize' table
            $customize_sql = "UPDATE customize 
                            SET webtitle = ?, 
                                logo = ?, 
                                banner = ?, 
                                ads_banner1 = ?,
                                ads_banner2 = ?,
                                ads_banner3 = ?,
                                colour = ?, 
                                description = ?, 
                                garage_phone = ?, 
                                garage_email = ?, 
                                garage_location = ?, 
                                latitude = ?, 
                                longitude = ? 
                            WHERE customizeID = ?";

            // Prepare the SQL statement
            $stmt = mysqli_prepare($conn, $customize_sql);

            // Bind parameters to the prepared statement (s = string, i = integer, d = double)
            mysqli_stmt_bind_param($stmt, "sssssssssssddi", 
                $webtitle, 
                $logo_filename, 
                $banner_filename, 
                $ads1_filename,
                $ads2_filename,
                $ads3_filename,
                $colour, 
                $des,  
                $phone, 
                $email_garage, 
                $address, 
                $latitude,
                $longitude,
                $id
            );

            // Execute the query
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['message_ok'] = "Customization reset successfully.";
                echo "<script>
                        window.location.href = '../website_preferences.php';
                    </script>";
            } else {
                $_SESSION['message_error'] = "Error resting customization: " . mysqli_error($conn);
                echo "<script>
                        window.location.href = '../website_preferences.php';
                    </script>";
            }
        }

        
        // Update the Design
        if (isset($_POST['save'])) {
            $logo_filename   = $_POST['old_logo'];
            $banner_filename = $_POST['old_banner'];
            $ads1_filename   = $_POST['old_ads1'];
            $ads2_filename   = $_POST['old_ads2'];
            $ads3_filename   = $_POST['old_ads3'];
    
            // Check if new logo is uploaded
            if (!empty($_FILES['logo']['name'])) {
                $target_logo = "../images/" . basename($_FILES['logo']['name']);
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_logo)) {
                    $logo_filename = $target_logo;
                }
            }
    
            // Check if new banner is uploaded
            if (!empty($_FILES['banner']['name'])) {
                $target_banner = "../images/" . basename($_FILES['banner']['name']);
                if (move_uploaded_file($_FILES['banner']['tmp_name'], $target_banner)) {
                    $banner_filename = $target_banner;
                }
            }

            // Check if new ads1 is uploaded
            if (!empty($_FILES['ads1']['name'])) {
                $target_ads1 = "../images/" . basename($_FILES['ads1']['name']);
                if (move_uploaded_file($_FILES['ads1']['tmp_name'], $target_ads1)) {
                    $ads1_filename = $target_ads1;
                }
            }

            // Check if new ads2 is uploaded
            if (!empty($_FILES['ads2']['name'])) {
                $target_ads2 = "../images/" . basename($_FILES['ads2']['name']);
                if (move_uploaded_file($_FILES['ads2']['tmp_name'], $target_ads2)) {
                    $ads2_filename = $target_ads2;
                }
            }

            // Check if new ads2 is uploaded
            if (!empty($_FILES['ads3']['name'])) {
                $target_ads3 = "../images/" . basename($_FILES['ads3']['name']);
                if (move_uploaded_file($_FILES['ads3']['tmp_name'], $target_ads3)) {
                    $ads3_filename = $target_ads3;
                }
            }
    
            // Prepared SQL statement for updating the 'customize' table
            $customize_sql = "UPDATE customize 
                                SET webtitle = ?, 
                                    logo = ?, 
                                    banner = ?, 
                                    ads_banner1 = ?,
                                    ads_banner2 = ?,
                                    ads_banner3 = ?,
                                    colour = ?, 
                                    description = ?, 
                                    garage_phone = ?, 
                                    garage_email = ?, 
                                    garage_location = ?, 
                                    longitude = ?, 
                                    latitude = ?
                                WHERE customizeID = ?";

            $stmt = mysqli_prepare($conn, $customize_sql);
            mysqli_stmt_bind_param($stmt, "sssssssssssssi", 
                $webtitle, 
                $logo_filename, 
                $banner_filename, 
                $ads1_filename,
                $ads2_filename,
                $ads3_filename,
                $colour, 
                $des, 
                $phone, 
                $email_garage, 
                $address,
                $longitude, 
                $latitude, 
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['message_ok'] = "Customization saved successfully.";
                echo "<script>window.location.href = '../website_preferences.php';</script>";
            } else {
                $_SESSION['message_error'] = "Error updating customization: " . mysqli_error($conn);
                echo "<script>window.location.href = '../website_preferences.php';</script>";
            }
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
    mysqli_close($conn);
?>