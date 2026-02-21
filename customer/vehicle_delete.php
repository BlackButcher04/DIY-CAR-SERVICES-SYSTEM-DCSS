<?php
    session_start();
    include('../connection.php'); // Include the database connection

    if (isset($_GET['id']) && isset($_GET['user'])) {
        $id = $_GET['id'];
        $user = $_GET['user'];

        // SQL query to delete the record
        $booking_delete = "DELETE FROM booking WHERE carID = '$id' and customerID = '$user'";
        $sql_delete = "DELETE FROM car WHERE carID = '$id' and customerID = '$user'";

        if (mysqli_query($conn, $sql_delete) && mysqli_query($conn, $sql_delete)) {
            // Record successfully deleted
            $_SESSION['message_ok'] = "Vehicle delete Unsuccessfully.";
            echo "<script>
                    window.location.href = 'vehicle_list.php'
                </script>";
        } else {
            echo "Error deleting record: " . mysqli_error($conn);
            $_SESSION['message_error'] = "Vehicle delete Unsuccessfully.";
            echo "Error: " . mysqli_error($conn);
            echo "<script>
                    window.location.href = 'vehicle_list.php';
                </script>";
        }

        mysqli_close($conn); // Close the connection
    } else {
        echo "
            <script>
                alert('Invalid Access.');
                window.location.href='../logout.php';
            </script>
            ";
    }
?>
