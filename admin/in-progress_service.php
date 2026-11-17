<?php
    require_once __DIR__ . '/../assets/security.php';
    dcss_session_start();
    if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }
    include("../connection.php");

  dcss_require_post("dashboard_admin.php"); // POST + CSRF, or redirect back

    if (!empty($_POST['id'])) {
        $bookingID = (int) $_POST['id'];
        $status    = "In Progress Service";

        // Prepared: the booking id is bound, not interpolated.
        $query = "UPDATE booking SET status = ? WHERE bookingID = ?";
        $stmt  = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "si", $status, $bookingID);
        $result = mysqli_stmt_execute($stmt);

        if ($result) {
            # Update status "Pending Service" Successful
            $_SESSION['message_ok'] = "Update status Successfully.";
            echo "<script>
                    window.location.href = 'dashboard_admin.php';
                </script>";
            
        } else {
            # Update status "Pending Service" Unsuccessful
            $_SESSION['message_ok'] = "Update status Unccessful.";
            echo "<script>
                    window.location.href = 'dashboard_admin.php';
                </script>";
            
        }
    } else {
        # Update status "Pending Service" Unsuccessful
        $_SESSION['message_ok'] = "Update status Unccessful. No ID found.";
        echo "<script>
                window.location.href = 'dashboard_admin.php';
            </script>";
    }

    mysqli_close($conn);
?>
