<?php
require_once __DIR__ . '/../../app/security.php';
require_once __DIR__ . '/../../app/otp.php';
require_once __DIR__ . '/../../app/mail.php';
require_once __DIR__ . '/../../app/ratelimit.php';
dcss_session_start();
include "../../app/connection.php"; // Include your database connection file
require_once __DIR__ . '/../../app/access.php';
require_once __DIR__ . '/../../app/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !dcss_csrf_verify()) {
    http_response_code(403);
    die("<script>alert('Your session expired. Reload the page and try again.');
    window.location.href='login.php';</script>");
}

require '../../vendor/autoload.php'; // Include PHPMailer autoload file

#Retrieve data of design set by garage from database
$customize_sql = "SELECT * FROM customize";
$customize_execute = mysqli_query($conn, $customize_sql);
$customize = mysqli_fetch_array($customize_execute);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if the email is set in the POST request
if (isset($_POST['email'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = (string) $_POST['pass'];

    if(empty($_POST['email']) or empty($_POST['pass']))
    {
        die("<script>
            alert('Email and password are required.');
            window.location.href='login.php';
        </script>");
    }
    
    // Validate the email format
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Hard block before the credential check: per (address, IP) plus the
        // session throttle. An IP-wide budget here would let unauthenticated
        // retries against one account lock every admin on an egress, so it is
        // applied after the password is known good (below).
        $grind = 'otp:signin:fail:' . dcss_client_ip() . ':' . $email;
        if (!dcss_login_allowed()
            || !dcss_rate_limit($conn, $grind, 10, 900, 900)) {
            die("<script>alert('Too many attempts. Try again in 15 minutes.');
            window.location.href='login.php';</script>");
        }

        // Check if the email exists in the database AND the password matches.
        // Without this, knowing an admin address is enough to start a session.
        $stmt_check = mysqli_prepare($conn, "SELECT userID, password, userType FROM user WHERE email = ? AND userType IN ('Admin','Subadmin') LIMIT 1");
        mysqli_stmt_bind_param($stmt_check, "s", $email);
        mysqli_stmt_execute($stmt_check);
        $admin_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

        if (!$admin_row || !password_verify($pass, $admin_row['password'])) {
            dcss_login_failed();
            dcss_audit($conn, 'Guest', null, 'login', 'staff', null, 'Failed');
            die("<script>alert('Invalid email or password.');
            window.location.href='login.php';</script>");
        }
        if (!dcss_staff_allowed(dcss_staff_record($conn, (int)$admin_row['userID']))) {
            dcss_audit($conn, $admin_row['userType'], (int)$admin_row['userID'], 'login', 'staff', null, 'Denied');
            http_response_code(403);
            exit('Access denied. This account requires Admin approval.');
        }

        // From here the password is known good, so the caller is past the
        // credential boundary. These budgets bound inbox volume and egress
        // abuse without letting anonymous retries lock anyone out.
        if (!dcss_rate_limit($conn, 'otp:signin:email:' . $email, 3, 900, 900)
            || !dcss_rate_limit($conn, 'otp:signin:ip:' . dcss_client_ip(), 30, 900, 900)) {
            die("<script>alert('Too many codes requested. Try again in 15 minutes.');
            window.location.href='login.php';</script>");
        }

            // Random, single-use, 10 minutes — see ../../app/otp.php. Skipped when
            // a live code already exists, so signing in repeatedly cannot flood
            // the inbox; the code already sent still works.
            $otp = dcss_otp_live($conn, strtolower($admin_row['userType']), $email, 'signin')
                ? null
                : dcss_issue_otp($conn, strtolower($admin_row['userType']), $email, purpose: 'signin');

            if ($otp === null) {
                // A live code is in force: go straight to the entry form.
                $_SESSION['admin_otp_email'] = $email;
                echo "<script>window.location.href = 'receive_otp.php';</script>";
                exit;
            }
                
                // Carry the verified address in the session, never in the URL.
                $_SESSION['admin_otp_email'] = $email;

                // The code goes out by email only. Printing it in the response
                // would hand it to anyone who can reach this endpoint.
                dcss_send_otp_email($conn, $email, $otp, 'Your admin sign-in code');

                echo"<script>
                        window.location.href = 'receive_otp.php';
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
                    header("Location: receive_otp.php");
                    exit();
                } catch (Exception $e) {
                    die("<script>
                            alert('Failed to send OTP email. Error: {$mail->ErrorInfo}');
                            window.location.href='login.php';
                        </script>");
                } */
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
