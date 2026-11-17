<?php
    require_once __DIR__ . '/../assets/security.php';
    dcss_session_start();
    include("../connection.php");

  dcss_require_post("dashboard_admin.php"); // POST + CSRF, or redirect back
    if(empty($_SESSION))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }

    if (isset($_POST)) {
        $bookingID = $_POST['id'];
        $status    = "Pending Service";

        // Update booking status in the database
        $query = "UPDATE booking SET status='$status' WHERE bookingID='$bookingID'";
        $result = mysqli_query($conn, $query);

        if ($result) {
            # Update status "Pending Service" Successful
            $_SESSION['message_ok'] = "Update status Successfully.";
            echo "<script>
                    window.location.href = 'dashboard_admin.php';
                </script>";
            
        } else {
            # Update status "Pending Service" Unsuccessful
            $_SESSION['message_error'] = "Update status Unccessful.";
            echo "<script>
                    window.location.href = 'dashboard_admin.php';
                </script>";
            
        }
    } else {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }

    mysqli_close($conn);
?>
