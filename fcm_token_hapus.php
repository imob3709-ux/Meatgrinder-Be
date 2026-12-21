<?php

require 'koneksi.php';

$user = userDariToken($koneksi);
$fcmToken = trim($_POST['fcm_token'] ?? '');

$stmt = $koneksi->prepare('DELETE FROM tb_fcm_token WHERE fcm_token = ? AND id_user = ?');
$stmt->bind_param('si', $fcmToken, $user['id_user']);
$stmt->execute();

jawab(true, 'Token FCM dihapus');
