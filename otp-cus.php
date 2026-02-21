<?php
include "connection.php"; // Include your database connection file

require 'vendor/autoload.php'; // Include PHPMailer autoload file

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if the email is set in the POST request
if (isset($_POST['email'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);

    // Validate the email format
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Check if the email exists in the database
        $stmt_check = mysqli_prepare($conn, "SELECT email FROM customer WHERE email = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            // Generate a random OTP
            $otp = rand(100000, 999999); // Generates a 6-digit OTP

            // Prepare the SQL statement to update the OTP in the database
            $stmt = mysqli_prepare($conn, "UPDATE customer SET otp = ? WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "ss", $otp, $email);

            // Execute the statement
            if (mysqli_stmt_execute($stmt)) {

                // TODO: Send the OTP to the user's email address using PHPMailer or other email library
                echo"<script>
                        alert('Your OTP Password is ".$otp."');
                        window.location.href = 'verify-otp-cus.php?email=" . urlencode($email) ."';
                    </script>";
                /* <-- Please remove it if email enabled.
                $mail = new PHPMailer(true);
                try {
                    // SMTP settings
                    $mail->isSMTP();
                    $mail->Host = 'mail.dcarss.com'; // Use your email provider's SMTP server
                    $mail->SMTPAuth = true;
                    $mail->Username = 'weicar@dcarss.com'; // Your email
                    $mail->Password = 'Weicar1234'; // Your email password
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    // Email content
                    $mail->setFrom('dcss@dcarss.com', $customize['webtitle']);
                    $mail->addAddress($email); // Recipient email
                    $mail->Subject = 'Your OTP Code';
                    $mail->Body = "Your OTP code is: $otp";

                    // Send email
                    $mail->send();

                    // Redirect to the change password page with a success message
                    header("Location: verify-otp-cus.php?email=" . urlencode($email));
                    exit();
                } catch (Exception $e) {
                    die("<script>
                            alert('Failed to send OTP email. Error: {$mail->ErrorInfo}');
                            window.location.href='login.php';
                        </script>");
                }*/
            } else {
                die("<script>
                        alert('Failed to store OTP. Please try again.');
                        window.location.href='login.php';
                    </script>");
            }
        } else {
            // Email does not exist in the database
            die("<script>
                    alert('Email not found. Please try again.');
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
