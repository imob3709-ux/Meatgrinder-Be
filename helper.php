<?php

define('MAKS_GAMBAR', 6);
define('MAKS_UKURAN_GAMBAR', 3 * 1024 * 1024);

function jawab($ok, $pesan, $tambahan = [], $kode = 200)
{
    http_response_code($kode);
    echo json_encode(array_merge([
        'success' => $ok,
        'status' => $ok ? 'success' : 'error',
        'message' => $pesan,
    ], $tambahan));
    exit;
}

function ambilToken()
{
    if (!empty($_POST['token'])) return $_POST['token'];
    if (!empty($_GET['token'])) return $_GET['token'];
    return '';
}

function userDariToken($koneksi)
{
    $token = ambilToken();
    if ($token === '') jawab(false, 'Belum login', [], 401);

    $stmt = $koneksi->prepare('SELECT id_user, nama, email FROM tb_users WHERE api_token = ?');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) jawab(false, 'Sesi tidak valid, silakan login lagi', [], 401);
    return $user;
}

function studioMilik($koneksi, $idUser)
{
    $stmt = $koneksi->prepare('SELECT id_studio, nama_studio, deskripsi, logo_path FROM tb_studio WHERE id_user = ?');
    $stmt->bind_param('i', $idUser);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function dataAkun($koneksi, $user)
{
    $studio = studioMilik($koneksi, $user['id_user']);
    return [
        'id' => (int) $user['id_user'],
        'nama' => $user['nama'],
        'email' => $user['email'],
        'studio' => $studio ? [
            'id' => (int) $studio['id_studio'],
            'nama' => $studio['nama_studio'],
            'deskripsi' => $studio['deskripsi'],
            'logo' => $studio['logo_path'],
        ] : null,
    ];
}

function gameMilik($koneksi, $idGame, $idUser)
{
    $stmt = $koneksi->prepare(
        'SELECT g.id_game FROM tb_game g JOIN tb_studio s ON g.id_studio = s.id_studio WHERE g.id_game = ? AND s.id_user = ?'
    );
    $stmt->bind_param('ii', $idGame, $idUser);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function daftarFile($kunci)
{
    if (!isset($_FILES[$kunci])) return [];

    $f = $_FILES[$kunci];
    $hasil = [];

    if (is_array($f['name'])) {
        foreach ($f['name'] as $i => $nama) {
            $hasil[] = [
                'name' => $nama,
                'tmp_name' => $f['tmp_name'][$i],
                'error' => $f['error'][$i],
                'size' => $f['size'][$i],
            ];
        }
    } else {
        $hasil[] = $f;
    }

    return $hasil;
}

function simpanGambar($file, $subfolder)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAKS_UKURAN_GAMBAR) return null;

    $info = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($info, $file['tmp_name']);
    finfo_close($info);

    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($ekstensi[$mime])) return null;

    $folder = __DIR__ . '/uploads/' . $subfolder;
    if (!is_dir($folder)) mkdir($folder, 0775, true);

    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi[$mime];
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $nama)) return null;

    return 'uploads/' . $subfolder . '/' . $nama;
}

function hapusBerkas($path)
{
    if (!$path) return;

    $penuh = realpath(__DIR__ . '/' . $path);
    $dasar = realpath(__DIR__ . '/uploads');

    if ($penuh && $dasar && strpos($penuh, $dasar) === 0 && is_file($penuh)) {
        unlink($penuh);
    }
}

function simpanGambarGame($koneksi, $idGame, $sudahAda)
{
    $tersimpan = 0;

    foreach (daftarFile('gambar') as $file) {
        if ($sudahAda + $tersimpan >= MAKS_GAMBAR) break;

        $path = simpanGambar($file, 'game');
        if (!$path) continue;

        $urutan = $sudahAda + $tersimpan;
        $stmt = $koneksi->prepare('INSERT INTO tb_game_gambar (id_game, path, urutan) VALUES (?, ?, ?)');
        $stmt->bind_param('isi', $idGame, $path, $urutan);
        $stmt->execute();
        $tersimpan++;
    }

    return $tersimpan;
}
