<?php

require 'koneksi.php';
require_once __DIR__ . '/fcm_helper.php';

$user = userDariToken($koneksi);
$idGame = (int) ($_POST['id_game'] ?? 0);

$cari = $koneksi->prepare(
    'SELECT g.judul_game, s.id_user AS id_pemilik
     FROM tb_game g
     JOIN tb_studio s ON g.id_studio = s.id_studio
     WHERE g.id_game = ?'
);
$cari->bind_param('i', $idGame);
$cari->execute();
$game = $cari->get_result()->fetch_assoc();

if (!$game) {
    jawab(false, 'Game tidak ditemukan', [], 404);
}

$simpan = $koneksi->prepare('INSERT IGNORE INTO tb_unduhan (id_user, id_game) VALUES (?, ?)');
$simpan->bind_param('ii', $user['id_user'], $idGame);
$simpan->execute();
$baru = $simpan->affected_rows > 0;

if ($baru && $game['id_pemilik'] && (int) $game['id_pemilik'] !== (int) $user['id_user']) {
    kirimNotifikasiKeUser(
        $koneksi,
        (int) $game['id_pemilik'],
        'unduhan',
        'Game kamu diambil',
        $game['judul_game'] . ' baru saja masuk koleksi seorang pelanggan.',
        $idGame
    );
}

jawab(true, 'Unduhan dicatat', ['baru' => $baru]);
