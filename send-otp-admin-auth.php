<?php
require_once __DIR__ . '/assets/security.php';
require_once __DIR__ . '/assets/otp.php';
require_once __DIR__ . '/assets/mail.php';
require_once __DIR__ . '/assets/ratelimit.php';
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

    if(empty($_POST['email']) or empty($_POST['pass']))
    {
        die("<script>
            alert('Email and password are required.');
            window.location.href='login.php';
        </script>");
    }
    
    // Validate the email format
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Two budgets plus the session throttle, all must allow:
        //   - IP-wide, so one host cannot spray many accounts
        //   - per (address, IP), so guesses at one account cannot lock out
        //     other admins sharing an egress
        $grind = 'otp:signin:fail:' . dcss_client_ip() . ':' . $email;
        if (!dcss_login_allowed()
            || !dcss_rate_limit($conn, 'otp:signin:ip:' . dcss_client_ip(), 30, 900, 900)
            || !dcss_rate_limit($conn, $grind, 10, 900, 900)) {
            die("<script>alert('Too many attempts. Try again in 15 minutes.');
            window.location.href='login-admin.php';</script>");
        }

        // Check if the email exists in the database AND the password matches.
        // Without this, knowing an admin address is enough to start a session.
        $stmt_check = mysqli_prepare($conn, "SELECT adminID, pass FROM admin WHERE email = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $email);
        mysqli_stmt_execute($stmt_check);
        $admin_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

        if (!$admin_row || !password_verify($pass, $admin_row['pass'])) {
            dcss_login_failed();
            die("<script>alert('Invalid email or password.');
            window.location.href='login-admin.php';</script>");
        }

            // Bounded per address too, so one account cannot be OTP-bombed.
            if (!dcss_rate_limit($conn, 'otp:signin:email:' . $email, 3, 900, 900)) {
                die("<script>alert('Too many codes requested. Try again in 15 minutes.');
                window.location.href='login-admin.php';</script>");
            }

            // Random, single-use, 10 minutes — see assets/otp.php.
            $otp = dcss_issue_otp($conn, 'admin', $email);

            if ($otp !== null) {
                
                // Carry the verified address in the session, never in the URL.
                $_SESSION['admin_otp_email'] = $email;

                // The code goes out by email only. Printing it in the response
                // would hand it to anyone who can reach this endpoint.
                dcss_send_otp_email($conn, $email, $otp, 'Your admin sign-in code');

                echo"<script>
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
