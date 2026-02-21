<?php
    // Process of login for admin.
    // session start
    session_start();

    # Check the blank.
    if(!empty($_POST['email']) and !empty($_POST['pass']))
    {
        if(!empty($_POST['otp'])){
            # Defined the variable for create SESSION purpose.
            $table       =   "admin";
            $field1      =   "email";
            $field2      =   "pass";
            $field3      =   "status";
            $field4      =   "lname";
            $field5      =   "otp";
            $location    =   "admin/dashboard_admin.php";
            $key         =   "adminID";
        }

        else {
            die("<script>
                    alert('Invalid OTP. Please try again later.');
                    window.location.href='login.php';
                </script>");
        }
        
    } else {
        die("<script>
                alert('Email and password are required.');
                window.location.href='login.php';
            </script>");
    }

    # Access file connection.php
    include('connection.php');

    # Retrive data POST
    $email    = $_POST['email'];
    $pass     = $_POST['pass'];
    $otp     = $_POST['otp'];
    //$passkey  = $_POST['passkey'];

    # SQL code to retrieve the user.
    $login_query   =   "SELECT* from $table
    where
            $field1        =      '$email'
    AND     $field5        =      '$otp'
    limit 1";

    $login_execute  =   mysqli_query($conn,$login_query);

    # Check the User data authentication.
    if(mysqli_num_rows($login_execute)==1)
    {
        # Login Successfully. Create SESSION.
        $data                =    mysqli_fetch_array($login_execute);
        $hashed_password = $data[$field2]; // Get the hashed password from the database
        //$hashed_passkey  = $data[$field5];

        // Verify the input password with the hashed password
        
        if (password_verify($pass, $hashed_password)) {
            $otp = "";
            $stmt2 = mysqli_prepare($conn, "UPDATE customer SET otp = ?  WHERE email = ?");
            mysqli_stmt_bind_param($stmt2, "ss", $otp, $email);

            if (mysqli_stmt_execute($stmt2)) {
                $_SESSION[$field4]   =    $data[$field4];
                $_SESSION[$field3]   =    $data[$field3];
                $_SESSION[$field1]   =    $data[$field1];
                $_SESSION[$key]      =    $data[$key];
                $_SESSION["message_ok"] = "Login Successfully! Welcome, ".$data[$field4];

                echo"<script>
                        window.location.href='$location';
                    </script>";
            } else {
                die("<script>
                        alert('Error reset OTP.". mysqli_error($conn)."');
                        window.location.href='login.php';
                    </script>");
            } 
        } else {
            // Password is incorrect
            echo "<script>alert('Invalid password.');
            window.history.back();</script>";
        }

    }
    else
    {
        # Failed to Login
        echo"<script>
                alert('Login Unsuccessful. Please try again later.');
                window.location.href = 'index.php';
            </script>";
    }

    # Close database connection.
    mysqli_close($conn);
?>
 