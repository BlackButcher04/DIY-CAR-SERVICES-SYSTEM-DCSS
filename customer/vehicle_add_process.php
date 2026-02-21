<?php
    session_start();
    include("../connection.php");

    # menyemak kewujudan data POST
    if(isset($_POST['add']))
    {
        # grab dataPOST
        $platenum  =  mysqli_real_escape_string($conn,$_POST['platenum']);
        $brand     =  mysqli_real_escape_string($conn,$_POST['brand']);
        $model     =  mysqli_real_escape_string($conn,$_POST['model']);
        $year      =  mysqli_real_escape_string($conn,$_POST['year']);
        $mileage   =  mysqli_real_escape_string($conn,$_POST['mileage']);
        $colour    =  mysqli_real_escape_string($conn,$_POST['colour']);
        $customerID =  $_SESSION['customerID'];
        $image      =  $_FILES['vehicleimg'];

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
                    $query = "INSERT INTO car (plate_number, brand, model, mac_year, mileage, colour, image, customerID) values (?,?,?,?,?,?,?,?)";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, "ssssssss", $platenum, $brand, $model, $year, $mileage, $colour, $target_file_image, $customerID);

                    if (mysqli_stmt_execute($stmt)) {
                        # Vehicle add successful
                        $_SESSION['message_ok'] = "Vehicle add Successfully.";
                        echo "<script>
                                window.location.href = 'vehicle_list.php';
                            </script>";
                    } else {
                        # Vehicle add unsuccessful
                        $_SESSION['message_error'] = "Vehicle add Unsuccessfully.";
                        echo "Error: " . mysqli_error($conn);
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
            $query = "INSERT INTO car (plate_number, brand, model, mac_year, mileage, colour, customerID) values (?,?,?,?,?,?,?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssssss", $platenum, $brand, $model, $year, $mileage, $colour, $customerID);

            if (mysqli_stmt_execute($stmt)) {
                # Vehicle add successful
                $_SESSION['message_ok'] = "Vehicle add Successfully.";
                echo "<script>
                        window.location.href = 'vehicle_list.php';
                    </script>";
            } else {
                # Vehicle add unsuccessful
                $_SESSION['message_error'] = "Vehicle add Unsuccessfully.";
                echo "Error: " . mysqli_error($conn);
                echo "<script>
                        window.history.back();
                    </script>";
            }
        }
    } else {
        echo "
            <script>
                alert('Invalid Access.');
                window.location.href='../logout.php';
            </script>
            ";
    }
    mysqli_close($conn);
?>