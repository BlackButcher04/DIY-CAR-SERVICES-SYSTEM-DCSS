<?php
require_once __DIR__ . '/../../app/security.php';
dcss_session_start();
require_once __DIR__ . '/../../app/connection.php';
require_once __DIR__ . '/../../app/audit.php';
dcss_require_staff($conn, true);
dcss_require_post('../user_access_control.php');
$op = (string)($_POST['operation'] ?? '');
if ($op === 'create') {
    $first = trim((string)($_POST['first_name'] ?? ''));
    $last = trim((string)($_POST['last_name'] ?? ''));
    $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string)($_POST['password'] ?? '');
    if ($first === '' || $last === '' || strlen($first)>100 || strlen($last)>100 || !$email || strlen($email)>190 || strlen($password)<8 || !preg_match('/[a-z]/',$password) || !preg_match('/[A-Z]/',$password) || !preg_match('/\d/',$password)) {
        $_SESSION['access_message']='Enter valid names, email and a password with 8 characters, upper and lower case letters, and a number.';
    } else {
        try {
            $duplicate=mysqli_prepare($conn,"SELECT userID FROM user WHERE email=? AND userType IN ('Admin','Subadmin') LIMIT 1");
            mysqli_stmt_bind_param($duplicate,'s',$email); mysqli_stmt_execute($duplicate);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($duplicate))) throw new RuntimeException('Staff email exists');
            mysqli_begin_transaction($conn);
            $hash=password_hash($password,PASSWORD_DEFAULT);
            $stmt=mysqli_prepare($conn,"INSERT INTO user (firstName,lastName,email,password,userType) VALUES (?,?,?,?,'Subadmin')");
            mysqli_stmt_bind_param($stmt,'ssss',$first,$last,$email,$hash);
            mysqli_stmt_execute($stmt);
            $id=mysqli_insert_id($conn);
            $stmt=mysqli_prepare($conn,"INSERT INTO admin (userID,access_status) VALUES (?,'Pending')");
            mysqli_stmt_bind_param($stmt,'i',$id);
            mysqli_stmt_execute($stmt);
            mysqli_commit($conn);
            dcss_audit_session($conn,'create','subadmin',$id);
            $_SESSION['access_message']='Pending subadmin created. Share the temporary password securely.';
        } catch (Throwable $e) { mysqli_rollback($conn); $_SESSION['access_message']='Could not create the subadmin. Check whether the email is already used.'; }
    }
} elseif ($op === 'permissions') {
    $id=filter_var($_POST['user_id'] ?? null,FILTER_VALIDATE_INT);
    $requested=$_POST['permissions'] ?? [];
    if ($id && is_array($requested) && count($requested) <= count(dcss_staff_permission_keys()) &&
        count($requested) === count(array_unique($requested)) &&
        !array_diff($requested, dcss_staff_permission_keys())) {
        try {
            mysqli_begin_transaction($conn);
            $lock=mysqli_prepare($conn,"SELECT a.userID FROM admin a JOIN user u ON u.userID=a.userID WHERE a.userID=? AND u.userType='Subadmin' FOR UPDATE");
            mysqli_stmt_bind_param($lock,'i',$id); mysqli_stmt_execute($lock);
            if (!mysqli_fetch_assoc(mysqli_stmt_get_result($lock))) throw new RuntimeException('Unknown subadmin');
            $old=[];
            $select=mysqli_prepare($conn,'SELECT permission_key FROM staff_permission WHERE userID=?');
            mysqli_stmt_bind_param($select,'i',$id); mysqli_stmt_execute($select);
            $result=mysqli_stmt_get_result($select);
            while ($grant=mysqli_fetch_assoc($result)) $old[]=$grant['permission_key'];
            $remove=mysqli_prepare($conn,'DELETE FROM staff_permission WHERE userID=? AND permission_key=?');
            $add=mysqli_prepare($conn,'INSERT INTO staff_permission (userID,permission_key) VALUES (?,?)');
            foreach (array_diff($old,$requested) as $key) { mysqli_stmt_bind_param($remove,'is',$id,$key); mysqli_stmt_execute($remove); }
            foreach (array_diff($requested,$old) as $key) { mysqli_stmt_bind_param($add,'is',$id,$key); mysqli_stmt_execute($add); }
            mysqli_commit($conn);
            foreach (array_diff($requested,$old) as $key) dcss_audit_session($conn,'grant_permission',$key,$id);
            foreach (array_diff($old,$requested) as $key) dcss_audit_session($conn,'revoke_permission',$key,$id);
            $_SESSION['access_message']='Permissions saved. Changes take effect on the next request.';
        } catch (Throwable $e) { mysqli_rollback($conn); $_SESSION['access_message']='Could not save permissions.'; }
    } else $_SESSION['access_message']='Invalid permission selection.';
} elseif (in_array($op,['approve','reject','revoke'],true)) {
    $id=filter_var($_POST['user_id'] ?? null,FILTER_VALIDATE_INT);
    $from=$op==='revoke' ? 'Approved' : 'Pending';
    $to=['approve'=>'Approved','reject'=>'Rejected','revoke'=>'Revoked'][$op];
    if ($id && $id>0) {
        $stmt=mysqli_prepare($conn,"UPDATE admin a JOIN user u ON u.userID=a.userID SET a.access_status=? WHERE a.userID=? AND a.access_status=? AND u.userType='Subadmin'");
        mysqli_stmt_bind_param($stmt,'sis',$to,$id,$from);
        mysqli_stmt_execute($stmt);
        $changed=mysqli_stmt_affected_rows($stmt)===1;
        dcss_audit_session($conn,$op,'subadmin',$id,$changed?'Success':'Denied');
        $_SESSION['access_message']=$changed ? 'Access updated.' : 'Account state changed; reload and try again.';
    }
}
header('Location: ../user_access_control.php'); exit;
