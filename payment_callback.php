<?php
/**
 * toyyibPay server callback.
 *
 * Session-free on purpose: the gateway's POST carries no browser cookie, which
 * is why the callback used to point at a customer page and never worked. The
 * posted status is ignored; dcss_toyyib_settle() asks the gateway what actually
 * happened and updates the booking at most once.
 */
require_once __DIR__ . '/app/payments.php';
require_once __DIR__ . '/app/connection.php';

http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');

$billcode = trim((string) ($_POST['billcode'] ?? $_GET['billcode'] ?? ''));
if ($billcode === '') {
    echo 'IGNORED';
    exit;
}

$customize = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT * FROM customize LIMIT 1')) ?: [];
$result    = dcss_toyyib_settle($conn, $customize, $billcode);

echo $result['ok'] ? 'OK' : 'PENDING';
