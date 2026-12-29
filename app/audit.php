<?php
/** Fixed labels and numeric IDs only. Never pass submitted values or secrets. */
function dcss_audit(mysqli $conn, string $role, ?int $actorId, string $action, string $resource, ?int $resourceId, string $outcome='Success'): void {
    if (!in_array($role, ['Customer','Admin','Subadmin','Guest'], true) || !preg_match('/^[a-z_]{1,48}$/', $action) || !preg_match('/^[a-z_]{1,48}$/', $resource) || !in_array($outcome, ['Success','Denied','Failed'], true)) return;
    $stream = in_array($role, ['Customer','Guest'], true) ? 'Customer' : 'Staff';
    try {
        $stmt = mysqli_prepare($conn, 'INSERT INTO audit_event (stream,actor_id,actor_role,action,resource,resource_id,outcome) VALUES (?,?,?,?,?,?,?)');
        mysqli_stmt_bind_param($stmt, 'sisssis', $stream, $actorId, $role, $action, $resource, $resourceId, $outcome);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (Throwable $e) { error_log('dcss: audit insert failed'); }
}
function dcss_audit_session(mysqli $conn, string $action, string $resource, ?int $resourceId, string $outcome='Success'): void {
    dcss_audit($conn, (string)($_SESSION['userType'] ?? 'Guest'), isset($_SESSION['userID']) ? (int)$_SESSION['userID'] : null, $action, $resource, $resourceId, $outcome);
}
