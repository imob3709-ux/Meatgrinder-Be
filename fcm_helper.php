<?php

require_once __DIR__ . '/fcm_config.php';

function base64urlEncode($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function ambilAccessTokenFcm()
{
    $berkasCache = sys_get_temp_dir() . '/zerokan_fcm_token.json';

    if (is_file($berkasCache)) {
        $cache = json_decode(file_get_contents($berkasCache), true);
        if (is_array($cache) && ($cache['exp'] ?? 0) > time() + 60) {
            return $cache['token'];
        }
    }

    if (!is_file(SERVICE_ACCOUNT_PATH)) return null;

    $akun = json_decode(file_get_contents(SERVICE_ACCOUNT_PATH), true);
    if (!is_array($akun) || empty($akun['client_email']) || empty($akun['private_key'])) return null;

    $sekarang = time();
    $header = base64urlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $klaim = base64urlEncode(json_encode([
        'iss' => $akun['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $sekarang,
        'exp' => $sekarang + 3600,
    ]));

    $tandaTangan = '';
    if (!openssl_sign("$header.$klaim", $tandaTangan, openssl_pkey_get_private($akun['private_key']), 'SHA256')) {
        return null;
    }
    $jwt = "$header.$klaim." . base64urlEncode($tandaTangan);

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => FCM_VERIFIKASI_SSL,
    ]);
    $hasil = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (empty($hasil['access_token'])) return null;

    file_put_contents($berkasCache, json_encode([
        'token' => $hasil['access_token'],
        'exp' => time() + (int) ($hasil['expires_in'] ?? 3500),
    ]));

    return $hasil['access_token'];
}

function kirimFcm($target, $judul, $isi, $data = [])
{
    $accessToken = ambilAccessTokenFcm();
    if (!$accessToken) return ['error' => ['status' => 'NO_ACCESS_TOKEN', 'message' => 'Gagal mendapatkan access token']];

    $url = 'https://fcm.googleapis.com/v1/projects/' . FIREBASE_PROJECT_ID . '/messages:send';
    $payload = [
        'message' => array_merge($target, [
            'notification' => ['title' => $judul, 'body' => $isi],
            'android' => [
                'priority' => 'HIGH',
                'notification' => [
                    'channel_id' => FCM_ID_CHANNEL,
                    'default_sound' => true,
                ],
            ],
            'data' => array_map('strval', $data),
        ]),
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $accessToken",
            'Content-Type: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => FCM_VERIFIKASI_SSL,
    ]);
    $respon = curl_exec($ch);
    $galat = curl_error($ch);
    curl_close($ch);

    if ($respon === false) return ['error' => ['status' => 'CURL_ERROR', 'message' => $galat]];

    $hasil = json_decode($respon, true);
    return is_array($hasil) ? $hasil : ['error' => ['status' => 'RESPON_TIDAK_DIKENALI']];
}

function kirimFcmKeToken($fcmToken, $judul, $isi, $data = [])
{
    return kirimFcm(['token' => $fcmToken], $judul, $isi, $data);
}

function kirimFcmKeTopik($topik, $judul, $isi, $data = [])
{
    return kirimFcm(['topic' => $topik], $judul, $isi, $data);
}

function tokenFcmTidakValid($hasil)
{
    if (($hasil['error']['status'] ?? '') === 'NOT_FOUND') return true;

    foreach ($hasil['error']['details'] ?? [] as $detail) {
        if (($detail['errorCode'] ?? '') === 'UNREGISTERED') return true;
    }

    return false;
}

function simpanNotifikasi($koneksi, $idUser, $jenis, $judul, $isi, $idGame)
{
    $stmt = $koneksi->prepare(
        'INSERT INTO tb_notifikasi (id_user, jenis, judul, isi, id_game) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('isssi', $idUser, $jenis, $judul, $isi, $idGame);
    $stmt->execute();
    return $koneksi->insert_id;
}

function kirimNotifikasiKeUser($koneksi, $idUser, $jenis, $judul, $isi, $idGame = null)
{
    $idNotifikasi = simpanNotifikasi($koneksi, $idUser, $jenis, $judul, $isi, $idGame);

    $stmt = $koneksi->prepare('SELECT fcm_token FROM tb_fcm_token WHERE id_user = ?');
    $stmt->bind_param('i', $idUser);
    $stmt->execute();
    $daftarToken = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $data = [
        'jenis' => $jenis,
        'id_game' => $idGame ?? '',
        'id_notifikasi' => $idNotifikasi,
    ];

    foreach ($daftarToken as $baris) {
        $hasil = kirimFcmKeToken($baris['fcm_token'], $judul, $isi, $data);

        if (tokenFcmTidakValid($hasil)) {
            $hapus = $koneksi->prepare('DELETE FROM tb_fcm_token WHERE fcm_token = ?');
            $hapus->bind_param('s', $baris['fcm_token']);
            $hapus->execute();
        }
    }

    return $idNotifikasi;
}

function kirimNotifikasiKeTopik($koneksi, $topik, $jenis, $judul, $isi, $idGame = null)
{
    $idUser = null;
    $idNotifikasi = simpanNotifikasi($koneksi, $idUser, $jenis, $judul, $isi, $idGame);

    kirimFcmKeTopik($topik, $judul, $isi, [
        'jenis' => $jenis,
        'id_game' => $idGame ?? '',
        'id_notifikasi' => $idNotifikasi,
    ]);

    return $idNotifikasi;
}
