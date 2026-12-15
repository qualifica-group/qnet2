<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports;

use App\Models\WorkOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Integrations\Formalab\Exceptions\FormalabException;
use Integrations\Formalab\Services\LearnerStatement\LearnerStatement;
use Integrations\Formalab\Services\LearnerStatement\LearnerStatementLoader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/**
 * The legacy "Prospetto Contabilità Discenti" of the selected commesse
 * (`ProspettoContabileDiscentiExportJob`, spec 0460 D-6): a "Riepilogo" sheet
 * with each commessa's outcome, then one prospetto sheet per commessa that has
 * one. A commessa that fails does not stop the others.
 */
final class LearnerStatementsBulkExporter
{
    private const string SUMMARY_SHEET = 'Riepilogo';

    /** Riepilogo columns with the legacy widths (the legacy "Progressivo" does not exist in qnet-2). */
    private const array SUMMARY_COLUMNS = ['code' => 12, 'title' => 60, 'edition' => 15, 'sheet' => 32, 'outcome' => 50];

    private const int ERROR_MAX = 300;

    private const int SHEET_NAME_MAX = 31;

    private const string SHEET_NAME_FORBIDDEN = '/[\\\\\/\?\*\[\]:]/';

    public function __construct(
        private readonly LearnerStatementLoader $loader,
        private readonly LearnerStatementExporter $statementExporter,
    ) {}

    /**
     * @param  Collection<int, WorkOrder>  $workOrders  in the order of the Riepilogo
     */
    public function write(Collection $workOrders, string $path): void
    {
        // Step 1: the Riepilogo header
        $spreadsheet = new Spreadsheet;
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle(self::SUMMARY_SHEET);
        $this->writeSummaryHeader($summary);

        // Step 2: one sheet per commessa with a prospetto, one Riepilogo row each
        $usedNames = [self::SUMMARY_SHEET];
        $row = 2;
        foreach ($workOrders as $workOrder) {
            $result = $this->writeWorkOrder($spreadsheet, $workOrder, $usedNames);
            $summary->fromArray([$workOrder->code, $workOrder->title, $result['edition'], $result['sheet'], $result['outcome']], null, 'A'.$row++);
        }

        // Step 3: save, the Riepilogo first
        $spreadsheet->setActiveSheetIndex(0);
        (new Xlsx($spreadsheet))->save($path);
    }

    private function writeSummaryHeader(Worksheet $summary): void
    {
        $column = 'A';
        foreach (self::SUMMARY_COLUMNS as $key => $width) {
            $summary->setCellValue($column.'1', __('formalab::messages.learner_statements.columns.'.$key));
            $summary->getColumnDimension($column)->setWidth($width);
            $column++;
        }
        $summary->getStyle('A1:'.chr(ord('A') + count(self::SUMMARY_COLUMNS) - 1).'1')->getFont()->setBold(true);
    }

    /**
     * @param  list<string>  $usedNames
     * @return array{edition: int|null, sheet: string, outcome: string}
     */
    private function writeWorkOrder(Spreadsheet $spreadsheet, WorkOrder $workOrder, array &$usedNames): array
    {
        if (! $this->loader->isEligible($workOrder)) {
            return $this->skipped(null, 'not_training');
        }

        $editionId = $this->loader->chosenEditionId($workOrder);
        if ($editionId === null) {
            return $this->skipped(null, 'no_class');
        }

        $sheet = null;
        try {
            $statement = $this->loader->load($workOrder);
            if ($statement->classStatus() !== LearnerStatement::CLASS_OK) {
                return $this->skipped($editionId, $statement->classStatus() === LearnerStatement::CLASS_UNAVAILABLE ? 'class_unavailable' : 'no_learners');
            }

            $sheet = $spreadsheet->createSheet();
            $this->statementExporter->writeStatementSheet($sheet, $statement);
            $name = $this->sheetName($workOrder->code.' '.($statement->classCode() ?? ''), $usedNames);
            $sheet->setTitle($name);

            return ['edition' => $editionId, 'sheet' => $name, 'outcome' => __('formalab::messages.learner_statements.outcomes.ok')];
        } catch (Throwable $exception) {
            if ($sheet !== null) {
                $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($sheet));
            }
            Log::warning('Formalab bulk learner statement export: work order '.$workOrder->id.' - '.$exception->getMessage());

            return ['edition' => $editionId, 'sheet' => '', 'outcome' => __('formalab::messages.learner_statements.outcomes.error', ['message' => $this->errorMessage($exception)])];
        }
    }

    /**
     * @return array{edition: int|null, sheet: string, outcome: string}
     */
    private function skipped(?int $editionId, string $reason): array
    {
        return ['edition' => $editionId, 'sheet' => '', 'outcome' => __('formalab::messages.learner_statements.outcomes.'.$reason)];
    }

    /** Only messages meant for the user reach the file; anything else stays in the log. */
    private function errorMessage(Throwable $exception): string
    {
        $message = $exception instanceof ValidationException || $exception instanceof FormalabException
            ? $exception->getMessage()
            : __('formalab::messages.learner_statements.unexpected_error');

        return mb_substr($message, 0, self::ERROR_MAX);
    }

    /**
     * Excel sheet name as the legacy builds it: forbidden characters to "_", at
     * most 31 characters, unique (case-insensitive) with a " (n)" suffix.
     *
     * @param  list<string>  $usedNames
     */
    private function sheetName(string $label, array &$usedNames): string
    {
        $base = mb_substr(trim((string) preg_replace(self::SHEET_NAME_FORBIDDEN, '_', $label)), 0, self::SHEET_NAME_MAX);
        $used = array_map('mb_strtolower', $usedNames);
        $name = $base;
        $counter = 2;

        while (in_array(mb_strtolower($name), $used, true)) {
            $suffix = ' ('.$counter++.')';
            $name = mb_substr($base, 0, self::SHEET_NAME_MAX - mb_strlen($suffix)).$suffix;
        }
        $usedNames[] = $name;

        return $name;
    }
}
