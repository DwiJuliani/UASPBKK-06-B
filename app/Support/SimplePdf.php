<?php

namespace App\Support;

/**
 * Generator PDF sederhana tanpa dependensi eksternal.
 * Menghasilkan dokumen PDF 1.4 A4 landscape berisi tabel teks.
 * Cukup untuk kebutuhan ekspor laporan akademik (teks ASCII).
 */
class SimplePdf
{
    private const PAGE_WIDTH = 842;
    private const PAGE_HEIGHT = 595;
    private const MARGIN_X = 32;

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string|int|null>>  $rows
     * @param  array<int, int>  $widths
     */
    public static function make(string $title, string $subtitle, array $headers, array $rows, array $widths = []): string
    {
        $tableWidth = self::PAGE_WIDTH - (self::MARGIN_X * 2);
        $columnCount = max(1, count($headers));

        if (count($widths) !== $columnCount) {
            $widths = array_fill(0, $columnCount, (int) floor($tableWidth / $columnCount));
        }

        $rowsPerPage = 22;
        $chunks = array_chunk($rows, $rowsPerPage);
        if (empty($chunks)) {
            $chunks = [[]];
        }

        $pageCount = count($chunks);
        $pageStreams = [];

        foreach ($chunks as $pageIndex => $chunk) {
            $content = '';
            $content .= self::text($title, self::MARGIN_X, 552, 'F2', 16, [0.06, 0.23, 0.40]);
            $content .= self::text($subtitle, self::MARGIN_X, 534, 'F1', 9, [0.42, 0.49, 0.55]);
            $content .= self::text('Dicetak: '.now()->locale('id')->translatedFormat('d F Y, H:i'), self::MARGIN_X, 521, 'F1', 8, [0.42, 0.49, 0.55]);

            $tableTop = 502;
            $rowHeight = 18;

            // Header tabel
            $content .= self::rect(self::MARGIN_X, $tableTop - 5, $tableWidth, $rowHeight, [0.93, 0.96, 0.97]);
            $x = self::MARGIN_X;
            foreach ($headers as $i => $header) {
                $content .= self::text(self::fit($header, $widths[$i], 8.2), $x + 4, $tableTop, 'F2', 8.2, [0.06, 0.23, 0.40]);
                $x += $widths[$i];
            }

            $y = $tableTop - $rowHeight;
            foreach ($chunk as $row) {
                $x = self::MARGIN_X;
                foreach ($headers as $i => $_) {
                    $value = $row[$i] ?? '';
                    $content .= self::text(self::fit((string) $value, $widths[$i], 8), $x + 4, $y, 'F1', 8, [0.12, 0.18, 0.24]);
                    $x += $widths[$i];
                }
                $content .= self::line(self::MARGIN_X, $y - 6, self::MARGIN_X + $tableWidth, $y - 6);
                $y -= $rowHeight;
            }

            $content .= self::text(
                'Halaman '.($pageIndex + 1).' dari '.$pageCount.' - KonsulPA',
                self::MARGIN_X,
                24,
                'F1',
                8,
                [0.42, 0.49, 0.55],
            );

            $pageStreams[] = $content;
        }

        return self::assemble($pageStreams, $pageCount);
    }

    private static function assemble(array $pageStreams, int $pageCount): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Regular, 4: Font Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $kids = [];
        foreach ($pageStreams as $i => $stream) {
            $pageObj = 5 + ($i * 2);
            $contentObj = $pageObj + 1;
            $kids[] = $pageObj.' 0 R';

            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] '
                .'/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentObj.' 0 R >>';
            $objects[$contentObj] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxObject = max(array_keys($objects));
        $pdf .= 'xref'."\n".'0 '.($maxObject + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObject; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= 'trailer'."\n".'<< /Size '.($maxObject + 1).' /Root 1 0 R >>'."\n";
        $pdf .= 'startxref'."\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private static function text(string $value, float $x, float $y, string $font, float $size, array $rgb): string
    {
        $safe = self::escape($value);
        $color = sprintf('%.3f %.3f %.3f rg', $rgb[0], $rgb[1], $rgb[2]);

        return sprintf("BT /%s %.1f Tf %s %.2f %.2f Td (%s) Tj ET\n", $font, $size, $color, $x, $y, $safe);
    }

    private static function rect(float $x, float $y, float $w, float $h, array $rgb): string
    {
        return sprintf(
            "q %.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f Q\n",
            $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h,
        );
    }

    private static function line(float $x1, float $y1, float $x2, float $y2): string
    {
        return sprintf("q 0.90 0.93 0.95 RG 0.5 w %.2f %.2f m %.2f %.2f l S Q\n", $x1, $y1, $x2, $y2);
    }

    private static function fit(string $text, int $pixelWidth, float $fontSize): string
    {
        $clean = self::toAscii($text);
        $maxChars = max(2, (int) floor(($pixelWidth - 8) / ($fontSize * 0.52)));

        if (strlen($clean) > $maxChars) {
            return substr($clean, 0, $maxChars - 2).'..';
        }

        return $clean;
    }

    private static function toAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted === false || $converted === null) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }

        return trim(preg_replace('/\s+/', ' ', $converted) ?? '');
    }

    private static function escape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], self::toAscii($value));
    }
}
