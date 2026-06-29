<?php
require_once 'cek_session.php';
require_once 'koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: dashboard.php');
    exit;
}

$id_safe = (int)$id;

// Verify record exists and get name for flash message
$fetch  = mysqli_query($koneksi, "SELECT nama_barang FROM barang WHERE id = $id_safe LIMIT 1");
$barang = mysqli_fetch_assoc($fetch);

if (!$barang) {
    $_SESSION['flash_error'] = 'Data barang tidak ditemukan.';
    header('Location: dashboard.php');
    exit;
}

$nama = $barang['nama_barang'];

if (mysqli_query($koneksi, "DELETE FROM barang WHERE id = $id_safe")) {
    $_SESSION['flash_success'] = "Barang <strong>" . htmlspecialchars($nama) . "</strong> berhasil dihapus.";
} else {
    $_SESSION['flash_error'] = 'Gagal menghapus data: ' . mysqli_error($koneksi);
}

header('Location: dashboard.php');
exit;
