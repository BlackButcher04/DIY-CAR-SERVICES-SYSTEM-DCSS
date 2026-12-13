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

if (empty($_POST['id'])) {
    $_SESSION['message_error'] = "No booking was chosen.";
    echo "<script>window.location.href = 'dashboard_admin.php';</script>";
    exit;
}

$bookingID = (int) $_POST['id'];

// Completion runs at most once. The email goes to the customer, so the status
// precondition is what stops a repeated POST from re-sending it.
$stmt = mysqli_prepare($conn, "UPDATE booking SET status = 'Available for Pickup' WHERE bookingID = ? AND status = 'In Progress Service'");
mysqli_stmt_bind_param($stmt, "i", $bookingID);
mysqli_stmt_execute($stmt);
$moved = mysqli_stmt_affected_rows($stmt) === 1;
mysqli_stmt_close($stmt);

if (!$moved) {
    $_SESSION['message_error'] = "Booking #$bookingID is not in progress. Refresh the list and try again.";
    echo "<script>window.location.href = 'dashboard_admin.php';</script>";
    exit;
}

$_SESSION['message_ok'] = "Booking #$bookingID is ready for pickup.";

// Fetch the details the email needs — bound, not interpolated.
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
mysqli_stmt_close($stmt_list);

if ($list && !empty($list['email'])) {
    $customerName  = $list['lname'];
    $serviceName   = $list['service_name'];
    $serviceDate   = $list['booking_date'];
    $customerEmail = $list['email'];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = getenv('DCSS_SMTP_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = getenv('DCSS_SMTP_USER') ?: '';
        $mail->Password   = getenv('DCSS_SMTP_PASS') ?: '';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = (int) (getenv('DCSS_SMTP_PORT') ?: 587);

        $mail->setFrom(getenv('DCSS_SMTP_FROM') ?: (getenv('DCSS_SMTP_USER') ?: 'no-reply@localhost'), 'Service Notification');
        $mail->addAddress($customerEmail, $customerName);
        $mail->Subject = "Service Complete: $serviceName";
        $mail->Body    = "Hello $customerName,\n\nYour service '$serviceName' on $serviceDate is complete and available for pickup. Thank you for choosing us!";

        $mail->send();
        $_SESSION['message_ok'] .= " Email notification sent.";
    } catch (Exception $e) {
        $_SESSION['message_ok'] .= " The email could not be sent; the customer can still see the status.";
        error_log('done_service: email failed for booking ' . $bookingID . ': ' . $e->getMessage());
    }
}

echo "<script>window.location.href = 'past_booking_list.php';</script>";
mysqli_close($conn);
?>
