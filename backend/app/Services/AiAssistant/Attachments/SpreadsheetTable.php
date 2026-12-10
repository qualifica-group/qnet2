<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

/**
 * A sheet read for the model: what the model receives as text (`toText()`) and what the interface shows
 * (`toArray()`), including whether the sheet was cut at the maximum number of rows and how many other
 * sheets of the workbook were not read.
 */
final readonly class SpreadsheetTable
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function __construct(
        public string $sheet,
        public string $fileName,
        public array $headers,
        public array $rows,
        public int $maxRows,
        public bool $truncated,
        public int $otherSheets = 0,
    ) {}

    public function toText(): string
    {
        $lines = ["Sheet \"{$this->sheet}\" of file \"{$this->fileName}\""];

        if ($this->headers !== []) {
            $lines[] = $this->line($this->headers);
            $lines[] = $this->line(array_fill(0, count($this->headers), '---'));
        }
        foreach ($this->rows as $row) {
            $lines[] = $this->line($row);
        }
        if ($this->truncated) {
            $lines[] = "Truncated: only the first {$this->maxRows} rows are shown, the rest of the sheet was not read.";
        }

        if ($this->otherSheets > 0) {
            $lines[] = "Only the first sheet was read: {$this->otherSheets} other sheet(s) of the file were not read.";
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{sheet: string, rows_shown: int, max_rows: int, truncated: bool, other_sheets: int}
     */
    public function toArray(): array
    {
        return [
            'sheet' => $this->sheet,
            'rows_shown' => count($this->rows),
            'max_rows' => $this->maxRows,
            'truncated' => $this->truncated,
            'other_sheets' => $this->otherSheets,
        ];
    }

    /**
     * What is saved with the attachment: the text the model reads and the summary the person sees.
     *
     * @return array{sheet: array{sheet: string, rows_shown: int, max_rows: int, truncated: bool, other_sheets: int}, text: string}
     */
    public function metadata(): array
    {
        return ['sheet' => $this->toArray(), 'text' => $this->toText()];
    }

    /**
     * @param  list<string>  $cells
     */
    private function line(array $cells): string
    {
        $escaped = array_map(fn (string $cell): string => str_replace('|', '\\|', preg_replace('/\s*[\r\n]+\s*/', ' ', $cell)), $cells);

        return '| '.implode(' | ', $escaped).' |';
    }
}
