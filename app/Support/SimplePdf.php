<?php

namespace App\Support;

/**
 * Pembuat PDF teks sederhana (huruf Courier, A4 landscape) tanpa library tambahan.
 * Setiap elemen $lines menjadi satu baris; otomatis pindah halaman tiap 42 baris.
 */
class SimplePdf
{
    private const BARIS_PER_HALAMAN = 42;

    /** @param array<int, string> $lines */
    public static function render(array $lines): string
    {
        $pages = array_chunk($lines ?: [''], self::BARIS_PER_HALAMAN);
        $jumlahHalaman = count($pages);
        $fontObject = 3 + ($jumlahHalaman * 2);

        $objects = ['<< /Type /Catalog /Pages 2 0 R >>'];

        $kids = [];
        for ($i = 0; $i < $jumlahHalaman; $i++) {
            $kids[] = (3 + $i * 2).' 0 R';
        }
        $objects[] = '<< /Type /Pages /Count '.$jumlahHalaman.' /Kids [ '.implode(' ', $kids).' ] >>';

        foreach ($pages as $i => $pageLines) {
            $content = self::contentStream($pageLines);
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 '.$fontObject.' 0 R >> >> /Contents '.(4 + $i * 2).' 0 R >>';
            $objects[] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";
        }

        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $n => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($n + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private static function contentStream(array $lines): string
    {
        $content = "BT\n/F1 10 Tf\n40 560 Td\n12 TL\n";

        foreach ($lines as $i => $line) {
            $content .= ($i === 0 ? '' : "T*\n").'('.self::escape($line).") Tj\n";
        }

        return $content.'ET';
    }

    private static function escape(string $text): string
    {
        $text = (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return (string) preg_replace('/[^\x20-\x7E\x80-\xFF]/', '', $text);
    }
}
