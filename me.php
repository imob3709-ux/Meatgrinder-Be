<?php

require 'koneksi.php';

$user = userDariToken($koneksi);

jawab(true, 'OK', ['akun' => dataAkun($koneksi, $user)]);
