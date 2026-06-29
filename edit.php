<?php
require_once 'cek_session.php';
require_once 'koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: dashboard.php');
    exit;
}

$id_safe = (int)$id;
$barang  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM barang WHERE id = $id_safe LIMIT 1"));

if (!$barang) {
    $_SESSION['flash_error'] = 'Data barang tidak ditemukan.';
    header('Location: dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode     = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $nama     = trim($_POST['nama_barang'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $stok     = $_POST['stok'] ?? '';
    $harga    = $_POST['harga'] ?? '';

    $barang['kode_barang'] = $kode;
    $barang['nama_barang'] = $nama;
    $barang['kategori']    = $kategori;
    $barang['stok']        = $stok;
    $barang['harga']       = $harga;

    if ($kode === '')                               $errors[] = 'Kode barang wajib diisi.';
    if (strlen($kode) > 10)                         $errors[] = 'Kode barang maksimal 10 karakter.';
    if ($nama === '')                               $errors[] = 'Nama barang wajib diisi.';
    if ($kategori === '')                           $errors[] = 'Kategori wajib dipilih.';
    if (!is_numeric($stok) || (int)$stok < 0)      $errors[] = 'Stok harus berupa angka non-negatif.';
    if (!is_numeric($harga) || (float)$harga < 0)  $errors[] = 'Harga harus berupa angka non-negatif.';

    if (empty($errors)) {
        $k = mysqli_real_escape_string($koneksi, $kode);
        $n = mysqli_real_escape_string($koneksi, $nama);
        $c = mysqli_real_escape_string($koneksi, $kategori);
        $s = (int)$stok;
        $h = (float)$harga;

        $query = "UPDATE barang SET kode_barang='$k', nama_barang='$n', kategori='$c', stok=$s, harga=$h WHERE id=$id_safe";

        if (mysqli_query($koneksi, $query)) {
            $_SESSION['flash_success'] = "Data barang <strong>$nama</strong> berhasil diperbarui.";
            header('Location: dashboard.php');
            exit;
        } elseif (mysqli_errno($koneksi) === 1062) {
            $errors[] = "Kode barang <strong>$kode</strong> sudah digunakan oleh barang lain.";
        } else {
            $errors[] = 'Gagal memperbarui data: ' . mysqli_error($koneksi);
        }
    }
}

$kategori_list = ['Elektronik', 'Pakaian', 'Makanan', 'Peralatan', 'Lainnya'];
$admin = htmlspecialchars($_SESSION['admin_username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang — SIMBAR</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-warning">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold text-dark" href="dashboard.php">
            <i class="bi bi-box-seam-fill me-2"></i>SIMBAR
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-dark small d-none d-md-inline">
                Halo, <strong><?= $admin ?></strong>
            </span>
            <a href="logout.php" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width:680px">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Edit Barang</li>
        </ol>
    </nav>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-warning text-dark fw-semibold py-3">
            <i class="bi bi-pencil-fill me-2"></i>Form Edit Data Barang
            <span class="badge bg-dark ms-2"><?= htmlspecialchars($barang['kode_barang']) ?></span>
        </div>
        <div class="card-body p-4">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong>Terdapat kesalahan:</strong>
                    <ul class="mb-0 mt-1">
                        <?php foreach ($errors as $e): ?>
                            <li><?= $e ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="edit.php?id=<?= $id_safe ?>">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="kode_barang" class="form-label fw-semibold">Kode Barang <span class="text-danger">*</span></label>
                        <input type="text" id="kode_barang" name="kode_barang" class="form-control text-uppercase"
                            maxlength="10" value="<?= htmlspecialchars($barang['kode_barang']) ?>" required>
                    </div>

                    <div class="col-md-7">
                        <label for="nama_barang" class="form-label fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                        <input type="text" id="nama_barang" name="nama_barang" class="form-control"
                            maxlength="100" value="<?= htmlspecialchars($barang['nama_barang']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="kategori" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select id="kategori" name="kategori" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat ?>" <?= ($barang['kategori'] === $kat) ? 'selected' : '' ?>>
                                    <?= $kat ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="stok" class="form-label fw-semibold">Stok <span class="text-danger">*</span></label>
                        <input type="number" id="stok" name="stok" class="form-control"
                            min="0" value="<?= htmlspecialchars($barang['stok']) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label for="harga" class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" id="harga" name="harga" class="form-control"
                            min="0" step="0.01" value="<?= htmlspecialchars($barang['harga']) ?>" required>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Batal
                    </a>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save-fill me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('kode_barang').addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });
</script>
</body>
</html>
