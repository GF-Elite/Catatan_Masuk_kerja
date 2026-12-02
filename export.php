
<?php
require __DIR__ . '/config.php';

// Ambil bulan
$month = $_GET['month'] ?? date('Y-m');

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}

$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));

// Ambil data kerja
$stmt = db()->prepare(
    'SELECT * FROM work_records
     WHERE work_date BETWEEN ? AND ?
     ORDER BY work_date ASC'
);

$stmt->execute([$start, $end]);
$records = $stmt->fetchAll();

// Periksa library
$autoload = __DIR__ . '/vendor/autoload.php';

if (!file_exists($autoload)) {
    http_response_code(500);
    exit('Library Excel belum terpasang. Jalankan composer install.');
}

require_once $autoload;

// Import PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Buat workbook
$book = new Spreadsheet();
$sheet = $book->getActiveSheet();

$sheet->setTitle('Rekap Kerja');

// Judul
$sheet->mergeCells('A1:F1');
$sheet->setCellValue('A1', 'REKAP HARI KERJA - KERJAKU');

$sheet->mergeCells('A2:F2');
$sheet->setCellValue(
    'A2',
    'Periode: ' . date('F Y', strtotime($start))
);

// Header tabel
$headers = [
    'No',
    'Tanggal Masuk',
    'Shift',
    'Jam Masuk',
    'Jam Pulang',
    'Keterangan'
];

foreach ($headers as $i => $header) {
    $col = Coordinate::stringFromColumnIndex($i + 1);
    $sheet->setCellValue($col . '4', $header);
}

// Data dan perhitungan
$row = 5;
$morning = 0;
$night = 0;
$other = 0;
$hours = 0;

foreach ($records as $index => $r) {

    $sheet->setCellValue("A$row", $index + 1);

    $sheet->setCellValueExplicit(
        "B$row",
        date('d-m-Y', strtotime($r['work_date'])),
        DataType::TYPE_STRING
    );

    $sheet->setCellValue("C$row", $r['shift']);
    $sheet->setCellValue("D$row", substr($r['time_in'], 0, 5));
    $sheet->setCellValue("E$row", substr($r['time_out'], 0, 5));
    $sheet->setCellValue("F$row", $r['notes'] ?? '');

    if ($r['shift'] === 'Pagi') {
        $morning++;
    } elseif ($r['shift'] === 'Malam') {
        $night++;
    } else {
        $other++;
    }

    // Hitung jam kerja
    $in = strtotime($r['work_date'] . ' ' . $r['time_in']);

    $outDate = $r['work_date'];

    if ($r['time_out'] <= $r['time_in']) {
        $outDate = date(
            'Y-m-d',
            strtotime($outDate . ' +1 day')
        );
    }

    $out = strtotime($outDate . ' ' . $r['time_out']);

    $hours += max(0, ($out - $in) / 3600);

    $row++;
}

// Ringkasan
$summaryRow = $row + 1;

$sheet->setCellValue("A$summaryRow", 'RINGKASAN');

$sheet->setCellValue("A" . ($summaryRow + 1), 'Total hari masuk');
$sheet->setCellValue("B" . ($summaryRow + 1), count($records));

$sheet->setCellValue("A" . ($summaryRow + 2), 'Shift pagi');
$sheet->setCellValue("B" . ($summaryRow + 2), $morning);

$sheet->setCellValue("A" . ($summaryRow + 3), 'Shift malam');
$sheet->setCellValue("B" . ($summaryRow + 3), $night);

$sheet->setCellValue("A" . ($summaryRow + 4), 'Shift lainnya');
$sheet->setCellValue("B" . ($summaryRow + 4), $other);

$sheet->setCellValue("A" . ($summaryRow + 5), 'Total jam tercatat');
$sheet->setCellValue("B" . ($summaryRow + 5), round($hours, 2));

// Styling judul
$sheet->getStyle('A1:F1')->getFont()
    ->setBold(true)
    ->setSize(16)
    ->getColor()
    ->setRGB('FFFFFF');

$sheet->getStyle('A1:F1')->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setRGB('172B4D');

// Styling periode
$sheet->getStyle('A2:F2')->getFont()
    ->setItalic(true)
    ->getColor()
    ->setRGB('64748B');

// Styling header tabel
$sheet->getStyle('A4:F4')->getFont()
    ->setBold(true)
    ->getColor()
    ->setRGB('FFFFFF');

$sheet->getStyle('A4:F4')->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setRGB('287A55');

// Perataan tabel
$sheet->getStyle('A4:F' . max(4, $row - 1))
    ->getAlignment()
    ->setVertical(Alignment::VERTICAL_CENTER);

// Styling ringkasan
$sheet->getStyle("A$summaryRow:B$summaryRow")
    ->getFont()
    ->setBold(true)
    ->getColor()
    ->setRGB('FFFFFF');

$sheet->getStyle("A$summaryRow:B$summaryRow")
    ->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setRGB('172B4D');

// Lebar kolom
$widths = [
    'A' => 8,
    'B' => 18,
    'C' => 14,
    'D' => 14,
    'E' => 14,
    'F' => 32
];

foreach ($widths as $col => $width) {
    $sheet->getColumnDimension($col)->setWidth($width);
}

// Border
$sheet->getStyle('A4:F' . max(4, $row - 1))
    ->getBorders()
    ->getAllBorders()
    ->getColor()
    ->setRGB('E2E8F0');

// Pengaturan tampilan
$sheet->freezePane('A5');

// Nama file
$filename = 'KerjaKu_Rekap_' . $month . '.xlsx';

// Bersihkan output buffer sebelum download
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Header download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');

// Download Excel
$writer = new Xlsx($book);
$writer->save('php://output');

exit;
