<?php
// Process of login for customer.
// session start
session_start();

if (isset($_POST["login"])) {
    // Check for blank fields
    if (!empty($_POST['email']) && !empty($_POST['pass'])) {
        // Defined the variable for creating SESSION purposes.
        $table = "customer";
        $field1 = "email";
        $field2 = "pass"; // This is the hashed password field in your DB
        $field3 = "fname";
        $location = "customer/home.php";
        $key = "customerID";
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

// Access file connection.php
include('connection.php');

// Retrieve data from POST
$email = mysqli_real_escape_string($conn, $_POST['email']);
$pass = $_POST['pass']; // Do not escape the password yet since we will compare it with a hash

// SQL query to retrieve the user's hashed password
$login_query = "SELECT $field3, $field1, $field2, $key FROM $table WHERE $field1 = '$email' LIMIT 1";
$login_execute = mysqli_query($conn, $login_query);

// Check if the user exists
if (mysqli_num_rows($login_execute) == 1) {
    // Fetch user data
    $data = mysqli_fetch_array($login_execute);
    $hashed_password = $data[$field2]; // Get the hashed password from the database

    // Verify the input password with the hashed password
    if (password_verify($pass, $hashed_password)) {
        // Password is correct, create SESSION
        $_SESSION[$field3] = $data[$field3];
        $_SESSION[$field1] = $data[$field1];
        $_SESSION[$key] = $data[$key];
        $_SESSION["message_ok"] = "Login Successfully! Welcome, " . $data[$field3];
        echo "<script>
                window.location.href='$location';
              </script>";
    } else {
        // Password is incorrect
        echo "<script>alert('Invalid password.');
        window.history.back();</script>";
    }
} else {
    // Email not found
    echo "<script>alert('Login Unsuccessful. Email not found.');
    window.history.back();</script>";
}

// Close database connection
mysqli_close($conn);
?>
