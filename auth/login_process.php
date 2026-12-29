<?php
// Process of login for customer.
require_once __DIR__ . '/../app/security.php';
dcss_session_start();

// The form must carry this session's token; check before any lookup or throttle.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !dcss_csrf_verify()) {
    http_response_code(403);
    die("<script>alert('Your session expired. Reload the page and sign in again.');
        window.location.href='login.php';</script>");
}

if (isset($_POST["login"])) {
    // Check for blank fields
    if (!empty($_POST['email']) && !empty($_POST['pass'])) {
        $location = "../customer/home.php";
    } else {
        die("<script>
                alert('Please fill all the fields.');
                window.history.back();
            </script>");
    }
} else {
    die("<script>
            alert('Invalid Access.');
            window.location.href='logout.php';
        </script>");
}

// Access file ../app/connection.php
include('../app/connection.php');

// Retrieve data from POST
$email = mysqli_real_escape_string($conn, $_POST['email']);
$pass = $_POST['pass']; // Do not escape the password yet since we will compare it with a hash

// SQL query to retrieve the user's hashed password
$login_query = "SELECT userID, firstName, email, password
                  FROM user
                 WHERE email = '$email' AND userType = 'Customer'
                 LIMIT 1";
$login_execute = mysqli_query($conn, $login_query);

if (!dcss_login_allowed()) {
    die("<script>alert('Too many attempts. Try again in 15 minutes.');
    window.history.back();</script>");
}

// Check if the user exists
if (mysqli_num_rows($login_execute) == 1) {
    // Fetch user data
    $data = mysqli_fetch_array($login_execute);
    $hashed_password = $data['password'];

    // Verify the password. Rows seeded before hashing was introduced hold
    // plaintext, so accept an exact match once and upgrade it immediately.
    $legacy = $hashed_password === $pass;
    if (password_verify($pass, $hashed_password) || $legacy) {
        if ($legacy) {
            $rehash = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE userID = ?");
            $new_hash = password_hash($pass, PASSWORD_DEFAULT);
            mysqli_stmt_bind_param($rehash, 'si', $new_hash, $data['userID']);
            mysqli_stmt_execute($rehash);
        }
        dcss_login_reset();
        dcss_session_regenerate();
        // Password is correct, create SESSION
        $_SESSION['userID'] = (int) $data['userID'];
        $_SESSION['userType'] = 'Customer';
        require_once __DIR__ . '/../app/audit.php';
        dcss_audit($conn, 'Customer', (int)$data['userID'], 'login', 'customer', (int)$data['userID']);
        $_SESSION['customerID'] = (int) $data['userID']; // legacy guard alias
        $_SESSION['firstName'] = $data['firstName'];
        $_SESSION['fname'] = $data['firstName'];
        $_SESSION['email'] = $data['email'];
        $_SESSION["message_ok"] = "Login Successfully! Welcome, " . $data['firstName'];
        echo "<script>
                window.location.href='$location';
              </script>";
    } else {
        // Same message either way: never reveal whether the address exists.
        dcss_login_failed();
        echo "<script>alert('Invalid email or password.');
        window.history.back();</script>";
    }
} else {
    dcss_login_failed();
    echo "<script>alert('Invalid email or password.');
    window.history.back();</script>";
}

// Close database connection
mysqli_close($conn);
?>
