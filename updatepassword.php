<?php
include "connection.php"; // Include your database connection file

// Check if the email and new password are set in the POST request
if (isset($_POST['email']) && isset($_POST['new_password']) && isset($_POST['confirm_password'])) {
    $email = $_POST['email'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if new password and confirm password match
    if ($new_password === $confirm_password) {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Update the password in the database (assuming you have a 'users' table)
        $stmt = mysqli_prepare($conn, "UPDATE customer SET pass = ? WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);

        if (mysqli_stmt_execute($stmt)) {
            die("<script>
                    alert('Password changed successfully.');
                    window.location.href='login.php';
                </script>");
        } else {
            die("<script>
                    alert('Failed to change password. Please try again.');
                    window.location.href='login.php';
                </script>");
        }

        mysqli_stmt_close($stmt);
    } else {
        die("<script>
                alert('Passwords do not match.');
                window.history.back()';
            </script>");
    }
} else {
    die("<script>
            alert('Email and password are required.');
            window.location.href='login.php';
        </script>");
}

// Close the database connection
mysqli_close($conn);
?>