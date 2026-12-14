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
?>
