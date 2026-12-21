<?php

require 'koneksi.php';
require_once __DIR__ . '/fcm_helper.php';

$user = userDariToken($koneksi);

$nama = trim($_POST['nama_studio'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');

if ($nama === '' || mb_strlen($nama) > 60) {
    jawab(false, 'Nama studio wajib diisi (maksimal 60 karakter)');
}
if (mb_strlen($deskripsi) > 500) {
    jawab(false, 'Deskripsi studio maksimal 500 karakter');
}

$berkasLogo = daftarFile('logo')[0] ?? null;
$adaLogo = $berkasLogo && ($berkasLogo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$logoBaru = $adaLogo ? simpanGambar($berkasLogo, 'studio') : null;

if ($adaLogo && !$logoBaru) {
    jawab(false, 'Logo harus berformat JPG, PNG, atau WebP dengan ukuran maksimal 3 MB');
}

$studio = studioMilik($koneksi, $user['id_user']);

if (!$studio) {
    if (!$logoBaru) {
        jawab(false, 'Logo studio wajib diunggah');
    }

    $stmt = $koneksi->prepare('INSERT INTO tb_studio (id_user, nama_studio, deskripsi, logo_path) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isss', $user['id_user'], $nama, $deskripsi, $logoBaru);

    if (!$stmt->execute()) {
        hapusBerkas($logoBaru);
        if ($stmt->errno == 1062) {
            jawab(false, 'Nama studio sudah dipakai');
        }
        jawab(false, 'Studio gagal didaftarkan ' . $stmt->error);
    }

    kirimNotifikasiKeUser(
        $koneksi,
        $user['id_user'],
        'studio',
        'Studio terdaftar',
        'Studio ' . $nama . ' resmi terdaftar. Kamu sekarang bisa drop game.'
    );

    jawab(true, 'Studio berhasil didaftarkan', ['akun' => dataAkun($koneksi, $user)]);
}

if ($logoBaru) {
    $stmt = $koneksi->prepare('UPDATE tb_studio SET nama_studio = ?, deskripsi = ?, logo_path = ? WHERE id_studio = ?');
    $stmt->bind_param('sssi', $nama, $deskripsi, $logoBaru, $studio['id_studio']);
} else {
    $stmt = $koneksi->prepare('UPDATE tb_studio SET nama_studio = ?, deskripsi = ? WHERE id_studio = ?');
    $stmt->bind_param('ssi', $nama, $deskripsi, $studio['id_studio']);
}

if (!$stmt->execute()) {
    hapusBerkas($logoBaru);
    if ($stmt->errno == 1062) {
        jawab(false, 'Nama studio sudah dipakai');
    }
    jawab(false, 'Studio gagal diubah ' . $stmt->error);
}

if ($logoBaru) {
    hapusBerkas($studio['logo_path']);
}

jawab(true, 'Profil studio berhasil diubah', ['akun' => dataAkun($koneksi, $user)]);
