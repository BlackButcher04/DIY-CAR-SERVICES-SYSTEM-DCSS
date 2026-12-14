<?php
require_once __DIR__ . '/../app/security.php';
dcss_session_start();
include('../app/connection.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !dcss_csrf_verify()) {
    http_response_code(403);
    die("<script>alert('Your session expired. Reload the page and try again.');
        window.location.href='signup.php';</script>");
}

// Check if form is submitted
if (isset($_POST['signup'])) {
    // Get form data
    $fname       =  mysqli_real_escape_string($conn,$_POST['firstName']);
    $lname       =  mysqli_real_escape_string($conn,$_POST['lastName']);
    $email       =  mysqli_real_escape_string($conn,$_POST['email']);
    $phone       =  mysqli_real_escape_string($conn,$_POST['phone']);
    $pass        =  mysqli_real_escape_string($conn,$_POST['pass']);
    $confirmpass =  mysqli_real_escape_string($conn,$_POST['cfpass']);

    //check blank
    if(!empty($fname) and !empty($lname) and !empty($email) and !empty($phone) and !empty($pass)){
        // Check Password
        // Password policy is enforced here, not only by the HTML pattern.
        if (strlen($_POST['pass']) < 8
            || !preg_match('/[a-z]/', $_POST['pass'])
            || !preg_match('/[A-Z]/', $_POST['pass'])
            || !preg_match('/\d/', $_POST['pass'])) {
            die("<script>alert('Use at least 8 characters with an uppercase letter, a lowercase letter and a number.');
            window.history.back();</script>");
        }
        if($pass === $confirmpass){
            $sql_email = "SELECT * from customer where email = '$email'";
            $email_execute = mysqli_query($conn, $sql_email);

            if (mysqli_num_rows($email_execute) == 0){ // Check existed Email.
                //hash password
                $hashed_password = password_hash($pass, PASSWORD_DEFAULT);
                // Insert the user into the database with the hashed password
                $insert_sql = "INSERT INTO customer (fname, lname, pass, phone, email) 
                VALUES ('$fname', '$lname','$hashed_password','$phone','$email')";

                $insert_query = mysqli_query($conn, $insert_sql);

                if ($insert_query) {
                    echo "<script>
                            alert('Sign up successfully');
                            window.location.href = 'login.php';
                        </script>";
                } else {
                    error_log("signup: " . mysqli_error($conn));
                    echo "<script>alert('Could not create the account. Please try again.');
                    window.history.back();
                    </script>";
                }
            } else {
                echo"<script>alert('Email are already exist.');
                window.history.back();</script>";
            }
        } else {
            echo"<script>alert('Please confirm your password.');
                window.history.back();</script>";
        }
    } else {
        echo"<script>alert('Please fill the blank.');
            window.history.back();</script>";
    }
}

// Close connection
mysqli_close($conn);
?>
