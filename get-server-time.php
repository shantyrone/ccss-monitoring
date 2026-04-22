<?php
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');
echo json_encode([
    'server_time' => date('Y-m-d H:i:s'),
    'timezone' => date_default_timezone_get()
]);
?>