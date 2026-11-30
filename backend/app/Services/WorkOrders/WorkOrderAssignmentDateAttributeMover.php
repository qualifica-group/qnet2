<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Services\AttributeRemover;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns the flexible "Data di assegnazione" into `work_orders.assignment_date`
 * (spec 0438, D-7): the value of `iso_assignment_date`, else of the legacy
 * `data_inizio_lavorazione`, moves onto the column where it is empty, then
 * both fields leave every commessa, category and layout and are deleted
 * (AttributeRemover). Writes through the query builder: no activity log, no
 * notification, `updated_at` unchanged. Re-running it changes nothing.
 */
final class WorkOrderAssignmentDateAttributeMover
{
    /** The flexible fields of the date, the current one first: its value wins. */
    public const array ATTRIBUTE_CODES = ['iso_assignment_date', 'data_inizio_lavorazione'];

    private const string TABLE = 'work_orders';

    private const string COLUMN = 'assignment_date';

    private const int CHUNK_SIZE = 500;

    public function __construct(private readonly AttributeRemover $remover) {}

    /**
     * @return array{moved: int, values: int, detached: int, layouts: int, deleted: int}
     */
    public function handle(): array
    {
        // Step 1: the flexible values onto the column.
        $moved = $this->moveValues();

        // Step 2: the flexible fields deleted for good.
        return ['moved' => $moved, ...$this->remover->remove(self::ATTRIBUTE_CODES)];
    }

    /**
     * A `Y-m-d` calendar date, null otherwise.
     */
    public static function validDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        [$year, $month, $day] = array_map(intval(...), explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }

    /**
     * Writes only on an empty column: a date already there always wins.
     */
    public static function writeDate(int $workOrderId, string $date): int
    {
        return DB::table(self::TABLE)
            ->where('id', $workOrderId)
            ->whereNull(self::COLUMN)
            ->update([self::COLUMN => $date]);
    }

    private function moveValues(): int
    {
        $moved = 0;

        DB::table(self::TABLE)
            ->whereNull(self::COLUMN)
            ->where(function ($query): void {
                foreach (self::ATTRIBUTE_CODES as $code) {
                    $query->orWhere('attribute_values', 'like', '%"'.$code.'"%');
                }
            })
            ->select(['id', 'attribute_values'])
            ->chunkById(self::CHUNK_SIZE, function (Collection $rows) use (&$moved): void {
                foreach ($rows as $row) {
                    $date = $this->flexibleDate(json_decode((string) $row->attribute_values, true));

                    if ($date !== null) {
                        $moved += self::writeDate((int) $row->id, $date);
                    }
                }
            });

        return $moved;
    }

    /**
     * The first valid date among the flexible fields, the current one first.
     */
    private function flexibleDate(mixed $values): ?string
    {
        if (! is_array($values)) {
            return null;
        }

        foreach (self::ATTRIBUTE_CODES as $code) {
            $date = self::validDate($values[$code] ?? null);

            if ($date !== null) {
                return $date;
            }
        }

        return null;
    }
}
