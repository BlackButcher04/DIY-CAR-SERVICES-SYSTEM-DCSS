<?php
  // Hardened session + CSRF helpers must load before the guard below.
  require_once __DIR__ . '/../../app/security.php';
  dcss_session_start();
  include("../../app/connection.php");
  require_once __DIR__ . '/../../app/booking.php';
  require_once __DIR__ . '/../../app/payments.php';

  dcss_require_post("../booking_summary.php"); // POST + CSRF, or redirect back

  if (!isset($_POST['book'])) {
    $_SESSION['message_error'] = 'Your booking session expired. Please review the booking again.';
    echo "<script>window.location.href='../booking_summary.php';</script>";
    exit;
  }

  $customize = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM customize LIMIT 1")) ?: [];

  // Re-verify ownership here: the bill is created from this car, so a stale or
  // tampered car_selected must not reach toyyibPay.
  $stmt = mysqli_prepare($conn, "SELECT * FROM car WHERE carID = ? AND customerID = ?");
  mysqli_stmt_bind_param($stmt, "ii", $_SESSION['car_selected'], $_SESSION['customerID']);
  mysqli_stmt_execute($stmt);
  $vehicle = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  if (!$vehicle) {
    $_SESSION['message_error'] = 'Choose a vehicle to continue.';
    echo "<script>window.location.href='../vehicle_list.php';</script>";
    exit;
  }

  $stmt = mysqli_prepare($conn, "SELECT * FROM services WHERE servicesID = ?");
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['service_selected']);
  mysqli_stmt_execute($stmt);
  $service = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  if (!$service) {
    $_SESSION['message_error'] = 'That service is no longer available. Pick another one.';
    echo "<script>window.location.href='../booking_type.php';</script>";
    exit;
  }

  // The slot is re-checked on the server: closed days, past dates, configured
  // slots and daily capacity are not the browser's decision.
  $date_selected = (string) ($_SESSION['date_selected'] ?? '');
  $time_selected = (string) ($_SESSION['time_selected'] ?? '');
  $slot_error    = dcss_booking_validate_slot($customize, $date_selected, $time_selected);
  if ($slot_error !== null) {
    $_SESSION['message_error'] = $slot_error;
    echo "<script>window.location.href='../booking_schedule.php';</script>";
    exit;
  }

  $customer_name  = trim((string) ($_POST['name'] ?? ''));
  $customer_email = trim((string) ($_POST['email'] ?? ''));
  $customer_phone = trim((string) ($_POST['phone'] ?? ''));
  if ($customer_name === '' || mb_strlen($customer_name) > 100
      || !filter_var($customer_email, FILTER_VALIDATE_EMAIL)
      || !preg_match('/^[0-9+()\-\s]{7,20}$/', $customer_phone)) {
    $_SESSION['message_error'] = 'Check your name, email and phone number.';
    echo "<script>window.location.href='../booking_summary.php';</script>";
    exit;
  }

  $deposit_cents = (int) round((float) $service['deposit'] * 100);
  if ($deposit_cents <= 0) {
    $_SESSION['message_error'] = 'This service has no deposit set. Please contact the workshop.';
    echo "<script>window.location.href='../booking_summary.php';</script>";
    exit;
  }
  $pay_amount = number_format($deposit_cents / 100, 2, '.', '');

  // Reserve first, then bill. The reservation is atomic and the unique slot key
  // plus the day lock stop two customers from taking the same slot.
  $reserved = dcss_booking_reserve(
    $conn,
    $customize,
    (int) $vehicle['carID'],
    (int) $service['servicesID'],
    (int) $_SESSION['customerID'],
    $date_selected,
    $time_selected,
    $pay_amount
  );
  if (!$reserved['ok']) {
    $_SESSION['message_error'] = $reserved['message'];
    $back = in_array($reserved['code'], ['full', 'duplicate'], true) ? '../booking_schedule.php' : '../booking_summary.php';
    echo "<script>window.location.href='$back';</script>";
    exit;
  }
  $bookingID = (int) $reserved['bookingID'];

  $billcode = dcss_toyyib_create_bill($customize, [
    'billName'        => 'Deposit Payment',
    'billDescription' => 'Deposit payment for Service ' . $service['service_name'],
    'billAmount'      => $deposit_cents,
    'billTo'          => $customer_name,
    'billEmail'       => $customer_email,
    'billPhone'       => $customer_phone,
  ]);

  if ($billcode === null || !dcss_booking_attach_bill($conn, $bookingID, $billcode)) {
    dcss_booking_release($conn, $bookingID);
    error_log('booking_payment: could not create or attach a bill for booking ' . $bookingID);
    $_SESSION['message_error'] = 'We could not start the payment. Please try again.';
    echo "<script>window.location.href='../booking_summary.php';</script>";
    exit;
  }

  // Redirect to toyyibPay with the generated bill code. exit here matters: the
  // previous version kept executing after the redirect.
  echo "<script>window.location.href='https://" . dcss_toyyib_host() . "/" . rawurlencode($billcode) . "';</script>";
  exit;
