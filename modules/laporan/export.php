<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');

$type = trim((string) ($_GET['jenis'] ?? ($_GET['type'] ?? 'harian')));
$format = strtolower(trim((string) ($_GET['format'] ?? 'xls')));

if ($format === 'excel') {
    $format = 'xls';
}

if (!in_array($type, ['harian', 'bulanan', 'tahunan'], true)) {
    redirect('../../index.php?module=laporan&action=harian');
}

if (!in_array($format, ['xls', 'pdf'], true)) {
    redirect('../../index.php?module=laporan&action='.$type);
}

[$reportTitle, $periodLabel, $condition] = build_report_meta($type);
$transactions = db_fetch_all("
    SELECT t.*, k.nama_kasir, m.nama_member
    FROM transaksi t
    INNER JOIN kasir k ON k.id_kasir = t.id_kasir
    LEFT JOIN member m ON m.id_member = t.id_member
    WHERE {$condition}
    ORDER BY t.tanggal_waktu DESC
");
$summary = db_fetch_one("
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_bayar), 0) AS total_penjualan,
        COALESCE(SUM(ppn), 0) AS total_ppn,
        COALESCE(SUM(voucher), 0) AS total_voucher
    FROM transaksi t
    WHERE {$condition}
");

if ($format === 'xls') {
    export_report_excel($type, $reportTitle, $periodLabel, $summary, $transactions);
}

export_report_pdf($type, $reportTitle, $periodLabel, $summary, $transactions);

function build_report_meta(string $type): array
{
    if ($type === 'harian') {
        $date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
        return [
            'Laporan Harian',
            'Periode: '.date('d/m/Y', strtotime($date)),
            "DATE(t.tanggal_waktu) = '".db_escape($date)."'",
        ];
    }

    if ($type === 'bulanan') {
        $month = max(1, min(12, (int) ($_GET['month'] ?? date('m'))));
        $year = max(2020, (int) ($_GET['year'] ?? date('Y')));
        return [
            'Laporan Bulanan',
            'Periode: '.date('F Y', strtotime($year.'-'.$month.'-01')),
            "MONTH(t.tanggal_waktu) = {$month} AND YEAR(t.tanggal_waktu) = {$year}",
        ];
    }

    $year = max(2020, (int) ($_GET['year'] ?? date('Y')));

    return [
        'Laporan Tahunan',
        'Periode: '.$year,
        "YEAR(t.tanggal_waktu) = {$year}",
    ];
}

function export_report_excel(string $type, string $reportTitle, string $periodLabel, array $summary, array $transactions): void
{
    $filename = 'laporan-'.$type.'-'.date('Ymd-His').'.xls';

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo '<html><head><meta charset="utf-8"></head><body>';
    echo '<h2>'.h($reportTitle).'</h2>';
    echo '<p>'.h($periodLabel).'</p>';
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr><th>Total Penjualan</th><td>'.h(format_currency((float) $summary['total_penjualan'])).'</td></tr>';
    echo '<tr><th>Total Transaksi</th><td>'.h((string) $summary['total_transaksi']).'</td></tr>';
    echo '<tr><th>Total PPN</th><td>'.h(format_currency((float) $summary['total_ppn'])).'</td></tr>';
    echo '<tr><th>Total Voucher</th><td>'.h(format_currency((float) $summary['total_voucher'])).'</td></tr>';
    echo '</table><br>';
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr>';
    echo '<th>No Bon</th><th>Tanggal</th><th>Kasir</th><th>Member</th><th>PPN</th><th>Voucher</th><th>Total</th>';
    echo '</tr>';

    if (empty($transactions)) {
        echo '<tr><td colspan="7">Tidak ada data laporan.</td></tr>';
    } else {
        foreach ($transactions as $trx) {
            echo '<tr>';
            echo '<td>'.h($trx['no_bon']).'</td>';
            echo '<td>'.h(format_datetime($trx['tanggal_waktu'])).'</td>';
            echo '<td>'.h($trx['nama_kasir']).'</td>';
            echo '<td>'.h($trx['nama_member'] ?: '-').'</td>';
            echo '<td>'.h(format_currency((float) $trx['ppn'])).'</td>';
            echo '<td>'.h(format_currency((float) $trx['voucher'])).'</td>';
            echo '<td>'.h(format_currency((float) $trx['total_bayar'])).'</td>';
            echo '</tr>';
        }
    }

    echo '</table></body></html>';
    exit;
}

function export_report_pdf(string $type, string $reportTitle, string $periodLabel, array $summary, array $transactions): void
{
    $filename = 'laporan-'.$type.'-'.date('Ymd-His').'.pdf';
    $lines = [
        $reportTitle,
        $periodLabel,
        '',
        'Ringkasan',
        'Total Penjualan : '.format_currency((float) $summary['total_penjualan']),
        'Total Transaksi : '.(string) $summary['total_transaksi'],
        'Total PPN       : '.format_currency((float) $summary['total_ppn']),
        'Total Voucher   : '.format_currency((float) $summary['total_voucher']),
        '',
        str_repeat('-', 110),
        sprintf('%-20s %-17s %-20s %-18s %10s %10s %10s', 'No Bon', 'Tanggal', 'Kasir', 'Member', 'PPN', 'Voucher', 'Total'),
        str_repeat('-', 110),
    ];

    if (empty($transactions)) {
        $lines[] = 'Tidak ada data laporan.';
    } else {
        foreach ($transactions as $trx) {
            $lines[] = sprintf(
                '%-20s %-17s %-20s %-18s %10s %10s %10s',
                truncate_text($trx['no_bon'], 20),
                truncate_text(format_datetime($trx['tanggal_waktu']), 17),
                truncate_text($trx['nama_kasir'], 20),
                truncate_text($trx['nama_member'] ?: '-', 18),
                number_format((float) $trx['ppn'], 0, ',', '.'),
                number_format((float) $trx['voucher'], 0, ',', '.'),
                number_format((float) $trx['total_bayar'], 0, ',', '.')
            );
        }
    }

    output_simple_pdf($filename, $lines);
}

function truncate_text(string $text, int $length): string
{
    $text = preg_replace('/\s+/', ' ', trim($text));
    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length - 3).'...';
}

function output_simple_pdf(string $filename, array $lines): void
{
    $pages = array_chunk($lines, 42);
    $objects = [];

    $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $kids = [];
    $pageObjectNumbers = [];
    $contentObjectNumbers = [];
    $fontObjectNumber = 3 + (count($pages) * 2);

    for ($i = 0; $i < count($pages); $i++) {
        $pageObjectNumbers[$i] = 3 + ($i * 2);
        $contentObjectNumbers[$i] = 4 + ($i * 2);
        $kids[] = $pageObjectNumbers[$i].' 0 R';
    }

    $objects[] = "<< /Type /Pages /Count ".count($pages)." /Kids [ ".implode(' ', $kids)." ] >>";

    foreach ($pages as $index => $pageLines) {
        $content = build_pdf_content_stream($pageLines);
        $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 {$fontObjectNumber} 0 R >> >> /Contents ".$contentObjectNumbers[$index]." 0 R >>";
        $objects[] = "<< /Length ".strlen($content)." >>\nstream\n".$content."\nendstream";
    }

    $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];

    foreach ($objects as $number => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($number + 1)." 0 obj\n".$object."\nendobj\n";
    }

    $xrefPosition = strlen($pdf);
    $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT)." 00000 n \n";
    }

    $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPosition}\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Content-Length: '.strlen($pdf));

    echo $pdf;
    exit;
}

function build_pdf_content_stream(array $lines): string
{
    $content = "BT\n/F1 10 Tf\n40 560 Td\n12 TL\n";

    foreach ($lines as $index => $line) {
        $escaped = pdf_escape_text($line);
        if ($index === 0) {
            $content .= "({$escaped}) Tj\n";
        } else {
            $content .= "T*\n({$escaped}) Tj\n";
        }
    }

    $content .= "ET";

    return $content;
}

function pdf_escape_text(string $text): string
{
    $text = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
    $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

    return preg_replace('/[^\x20-\x7E\x80-\xFF]/', '', $text);
}
