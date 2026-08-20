<?php
/**
 * SIMBAR — Setup Script
 * Jalankan file ini sekali di browser: http://localhost/simbar/setup.php
 * Setelah selesai, hapus atau rename file ini agar tidak bisa diakses ulang.
 */

$host = '127.0.0.1';
$user = 'root';
$pass = 'root';

// Buat koneksi tanpa memilih database dulu
$conn = mysqli_connect($host, $user, $pass);

if (!$conn) {
    die('<p style="color:red;font-family:sans-serif">Koneksi MySQL gagal: ' . mysqli_connect_error() . '</p>');
}

$log = [];

function exec_sql($conn, $sql, &$log, $label) {
    try {
        if (mysqli_query($conn, $sql)) {
            $log[] = ['ok', $label];
        } else {
            $log[] = ['err', $label . ' — ' . mysqli_error($conn)];
        }
    } catch (mysqli_sql_exception $e) {
        $log[] = ['err', $label . ' — ' . $e->getMessage()];
    }
}

// 1. Buat database
exec_sql($conn, "CREATE DATABASE IF NOT EXISTS db_simbar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci", $log, 'Buat database db_simbar');
exec_sql($conn, "USE db_simbar", $log, 'Pilih database db_simbar');

// 2. Buat tabel users
exec_sql($conn, "CREATE TABLE IF NOT EXISTS users (
    id       INT          PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
)", $log, 'Buat tabel users');

// 3. Buat tabel barang
exec_sql($conn, "CREATE TABLE IF NOT EXISTS barang (
    id            INT           PRIMARY KEY AUTO_INCREMENT,
    kode_barang   VARCHAR(10)   NOT NULL UNIQUE,
    nama_barang   VARCHAR(100)  NOT NULL,
    kategori      VARCHAR(50)   NOT NULL,
    stok          INT           NOT NULL DEFAULT 0,
    harga         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tanggal_masuk DATE          NOT NULL DEFAULT (CURRENT_DATE)
)", $log, 'Buat tabel barang');

// 3b. Jaga kompatibilitas jika tabel barang sudah ada dari setup sebelumnya (tanpa tanggal_masuk).
// MySQL tidak mendukung "ADD COLUMN IF NOT EXISTS" (beda dengan MariaDB), jadi cek manual dulu.
$kolom_ada = mysqli_query($conn, "
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'db_simbar' AND TABLE_NAME = 'barang' AND COLUMN_NAME = 'tanggal_masuk'
");
if ($kolom_ada && mysqli_num_rows($kolom_ada) === 0) {
    exec_sql($conn,
        "ALTER TABLE barang ADD COLUMN tanggal_masuk DATE NOT NULL DEFAULT (CURRENT_DATE)",
        $log, 'Menambahkan kolom tanggal_masuk ke tabel barang'
    );
} else {
    $log[] = ['ok', 'Kolom tanggal_masuk sudah tersedia di tabel barang'];
}

// 4. Seed admin (password: admin123)
$hash = password_hash('admin123', PASSWORD_BCRYPT);
$hash_safe = mysqli_real_escape_string($conn, $hash);
exec_sql($conn,
    "INSERT IGNORE INTO users (username, password) VALUES ('admin', '$hash_safe')",
    $log,
    'Seed admin (username: admin / password: admin123)'
);

// 5. Seed sample barang
$sample = [
    ['BRG001', 'Laptop ASUS VivoBook',    'Elektronik', 15,  8500000, '2026-06-03'],
    ['BRG002', 'Mouse Logitech M235',     'Elektronik', 42,  185000,  '2026-06-18'],
    ['BRG003', 'Kemeja Flannel Pria',     'Pakaian',    30,  120000,  '2026-07-05'],
    ['BRG004', 'Mie Instan Goreng',       'Makanan',    200, 3500,    '2026-07-21'],
    ['BRG005', 'Headphone Sony WH-1000',  'Elektronik', 8,   3200000, '2026-08-10'],
];

foreach ($sample as [$kode, $nama, $kat, $stok, $harga, $tanggal]) {
    $k = mysqli_real_escape_string($conn, $kode);
    $n = mysqli_real_escape_string($conn, $nama);
    $c = mysqli_real_escape_string($conn, $kat);
    $t = mysqli_real_escape_string($conn, $tanggal);
    exec_sql($conn,
        "INSERT IGNORE INTO barang (kode_barang, nama_barang, kategori, stok, harga, tanggal_masuk)
         VALUES ('$k', '$n', '$c', $stok, $harga, '$t')",
        $log,
        "Seed barang: $nama"
    );
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setup — SIMBAR</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:640px">
    <h3 class="fw-bold mb-1"><i class="text-primary">⚙️</i> SIMBAR Setup</h3>
    <p class="text-muted mb-4">Hasil inisialisasi database:</p>

    <ul class="list-group mb-4">
        <?php foreach ($log as [$status, $msg]): ?>
            <li class="list-group-item d-flex align-items-center gap-2">
                <?php if ($status === 'ok'): ?>
                    <span class="text-success fw-bold">✓</span>
                <?php else: ?>
                    <span class="text-danger fw-bold">✗</span>
                <?php endif; ?>
                <?= htmlspecialchars($msg) ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="alert alert-success">
        <strong>Setup selesai!</strong><br>
        Login ke SIMBAR menggunakan:<br>
        <code>Username: admin</code> &nbsp;|&nbsp; <code>Password: admin123</code>
    </div>

    <div class="alert alert-warning">
        <strong>Perhatian!</strong> Hapus atau rename file <code>setup.php</code> setelah setup agar tidak bisa diakses ulang.
    </div>

    <a href="login.php" class="btn btn-primary">Pergi ke Halaman Login →</a>
</div>
</body>
</html>
