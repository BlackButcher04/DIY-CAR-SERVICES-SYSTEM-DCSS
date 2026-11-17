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
require '../vendor/autoload.php'; // Load PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!empty($_POST['id'])) {
    $bookingID = (int) $_POST['id'];
    $status = "Available for Pickup";

    // Fetch data from database — bound, not interpolated.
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
    WHERE booking.bookingID = ?";

    $stmt_list = mysqli_prepare($conn, $query_bookinglist);
    mysqli_stmt_bind_param($stmt_list, "i", $bookingID);
    mysqli_stmt_execute($stmt_list);
    $list = mysqli_fetch_array(mysqli_stmt_get_result($stmt_list));

    // Update booking status in the database
    $query = "UPDATE booking SET status = ? WHERE bookingID = ?";
    $stmt  = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $status, $bookingID);
    $result = mysqli_stmt_execute($stmt);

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
            $mail->Host = getenv('DCSS_SMTP_HOST') ?: 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = getenv('DCSS_SMTP_USER') ?: '';
            $mail->Password = getenv('DCSS_SMTP_PASS') ?: '';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Email content
            $mail->setFrom(getenv('DCSS_SMTP_FROM') ?: getenv('DCSS_SMTP_USER'), 'Service Notification');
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
