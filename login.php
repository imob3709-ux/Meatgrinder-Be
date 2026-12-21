<?php

require 'koneksi.php';

$idToken = $_POST['id_token'] ?? '';
if (empty($idToken)) {
    jawab(false, 'Token kosong!');
}

$url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
$context = stream_context_create(['http' => ['ignore_errors' => true]]);
$response = file_get_contents($url, false, $context);
$userData = json_decode($response, true);

if (!is_array($userData) || isset($userData['error']) || !isset($userData['email'])) {
    jawab(false, 'Token tidak valid!');
}

if (($userData['email_verified'] ?? 'false') !== 'true') {
    jawab(false, 'Email Google belum terverifikasi!');
}

$email = $userData['email'];
$nama = $userData['name'] ?? $email;

$cek = $koneksi->prepare('SELECT id_user, nama, email FROM tb_users WHERE email = ?');
$cek->bind_param('s', $email);
$cek->execute();
$user = $cek->get_result()->fetch_assoc();

if (!$user) {
    $simpan = $koneksi->prepare('INSERT INTO tb_users (nama, email) VALUES (?, ?)');
    $simpan->bind_param('ss', $nama, $email);
    if (!$simpan->execute()) {
        jawab(false, 'Gagal menyimpan akun ' . $simpan->error);
    }
    $user = ['id_user' => $koneksi->insert_id, 'nama' => $nama, 'email' => $email];
    $pesan = 'Akun baru berhasil didaftarkan di ZeroKan!';
} else {
    $pesan = 'Selamat datang kembali!';
}

$token = bin2hex(random_bytes(32));
$ubah = $koneksi->prepare('UPDATE tb_users SET api_token = ? WHERE id_user = ?');
$ubah->bind_param('si', $token, $user['id_user']);
$ubah->execute();

jawab(true, $pesan, ['token' => $token, 'akun' => dataAkun($koneksi, $user)]);
