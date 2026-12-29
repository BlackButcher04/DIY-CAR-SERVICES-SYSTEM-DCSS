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

  dcss_require_post("../booking_list.php"); // POST + CSRF, or redirect back
require_once __DIR__ . '/../../app/mailer.php'; // shared mail settings + PHPMailer

if (empty($_POST['id'])) {
    $_SESSION['message_error'] = "No booking was chosen.";
    echo "<script>window.location.href = '../booking_list.php';</script>";
    exit;
}

$bookingID = (int) $_POST['id'];

// Completion runs at most once. The email goes to the customer, so the status
// precondition is what stops a repeated POST from re-sending it.
$stmt = mysqli_prepare($conn, "UPDATE booking SET status = 'Available for Pickup' WHERE bookingID = ? AND status = 'In Progress Service'");
mysqli_stmt_bind_param($stmt, "i", $bookingID);
mysqli_stmt_execute($stmt);
$moved = mysqli_stmt_affected_rows($stmt) === 1;
require_once __DIR__ . '/../../app/audit.php';
dcss_audit_session($conn, 'finish_service', 'booking', $bookingID, $moved ? 'Success' : 'Denied');
mysqli_stmt_close($stmt);

if (!$moved) {
    $_SESSION['message_error'] = "Booking #$bookingID is not in progress. Refresh the list and try again.";
    echo "<script>window.location.href = '../booking_list.php';</script>";
    exit;
}

$_SESSION['message_ok'] = "Booking #$bookingID is ready for pickup.";

// Fetch the details the email needs â€” bound, not interpolated.
$query_bookinglist = "
SELECT
    booking.bookingID,
    Vehicle.model,
    Vehicle.brand,
    (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
       FROM booking_service bs
       INNER JOIN services s ON s.servicesID = bs.servicesID
      WHERE bs.bookingID = booking.bookingID) AS service_name,
    booking.booking_date,
    user.firstName,
    user.email
FROM booking
INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
INNER JOIN user ON user.userID = Vehicle.customerID AND user.userType = 'Customer'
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
        "Hello {$list['firstName']},\n\nYour service '{$list['service_name']}' on {$list['booking_date']} is complete and available for pickup. Thank you for choosing us!"
    );

    $_SESSION['message_ok'] .= $sent['ok']
        ? ' Email notification sent.'
        : ' The email could not be sent; the customer can still see the status.';
}

echo "<script>window.location.href = '../past_booking_list.php';</script>";
mysqli_close($conn);
?>
