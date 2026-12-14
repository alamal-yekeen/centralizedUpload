<?php
declare(strict_types=1);
require_once __DIR__ . '/UploadConfig.php';
require_once __DIR__ . '/bootstrap.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

final class TemplateGenerator
{
    /**
     * Build a header-only xlsx for a config and stream it to the browser.
     * Headers = the config's `caption` values (in config order).
     */
    public static function download(array $config): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template');

        $headers = array_map(fn($c) => $c['caption'], $config['columns']);
        $colCount = count($headers);

        // Header row (A1, B1, ...)
        foreach ($headers as $i => $caption) {
            $col = self::colLetter($i + 1);
            $sheet->setCellValue($col . '1', $caption);
        }

        // Style header row: bold, fill, centered, wrap
        $lastCol = self::colLetter($colCount);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2F5597'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);

        // Freeze header row
        $sheet->freezePane('A2');

        // Reasonable column widths based on caption length
        foreach ($headers as $i => $caption) {
            $col = self::colLetter($i + 1);
            $width = max(14, min(40, strlen($caption) + 4));
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Row height for header
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Clean any default cells beyond header
        $sheet->getStyle('A1:' . $lastCol . '1')->getBorders()->getAllBorders()
              ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Output
        $filename = self::safeFilename($config['name']) . '_template.xlsx';

        // Discard any prior output buffers to avoid corrupting the file stream
        while (ob_get_level() > 0) { ob_end_clean(); }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }

    /** 1 → A, 26 → Z, 27 → AA ... */
    private static function colLetter(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $n--;
            $s = chr(65 + ($n % 26)) . $s;
            $n = intdiv($n, 26);
        }
        return $s;
    }

    private static function safeFilename(string $name): string
    {
        return preg_replace('/[^a-z0-9_-]/i', '_', $name);
    }
}