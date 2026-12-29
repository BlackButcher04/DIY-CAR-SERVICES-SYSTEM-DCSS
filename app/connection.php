<?php
    require_once __DIR__ . '/env.php'; // loads a project-root .env, if present

    // Credentials come from the environment. The defaults keep a local Laragon
    // install working out of the box; never deploy with them.
    $servername = getenv('DCSS_DB_HOST') ?: 'localhost';
    $userdb     = getenv('DCSS_DB_USER') ?: 'root';
    $passdb     = getenv('DCSS_DB_PASS');
    if ($passdb === false) {
        $passdb = 'root';
    }
    $namedb     = getenv('DCSS_DB_NAME') ?: 'dcss';

    //create conn
    $conn = mysqli_connect($servername, $userdb, $passdb, $namedb);

    //check conn
    if(!$conn){
        // Never show the reason: it can disclose host and user names.
        error_log('dcss: database connection failed: ' . mysqli_connect_error());
        http_response_code(500);
        die("Service temporarily unavailable.");
    }

    if (!mysqli_set_charset($conn, 'utf8mb4')) {
        error_log('dcss: could not switch the connection to utf8mb4');
    }
    // Every direct console endpoint includes this connection, including actions
    // and the PDF report. Recheck the database on every request for revocation.
    $dcssScript = str_replace('\\', '/', (string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $dcssAdminRoot = str_replace('\\', '/', dirname(__DIR__) . '/admin/');
    if (str_starts_with($dcssScript, $dcssAdminRoot) && !str_contains($dcssScript, '/tcpdf/')) {
        require_once __DIR__ . '/security.php';
        require_once __DIR__ . '/access.php';
        dcss_session_start();
        $dcssRelative = substr($dcssScript, strlen($dcssAdminRoot));
        $dcssOwnerOnly = in_array($dcssRelative, ['user_access_control.php', 'audit_customer.php', 'audit_staff.php', 'audit_view.php', 'actions/user_access_action.php'], true);
        $dcssStaff = dcss_require_staff($conn, $dcssOwnerOnly);
        if ($dcssStaff['userType'] === 'Subadmin') {
            $dcssPermission = dcss_staff_route_permission($dcssRelative);
            if ($dcssPermission === null || !dcss_staff_can($conn, $dcssStaff, $dcssPermission)) {
                require_once __DIR__ . '/audit.php';
                dcss_audit($conn, 'Subadmin', (int)$dcssStaff['userID'], 'access', 'console', null, 'Denied');
                http_response_code(403);
                exit('Access denied for this console page or action. Your session is still active.');
            }
        }
    }
?>
