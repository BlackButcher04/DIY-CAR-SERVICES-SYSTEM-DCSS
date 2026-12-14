<?php
    require_once __DIR__ . '/app/security.php';
    dcss_session_start();
    include('app/connection.php');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !dcss_csrf_verify()) {
        http_response_code(403);
        die("<script>alert('Your session expired. Reload the page and try again.');
        window.location.href='index.php';</script>");
    }

    # menyemak kewujudan data POST
    if(isset($_POST['send']))
    {
        # grab dataPOST
        $name     =  mysqli_real_escape_string($conn,$_POST['name']);
        $email    =  mysqli_real_escape_string($conn,$_POST['email']);
        $subject  =  mysqli_real_escape_string($conn,$_POST['subject']);
        $comment  =  mysqli_real_escape_string($conn,$_POST['comment']);
        date_default_timezone_set("Asia/Kuala_Lumpur");
        $date     =  date("Y/m/d");
        $time     =  date("h:i:sa");
        # Save record feedback
        $data_record = "INSERT INTO feedback (name, email, subject, comment, comment_date, comment_time)
                        VALUES (?,?,?,?,?,?)";
        $stmt = mysqli_prepare($conn, $data_record);
        mysqli_stmt_bind_param($stmt, "ssssss", $name, $email, $subject, $comment, $date, $time);
        

        # verify the execution
        if(mysqli_stmt_execute($stmt))
        {
            # data add successful
            echo "<script>
                    alert('Your feedback send Successfully.');
                    window.location.href = 'index.php';
                </script>";
        }
        else
        {
            # data add unsuccessful
            error_log("feedback: " . mysqli_error($conn));
            echo "<script>
                    alert('Your feedback send Unuccessfully.');
                    window.history.back();
                </script>";
        }
    }
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
?>
