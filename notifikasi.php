<?php

require 'koneksi.php';

$user = userDariToken($koneksi);

$stmt = $koneksi->prepare(
    'SELECT id_notifikasi, jenis, judul, isi, id_game, created_at
     FROM tb_notifikasi
     WHERE id_user = ? OR id_user IS NULL
     ORDER BY id_notifikasi DESC
     LIMIT 50'
);
$stmt->bind_param('i', $user['id_user']);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

jawab(true, 'OK', ['notifikasi' => $daftar]);
