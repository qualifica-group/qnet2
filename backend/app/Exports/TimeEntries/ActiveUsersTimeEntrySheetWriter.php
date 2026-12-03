<?php

declare(strict_types=1);

namespace App\Exports\TimeEntries;

use App\DataObjects\TimeEntries\TimeEntryControlDayData;
use App\DataObjects\TimeEntries\TimeEntryControlReportData;
use App\DataObjects\TimeEntries\TimeEntryUserControlData;
use App\Models\User;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Builds GET /api/time-entries/exports/active-users (spec 0444, D-5/D-6/D-7):
 * the "Riepilogo" sheet (one row per active user) and the "Giorni da
 * verificare" sheet (one row per short working day), in the palette of the
 * other two exports (`TimeEntryExportStyles`). Hours are decimal numbers and
 * dates real Excel dates, so the controller can sum, sort and filter them.
 */
final class ActiveUsersTimeEntrySheetWriter
{
    private const string SUMMARY_TITLE = 'Riepilogo';

    private const string DAYS_TITLE = 'Giorni da verificare';

    private const int HEADER_ROW = 4;

    private const string HOURS_FORMAT = '#,##0.00';

    private const string NEEDS_CHECK = 'Da verificare';

    private const string CHECK_OK = 'OK';

    private const string NO_ENTRIES = 'Nessuna registrazione';

    private const string UNDER_TARGET = 'Sotto obiettivo';

    private const string LIST_SEPARATOR = ', ';

    private const int MINUTES_PER_HOUR = 60;

    /**
     * Header => column width.
     *
     * @var array<string, int>
     */
    private const array SUMMARY_COLUMNS = [
        'Utente' => 28, 'Email' => 30, 'Sede operativa' => 20, 'Funzioni aziendali' => 24, 'Mansioni' => 24,
        'Responsabili' => 24, 'Data assunzione' => 12, 'Ore/giorno da profilo' => 11, 'Giorni lavorativi' => 11,
        'Giorni con registrazioni' => 13, 'Giorni senza registrazioni' => 13, 'Giorni sotto obiettivo' => 12,
        'Ore assenza' => 10, 'Ore previste' => 10, 'Ore registrate' => 10, 'di cui in giorni non lavorativi' => 13,
        'Differenza (ore)' => 11, 'Copertura' => 10, 'Registrazioni' => 11, 'Registrazioni da task/commesse' => 14,
        '% da task/commesse' => 11, 'Ultima registrazione' => 13, 'Esito' => 14,
    ];

    /**
     * @var array<string, int>
     */
    private const array DAYS_COLUMNS = [
        'Utente' => 28, 'Data' => 12, 'Giorno' => 12, 'Ore previste' => 10, 'Ore registrate' => 10,
        'Ore mancanti' => 10, 'Esito' => 20, 'Assenze' => 24, 'Nota giornata' => 45,
    ];

    /** Summary columns holding hours, dates, ratios (1-based). */
    private const array SUMMARY_HOUR_COLUMNS = [8, 13, 14, 15, 16, 17];

    private const array SUMMARY_DATE_COLUMNS = [7, 22];

    private const array SUMMARY_PERCENTAGE_COLUMNS = [18, 21];

    private const array DAYS_HOUR_COLUMNS = [4, 5, 6];

    private const array DAYS_DATE_COLUMNS = [2];

    public function __construct(private readonly TimeEntryExportFormatter $formatter) {}

    public function write(Spreadsheet $spreadsheet, TimeEntryControlReportData $report): void
    {
        $subtitle = $this->subtitle($report);

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle(self::SUMMARY_TITLE);
        $this->writeHeading($summary, 'Report filtrato di tutti gli utenti', $subtitle, self::SUMMARY_COLUMNS);
        $this->writeSummaryRows($summary, $report->users);

        $days = $spreadsheet->createSheet();
        $days->setTitle(self::DAYS_TITLE);
        $this->writeHeading($days, 'Giorni lavorativi sotto le ore previste', $subtitle, self::DAYS_COLUMNS);
        $this->writeDayRows($days, $report->users);

        $spreadsheet->setActiveSheetIndex(0);
    }

    private function subtitle(TimeEntryControlReportData $report): string
    {
        $period = $this->formatter->periodLabel($report->period);

        if ($report->checkedPeriod === null) {
            return "{$period} - nessun giorno da verificare (periodo futuro)";
        }

        $checkedTo = $this->displayDate($report->checkedPeriod->dateTo);

        $filters = $report->isFiltered ? ' - filtri del segnatempo applicati' : '';

        return "{$period} - giorni verificati fino al {$checkedTo}{$filters} - utenti attivi: ".count($report->users);
    }

    /**
     * @param  array<string, int>  $columns
     */
    private function writeHeading(Worksheet $worksheet, string $title, string $subtitle, array $columns): void
    {
        $lastColumn = Coordinate::stringFromColumnIndex(count($columns));

        $worksheet->mergeCells("A1:{$lastColumn}1");
        $worksheet->setCellValue('A1', $title);
        TimeEntryExportStyles::applyTitle($worksheet, "A1:{$lastColumn}1");
        $worksheet->getRowDimension(1)->setRowHeight(TimeEntryExportStyles::TITLE_ROW_HEIGHT);

        $worksheet->mergeCells("A2:{$lastColumn}2");
        $worksheet->setCellValue('A2', $subtitle);
        TimeEntryExportStyles::applySubtitle($worksheet, "A2:{$lastColumn}2");
        $worksheet->getRowDimension(2)->setRowHeight(TimeEntryExportStyles::SUBTITLE_ROW_HEIGHT);

        $index = 1;
        foreach ($columns as $label => $width) {
            $worksheet->setCellValue([$index, self::HEADER_ROW], $label);
            $worksheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setWidth($width);
            $index++;
        }

        $headerRange = 'A'.self::HEADER_ROW.":{$lastColumn}".self::HEADER_ROW;
        TimeEntryExportStyles::applyTableHeader($worksheet, $headerRange);
        $worksheet->getStyle($headerRange)->getAlignment()->setWrapText(true);
        $worksheet->freezePane('B'.(self::HEADER_ROW + 1));
    }

    /**
     * @param  list<TimeEntryUserControlData>  $users
     */
    private function writeSummaryRows(Worksheet $worksheet, array $users): void
    {
        $row = self::HEADER_ROW + 1;

        foreach ($users as $line) {
            $employment = $line->user->employment;

            $worksheet->fromArray([
                $line->user->name,
                $line->user->email,
                $employment?->primaryOperationalSite->first()?->name ?? '',
                $this->names($employment?->businessFunctions),
                $this->names($employment?->jobRoles),
                $this->names($employment?->reportsTo),
                $this->excelDate($employment?->hired_at?->format('Y-m-d')),
                $this->hours($line->baseTargetMinutes),
                $line->workingDays,
                $line->trackedDays,
                $line->daysWithoutEntries(),
                $line->daysUnderTarget(),
                $this->hours($line->absenceMinutes),
                $this->hours($line->expectedMinutes),
                $this->hours($line->trackedMinutes),
                $this->hours($line->nonWorkingTrackedMinutes),
                $this->hours($line->differenceMinutes()),
                $line->coverageRatio(),
                $line->entryCount,
                $line->linkedEntryCount,
                $line->linkedEntryRatio(),
                $this->excelDate($line->lastEntryDate),
                $line->needsCheck() ? self::NEEDS_CHECK : self::CHECK_OK,
            ], null, "A{$row}", true);

            $row++;
        }

        $this->formatBody($worksheet, count(self::SUMMARY_COLUMNS), $row - 1, self::SUMMARY_HOUR_COLUMNS, self::SUMMARY_DATE_COLUMNS);

        if ($row > self::HEADER_ROW + 1) {
            foreach (self::SUMMARY_PERCENTAGE_COLUMNS as $column) {
                $letter = Coordinate::stringFromColumnIndex($column);
                $worksheet->getStyle("{$letter}".(self::HEADER_ROW + 1).":{$letter}".($row - 1))
                    ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
            }
        }
    }

    /**
     * @param  list<TimeEntryUserControlData>  $users
     */
    private function writeDayRows(Worksheet $worksheet, array $users): void
    {
        $rows = [];

        foreach ($users as $line) {
            foreach ($line->daysToCheck as $day) {
                $rows[] = $this->dayRow($line->user, $day);
            }
        }

        if ($rows !== []) {
            $worksheet->fromArray($rows, null, 'A'.(self::HEADER_ROW + 1), true);
        }

        $this->formatBody($worksheet, count(self::DAYS_COLUMNS), self::HEADER_ROW + count($rows), self::DAYS_HOUR_COLUMNS, self::DAYS_DATE_COLUMNS);
    }

    /**
     * @return list<mixed>
     */
    private function dayRow(User $user, TimeEntryControlDayData $day): array
    {
        return [
            $user->name,
            $this->excelDate($day->date),
            $this->formatter->weekdayName($day->date),
            $this->hours($day->expectedMinutes),
            $this->hours($day->trackedMinutes),
            $this->hours($day->missingMinutes()),
            $day->hasNoEntries() ? self::NO_ENTRIES : self::UNDER_TARGET,
            implode(self::LIST_SEPARATOR, $day->absenceNames),
            $day->note ?? '',
        ];
    }

    /**
     * One style call per range, not per row: the days sheet of a long period
     * can hold thousands of rows.
     *
     * @param  list<int>  $hourColumns
     * @param  list<int>  $dateColumns
     */
    private function formatBody(Worksheet $worksheet, int $columnCount, int $lastRow, array $hourColumns, array $dateColumns): void
    {
        $firstRow = self::HEADER_ROW + 1;

        if ($lastRow < $firstRow) {
            return;
        }

        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
        TimeEntryExportStyles::applyBodyRow($worksheet, "A{$firstRow}:{$lastColumn}{$lastRow}", true);

        foreach ($hourColumns as $column) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $worksheet->getStyle("{$letter}{$firstRow}:{$letter}{$lastRow}")->getNumberFormat()->setFormatCode(self::HOURS_FORMAT);
        }

        foreach ($dateColumns as $column) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $worksheet->getStyle("{$letter}{$firstRow}:{$letter}{$lastRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_DDMMYYYY);
        }

        $worksheet->setAutoFilter('A'.self::HEADER_ROW.":{$lastColumn}{$lastRow}");
    }

    /**
     * @param  iterable<int, object{name: string}>|null  $models
     */
    private function names(?iterable $models): string
    {
        if ($models === null) {
            return '';
        }

        $names = [];
        foreach ($models as $model) {
            $names[] = $model->name;
        }
        sort($names);

        return implode(self::LIST_SEPARATOR, $names);
    }

    private function hours(int $minutes): float
    {
        return round($minutes / self::MINUTES_PER_HOUR, 2);
    }

    private function excelDate(?string $date): float|string
    {
        return $date === null ? '' : (float) ExcelDate::stringToExcel($date);
    }

    private function displayDate(string $date): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $date)->format('d/m/Y');
    }
}
