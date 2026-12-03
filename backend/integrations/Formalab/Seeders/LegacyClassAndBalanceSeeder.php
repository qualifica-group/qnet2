<?php

declare(strict_types=1);

namespace Integrations\Formalab\Seeders;

use App\Models\WorkOrder;
use Illuminate\Database\Seeder;
use Integrations\Formalab\Models\FormalabClass;
use Integrations\Formalab\Services\CourseFieldWriter;
use Spatie\Activitylog\Models\Activity;

/**
 * One-shot of 2026-12-03: the class and the collected balance the legacy has on
 * some commesse and qnet-2 does not (classi vs orderformaziones comparison).
 * `php artisan db:seed --class="Integrations\Formalab\Seeders\LegacyClassAndBalanceSeeder" --force`
 *
 * A value changed in qnet-2 after the import (an activity log entry on the
 * commessa that names the field) stays as it is; any other one takes the legacy
 * value. Written without activity log nor `updated_at`; the save moves the Formalab
 * link and writes the course fields, as a change of the class select does.
 * A second run changes nothing.
 */
final class LegacyClassAndBalanceSeeder extends Seeder
{
    /** Legacy commessa id (`work_orders.old_id`) => Formalab edition chosen in the legacy. */
    public const array CLASSES = [
        14343 => 1262, 14946 => 2125, 15054 => 1508, 15784 => 2149, 15894 => 2133, 16071 => 2149, 16072 => 2149,
        19046 => 2421, 19276 => 2427, 19301 => 2429, 19329 => 2430, 19336 => 2431, 19426 => 2434, 19427 => 2435,
        19481 => 1411, 19485 => 1421, 19545 => 2210, 19670 => 2437, 19689 => 1447,
    ];

    /** Legacy commessa id => "Saldo incassato" in the legacy. */
    public const array BALANCES = [12502 => 52745.96, 14586 => 52745.96];

    /** @var array<string, int> */
    private array $totals = ['written' => 0, 'kept' => 0, 'unchanged' => 0];

    public function __construct(private readonly CourseFieldWriter $courseWriter) {}

    public function run(): void
    {
        $balanceCode = (string) config('formalab.learner_statement.balance_attribute');
        $oldIds = array_unique([...array_keys(self::CLASSES), ...array_keys(self::BALANCES)]);

        foreach (WorkOrder::query()->whereIn('old_id', $oldIds)->orderBy('old_id')->get() as $workOrder) {
            // Step 1: the legacy values of this commessa, by attribute code
            $values = $this->legacyValues($workOrder, $balanceCode);

            // Step 2: only the values that differ and were not changed in qnet-2
            $values = array_filter($values, fn (mixed $value, string $code): bool => $this->shouldWrite($workOrder, $code, $value), ARRAY_FILTER_USE_BOTH);

            // Step 3: one quiet save; the saved event follows the class select
            if ($values !== []) {
                $this->write($workOrder, $values);
            }
        }

        $this->command?->info(sprintf(
            'Classi e saldi dal legacy: %d valori scritti, %d tenuti perche\' modificati in qnet-2, %d gia\' uguali.',
            $this->totals['written'], $this->totals['kept'], $this->totals['unchanged'],
        ));
    }

    /**
     * @return array<string, int|float>
     */
    private function legacyValues(WorkOrder $workOrder, string $balanceCode): array
    {
        $values = [];
        $edition = self::CLASSES[$workOrder->old_id] ?? null;

        if ($edition !== null) {
            $classCode = $this->courseWriter->keyCodeOf($workOrder);

            if ($classCode === null || ! FormalabClass::query()->whereKey($edition)->exists()) {
                $this->command?->warn(sprintf('%s: classe %d non scritta (commessa senza select della classe o classe non in catalogo).', $workOrder->code, $edition));
            } else {
                $values[$classCode] = $edition;
            }
        }

        if (isset(self::BALANCES[$workOrder->old_id])) {
            $values[$balanceCode] = self::BALANCES[$workOrder->old_id];
        }

        return $values;
    }

    private function shouldWrite(WorkOrder $workOrder, string $code, int|float $value): bool
    {
        $current = $workOrder->attribute_values[$code] ?? null;

        if (is_numeric($current) && (float) $current === (float) $value) {
            $this->totals['unchanged']++;

            return false;
        }

        if ($this->changedInQnet2($workOrder, $code)) {
            $this->totals['kept']++;
            $this->command?->warn(sprintf('%s: %s modificato in qnet-2, resta %s.', $workOrder->code, $code, json_encode($current)));

            return false;
        }

        return true;
    }

    /** The import runs without activity log: an entry naming the field is a change made in qnet-2. */
    private function changedInQnet2(WorkOrder $workOrder, string $code): bool
    {
        return Activity::query()
            ->where('subject_type', $workOrder->getMorphClass())
            ->where('subject_id', $workOrder->getKey())
            ->where('properties', 'like', '%"'.$code.'"%')
            ->exists();
    }

    /**
     * @param  array<string, int|float>  $values
     */
    private function write(WorkOrder $workOrder, array $values): void
    {
        // The course fields written by the link save the commessa again: no timestamp there either.
        WorkOrder::withoutTimestamps(fn () => activity()->withoutLogs(
            fn () => $workOrder->forceFill(['attribute_values' => [...($workOrder->attribute_values ?? []), ...$values]])->save(),
        ));

        $this->totals['written'] += count($values);
    }
}
