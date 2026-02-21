<?php
    session_start();
    include("../connection.php");
    if(empty($_SESSION))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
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

        // Directory to upload the file
        $target_dir = "../images/";
        $target_file_image = '';
        
        # Check if an image is uploaded
        if (!empty($image['name'])) {
            $target_file_image = $target_dir . basename($image["name"]);
            
            # Move the uploaded file to the target directory
            if (move_uploaded_file($image['tmp_name'], $target_file_image)) {
                # File successfully uploaded
            } else {
                echo "<script>alert('Sorry, there was an error uploading the file.');</script>";
            }
        }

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
            echo "<script>
                    window.location.href = 'services_list.php';
                </script>";
        }
        else
        {
            # Service update unsuccesful
            $_SESSION['message_error'] = "Service update Unuccessfully.";
            die("Error:".mysqli_error($conn));
            echo "<script>
                    window.location.href = 'services_list.php';
                </script>";
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }
    mysqli_close($conn);
?>