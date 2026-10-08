<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Turns a ReportService array into an .xlsx file. Uses PhpSpreadsheet
 * directly — no dependency on maatwebsite/excel.
 *
 * Returns the file's bytes as a string, matching what ReportController
 * writes to Storage::disk('local').
 *
 * Menu cells (columns typed 'menu') use PhpSpreadsheet's RichText so the
 * base name and its topping parenthetical render at different weights,
 * matching the on-screen and PDF presentation.
 *
 * Rows whose first cell starts with the '__heading__' sentinel are
 * treated as full-width category banners, merged across every column.
 *
 * Two band colors, matching the web and PDF renderers:
 *   - Report title and table title bands: light grey (E8E8EC)
 *   - Category heading bands: near-white (F8F8F9)
 * The distinction is subtle but consistent across all three renderers.
 */
class ReportXlsx
{
    private const HEADING_SENTINEL = '__heading__';

    /** Header fills. Same palette as the web and PDF renderers. */
    private const FILL_REPORT_TITLE  = 'E8E8EC';
    private const FILL_TABLE_TITLE   = 'E8E8EC';
    private const FILL_CATEGORY      = 'F8F8F9';
    private const FILL_COLUMN_HEADER = 'F1F0EC';

    /** Text colors on the light bands. */
    private const TEXT_REPORT_TITLE  = '1F1F1C';
    private const TEXT_REPORT_SUB    = '6B6963';
    private const TEXT_CATEGORY      = '9A978F';

    public static function build(array $report, string $generatedBy, string $generatedAt): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report');

        $row = 1;

        // Business name — sits alone above the report title block.
        $sheet->setCellValue("A{$row}", config('app.name', 'Woku Asian Food'));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
        $row += 2;

        // ------------------------------------------------------------------
        // Report title block — light grey band, dark text. Matches the
        // web view and PDF treatment. Title and subtitle share the same
        // fill so they read as one band.
        // ------------------------------------------------------------------
        $sheet->setCellValue("A{$row}", $report['title']);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A{$row}")->getFont()->getColor()->setRGB(self::TEXT_REPORT_TITLE);
        $sheet->getStyle("A{$row}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB(self::FILL_REPORT_TITLE);
        $row++;

        $sheet->setCellValue("A{$row}", $report['subtitle']);
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle("A{$row}")->getFont()->getColor()->setRGB(self::TEXT_REPORT_SUB);
        $sheet->getStyle("A{$row}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB(self::FILL_REPORT_TITLE);
        $row += 2;

        // Summary — label/value pairs, two columns
        $sheet->setCellValue("A{$row}", 'SUMMARY');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $row++;

        foreach ($report['summary'] as [$label, $value, $type]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", ReportService::formatValue($value, $type));
            $row++;
        }
        $row++;

        // Tables — one per block, with a header row, data rows, optional footer
        foreach ($report['tables'] as $table) {
            // Table / day title — light grey band, matching the report
            // title band above. The two are visually identical by design;
            // position and content differentiate them.
            $sheet->setCellValue("A{$row}", $table['title']);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getFont()->getColor()->setRGB(self::TEXT_REPORT_TITLE);
            $sheet->getStyle("A{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB(self::FILL_TABLE_TITLE);
            $row++;

            // Column header strip — slightly different grey so it doesn't
            // blend into the table title band directly above it.
            $col = 'A';
            foreach ($table['columns'] as [$colLabel, $colType]) {
                $sheet->setCellValue("{$col}{$row}", $colLabel);
                $sheet->getStyle("{$col}{$row}")->getFont()->setBold(true);
                $sheet->getStyle("{$col}{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB(self::FILL_COLUMN_HEADER);
                $sheet->getStyle("{$col}{$row}")->getAlignment()
                    ->setHorizontal(in_array($colType, ['text', 'menu']) ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_RIGHT);
                $col++;
            }
            $row++;

            foreach ($table['rows'] as $dataRow) {
                // Category heading inside a table — near-white band,
                // muted text. Reads as a division rather than competing
                // with the table title above it.
                if (self::isHeadingRow($dataRow)) {
                    $lastCol = Coordinate::stringFromColumnIndex(count($table['columns']));

                    $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
                    $sheet->setCellValue("A{$row}", substr($dataRow[0], strlen(self::HEADING_SENTINEL)));

                    $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(9);
                    $sheet->getStyle("A{$row}")->getFont()->getColor()->setRGB(self::TEXT_CATEGORY);
                    $sheet->getStyle("A{$row}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB(self::FILL_CATEGORY);
                    $sheet->getStyle("A{$row}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_LEFT);

                    $row++;
                    continue;
                }

                $col = 'A';
                foreach ($dataRow as $i => $cell) {
                    $type = $table['columns'][$i][1];

                    if ($type === 'menu') {
                        // Rich text: base name in a heavier weight, then
                        // " (with X and Y)" in a lighter grey italic run.
                        // The two runs share one cell, so sorting, filtering,
                        // and copy-paste work as a normal string.
                        $sheet->setCellValue("{$col}{$row}", self::menuRichText($cell));
                    } else {
                        $sheet->setCellValue("{$col}{$row}", ReportService::formatValue($cell, $type));
                    }

                    $sheet->getStyle("{$col}{$row}")->getAlignment()
                        ->setHorizontal(in_array($type, ['text', 'menu']) ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_RIGHT);
                    $col++;
                }
                $row++;
            }

            if (! empty($table['footer']) && count($table['rows']) > 0) {
                $col = 'A';
                foreach ($table['footer'] as $i => $cell) {
                    $type = $table['columns'][$i][1];

                    if ($type === 'menu') {
                        $sheet->setCellValue("{$col}{$row}", self::menuRichText($cell));
                    } else {
                        $sheet->setCellValue("{$col}{$row}", ReportService::formatValue($cell, $type));
                    }

                    $sheet->getStyle("{$col}{$row}")->getFont()->setBold(true);
                    $sheet->getStyle("{$col}{$row}")->getAlignment()
                        ->setHorizontal(in_array($type, ['text', 'menu']) ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("{$col}{$row}")->getBorders()->getTop()
                        ->setBorderStyle(Border::BORDER_THIN);
                    $col++;
                }
                $row++;
            }

            $row++;
        }

        // Footer — generated-by sits at the bottom, not the top.
        $row++;
        $sheet->setCellValue("A{$row}", 'Generated by '.$generatedBy.' on '.$generatedAt);
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(9);
        $sheet->getStyle("A{$row}")->getFont()->getColor()->setRGB(self::TEXT_REPORT_SUB);

        // Column widths
        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(14);
        $sheet->getColumnDimension('E')->setWidth(14);
        $sheet->getColumnDimension('F')->setWidth(14);

        // Render to string
        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $content;
    }

    /**
     * True when a row is a category heading. Detected by the sentinel
     * prefix on its first cell, matching the convention used by the
     * web and PDF renderers.
     */
    private static function isHeadingRow(array $row): bool
    {
        return is_string($row[0] ?? null)
            && str_starts_with($row[0], self::HEADING_SENTINEL);
    }

    /**
     * Build a rich-text cell for a menu row. Plain items (no toppings)
     * get a single run so the cell is a normal string — Excel can still
     * sort, filter, and copy it. Items with toppings get two runs:
     * the base name in the default weight, then " (with ...)" in a
     * smaller, grey, italic style.
     *
     * @param  array|string  $cell  ['name' => ..., 'toppings' => [...]] or a plain string
     */
    private static function menuRichText(array|string $cell): RichText
    {
        $name = is_array($cell) ? ($cell['name'] ?? '') : (string) $cell;
        $toppings = is_array($cell) ? ($cell['toppings'] ?? []) : [];

        $rich = new RichText();

        if (empty($toppings)) {
            // No toppings — single run, no styling. Keeps the cell
            // plain so basic Excel operations behave normally.
            $rich->createText($name);

            return $rich;
        }

        $rich->createTextRun($name);

        $list = count($toppings) === 1
            ? $toppings[0]
            : implode(', ', array_slice($toppings, 0, -1)).' and '.end($toppings);

        $detail = $rich->createTextRun(' (with '.$list.')');
        $detail->getFont()
            ->setSize(8)
            ->setItalic(true)
            ->getColor()->setRGB('6B6963');

        return $rich;
    }
}