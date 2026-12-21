<?php

require 'koneksi.php';

$user = userDariToken($koneksi);
$idGame = (int) ($_POST['id_game'] ?? 0);

if (!gameMilik($koneksi, $idGame, $user['id_user'])) {
    jawab(false, 'Game tidak ditemukan atau bukan milik studio kamu', [], 403);
}

$judul = trim($_POST['judul_game'] ?? '');
$genre = trim($_POST['genre'] ?? '');
$harga = max(0, (int) ($_POST['harga_game'] ?? 0));
$deskripsi = trim($_POST['deskripsi'] ?? '');

if ($judul === '' || $genre === '') {
    jawab(false, 'Judul dan genre wajib diisi');
}

$stmt = $koneksi->prepare(
    'UPDATE tb_game SET judul_game = ?, genre = ?, harga_game = ?, deskripsi = ? WHERE id_game = ?'
);
$stmt->bind_param('ssisi', $judul, $genre, $harga, $deskripsi, $idGame);

if (!$stmt->execute()) {
    jawab(false, 'Game gagal diubah ' . $stmt->error);
}

$daftarHapus = array_filter(array_map('intval', explode(',', $_POST['hapus_gambar'] ?? '')));
foreach ($daftarHapus as $idGambar) {
    $cari = $koneksi->prepare('SELECT path FROM tb_game_gambar WHERE id_gambar = ? AND id_game = ?');
    $cari->bind_param('ii', $idGambar, $idGame);
    $cari->execute();
    $baris = $cari->get_result()->fetch_assoc();

    if ($baris) {
        $hapus = $koneksi->prepare('DELETE FROM tb_game_gambar WHERE id_gambar = ?');
        $hapus->bind_param('i', $idGambar);
        $hapus->execute();
        hapusBerkas($baris['path']);
    }
}

$hitung = $koneksi->prepare('SELECT COUNT(*) AS jumlah FROM tb_game_gambar WHERE id_game = ?');
$hitung->bind_param('i', $idGame);
$hitung->execute();
$sisa = (int) $hitung->get_result()->fetch_assoc()['jumlah'];

$jumlahGambar = simpanGambarGame($koneksi, $idGame, $sisa);

jawab(true, 'Game berhasil diubah', ['jumlah_gambar_baru' => $jumlahGambar]);
