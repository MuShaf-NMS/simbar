<?php
require_once 'cek_session.php';
require_once 'koneksi.php';
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

function parseTanggal(?string $nilai): ?string {
    if ($nilai === null || $nilai === '') {
        return null;
    }
    $tanggal = DateTime::createFromFormat('Y-m-d', $nilai);
    if (!$tanggal || $tanggal->format('Y-m-d') !== $nilai) {
        return null;
    }
    return $nilai;
}

$tanggal_mulai = parseTanggal($_GET['tanggal_mulai'] ?? null) ?? date('Y-m-01');
$tanggal_akhir = parseTanggal($_GET['tanggal_akhir'] ?? null) ?? date('Y-m-d');

if ($tanggal_mulai > $tanggal_akhir) {
    [$tanggal_mulai, $tanggal_akhir] = [$tanggal_akhir, $tanggal_mulai];
}

$stmt = mysqli_prepare($koneksi,
    "SELECT kode_barang, nama_barang, kategori, stok, harga, tanggal_masuk
     FROM barang
     WHERE tanggal_masuk BETWEEN ? AND ?
     ORDER BY tanggal_masuk ASC"
);
mysqli_stmt_bind_param($stmt, 'ss', $tanggal_mulai, $tanggal_akhir);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$rows = [];
$total_stok = 0;
$total_nilai = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
    $total_stok  += (int)$row['stok'];
    $total_nilai += (int)$row['stok'] * (float)$row['harga'];
}
mysqli_stmt_close($stmt);

$periode = (new DateTime($tanggal_mulai))->format('d/m/Y') . ' — ' . (new DateTime($tanggal_akhir))->format('d/m/Y');

ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 90px 40px 60px 40px; }
    body { font-family: 'Helvetica', sans-serif; font-size: 11px; color: #1a1a1a; }
    header { position: fixed; top: -70px; left: 0; right: 0; height: 70px; border-bottom: 2px solid #0d6efd; padding-bottom: 8px; }
    header .brand { font-size: 18px; font-weight: bold; color: #0d6efd; }
    header .sub { font-size: 10px; color: #555; }
    footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 30px; font-size: 9px; color: #777; text-align: center; border-top: 1px solid #ccc; padding-top: 6px; }
    h2 { font-size: 14px; margin: 0 0 2px 0; }
    .periode { font-size: 11px; color: #444; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 5px 6px; }
    th { background: #0d6efd; color: #fff; text-align: left; }
    td.num { text-align: right; }
    tfoot td { font-weight: bold; background: #f1f5ff; }
    .empty { text-align: center; color: #777; padding: 20px; }
</style>
</head>
<body>
<header>
    <div class="brand">SIMBAR — Sistem Inventaris Barang Gudang</div>
    <div class="sub">Universitas Siber Asia &middot; Laporan Stok Bulanan</div>
</header>
<footer>
    Dicetak oleh <?= htmlspecialchars($_SESSION['admin_username']) ?> pada <?= date('d/m/Y H:i') ?>
</footer>

<h2>Laporan Stok Barang</h2>
<div class="periode">Periode: <?= htmlspecialchars($periode) ?></div>

<table>
    <thead>
        <tr>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Tgl. Masuk</th>
            <th class="num">Stok</th>
            <th class="num">Harga Satuan</th>
            <th class="num">Subtotal</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="empty">Tidak ada data barang pada periode ini.</td></tr>
    <?php else: ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['kode_barang']) ?></td>
                <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                <td><?= htmlspecialchars($r['kategori']) ?></td>
                <td><?= htmlspecialchars((new DateTime($r['tanggal_masuk']))->format('d/m/Y')) ?></td>
                <td class="num"><?= number_format((int)$r['stok']) ?></td>
                <td class="num">Rp <?= number_format((float)$r['harga'], 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format((int)$r['stok'] * (float)$r['harga'], 0, ',', '.') ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
    <?php if (!empty($rows)): ?>
    <tfoot>
        <tr>
            <td colspan="4">Total</td>
            <td class="num"><?= number_format($total_stok) ?></td>
            <td></td>
            <td class="num">Rp <?= number_format($total_nilai, 0, ',', '.') ?></td>
        </tr>
    </tfoot>
    <?php endif; ?>
</table>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->setPaper('A4', 'portrait');
$dompdf->loadHtml($html);
$dompdf->render();

$filename = 'laporan_stok_' . $tanggal_mulai . '_sd_' . $tanggal_akhir . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;
