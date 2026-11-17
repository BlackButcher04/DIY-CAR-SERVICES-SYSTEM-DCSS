<?php
require_once __DIR__ . '/assets/security.php';
dcss_session_start();
include "connection.php"; // Include your database connection file

require 'vendor/autoload.php'; // Include PHPMailer autoload file

#Retrieve data of design set by garage from database
$customize_sql = "SELECT * FROM customize";
$customize_execute = mysqli_query($conn, $customize_sql);
$customize = mysqli_fetch_array($customize_execute);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if the email is set in the POST request
if (isset($_POST['email'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = mysqli_real_escape_string($conn, $_POST['pass']);

    if(empty($_POST['email']) and empty($_POST['pass']))
    {
        die("<script>
            alert('Email and password are required.');
            window.location.href='login.php';
        </script>");
    }
    
    // Validate the email format
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Check if the email exists in the database AND the password matches.
        // Without this, knowing an admin address is enough to start a session.
        $stmt_check = mysqli_prepare($conn, "SELECT adminID, pass FROM admin WHERE email = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $email);
        mysqli_stmt_execute($stmt_check);
        $admin_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

        if ($admin_row && (password_verify($pass, $admin_row['pass']) || $admin_row['pass'] === $pass)) {
            // Generate a random OTP
            $otp = rand(100000, 999999); // Generates a 6-digit OTP

            // Prepare the SQL statement to update the OTP in the database
            $stmt = mysqli_prepare($conn, "UPDATE admin SET otp = ? WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "ss", $otp, $email);

            // Execute the statement
            if (mysqli_stmt_execute($stmt)) {
                
                // Carry the verified address in the session, never in the URL.
                $_SESSION['admin_otp_email'] = $email;

                // This Section send OTP without email. Please refer OTP on database or Popup Message send
                echo"<script>
                        alert('Your OTP Password is ".$otp."');
                        window.location.href = 'receive-otp-admin-auth.php';
                    </script>";
                
                // Send the OTP to the user's email address using PHPMailer or other email library
                /* <-- Please remove it if email enabled.
                $mail = new PHPMailer(true);
                try {
                    // SMTP settings
                    $mail->isSMTP();
                    $mail->Host = getenv('DCSS_SMTP_HOST') ?: '';
                    $mail->SMTPAuth = true;
                    $mail->Username = getenv('DCSS_SMTP_USER') ?: '';
                    $mail->Password = getenv('DCSS_SMTP_PASS') ?: '';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    // Email content
                    $mail->setFrom('weicar@dcarss.com', $customize['webtitle']);
                    $mail->addAddress($email); // Recipient email
                    $mail->Subject = 'Your OTP Code';
                    $mail->Body = "Dear Admin: \n   Your OTP code is: $otp. Please do not share your OTP to others.";

                    // Send email
                    $mail->send();

                    // Redirect to the change password page with a success message
                    $_SESSION['admin_otp_email'] = $email;
                    header("Location: receive-otp-admin-auth.php");
                    exit();
                } catch (Exception $e) {
                    die("<script>
                            alert('Failed to send OTP email. Error: {$mail->ErrorInfo}');
                            window.location.href='login.php';
                        </script>");
                } */
            } else {
                die("<script>
                            alert('Failed to store OTP. Please try again.');
                            window.location.href='login.php';
                        </script>");
            }
        } else {
            // Email does not exist in the database
            die("<script>
                    alert('Invalid Email. Please try again.');
                    window.history.back();
                </script>");
        }
        // Close the statement
        mysqli_stmt_close($stmt);
    } else {
        die("<script>
                alert('Invalid email format.');
                window.location.href='login.php';
            </script>");
    }
} else {
    die("<script>
                alert('Email is required.');
                window.location.href='login.php';
            </script>");
}

// Close the database connection
mysqli_close($conn);
?>
