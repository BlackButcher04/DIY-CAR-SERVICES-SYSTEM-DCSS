<?php
/**
 * Deletes a service from the catalogue.
 *
 * POST only and CSRF-checked; requires a signed-in admin.
 */
require_once __DIR__ . '/../../app/security.php';
dcss_session_start();
include('../../app/connection.php');

if (empty($_SESSION['adminID'])) {
    die("<script>alert('Invalid Access. Please login.');window.location.href='../../auth/logout.php';</script>");
}
dcss_require_post('../services_list.php');

$id = (int) ($_POST['id'] ?? 0);

// Bookings reference the service, so clear them before the catalogue row.
$del_bookings = mysqli_prepare($conn, "DELETE FROM booking WHERE servicesID = ?");
mysqli_stmt_bind_param($del_bookings, "i", $id);
mysqli_stmt_execute($del_bookings);

$del_service = mysqli_prepare($conn, "DELETE FROM services WHERE servicesID = ?");
mysqli_stmt_bind_param($del_service, "i", $id);
$ok = mysqli_stmt_execute($del_service);
$affected = mysqli_stmt_affected_rows($del_service);
mysqli_close($conn);

if ($ok && $affected === 1) {
    $_SESSION['message_ok'] = "Service deleted.";
} else {
    $_SESSION['message_error'] = "Service not found.";
}
echo "<script>window.location.href = '../services_list.php';</script>";
