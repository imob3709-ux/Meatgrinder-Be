<?php

header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = new mysqli('localhost', 'root', '', 'db_zerokan');

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'status' => 'error',
        'message' => 'Koneksi database gagal'
    ]);
    exit;
}

$koneksi->set_charset('utf8mb4');

require_once __DIR__ . '/helper.php';
