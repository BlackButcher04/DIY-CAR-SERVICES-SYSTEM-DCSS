<?php
  // Hardened session + CSRF helpers must load before the guard below.
  require_once __DIR__ . '/../assets/security.php';
  dcss_session_start();
  include("../connection.php");

  dcss_require_post("booking_summary.php"); // POST + CSRF, or redirect back

  if(!isset($_POST['book']))
  {
    echo "
        <script>
            alert('Invalid Access.');
            window.location.href='../logout.php';
        </script>
        ";
    exit; // echoing alone did not stop the bill from being created
  }

  $customize_sql = "SELECT * FROM customize";
  $customize_execute = mysqli_query($conn, $customize_sql);
  $customize = mysqli_fetch_array($customize_execute);

  // Re-verify ownership here: the bill is created from this car, so a stale or
  // tampered car_selected must not reach toyyibPay.
  $stmt = mysqli_prepare($conn, "SELECT * FROM car WHERE carID = ? AND customerID = ?");
  mysqli_stmt_bind_param($stmt, "ii", $_SESSION['car_selected'], $_SESSION['customerID']);
  mysqli_stmt_execute($stmt);
  $vehicle = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
  if (!$vehicle) {
    echo "<script>alert('Choose a vehicle to continue.');window.location.href='vehicle_list.php';</script>";
    exit;
  }

  $service_sql = "SELECT * FROM services where servicesID = '".$_SESSION['service_selected']."'";
  $service_execute = mysqli_query($conn, $service_sql);
  $service = mysqli_fetch_array($service_execute);

  $deposit          = $service['deposit'] * 100;

  $customer_name    = mysqli_real_escape_string($conn, $_POST['name']);
  $customer_email   = mysqli_real_escape_string($conn, $_POST['email']);
  $customer_phone   = mysqli_real_escape_string($conn, $_POST['phone']);
  
  $service_selected = $_SESSION['service_selected'];
  $car_selected     = $_SESSION['car_selected'];
  $date_selected    = $_SESSION['date_selected'];
  $time_selected    = $_SESSION['time_selected'];
  $customerID       = $_SESSION['customerID'];
  $pay_amount       = $service['deposit'];
  $status           = "Book Unsuccessful (Unpaid)"; // Initial Status is Book Unsuccessful(Unpaid), If transaction succeed, status wiil change to Book Successful at 'current-booking-record.php' by refer to toyyibPay Link code (1-success / 0- Unsuccessful).

  $some_data = array(
    'userSecretKey'=>$customize['secret_key'],  // Sandbox secret key
    'categoryCode'=>$customize['category_code'],  // Sandbox category code
    'billName'=>'Deposit Payment ',
    'billDescription'=>'Deposit payment for Service '.$service['service_name'],
    'billPriceSetting'=>1,
    'billPayorInfo'=>1,
    'billAmount'=>$deposit,
    'billReturnUrl'=>(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080') . '/customer/current-booking-record.php',
    'billCallbackUrl'=>(getenv('DCSS_BASE_URL') ?: 'http://127.0.0.1:8080') . '/customer/current-booking-record.php',
    'billExternalReferenceNo' => 'DCSS-' . bin2hex(random_bytes(8)),
    'billTo'=>$customer_name,
    'billEmail'=>$customer_email,
    'billPhone'=>$customer_phone,
    'billSplitPayment'=>0,
    'billSplitPaymentArgs'=>'',
    'billPaymentChannel'=>'0',
    'billContentEmail'=>'Thank you for choosing our service!',
    'billChargeToCustomer'=>1,
    'billExpiryDate'=>'',
    'billExpiryDays'=>3
  );  

  $curl = curl_init();
  curl_setopt($curl, CURLOPT_POST, 1);
  // DCSS_TOYYIB_SANDBOX=0 switches both the API and the redirect to production.
  $toyyibHost = (getenv('DCSS_TOYYIB_SANDBOX') === '0') ? 'toyyibpay.com' : 'dev.toyyibpay.com';
  curl_setopt($curl, CURLOPT_URL, "https://{$toyyibHost}/index.php/api/createBill");
  curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($curl, CURLOPT_POSTFIELDS, $some_data);

  $result = curl_exec($curl);
  $info = curl_getinfo($curl);  
  curl_close($curl);

  // Decode the result into an associative array
  $obj = json_decode($result, true);

  // Check if there is a valid response and get the bill code
  if(isset($obj[0]['BillCode'])){
    $billCode = $obj[0]['BillCode'];

    $booking_sql = "INSERT INTO booking (carID, servicesID, bill_num, pay_amount, booking_date, booking_time, status, customerID) VALUES (?,?,?,?,?,?,?,?)";
    $stmt = mysqli_prepare($conn, $booking_sql);
    // Proceed with booking
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssssssss", $car_selected, $service_selected, $billCode, $pay_amount, $date_selected, $time_selected, $status, $customerID);
        if (mysqli_stmt_execute($stmt)) {
          // Redirect to ToyyibPay with the generated bill code
          echo "<script>window.location.href='https://{$toyyibHost}/" . urlencode($billCode) . "';</script>";
        } else {
            $_SESSION['message_error'] = "Database Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    } else {
        error_log("booking_payment: " . mysqli_error($conn));
    $_SESSION['message_error'] = "Could not start the payment. Please try again.";
    }
    

  } else {
    // Handle errors (display error message or log)
    echo "Error creating bill: " . print_r($obj, true);
  }

  mysqli_close($conn); 
?>
