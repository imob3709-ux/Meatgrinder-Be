<?php

require 'koneksi.php';

$user = userDariToken($koneksi);
$nominal = (int) ($_POST['nominal'] ?? 0);

if ($nominal < 1000 || $nominal > 50000000) {
    jawab(false, 'Nominal donasi tidak valid');
}

$stmt = $koneksi->prepare('INSERT INTO tb_donasi (id_user, nominal) VALUES (?, ?)');
$stmt->bind_param('ii', $user['id_user'], $nominal);

if (!$stmt->execute()) {
    jawab(false, 'Donasi gagal dicatat ' . $stmt->error);
}

jawab(true, 'Donasi berhasil dicatat');
