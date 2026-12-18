<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks\Support;

use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

/**
 * Reads one dynamic attribute of a commessa (`work_orders.attribute_values`, key =
 * attribute code) and writes it the way the legacy column would have come out of
 * the SQL: dates Y-m-d, DECIMAL as 2-digit strings, integers as numbers.
 *
 * A legacy field replaced by a current one (`attributes.current_attribute_id`,
 * spec 0429) answers under either code: the first non-empty of the two wins, since
 * a record carries the fields of its own category and they never compete.
 */
final class BlockAttributes
{
    private const int DECIMAL_SCALE = 2;

    /** @var array<string, string>|null legacy code => current code */
    private ?array $successors = null;

    /** The stored value of a code (or of its current successor), null when empty. */
    public function value(WorkOrder $workOrder, string $code): mixed
    {
        $values = $workOrder->attribute_values ?? [];

        foreach ([$code, $this->successors()[$code] ?? null] as $candidate) {
            $value = $candidate === null ? null : ($values[$candidate] ?? null);

            if ($value !== null && $value !== '' && $value !== []) {
                return $value;
            }
        }

        return null;
    }

    public function text(WorkOrder $workOrder, string $code): ?string
    {
        $value = $this->value($workOrder, $code);

        return is_scalar($value) ? (string) $value : null;
    }

    /** DATE as DATE_FORMAT(%Y-%m-%d); the stored string is cut, not re-parsed, so no timezone can move the day. */
    public function date(WorkOrder $workOrder, string $code): ?string
    {
        $value = $this->text($workOrder, $code);

        return $value !== null && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1 ? substr($value, 0, 10) : null;
    }

    public function integer(WorkOrder $workOrder, string $code): int|float|null
    {
        $value = $this->value($workOrder, $code);

        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value === floor((float) $value) ? (int) $value : (float) $value;
    }

    /** DECIMAL(n,2) comes out of the legacy PDO as a string with its scale. */
    public function decimal(WorkOrder $workOrder, string $code): ?string
    {
        $value = $this->value($workOrder, $code);

        return is_numeric($value) ? number_format((float) $value, self::DECIMAL_SCALE, '.', '') : null;
    }

    /** TIME as "HH:MM:SS" (qnet-2 stores "HH:MM"). */
    public function time(WorkOrder $workOrder, string $code): ?string
    {
        $value = $this->text($workOrder, $code);

        if ($value === null || preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value) !== 1) {
            return null;
        }

        return strlen($value) === 5 ? $value.':00' : $value;
    }

    /** True/false of a stored boolean, null when the attribute is empty. */
    public function flag(WorkOrder $workOrder, string $code): ?bool
    {
        $value = $this->value($workOrder, $code);

        return $value === null ? null : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /** @return array<string, string> legacy code => current code */
    private function successors(): array
    {
        return $this->successors ??= DB::table('attributes as legacy')
            ->join('attributes as current', 'current.id', '=', 'legacy.current_attribute_id')
            ->select('legacy.code as legacy_code', 'current.code as current_code')
            ->pluck('current_code', 'legacy_code')
            ->all();
    }
}
