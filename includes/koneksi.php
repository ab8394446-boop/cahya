<?php
include __DIR__ . '/config.php';

$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if (!$koneksi) {
    exit('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($koneksi, $db_charset);
