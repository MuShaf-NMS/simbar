<?php
require_once 'cek_session.php';
require_once 'koneksi.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

$result = mysqli_query($koneksi, "SELECT kode_barang, nama_barang, kategori, stok, harga, tanggal_masuk FROM barang ORDER BY id ASC");

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Rekap Barang');

$headers = ['Kode Barang', 'Nama Barang', 'Kategori', 'Stok', 'Harga Satuan', 'Tanggal Masuk'];
$sheet->fromArray($headers, null, 'A1');
$sheet->getStyle('A1:F1')->getFont()->setBold(true);
$sheet->getStyle('A1:F1')->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()->setRGB('0D6EFD');
$sheet->getStyle('A1:F1')->getFont()->getColor()->setRGB('FFFFFF');

$baris = 2;
while ($row = mysqli_fetch_assoc($result)) {
    $sheet->setCellValue("A{$baris}", $row['kode_barang']);
    $sheet->setCellValue("B{$baris}", $row['nama_barang']);
    $sheet->setCellValue("C{$baris}", $row['kategori']);
    $sheet->setCellValue("D{$baris}", (int)$row['stok']);
    $sheet->setCellValue("E{$baris}", (float)$row['harga']);
    $sheet->setCellValue("F{$baris}", $row['tanggal_masuk']);
    $baris++;
}

$baris_terakhir = $baris - 1;
$sheet->getStyle("E2:E{$baris_terakhir}")->getNumberFormat()->setFormatCode('#,##0.00');
$sheet->getStyle("F2:F{$baris_terakhir}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
$sheet->getStyle("A1:F{$baris_terakhir}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

foreach (range('A', 'F') as $kolom) {
    $sheet->getColumnDimension($kolom)->setAutoSize(true);
}

$filename = 'rekap_barang_' . date('Ymd_His') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
