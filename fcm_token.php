<?php

require 'koneksi.php';

$user = userDariToken($koneksi);
$fcmToken = trim($_POST['fcm_token'] ?? '');

if ($fcmToken === '' || strlen($fcmToken) > 512) {
    jawab(false, 'Token FCM tidak valid');
}

$stmt = $koneksi->prepare(
    'INSERT INTO tb_fcm_token (id_user, fcm_token) VALUES (?, ?) ON DUPLICATE KEY UPDATE id_user = VALUES(id_user)'
);
$stmt->bind_param('is', $user['id_user'], $fcmToken);

if (!$stmt->execute()) {
    jawab(false, 'Token FCM gagal disimpan ' . $stmt->error);
}

jawab(true, 'Token FCM tersimpan');
