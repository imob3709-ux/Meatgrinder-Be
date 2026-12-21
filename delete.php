<?php

require 'koneksi.php';

$user = userDariToken($koneksi);
$idGame = (int) ($_POST['id_game'] ?? 0);

if (!gameMilik($koneksi, $idGame, $user['id_user'])) {
    jawab(false, 'Game tidak ditemukan atau bukan milik studio kamu', [], 403);
}

$cari = $koneksi->prepare('SELECT path FROM tb_game_gambar WHERE id_game = ?');
$cari->bind_param('i', $idGame);
$cari->execute();
$daftarPath = $cari->get_result()->fetch_all(MYSQLI_ASSOC);

$hapusGambar = $koneksi->prepare('DELETE FROM tb_game_gambar WHERE id_game = ?');
$hapusGambar->bind_param('i', $idGame);
$hapusGambar->execute();

$stmt = $koneksi->prepare('DELETE FROM tb_game WHERE id_game = ?');
$stmt->bind_param('i', $idGame);

if (!$stmt->execute()) {
    jawab(false, 'Game gagal dihapus ' . $stmt->error);
}

foreach ($daftarPath as $baris) {
    hapusBerkas($baris['path']);
}

jawab(true, 'Game berhasil dihapus');
