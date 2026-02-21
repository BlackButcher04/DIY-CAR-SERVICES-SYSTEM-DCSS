<?php
session_start();
if(empty($_SESSION))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../logout.php';
        </script>");
    }
include("../connection.php");
require '../vendor/autoload.php'; // Load PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST)) {
    $bookingID = $_POST['id'];
    $status = "Available for Pickup";

    // Fetch data from database
    $query_bookinglist = "
    SELECT 
        booking.bookingID,
        car.model,
        car.brand,
        services.service_name, 
        booking.booking_date,
        customer.lname,
        customer.email
    FROM booking
    INNER JOIN car ON booking.carID = car.carID
    INNER JOIN services ON booking.servicesID = services.servicesID
    INNER JOIN customer ON booking.customerID = customer.customerID
    WHERE booking.bookingID = '$bookingID'";

    $execute_bookinglist = mysqli_query($conn, $query_bookinglist);
    $list = mysqli_fetch_array($execute_bookinglist);

    // Update booking status in the database
    $query = "UPDATE booking SET status='$status' WHERE bookingID='$bookingID'";
    $result = mysqli_query($conn, $query);

    if ($result) {
        $_SESSION['message_ok'] = "Update status successfully.";

        // Send Email Notification using PHPMailer
        $customerName = $list['lname'];
        $serviceName = $list['service_name'];
        $serviceDate = $list['booking_date'];
        $customerEmail = $list['email'];

        $mail = new PHPMailer(true);
        try {
            // SMTP settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com'; // Use your email provider's SMTP server
            $mail->SMTPAuth = true;
            $mail->Username = 'your_email@gmail.com';
            $mail->Password = 'your_email_password';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Email content
            $mail->setFrom('your_email@gmail.com', 'Service Notification');
            $mail->addAddress($customerEmail, $customerName);
            $mail->Subject = "Service Complete: $serviceName";
            $mail->Body = "Hello $customerName,\n\nYour service '$serviceName' on $serviceDate is complete and available for pickup. Thank you for choosing us!";

            // Send email
            $mail->send();
            $_SESSION['message_ok'] .= " Email notification sent.";
        } catch (Exception $e) {
            $_SESSION['message_ok'] .= " Failed to send email notification.";
        }

        echo "<script>window.location.href = 'past_booking_list.php';</script>";
    } else {
        $_SESSION['message_ok'] = "Update status unsuccessful.";
        echo "<script>window.location.href = 'dashboard_admin.php';</script>";
    }
} else {
    $_SESSION['message_ok'] = "Update status unsuccessful. No ID found.";
    echo "<script>window.location.href = 'dashboard_admin.php';</script>";
}

mysqli_close($conn);
?>
