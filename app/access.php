<?php
function dcss_staff_record(mysqli $conn, int $id): ?array {
    $stmt = mysqli_prepare($conn, "SELECT u.userID, u.userType, a.access_status FROM user u JOIN admin a ON a.userID=u.userID WHERE u.userID=? AND u.userType IN ('Admin','Subadmin') LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}
function dcss_staff_by_email(mysqli $conn, string $email): ?array {
    $stmt = mysqli_prepare($conn, "SELECT u.userID, u.userType, a.access_status FROM user u JOIN admin a ON a.userID=u.userID WHERE u.email=? AND u.userType IN ('Admin','Subadmin') LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}
function dcss_staff_allowed(?array $row, bool $ownerOnly=false): bool {
    return $row !== null && ($row['userType'] === 'Admin' || (!$ownerOnly && $row['userType'] === 'Subadmin' && $row['access_status'] === 'Approved'));
}
function dcss_staff_route_permission(string $route): ?string {
    static $routes = [
        'landing.php' => 'account', 'account_settings.php' => 'account',
        'actions/account_update.php' => 'account', 'actions/password_reset.php' => 'account',
        'dashboard.php' => 'dashboard',
        'booking_list.php' => 'bookings', 'past_booking_list.php' => 'bookings',
        'actions/pending_service.php' => 'bookings', 'actions/in_progress_service.php' => 'bookings',
        'actions/done_service.php' => 'bookings',
        'payment_records.php' => 'payment_records', 'done_report.php' => 'service_pdf_report',
        'services_list.php' => 'services_crud', 'services_add.php' => 'services_crud',
        'services_update.php' => 'services_crud', 'actions/services_add.php' => 'services_crud',
        'actions/services_update.php' => 'services_crud', 'actions/services_delete.php' => 'services_crud',
        'website_preferences.php' => 'website_preferences', 'actions/website_preferences.php' => 'website_preferences',
        'operations_settings.php' => 'operations_settings', 'actions/operations_settings.php' => 'operations_settings',
        'payment_account.php' => 'payment_gateway', 'actions/payment_account.php' => 'payment_gateway',
        'email_settings.php' => 'email_settings', 'actions/email_settings.php' => 'email_settings',
    ];
    return $routes[$route] ?? null;
}
function dcss_staff_permission_keys(): array {
    return ['dashboard', 'bookings', 'payment_records', 'service_pdf_report', 'services_crud', 'website_preferences', 'operations_settings', 'payment_gateway', 'email_settings'];
}
function dcss_staff_can(mysqli $conn, array $staff, string $permission): bool {
    if ($staff['userType'] === 'Admin') return true;
    if ($permission === 'account') return true;
    if (!in_array($permission, dcss_staff_permission_keys(), true)) return false;
    $stmt = mysqli_prepare($conn, 'SELECT 1 FROM staff_permission WHERE userID=? AND permission_key=? LIMIT 1');
    if (!$stmt) return false;
    $id = (int)$staff['userID'];
    mysqli_stmt_bind_param($stmt, 'is', $id, $permission);
    mysqli_stmt_execute($stmt);
    $allowed = (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $allowed;
}
function dcss_require_staff(mysqli $conn, bool $ownerOnly=false): array {
    $id = (int)($_SESSION['adminID'] ?? 0);
    $row = $id ? dcss_staff_record($conn, $id) : null;
    if (!dcss_staff_allowed($row, $ownerOnly)) {
        if ($id && $row) {
            require_once __DIR__ . '/audit.php';
            dcss_audit($conn, $row['userType'], $id, 'access', 'console', null, 'Denied');
        }
        http_response_code(403);
        exit('Access denied. Please sign in with an approved account.');
    }
    return $row;
}
