<?php
/**
 * FILE: exports/export_excel.php
 * Ekspor laporan data pesanan Resikin ke format .xlsx (PhpSpreadsheet)
 */

require_once '../config/koneksi.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!isAdmin()) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// Ambil parameter filter aktif dari URL
$keyword = trim($_GET['keyword'] ?? '');
$status  = trim($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(nama_pelanggan LIKE :kw1 OR jenis_layanan LIKE :kw2 OR no_hp LIKE :kw3 OR alamat LIKE :kw4)";
    $like = "%$keyword%";
    $params[':kw1'] = $like;
    $params[':kw2'] = $like;
    $params[':kw3'] = $like;
    $params[':kw4'] = $like;
}

if ($status !== '') {
    $where[] = "status_pesanan = :status";
    $params[':status'] = $status;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT * FROM pesanan $whereSql ORDER BY created_at DESC");
$stmt->execute($params);
$data = $stmt->fetchAll();

// Inisialisasi Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Laporan Pesanan');

// Kop / Judul Laporan
$sheet->setCellValue('A1', 'LAPORAN DATA PESANAN — RESIKIN');
$sheet->mergeCells('A1:I1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('0F766E');

$filterInfo = 'Filter: ' . ($status !== '' ? "Status = $status" : 'Semua Status') . ($keyword !== '' ? " | Kata kunci = \"$keyword\"" : '');
$sheet->setCellValue('A2', $filterInfo . ' | Dicetak pada: ' . date('d/m/Y H:i'));
$sheet->mergeCells('A2:I2');
$sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('64748B');

// Header Tabel (Baris 4)
$headers = ['No', 'ID Pesanan', 'Nama Pelanggan', 'No. HP', 'Alamat', 'Paket Layanan', 'Tanggal Layanan', 'Status', 'Total Harga'];
$colLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];

foreach ($headers as $idx => $title) {
    $cell = $colLetters[$idx] . '4';
    $sheet->setCellValue($cell, $title);
}

// Styling Header Tabel
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D9488']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]]
];
$sheet->getStyle('A4:I4')->applyFromArray($headerStyle);
$sheet->getRowDimension(4)->setRowHeight(24);

// Isi Data (Mulai Baris 5)
$rowNum = 5;
$no = 1;
$totalSemua = 0;
$totalSelesai = 0;

foreach ($data as $row) {
    $harga = (float) $row['total_harga'];
    $totalSemua += $harga;
    if ($row['status_pesanan'] === 'Selesai') {
        $totalSelesai += $harga;
    }

    $sheet->setCellValue('A' . $rowNum, $no++);
    $sheet->setCellValue('B' . $rowNum, '#' . $row['id']);
    $sheet->setCellValue('C' . $rowNum, $row['nama_pelanggan']);
    $sheet->setCellValueExplicit('D' . $rowNum, $row['no_hp'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('E' . $rowNum, $row['alamat']);
    $sheet->setCellValue('F' . $rowNum, $row['jenis_layanan']);
    $sheet->setCellValue('G' . $rowNum, tglIndo($row['tanggal_pesan']));
    $sheet->setCellValue('H' . $rowNum, $row['status_pesanan']);
    $sheet->setCellValue('I' . $rowNum, $harga);

    // Format Rupiah & Alignment
    $sheet->getStyle('I' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
    $sheet->getStyle('A' . $rowNum . ':B' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('G' . $rowNum . ':H' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $rowNum++;
}

// Border untuk seluruh isi tabel
if ($rowNum > 5) {
    $sheet->getStyle('A5:I' . ($rowNum - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
}

// Ringkasan Total di Bawah Tabel
$sheet->setCellValue('A' . $rowNum, 'TOTAL KESELURUHAN (' . count($data) . ' Pesanan)');
$sheet->mergeCells('A' . $rowNum . ':H' . $rowNum);
$sheet->setCellValue('I' . $rowNum, $totalSemua);
$sheet->getStyle('A' . $rowNum . ':I' . $rowNum)->getFont()->setBold(true);
$sheet->getStyle('A' . $rowNum . ':I' . $rowNum)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
$sheet->getStyle('I' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');

$rowNum++;
$sheet->setCellValue('A' . $rowNum, 'TOTAL PENDAPATAN (Status: Selesai)');
$sheet->mergeCells('A' . $rowNum . ':H' . $rowNum);
$sheet->setCellValue('I' . $rowNum, $totalSelesai);
$sheet->getStyle('A' . $rowNum . ':I' . $rowNum)->getFont()->setBold(true)->getColor()->setRGB('0F766E');
$sheet->getStyle('A' . $rowNum . ':I' . $rowNum)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCFBF1');
$sheet->getStyle('I' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');

// Auto-width setiap kolom
foreach ($colLetters as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Output download file .xlsx
$filename = 'Laporan_Pesanan_Resikin_' . date('Ymd_His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;