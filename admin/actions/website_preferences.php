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
    
            // Each upload goes through dcss_save_upload(): the file must really be
            // a JPG/PNG/WebP (getimagesize), it is capped at 5 MB, and it is stored
            // under a random name with a safe extension — never the client's
            // filename. A rejected file dies with an alert and no change is saved.
            if (!empty($_FILES['logo']['name'])) {
                $saved = dcss_save_upload($_FILES['logo']);
                if ($saved !== null) {
                    $logo_filename = $saved;
                }
            }

            // Check if new banner is uploaded
            if (!empty($_FILES['banner']['name'])) {
                $saved = dcss_save_upload($_FILES['banner']);
                if ($saved !== null) {
                    $banner_filename = $saved;
                }
            }

            // Check if new ads1 is uploaded
            if (!empty($_FILES['ads1']['name'])) {
                $saved = dcss_save_upload($_FILES['ads1']);
                if ($saved !== null) {
                    $ads1_filename = $saved;
                }
            }

            // Check if new ads2 is uploaded
            if (!empty($_FILES['ads2']['name'])) {
                $saved = dcss_save_upload($_FILES['ads2']);
                if ($saved !== null) {
                    $ads2_filename = $saved;
                }
            }

            // Check if new ads3 is uploaded
            if (!empty($_FILES['ads3']['name'])) {
                $saved = dcss_save_upload($_FILES['ads3']);
                if ($saved !== null) {
                    $ads3_filename = $saved;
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
