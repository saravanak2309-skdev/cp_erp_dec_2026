<?php
mysqli_report(MYSQLI_REPORT_OFF);
session_start();
require __DIR__ . '/require_login.php';
include_once __DIR__ . '/../connect_db.php';

header('Content-Type: application/json');

$jc = isset($_GET['jc']) ? mysqli_real_escape_string($connection, trim($_GET['jc'])) : '';
$paid = false;

if ($jc) {
    $r = mysqli_query($connection,
        "SELECT id FROM canara_transactions WHERE jobcard_no='$jc' AND status='SUCCESS'
            AND (payment_source IS NULL OR payment_source<>'JC') LIMIT 1");
    if ($r && mysqli_num_rows($r) > 0) {
        $paid = true;
    }
}

echo json_encode(['paid' => $paid]);
?>
