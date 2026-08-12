<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelExportService
{
    private const HEADER_FILL = 'F4B183';

    private const MONTH_FILL = 'FF1F1F';

    private const INCOME_FILL = '9DD7F0';

    private const TOTAL_INCOME_FILL = 'F4B183';

    private const TOTAL_EXPENSE_FILL = 'FFF200';

    private const EXPENSE_FILL = 'D996D9';

    private const TOTALS_FILL = '8ED973';

    public function consolidated(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $periodStart = CarbonImmutable::parse($report['period']['from']);
        $periodEnd = CarbonImmutable::parse($report['period']['to']);
        $sheetName = $periodStart->year === $periodEnd->year ? (string) $periodStart->year : 'Master Report';
        $sheet->setTitle($sheetName);
        $sheet->setShowGridlines(false);

        $entities = array_values($report['entities']);
        $entitySlugs = array_column($entities, 'slug');
        $expenseHeads = array_values($report['expense_heads']);
        $incomeStartColumn = 2;
        $incomeEndColumn = $incomeStartColumn + count($entities) - 1;
        $totalIncomeColumn = $incomeEndColumn + 1;
        $totalExpenseColumn = $totalIncomeColumn + 1;
        $expenseStartColumn = $totalExpenseColumn + 1;
        $lastColumnIndex = max($totalExpenseColumn, $expenseStartColumn + count($expenseHeads) - 1);
        $lastColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);
        $incomeEndColumnLetter = Coordinate::stringFromColumnIndex($incomeEndColumn);
        $totalIncomeColumnLetter = Coordinate::stringFromColumnIndex($totalIncomeColumn);
        $totalExpenseColumnLetter = Coordinate::stringFromColumnIndex($totalExpenseColumn);

        $sheet->setCellValue('A1', 'Income & Expenditure');
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A2', sprintf(
            'Consolidated master report | %s to %s | Currency: %s',
            $periodStart->format('d M Y'),
            $periodEnd->format('d M Y'),
            $report['currency'],
        ));
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A3', 'Monthly income by entity; expense columns are generated from the configured expense accounts.');
        $sheet->mergeCells("A3:{$lastColumn}3");

        $headers = [
            'MONTH',
            ...array_column($entities, 'name'),
            'Total Income',
            'Total Expenses',
            ...$expenseHeads,
        ];
        foreach ($headers as $index => $header) {
            $sheet->setCellValueExplicit([$index + 1, 4], (string) $header, DataType::TYPE_STRING);
        }

        $currencyUnit = $report['currency'] === 'MIXED' ? 'Code varies' : $report['currency'];
        $sheet->setCellValue('A5', '');
        for ($column = 2; $column <= $lastColumnIndex; $column++) {
            $sheet->setCellValue([$column, 5], $currencyUnit);
        }

        $firstDataRow = 6;
        foreach ($report['months'] as $offset => $month) {
            $row = $firstDataRow + $offset;
            $sheet->setCellValue("A{$row}", Date::PHPToExcel($month['month_date']));
            $incomeColumn = $incomeStartColumn;
            foreach ($entitySlugs as $slug) {
                $sheet->setCellValue([$incomeColumn++, $row], (float) ($month['income'][$slug] ?? 0));
            }
            $sheet->setCellValue(
                "{$totalIncomeColumnLetter}{$row}",
                "=SUM(B{$row}:{$incomeEndColumnLetter}{$row})",
            );

            foreach ($expenseHeads as $index => $head) {
                $sheet->setCellValue([$expenseStartColumn + $index, $row], (float) ($month['expenses'][$head] ?? 0));
            }

            if ($expenseHeads === []) {
                $sheet->setCellValue("{$totalExpenseColumnLetter}{$row}", 0);
            } else {
                $lastExpenseColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);
                $expenseStartColumnLetter = Coordinate::stringFromColumnIndex($expenseStartColumn);
                $sheet->setCellValue(
                    "{$totalExpenseColumnLetter}{$row}",
                    "=SUM({$expenseStartColumnLetter}{$row}:{$lastExpenseColumn}{$row})",
                );
            }
        }

        $lastDataRow = $firstDataRow + count($report['months']) - 1;
        $totalsRow = max($firstDataRow, $lastDataRow + 1);
        $sheet->setCellValue("A{$totalsRow}", 'TOTALS TO DATE');
        for ($column = 2; $column <= $lastColumnIndex; $column++) {
            if ($lastDataRow >= $firstDataRow) {
                $columnLetter = Coordinate::stringFromColumnIndex($column);
                $sheet->setCellValue([$column, $totalsRow], "=SUM({$columnLetter}{$firstDataRow}:{$columnLetter}{$lastDataRow})");
            } else {
                $sheet->setCellValue([$column, $totalsRow], 0);
            }
        }

        $this->styleConsolidated(
            $sheet,
            $lastColumn,
            $lastColumnIndex,
            $incomeStartColumn,
            $incomeEndColumn,
            $totalIncomeColumn,
            $totalExpenseColumn,
            $expenseStartColumn,
            $firstDataRow,
            $lastDataRow,
            $totalsRow,
            $report['currency'],
        );
        $this->configureWorkbook($spreadsheet, 'SanFin Hub consolidated income and expenditure report');

        return $spreadsheet;
    }

    public function detailed(string $type, iterable $transactions, array $period): Spreadsheet
    {
        if (! in_array($type, ['income', 'expense'], true)) {
            throw new \InvalidArgumentException('Detailed export type must be income or expense.');
        }

        $transactions = $transactions instanceof Collection ? $transactions : collect($transactions);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $title = $type === 'income' ? 'Detailed Income' : 'Detailed Expenditure';
        $sheet->setTitle($type === 'income' ? 'Income' : 'Expenditure');
        $sheet->setShowGridlines(false);
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A2', sprintf(
            'Period: %s to %s%s',
            CarbonImmutable::parse($period['from'])->format('d M Y'),
            CarbonImmutable::parse($period['to'])->format('d M Y'),
            isset($period['entity_name']) ? ' | Entity: '.$period['entity_name'] : '',
        ));
        $sheet->mergeCells('A2:N2');
        $sheet->setCellValue('A3', 'One row per transaction; item quantities and values are retained in the Items column.');
        $sheet->mergeCells('A3:N3');

        $headers = [
            'Date', 'Transaction No.', 'Entity', 'Customer', 'Account', 'Items', 'Description',
            'Payment Method', 'Reference', 'Status', 'Currency', 'Subtotal', 'Tax', 'Total',
        ];
        foreach ($headers as $index => $header) {
            $sheet->setCellValueExplicit([$index + 1, 4], $header, DataType::TYPE_STRING);
        }

        $firstDataRow = 5;
        foreach ($transactions->values() as $offset => $transaction) {
            $row = $firstDataRow + $offset;
            $items = $transaction->items->map(function ($item): string {
                $quantity = rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.');

                return $item->item_name.' x '.$quantity.' @ '.number_format((float) $item->unit_price, 2, '.', '');
            })->implode('; ');

            $sheet->setCellValue("A{$row}", Date::PHPToExcel($transaction->transaction_date));

            $textValues = [
                $transaction->transaction_number,
                $transaction->entity?->name,
                $transaction->customer?->name,
                $transaction->account?->name,
                $items,
                $transaction->description,
                $transaction->payment_method ? str($transaction->payment_method)->replace('_', ' ')->title()->toString() : null,
                $transaction->reference_number,
                ucfirst($transaction->status),
                strtoupper($transaction->currency),
            ];
            foreach ($textValues as $index => $value) {
                $sheet->setCellValueExplicit([$index + 2, $row], (string) ($value ?? ''), DataType::TYPE_STRING);
            }

            $sheet->setCellValue("L{$row}", (float) $transaction->subtotal);
            $sheet->setCellValue("M{$row}", (float) $transaction->tax_amount);
            $sheet->setCellValue("N{$row}", (float) $transaction->total_amount);
        }

        $lastDataRow = $firstDataRow + $transactions->count() - 1;
        $totalsRow = max($firstDataRow, $lastDataRow + 1);
        $sheet->setCellValue("A{$totalsRow}", 'TOTAL');
        $sheet->mergeCells("A{$totalsRow}:K{$totalsRow}");
        foreach (['L', 'M', 'N'] as $column) {
            $sheet->setCellValue(
                "{$column}{$totalsRow}",
                $lastDataRow >= $firstDataRow ? "=SUM({$column}{$firstDataRow}:{$column}{$lastDataRow})" : 0,
            );
        }

        $this->styleDetailed($sheet, $firstDataRow, $lastDataRow, $totalsRow);
        $this->configureWorkbook($spreadsheet, 'SanFin Hub '.$title);

        return $spreadsheet;
    }

    public function save(Spreadsheet $spreadsheet, string $absolutePath): void
    {
        $directory = dirname($absolutePath);
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Unable to create the export directory.');
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(true);
        $writer->save($absolutePath);
        $spreadsheet->disconnectWorksheets();
    }

    private function styleConsolidated(
        $sheet,
        string $lastColumn,
        int $lastColumnIndex,
        int $incomeStartColumn,
        int $incomeEndColumn,
        int $totalIncomeColumn,
        int $totalExpenseColumn,
        int $expenseStartColumn,
        int $firstDataRow,
        int $lastDataRow,
        int $totalsRow,
        string $currency,
    ): void {
        $incomeStartColumnLetter = Coordinate::stringFromColumnIndex($incomeStartColumn);
        $incomeEndColumnLetter = Coordinate::stringFromColumnIndex($incomeEndColumn);
        $totalIncomeColumnLetter = Coordinate::stringFromColumnIndex($totalIncomeColumn);
        $totalExpenseColumnLetter = Coordinate::stringFromColumnIndex($totalExpenseColumn);
        $expenseStartColumnLetter = Coordinate::stringFromColumnIndex($expenseStartColumn);

        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '17365D']],
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle("A2:{$lastColumn}2")->getFont()->setItalic(true)->getColor()->setRGB('44546A');
        $sheet->getStyle("A3:{$lastColumn}3")->getFont()->setSize(9)->getColor()->setRGB('6B7280');
        $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => self::HEADER_FILL]],
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '7F8C8D']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(52);
        $sheet->getStyle("A5:{$lastColumn}5")->applyFromArray([
            'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '5B6573']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'AAB2BD']]],
        ]);

        if ($lastDataRow >= $firstDataRow) {
            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::MONTH_FILL);
            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle("{$incomeStartColumnLetter}{$firstDataRow}:{$incomeEndColumnLetter}{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::INCOME_FILL);
            $sheet->getStyle("{$totalIncomeColumnLetter}{$firstDataRow}:{$totalIncomeColumnLetter}{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::TOTAL_INCOME_FILL);
            $sheet->getStyle("{$totalExpenseColumnLetter}{$firstDataRow}:{$totalExpenseColumnLetter}{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::TOTAL_EXPENSE_FILL);
            if ($lastColumnIndex >= $expenseStartColumn) {
                $sheet->getStyle("{$expenseStartColumnLetter}{$firstDataRow}:{$lastColumn}{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::EXPENSE_FILL);
            }
            $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$lastDataRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('7F8C8D');
            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getNumberFormat()->setFormatCode('mmm-yy');
            $sheet->getStyle("B{$firstDataRow}:{$lastColumn}{$lastDataRow}")->getNumberFormat()->setFormatCode($this->currencyFormat($currency));
        }

        $sheet->getStyle("A{$totalsRow}:{$lastColumn}{$totalsRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => self::TOTALS_FILL]],
            'font' => ['bold' => true],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '315A2C']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '315A2C']],
            ],
        ]);
        $sheet->getStyle("B{$totalsRow}:{$lastColumn}{$totalsRow}")->getNumberFormat()->setFormatCode($this->currencyFormat($currency));
        $sheet->getStyle("B6:{$lastColumn}{$totalsRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A1:{$lastColumn}{$totalsRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getColumnDimension('A')->setWidth(15);
        foreach (range(2, min($totalExpenseColumn, $lastColumnIndex)) as $column) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(16);
        }
        for ($column = $expenseStartColumn; $column <= $lastColumnIndex; $column++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(18);
        }

        $sheet->freezePane('B6');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 5);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.5)->setLeft(0.3)->setRight(0.3);
        $sheet->getHeaderFooter()->setOddFooter('&LSanFin Hub&CPage &P of &N&RGenerated &D');
        $sheet->getPageSetup()->setPrintArea("A1:{$lastColumn}{$totalsRow}");
    }

    private function styleDetailed($sheet, int $firstDataRow, int $lastDataRow, int $totalsRow): void
    {
        $sheet->getStyle('A1:N1')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '17365D']],
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle('A2:N3')->getFont()->getColor()->setRGB('5B6573');
        $sheet->getStyle('A3:N3')->getFont()->setItalic(true)->setSize(9);
        $sheet->getStyle('A4:N4')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '4472C4']],
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '203864']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(30);

        if ($lastDataRow >= $firstDataRow) {
            $sheet->getStyle("A{$firstDataRow}:N{$lastDataRow}")->applyFromArray([
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'D9E2F3']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
            ]);
            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
            $sheet->getStyle("L{$firstDataRow}:N{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0.00;[Red]-#,##0.00;-');
            $sheet->getStyle("F{$firstDataRow}:G{$lastDataRow}")->getAlignment()->setWrapText(true);
        }

        $sheet->getStyle("A{$totalsRow}:N{$totalsRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'D9EAD3']],
            'font' => ['bold' => true],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '548235']]],
        ]);
        $sheet->getStyle("L{$totalsRow}:N{$totalsRow}")->getNumberFormat()->setFormatCode('#,##0.00;[Red]-#,##0.00;-');

        $widths = [
            'A' => 14, 'B' => 20, 'C' => 18, 'D' => 20, 'E' => 22, 'F' => 34, 'G' => 36,
            'H' => 18, 'I' => 18, 'J' => 14, 'K' => 11, 'L' => 15, 'M' => 14, 'N' => 15,
        ];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A5');
        if ($lastDataRow >= $firstDataRow) {
            $sheet->setAutoFilter("A4:N{$lastDataRow}");
        }
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 4);
        $sheet->getPageMargins()->setTop(0.45)->setBottom(0.5)->setLeft(0.35)->setRight(0.35);
        $sheet->getHeaderFooter()->setOddFooter('&LSanFin Hub&CPage &P of &N&RGenerated &D');
        $sheet->getPageSetup()->setPrintArea("A1:N{$totalsRow}");
    }

    private function configureWorkbook(Spreadsheet $spreadsheet, string $subject): void
    {
        $spreadsheet->getProperties()
            ->setCreator('SanFin Hub')
            ->setLastModifiedBy('SanFin Hub')
            ->setTitle($subject)
            ->setSubject($subject)
            ->setDescription('Generated from verified SanFin Hub transaction records.');
        $spreadsheet->setActiveSheetIndex(0);
    }

    private function currencyFormat(string $currency): string
    {
        $symbol = match (strtoupper($currency)) {
            'EUR' => '€',
            'GBP' => '£',
            'USD' => '$',
            'INR' => '₹',
            default => '',
        };

        return $symbol === ''
            ? '#,##0.00;[Red]-#,##0.00;-'
            : '"'.$symbol.'" #,##0.00;[Red]-"'.$symbol.'" #,##0.00;-';
    }
}
