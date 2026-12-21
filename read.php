<?php

require 'koneksi.php';

$query = $koneksi->query(
    'SELECT g.id_game, g.judul_game, g.genre, g.harga_game, g.deskripsi, g.rating, g.id_studio, s.nama_studio, s.logo_path
     FROM tb_game g
     JOIN tb_studio s ON g.id_studio = s.id_studio
     ORDER BY g.id_game DESC'
);
$data = $query ? $query->fetch_all(MYSQLI_ASSOC) : [];

$gambar = [];
$queryGambar = $koneksi->query('SELECT id_gambar, id_game, path FROM tb_game_gambar ORDER BY id_game, urutan, id_gambar');
if ($queryGambar) {
    foreach ($queryGambar->fetch_all(MYSQLI_ASSOC) as $baris) {
        $gambar[$baris['id_game']][] = [
            'id' => (int) $baris['id_gambar'],
            'path' => $baris['path'],
        ];
    }
}

foreach ($data as &$game) {
    $game['gambar'] = $gambar[$game['id_game']] ?? [];
}
unset($game);

echo json_encode($data);
