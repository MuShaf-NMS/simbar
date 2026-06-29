<?php
require_once 'cek_session.php';
require_once 'koneksi.php';

$errors = [];
$input  = ['kode_barang' => '', 'nama_barang' => '', 'kategori' => '', 'stok' => '', 'harga' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode     = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $nama     = trim($_POST['nama_barang'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $stok     = $_POST['stok'] ?? '';
    $harga    = $_POST['harga'] ?? '';

    $input = ['kode_barang' => $kode, 'nama_barang' => $nama, 'kategori' => $kategori, 'stok' => $stok, 'harga' => $harga];

    if ($kode === '')                                    $errors[] = 'Kode barang wajib diisi.';
    if (strlen($kode) > 10)                             $errors[] = 'Kode barang maksimal 10 karakter.';
    if ($nama === '')                                    $errors[] = 'Nama barang wajib diisi.';
    if ($kategori === '')                               $errors[] = 'Kategori wajib dipilih.';
    if (!is_numeric($stok) || (int)$stok < 0)          $errors[] = 'Stok harus berupa angka non-negatif.';
    if (!is_numeric($harga) || (float)$harga < 0)      $errors[] = 'Harga harus berupa angka non-negatif.';

    if (empty($errors)) {
        $k = mysqli_real_escape_string($koneksi, $kode);
        $n = mysqli_real_escape_string($koneksi, $nama);
        $c = mysqli_real_escape_string($koneksi, $kategori);
        $s = (int)$stok;
        $h = (float)$harga;

        $query = "INSERT INTO barang (kode_barang, nama_barang, kategori, stok, harga)
                  VALUES ('$k', '$n', '$c', $s, $h)";

        if (mysqli_query($koneksi, $query)) {
            $_SESSION['flash_success'] = "Barang <strong>$nama</strong> berhasil ditambahkan.";
            header('Location: dashboard.php');
            exit;
        } elseif (mysqli_errno($koneksi) === 1062) {
            $errors[] = "Kode barang <strong>$kode</strong> sudah digunakan.";
        } else {
            $errors[] = 'Gagal menyimpan data: ' . mysqli_error($koneksi);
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
    <title>Tambah Barang — SIMBAR</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-box-seam-fill me-2"></i>SIMBAR
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50 small d-none d-md-inline">
                Halo, <strong class="text-white"><?= $admin ?></strong>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width:680px">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Tambah Barang</li>
        </ol>
    </nav>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-primary text-white fw-semibold py-3">
            <i class="bi bi-plus-circle-fill me-2"></i>Form Tambah Barang Baru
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

            <form method="POST" action="tambah.php">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="kode_barang" class="form-label fw-semibold">Kode Barang <span class="text-danger">*</span></label>
                        <input type="text" id="kode_barang" name="kode_barang" class="form-control text-uppercase"
                            placeholder="cth: BRG006" maxlength="10"
                            value="<?= htmlspecialchars($input['kode_barang']) ?>" required>
                        <div class="form-text">Maks. 10 karakter, unik.</div>
                    </div>

                    <div class="col-md-7">
                        <label for="nama_barang" class="form-label fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                        <input type="text" id="nama_barang" name="nama_barang" class="form-control"
                            placeholder="cth: Laptop ASUS VivoBook" maxlength="100"
                            value="<?= htmlspecialchars($input['nama_barang']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="kategori" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select id="kategori" name="kategori" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat ?>" <?= ($input['kategori'] === $kat) ? 'selected' : '' ?>>
                                    <?= $kat ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="stok" class="form-label fw-semibold">Stok <span class="text-danger">*</span></label>
                        <input type="number" id="stok" name="stok" class="form-control"
                            placeholder="0" min="0"
                            value="<?= htmlspecialchars($input['stok']) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label for="harga" class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" id="harga" name="harga" class="form-control"
                            placeholder="0" min="0" step="0.01"
                            value="<?= htmlspecialchars($input['harga']) ?>" required>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save-fill me-1"></i>Simpan Barang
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
