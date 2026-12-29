<?php
/**
 * Deletes one of the signed-in customer's vehicles.
 *
 * POST only, CSRF-checked, and scoped by $_SESSION['customerID'] — the owner is
 * never read from the request.
 */
require_once __DIR__ . '/../../app/security.php';
dcss_session_start();
include('../../app/connection.php');

if (empty($_SESSION['customerID']) || empty($_POST['id'])) {
    die("<script>alert('Invalid Access.');window.location.href='../../auth/logout.php';</script>");
}
dcss_require_post('../vehicle_list.php');

$id     = (int) $_POST['id'];
$user   = (int) $_SESSION['customerID'];

// booking and payment cascade from Vehicle, so removing the owned vehicle removes its history.
$del_car = mysqli_prepare($conn, "DELETE FROM Vehicle WHERE vehicleID = ? AND customerID = ?");
mysqli_stmt_bind_param($del_car, "ii", $id, $user);
$ok = mysqli_stmt_execute($del_car);
$affected = mysqli_stmt_affected_rows($del_car);
if ($ok && $affected === 1) {
    $_SESSION['message_ok'] = "Vehicle deleted.";
    require_once __DIR__ . '/../../app/audit.php';
    dcss_audit_session($conn, 'delete', 'vehicle', $id);
} else {
    $_SESSION['message_error'] = "Vehicle not found, or you do not own it.";
}
mysqli_close($conn);
echo "<script>window.location.href = '../vehicle_list.php';</script>";
