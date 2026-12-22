<?php

declare(strict_types=1);

namespace App\Imports\UserTaxCodes;

use App\Imports\ChartOfAccounts\ImportRow;
use App\Imports\Support\SpreadsheetRecords;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Reads the tax code file (spec 0468) into rows keyed by column key. Headers are
 * matched ignoring case, accents and repeated spaces; other columns are ignored.
 * A file that cannot be read, is empty, lacks a column or exceeds the row limit
 * is refused as a whole (422 on `file`).
 */
final class UserTaxCodeFileReader
{
    public const int MAX_ROWS = 2000;

    public const string USER_ID = 'user_id';

    public const string NAME = 'name';

    public const string TAX_CODE = 'tax_code';

    /** @var array<string, string> column key => header of the file */
    private const array COLUMNS = [
        self::USER_ID => 'ID utente',
        self::NAME => 'Nome',
        self::TAX_CODE => 'Codice fiscale',
    ];

    public function __construct(private readonly SpreadsheetRecords $spreadsheet) {}

    /**
     * @return list<ImportRow> numbered by file line (header = 1)
     */
    public function read(string $path): array
    {
        try {
            $records = $this->spreadsheet->read($path);
        } catch (Throwable) {
            $this->refuse('unreadable_file');
        }

        $header = array_key_first($records);
        if ($header === null || count($records) < 2) {
            $this->refuse('empty_file');
        }
        $columns = $this->mapColumns($records[$header]);

        unset($records[$header]);
        if (count($records) > self::MAX_ROWS) {
            $this->refuse('too_many_rows', ['max' => self::MAX_ROWS]);
        }

        $rows = [];
        foreach ($records as $number => $cells) {
            $rows[] = new ImportRow($number, array_map(static fn (int $index): string => $cells[$index] ?? '', $columns));
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $header
     * @return array<string, int> column key => cell index
     */
    private function mapColumns(array $header): array
    {
        $names = array_map($this->normalize(...), $header);
        $columns = [];
        $missing = [];

        foreach (self::COLUMNS as $key => $label) {
            $index = array_search($this->normalize($label), $names, true);
            if ($index === false) {
                $missing[] = $label;
            } else {
                $columns[$key] = $index;
            }
        }

        if ($missing !== []) {
            $this->refuse('missing_columns', ['columns' => implode(', ', $missing)]);
        }

        return $columns;
    }

    private function normalize(string $header): string
    {
        return Str::lower(Str::squish(Str::ascii($header)));
    }

    /**
     * @param  array<string, scalar>  $replace
     */
    private function refuse(string $messageKey, array $replace = []): never
    {
        throw ValidationException::withMessages(['file' => [__("user_tax_codes.import.errors.{$messageKey}", $replace)]]);
    }
}
