<?php
$koneksi = mysqli_connect('127.0.0.1', 'root', 'root', 'db_simbar');

if (!$koneksi) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($koneksi, 'utf8mb4');
