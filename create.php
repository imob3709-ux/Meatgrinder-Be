<?php

require 'koneksi.php';
require_once __DIR__ . '/fcm_helper.php';

$user = userDariToken($koneksi);
$studio = studioMilik($koneksi, $user['id_user']);

if (!$studio) {
    jawab(false, 'Daftarkan studio dulu sebelum drop game', [], 403);
}

$judul = trim($_POST['judul_game'] ?? '');
$genre = trim($_POST['genre'] ?? '');
$harga = max(0, (int) ($_POST['harga_game'] ?? 0));
$deskripsi = trim($_POST['deskripsi'] ?? '');

if ($judul === '' || $genre === '') {
    jawab(false, 'Judul dan genre wajib diisi');
}

$stmt = $koneksi->prepare(
    'INSERT INTO tb_game (id_studio, judul_game, genre, harga_game, deskripsi) VALUES (?, ?, ?, ?, ?)'
);
$stmt->bind_param('issis', $studio['id_studio'], $judul, $genre, $harga, $deskripsi);

if (!$stmt->execute()) {
    jawab(false, 'Game gagal ditambahkan ' . $stmt->error);
}

$idGame = $koneksi->insert_id;
$jumlahGambar = simpanGambarGame($koneksi, $idGame, 0);

kirimNotifikasiKeTopik(
    $koneksi,
    'game_baru',
    'game_baru',
    'Game baru dari ' . $studio['nama_studio'],
    $judul . ' baru saja di-drop.',
    $idGame
);

jawab(true, 'Game berhasil ditambahkan', ['jumlah_gambar' => $jumlahGambar]);
