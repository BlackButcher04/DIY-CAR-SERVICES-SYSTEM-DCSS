<?php
    session_start();
    include('../connection.php'); // Include the database connection
    if(empty($_SESSION))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }

    if (isset($_GET['id'])) {
        $id = $_GET['id'];

        // SQL query to delete the record
        $booking_delete = "DELETE FROM booking WHERE servicesID = '$id'";
        $sql_delete = "DELETE FROM services WHERE servicesID = '$id'";

        if (mysqli_query($conn, $sql_delete) && mysqli_query($conn, $booking_delete)) {
            // Record successfully deleted
            $_SESSION['message_ok'] = "Service delete successfully.";
            echo "<script>
            window.location.href = 'services_list.php';</script>";
        } else {
            echo "Error deleting record: " . mysqli_error($conn);
            $_SESSION['message_error'] = "Service delete Unsuccessfully.";
            echo "<script>
            window.location.href = 'services_list.php';</script>";
        }

        mysqli_close($conn); // Close the connection
    } else {

        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }
?>
