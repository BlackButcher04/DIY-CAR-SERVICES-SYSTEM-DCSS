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

// A service referenced by a booking cannot be deleted: its booking history
// must survive. Remove the service from the catalogue only when it is unused.
$use_count = mysqli_prepare($conn, "SELECT COUNT(*) AS used FROM booking_service WHERE servicesID = ?");
mysqli_stmt_bind_param($use_count, "i", $id);
mysqli_stmt_execute($use_count);
$used = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($use_count))['used'] ?? 0);
mysqli_stmt_close($use_count);

if ($used > 0) {
    mysqli_close($conn);
    $_SESSION['message_error'] = $used === 1
        ? "This service is used by 1 booking and cannot be deleted."
        : "This service is used by $used bookings and cannot be deleted.";
    echo "<script>window.location.href = '../services_list.php';</script>";
    exit;
}

$del_service = mysqli_prepare($conn, "DELETE FROM services WHERE servicesID = ?");
mysqli_stmt_bind_param($del_service, "i", $id);
$delete_failed = false;
try {
    $ok = mysqli_stmt_execute($del_service);
    $affected = mysqli_stmt_affected_rows($del_service);
} catch (mysqli_sql_exception $e) {
    error_log('services_delete: ' . $e->getMessage());
    $ok = false;
    $affected = 0;
    $delete_failed = true;
    $_SESSION['message_error'] = "This service is used by a booking and cannot be deleted.";
}
if ($ok && $affected === 1) {
    $_SESSION['message_ok'] = "Service deleted.";
    require_once __DIR__ . '/../../app/audit.php';
    dcss_audit_session($conn, 'delete', 'service', $id);
} elseif (!$delete_failed) {
    $_SESSION['message_error'] = "Service not found.";
}
mysqli_close($conn);
echo "<script>window.location.href = '../services_list.php';</script>";
