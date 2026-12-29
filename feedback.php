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
        $comment  =  trim((string) ($_POST['comment'] ?? ''));
        $customerID = (isset($_SESSION['userType'], $_SESSION['userID'])
            && $_SESSION['userType'] === 'Customer')
            ? (int) $_SESSION['userID']
            : null;
        if ($comment === '') {
            echo "<script>alert('Please enter a message.'); window.history.back();</script>";
            mysqli_close($conn);
            exit;
        }
        # Save record feedback
        $data_record = "INSERT INTO feedback (customerID, comment) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $data_record);
        mysqli_stmt_bind_param($stmt, "is", $customerID, $comment);
        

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
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);
?>
