<?php
require_once 'cek_session.php';
require_once 'koneksi.php';

$admin = htmlspecialchars($_SESSION['admin_username']);

$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$result     = mysqli_query($koneksi, "SELECT * FROM barang ORDER BY id DESC");
$total_rows = mysqli_num_rows($result);

$stat = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS total, SUM(stok) AS total_stok, SUM(harga * stok) AS total_nilai FROM barang"
));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SIMBAR</title>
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
            <span class="text-white-50 small">Halo, <strong class="text-white"><?= $admin ?></strong></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">

    <?php if ($flash_success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-1"></i>
            <?= $flash_success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($flash_error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <?= htmlspecialchars($flash_error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Manajemen Inventaris</h5>
        <div class="d-flex gap-2">
            <a href="export_excel.php" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
            </a>
            <a href="tambah.php" class="btn btn-primary">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Barang
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Laporan Stok Bulanan (PDF)
        </div>
        <div class="card-body">
            <form action="laporan_pdf.php" method="GET" target="_blank" class="row g-3 align-items-end">
                <div class="col-sm-4 col-md-3">
                    <label for="tanggal_mulai" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control"
                        value="<?= date('Y-m-01') ?>" required>
                </div>
                <div class="col-sm-4 col-md-3">
                    <label for="tanggal_akhir" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                    <input type="date" id="tanggal_akhir" name="tanggal_akhir" class="form-control"
                        value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-sm-4 col-md-3">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-printer-fill me-1"></i> Cetak Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card text-center">
                <div class="card-body">
                    <div class="text-muted small">Total Jenis Barang</div>
                    <div class="fs-3 fw-bold text-primary"><?= $stat['total'] ?? 0 ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card text-center">
                <div class="card-body">
                    <div class="text-muted small">Total Unit Stok</div>
                    <div class="fs-3 fw-bold text-success"><?= number_format($stat['total_stok'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card text-center">
                <div class="card-body">
                    <div class="text-muted small">Total Nilai Inventaris</div>
                    <div class="fs-5 fw-bold text-warning">Rp <?= number_format($stat['total_nilai'] ?? 0, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Daftar Barang</span>
            <span class="badge bg-secondary"><?= $total_rows ?> item</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover table-bordered align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center" style="width:50px">#</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th class="text-center">Stok</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-center" style="width:120px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_rows === 0): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada data. <a href="tambah.php">Tambah sekarang</a>.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><code><?= htmlspecialchars($row['kode_barang']) ?></code></td>
                                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td>
                                        <?php
                                            $badges = ['Elektronik' => 'bg-primary', 'Pakaian' => 'bg-info text-dark', 'Makanan' => 'bg-success'];
                                            $cls = $badges[$row['kategori']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?= $cls ?>"><?= htmlspecialchars($row['kategori']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ((int)$row['stok'] <= 5): ?>
                                            <span class="badge bg-danger"><?= $row['stok'] ?></span>
                                        <?php elseif ((int)$row['stok'] <= 20): ?>
                                            <span class="badge bg-warning text-dark"><?= $row['stok'] ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?= $row['stok'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                                    <td class="text-center">
                                        <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <a href="hapus.php?id=<?= $row['id'] ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Hapus barang \'<?= htmlspecialchars(addslashes($row['nama_barang'])) ?>\'?\nTindakan ini tidak dapat dibatalkan.');">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer class="text-center text-muted small mt-4">
        &copy; <?= date('Y') ?> SIMBAR &mdash; Universitas Siber Asia
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
