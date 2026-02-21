<?php
    session_start();
    include("../connection.php");

    # menyemak kewujudan data POST
    if(isset($_POST['add']))
    {
        # grab dataPOST
        $service_name  =  mysqli_real_escape_string($conn,$_POST['service_name']);
        $des           =  mysqli_real_escape_string($conn,$_POST['des']);
        $price_range   =  mysqli_real_escape_string($conn,$_POST['price_range']);
        $deposit       =  mysqli_real_escape_string($conn,$_POST['deposit']);

        $adminID = $_SESSION['adminID'];

        $image = $_FILES['serviceimg'];

        # check the blank
        if(empty($service_name) or empty($des) or empty($price_range) or empty($deposit))
        {
            
            die("<script>alert('Please fill the blank');
            window.history.back();</script>");
            
        }

        if(isset($image) && $image['error'] === UPLOAD_ERR_OK){
            // Validate file upload
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $allowed_extensions = ['jpeg', 'jpg', 'png', 'gif'];
            $file_type = mime_content_type($image['tmp_name']);
            $file_extension = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION)); // Ensure lowercase
            $max_file_size = 5000000; // 5MB
            
            if (in_array($file_type, $allowed_types) && in_array($file_extension, $allowed_extensions) && $image['size'] <= $max_file_size) {
                $new_filename = uniqid() . '.' . $file_extension;
                $target_dir = "../images/";
                $target_file_image = $target_dir . $new_filename;

                if (move_uploaded_file($image['tmp_name'], $target_file_image)) {
                    $query = "INSERT INTO services (service_name,image,description,price_range,deposit,adminID) values (?,?,?,?,?,?)";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, "ssssss", $service_name, $target_file_image, $des, $price_range, $deposit, $adminID);

                    if (mysqli_stmt_execute($stmt)) {
                        # Service add successful
                        $_SESSION['message_ok'] = "Service add Successfully.";
                        echo "<script>
                                window.location.href = 'services_list.php';
                            </script>";
                    } else {
                        echo "Database Error: " . mysqli_error($conn);
                        # Service add unsuccessful
                        $_SESSION['message_error'] = "Service add Unsuccessfully.";
                        echo "<script>
                            window.history.back();
                        </script>";
                    }
                } else {
                    $_SESSION['message_error'] = "Failed to upload photo.";
                    echo "<script>
                            window.history.back();
                        </script>";
                }
            } else {
                if (!in_array($file_type, $allowed_types) || !in_array($file_extension, $allowed_extensions)) {
                    $_SESSION['message_error'] = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
                    echo "<script>
                            window.history.back();
                        </script>";
                } elseif ($image['size'] > $max_file_size) {
                    $_SESSION['message_error'] = "File size exceeds 5MB limit.";
                    echo "<script>
                            window.history.back();
                        </script>";
                } else {
                    $_SESSION['message_error'] = "Unknown file upload error.";
                    echo "<script>
                            window.history.back();
                        </script>";
                }
            }
        } else {
            $query = "INSERT INTO services (service_name,description,price_range,deposit,adminID) values (?,?,?,?,?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssss", $service_name, $des, $price_range, $deposit, $adminID);

            if (mysqli_stmt_execute($stmt)) {
                # Service add successful
                $_SESSION['message_ok'] = "Service add Successfully.";
                echo "<script>
                        window.location.href = 'services_list.php';
                    </script>";
            } else {
                # Service add unsuccessful
                echo "Database Error: " . mysqli_error($conn);
                $_SESSION['message_error'] = "Service add Unsuccessfully.";
                echo "<script>
                    window.history.back();
                </script>";
            }
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }
    mysqli_close($conn);
?>