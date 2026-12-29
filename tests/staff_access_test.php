<?php
require_once __DIR__ . '/../app/access.php';
$cases = [
    [null, false, false],
    [['userType'=>'Admin','access_status'=>'Approved'], true, true],
    [['userType'=>'Subadmin','access_status'=>'Pending'], false, false],
    [['userType'=>'Subadmin','access_status'=>'Approved'], true, false],
    [['userType'=>'Subadmin','access_status'=>'Rejected'], false, false],
    [['userType'=>'Subadmin','access_status'=>'Revoked'], false, false],
    [['userType'=>'Customer','access_status'=>'Approved'], false, false],
];
foreach ($cases as $i=>$case) {
    if (dcss_staff_allowed($case[0]) !== $case[1] || dcss_staff_allowed($case[0],true) !== $case[2]) {
        fwrite(STDERR,"Access case $i failed\n"); exit(1);
    }
}
$schema=file_get_contents(__DIR__ . '/../database/dcss.sql');
$upgrade=file_get_contents(__DIR__ . '/../database/upgrades/2026-12-28-staff-access-audit.sql');
foreach (['Subadmin','access_status','audit_event'] as $part) {
    if (!str_contains($schema,$part) || !str_contains($upgrade,$part)) { fwrite(STDERR,"Missing schema $part\n"); exit(1); }
}
echo "7 access cases and schema declarations passed\n";

$permissionUpgrade=file_get_contents(__DIR__ . '/../database/upgrades/2026-12-28-staff-permissions.sql');
foreach (['staff_permission','dashboard','email_settings'] as $part) { if (!str_contains($schema,$part) || !str_contains($permissionUpgrade,$part)) { fwrite(STDERR, 'Missing permission schema '.$part); exit(1); } }
if (dcss_staff_route_permission('actions/done_service.php') !== 'bookings' || dcss_staff_route_permission('user_access_control.php') !== null) { fwrite(STDERR, 'Route permission map failed'); exit(1); }

