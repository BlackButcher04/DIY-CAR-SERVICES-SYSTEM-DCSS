<?php
require_once __DIR__ . '/../../app/security.php';
dcss_session_start();
if(empty($_SESSION['adminID']))
    {
        die ("<script>alert('Invalid Access. Please login.'); 
        window.location.href = '../../auth/logout.php';
        </script>");
    }
include("../../app/connection.php");

  dcss_require_post("../dashboard.php"); // POST + CSRF, or redirect back
require_once __DIR__ . '/../../app/mailer.php'; // shared mail settings + PHPMailer

if (empty($_POST['id'])) {
    $_SESSION['message_error'] = "No booking was chosen.";
    echo "<script>window.location.href = '../dashboard.php';</script>";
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
    echo "<script>window.location.href = '../dashboard.php';</script>";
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
    $sent = dcss_send_mail(
        $conn,
        (string) $list['email'],
        'Service Complete: ' . $list['service_name'],
        "Hello {$list['lname']},\n\nYour service '{$list['service_name']}' on {$list['booking_date']} is complete and available for pickup. Thank you for choosing us!"
    );

    $_SESSION['message_ok'] .= $sent['ok']
        ? ' Email notification sent.'
        : ' The email could not be sent; the customer can still see the status.';
}

echo "<script>window.location.href = '../past_booking_list.php';</script>";
mysqli_close($conn);
?>
