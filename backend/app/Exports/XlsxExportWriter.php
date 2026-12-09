<?php

namespace App\Exports;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

/**
 * openspout-backed XLSX writer (spec 0014, the one authorized new
 * dependency): streams rows straight to the ZIP/XML output, never building
 * the spreadsheet in memory.
 */
class XlsxExportWriter implements FillableExportWriter
{
    private ?Writer $writer = null;

    /** @var array<string, Style> one style per fill/text pair */
    private array $styles = [];

    public function open(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);
        $this->writer = $writer;
    }

    public function writeHeaders(array $headers): void
    {
        $this->writer()->addRow(Row::fromValues($headers));
    }

    public function writeRow(array $cells): void
    {
        $this->writer()->addRow(Row::fromValues($cells));
    }

    public function writeFilledRow(array $cells, array $fills): void
    {
        $row = [];
        foreach (array_values($cells) as $index => $value) {
            $cell = Cell::fromValue($value);
            $row[] = isset($fills[$index]) ? $cell->withStyle($this->style($fills[$index])) : $cell;
        }

        $this->writer()->addRow(new Row($row));
    }

    public function close(): void
    {
        $this->writer?->close();
        $this->writer = null;
    }

    /**
     * @param  array{fill: string, text: string}  $fill
     */
    private function style(array $fill): Style
    {
        return $this->styles["{$fill['fill']}:{$fill['text']}"] ??= (new Style)
            ->withBackgroundColor($fill['fill'])
            ->withFontColor($fill['text']);
    }

    private function writer(): Writer
    {
        if ($this->writer === null) {
            throw new RuntimeException('XlsxExportWriter::open() must be called before writing.');
        }

        return $this->writer;
    }
}
