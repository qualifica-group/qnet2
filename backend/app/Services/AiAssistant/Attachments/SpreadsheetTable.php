<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

/**
 * An attached file read for the model: every sheet it could read, each under its own name, within one row
 * limit for the whole file. `toText()` is what the model receives and `toArray()` what the interface shows,
 * including the sheets cut by the limit and the sheets not read at all because the limit had run out.
 */
final readonly class SpreadsheetTable
{
    /**
     * @param  list<SpreadsheetSheet>  $sheets  the sheets read, in file order
     * @param  list<string>  $unreadSheets  names of the sheets not read: the row limit of the file was already used up
     */
    public function __construct(
        public string $fileName,
        public array $sheets,
        public int $maxRows,
        public array $unreadSheets = [],
    ) {}

    public function toText(): string
    {
        $blocks = array_map($this->sheetText(...), $this->sheets);
        if ($this->unreadSheets !== []) {
            $names = implode(', ', array_map(fn (string $name): string => "\"{$name}\"", $this->unreadSheets));
            $blocks[] = "Sheets not read: {$names}. The limit of {$this->maxRows} rows for the whole file was reached before them.";
        }

        return implode("\n\n", $blocks);
    }

    /**
     * What the person sees: `sheet` names the sheets read, `other_sheets` counts those not read (so older
     * messages, saved when only the first sheet was read, keep their meaning) and the lists name them.
     *
     * @return array{sheet: string, rows_shown: int, max_rows: int, truncated: bool, other_sheets: int, truncated_sheets: list<string>, unread_sheets: list<string>}
     */
    public function toArray(): array
    {
        $truncated = array_values(array_map(fn (SpreadsheetSheet $sheet): string => $sheet->name, array_filter($this->sheets, fn (SpreadsheetSheet $sheet): bool => $sheet->truncated)));

        return [
            'sheet' => implode(', ', array_map(fn (SpreadsheetSheet $sheet): string => $sheet->name, $this->sheets)),
            'rows_shown' => array_sum(array_map(fn (SpreadsheetSheet $sheet): int => count($sheet->rows), $this->sheets)),
            'max_rows' => $this->maxRows,
            'truncated' => $truncated !== [],
            'other_sheets' => count($this->unreadSheets),
            'truncated_sheets' => $truncated,
            'unread_sheets' => $this->unreadSheets,
        ];
    }

    /**
     * What is saved with the attachment: the text the model reads and the summary the person sees.
     *
     * @return array{sheet: array<string, mixed>, text: string}
     */
    public function metadata(): array
    {
        return ['sheet' => $this->toArray(), 'text' => $this->toText()];
    }

    private function sheetText(SpreadsheetSheet $sheet): string
    {
        $lines = ["Sheet \"{$sheet->name}\" of file \"{$this->fileName}\""];

        if ($sheet->headers !== []) {
            $lines[] = $this->line($sheet->headers);
            $lines[] = $this->line(array_fill(0, count($sheet->headers), '---'));
        }
        foreach ($sheet->rows as $row) {
            $lines[] = $this->line($row);
        }
        if ($sheet->truncated) {
            $shown = count($sheet->rows);
            $lines[] = "Truncated: only the first {$shown} rows are shown, the rest of the sheet was not read.";
        }

        return implode("\n", $lines);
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
