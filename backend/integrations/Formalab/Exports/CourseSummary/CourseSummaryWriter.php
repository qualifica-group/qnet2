<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\CourseSummary;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes the "Riepilogo corsi formazione" workbook (spec 0456 D-4/D-7),
 * streaming: the fixed columns, one column per cost product, the total.
 * Layout of the legacy file: blue header with white bold text, euro amounts.
 */
final class CourseSummaryWriter
{
    private const string SHEET_NAME = 'Riepilogo Corsi';

    private const string HEADER_FILL = '4472C4';

    private const string AMOUNT_FORMAT = '€ #,##0.00';

    private const float HEADER_HEIGHT = 30.0;

    /** Row-identity columns before the amounts, in order. */
    private const array TEXT_COLUMNS = ['code', 'title', 'class_code', 'edition', 'course', 'site'];

    private const array AMOUNT_COLUMNS = ['advance', 'balance'];

    private const array TEXT_WIDTHS = [16.0, 60.0, 55.0, 45.0, 45.0, 55.0];

    private const float AMOUNT_WIDTH = 16.0;

    private const int DECIMALS = 2;

    /**
     * @param  array<int, string>  $products  cost product id => name, in column order
     * @param  array<int, array<int, float>>  $costs  work order id => product id => amount
     * @param  iterable<int, array<string, mixed>>  $rows  CourseSummaryReader::rows(), keyed by work order id
     */
    public function write(string $path, array $products, array $costs, iterable $rows): void
    {
        // Step 1: open the sheet, freeze the header
        $writer = new Writer;
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName(self::SHEET_NAME);
        $sheet->setSheetView(new SheetView(freezeRow: 2));
        $this->setColumnWidths($writer, count($products));

        // Step 2: header row
        $headers = [
            ...array_map(static fn (string $key): string => __('formalab::messages.course_summary.columns.'.$key), [...self::TEXT_COLUMNS, ...self::AMOUNT_COLUMNS]),
            ...array_values($products),
            __('formalab::messages.course_summary.columns.total'),
        ];
        $writer->addRow(Row::fromValuesWithStyle($headers, $this->headerStyle(), self::HEADER_HEIGHT));

        // Step 3: one row per commessa
        $amountStyle = new Style(format: self::AMOUNT_FORMAT);
        $written = 1;

        foreach ($rows as $workOrderId => $row) {
            $writer->addRow($this->dataRow($row, $products, $costs[$workOrderId] ?? [], $amountStyle));
            $written++;
        }

        // Step 4: filter over the whole table, then close
        $sheet->setAutoFilter(new AutoFilter(0, 1, count($headers) - 1, $written));
        $writer->close();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $products
     * @param  array<int, float>  $rowCosts
     */
    private function dataRow(array $row, array $products, array $rowCosts, Style $amountStyle): Row
    {
        $cells = array_map(static fn (string $key): Cell => Cell::fromValue($row[$key]), self::TEXT_COLUMNS);

        $amounts = array_map(static fn (string $key): ?float => $row[$key], self::AMOUNT_COLUMNS);
        foreach (array_keys($products) as $productId) {
            $amounts[] = $rowCosts[$productId] ?? 0.0;
        }
        $amounts[] = round(array_sum($rowCosts), self::DECIMALS);

        foreach ($amounts as $amount) {
            $cells[] = Cell::fromValue($amount)->withStyle($amountStyle);
        }

        return new Row($cells);
    }

    private function headerStyle(): Style
    {
        return new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            cellAlignment: CellAlignment::CENTER,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            backgroundColor: self::HEADER_FILL,
        );
    }

    private function setColumnWidths(Writer $writer, int $productCount): void
    {
        $sheet = $writer->getCurrentSheet();

        foreach (self::TEXT_WIDTHS as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }

        $firstAmount = count(self::TEXT_WIDTHS) + 1;
        $lastAmount = $firstAmount + count(self::AMOUNT_COLUMNS) + $productCount;
        $sheet->setColumnWidthForRange(self::AMOUNT_WIDTH, $firstAmount, $lastAmount);
    }
}
