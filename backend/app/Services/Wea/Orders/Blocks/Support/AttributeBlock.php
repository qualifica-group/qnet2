<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks\Support;

use App\Models\WorkOrder;
use App\Services\Wea\Orders\Blocks\ServiceBlock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A service block described as an ordered map `legacy key => [kind, attribute code, extra]`
 * (spec 0464). Every kind writes the value the legacy SELECT column gives; the page data
 * a kind needs (payment lines, users, ISO standards) is loaded once per page, never per
 * commessa.
 */
abstract class AttributeBlock implements ServiceBlock
{
    protected const string TEXT = 'text';

    /** A NOT NULL varchar of the legacy: empty is "", not null. */
    protected const string TEXT_OR_EMPTY = 'text_or_empty';

    protected const string DATE = 'date';

    protected const string NUMBER = 'number';

    protected const string DECIMAL = 'decimal';

    protected const string TIME = 'time';

    /** tinyint: true is 1, false or empty is null. */
    protected const string FLAG_OR_NULL = 'flag_or_null';

    /** tinyint NOT NULL-like: true is 1, false or empty is 0. */
    protected const string FLAG_OR_ZERO = 'flag_or_zero';

    /** tinyint: true 1, false 0, empty null. */
    protected const string FLAG_TRISTATE = 'flag_tristate';

    /** Enum option value as an integer; `extra` is the value of an empty one (default null). */
    protected const string OPTION_NUMBER = 'option_number';

    /** CASE label: `extra` is the number => label table, "" when empty or unknown. */
    protected const string LABEL = 'label';

    protected const string USER_LEGACY_ID = 'user_legacy_id';

    protected const string ISO_STANDARDS = 'iso_standards';

    protected const string VERIFICATION_DATE = 'verification_date';

    protected const string ASSIGNMENT_DATE = 'assignment_date';

    protected const string PAYMENT_STATUS = 'payment_status';

    protected const string PAYMENT_AGREEMENT = 'payment_agreement';

    protected const string PAYMENT_UNPAID = 'payment_unpaid';

    private const string ISO_STANDARD_ATTRIBUTE = 'standard';

    private const string ISO_STANDARD_SEPARATOR = ', ';

    public function __construct(protected readonly BlockAttributes $attributes) {}

    /**
     * Keys in legacy order.
     *
     * @return array<string, array{0: string, 1?: string, 2?: mixed}>
     */
    abstract protected function fields(): array;

    public function rows(Collection $workOrders, array $commonRows): array
    {
        $fields = $this->fields();

        // Step 1: page data of the kinds this block uses, one query per source
        $page = $this->loadPage($workOrders, array_unique(array_column($fields, 0)));

        // Step 2: every commessa, every key
        $rows = [];

        foreach ($workOrders as $workOrder) {
            $row = [];

            foreach ($fields as $key => $field) {
                $row[$key] = $this->value($workOrder, $field, $page);
            }

            $rows[$workOrder->id] = $row;
        }

        return $rows;
    }

    /**
     * @param  array{0: string, 1?: string, 2?: mixed}  $field
     * @param  array<string, mixed>  $page
     */
    private function value(WorkOrder $workOrder, array $field, array $page): mixed
    {
        [$kind] = $field;
        $code = $field[1] ?? '';
        $extra = $field[2] ?? null;

        return match ($kind) {
            self::TEXT => $this->attributes->text($workOrder, $code),
            self::TEXT_OR_EMPTY => $this->attributes->text($workOrder, $code) ?? '',
            self::DATE => $this->attributes->date($workOrder, $code),
            self::NUMBER => $this->attributes->integer($workOrder, $code),
            self::DECIMAL => $this->attributes->decimal($workOrder, $code),
            self::TIME => $this->attributes->time($workOrder, $code),
            self::FLAG_OR_NULL => $this->attributes->flag($workOrder, $code) === true ? 1 : null,
            self::FLAG_OR_ZERO => $this->attributes->flag($workOrder, $code) === true ? 1 : 0,
            self::FLAG_TRISTATE => ($flag = $this->attributes->flag($workOrder, $code)) === null ? null : (int) $flag,
            self::OPTION_NUMBER => $this->attributes->integer($workOrder, $code) ?? $extra,
            self::LABEL => $extra[(int) ($this->attributes->integer($workOrder, $code) ?? -1)] ?? '',
            self::USER_LEGACY_ID => $page['users'][$this->attributes->integer($workOrder, $code)] ?? null,
            self::ISO_STANDARDS => $this->isoStandards($workOrder, $code, $page['standards']),
            self::VERIFICATION_DATE => $this->verificationDate($workOrder, $code),
            self::ASSIGNMENT_DATE => $workOrder->assignment_date?->format('Y-m-d'),
            self::PAYMENT_STATUS => $page['payments'][$workOrder->id]['status'] ?? '',
            self::PAYMENT_AGREEMENT => $page['payments'][$workOrder->id]['agreement'] ?? null,
            self::PAYMENT_UNPAID => ($page['payments'][$workOrder->id]['unpaid'] ?? false) ? LegacyOrderLabels::YES : LegacyOrderLabels::NO,
        };
    }

    /**
     * @param  Collection<int, WorkOrder>  $workOrders
     * @param  array<int, string>  $kinds
     * @return array<string, mixed>
     */
    private function loadPage(Collection $workOrders, array $kinds): array
    {
        $paymentKinds = [self::PAYMENT_STATUS, self::PAYMENT_AGREEMENT, self::PAYMENT_UNPAID];

        return [
            'payments' => array_intersect($kinds, $paymentKinds) === [] ? [] : $this->payments($workOrders),
            'users' => in_array(self::USER_LEGACY_ID, $kinds, true) ? $this->legacyUserIds($workOrders) : [],
            'standards' => in_array(self::ISO_STANDARDS, $kinds, true) ? $this->isoStandardLabels() : [],
        ];
    }

    /**
     * Per commessa: the first status set among its lines, the first payment agreement,
     * "unpaid" if any line is (the import writes the same value on every line).
     *
     * @param  Collection<int, WorkOrder>  $workOrders
     * @return array<int, array{status: string, agreement: ?string, unpaid: bool}>
     */
    private function payments(Collection $workOrders): array
    {
        $lines = DB::table('work_order_line_payments as line')
            ->leftJoin('work_order_payment_statuses as status', 'status.id', '=', 'line.work_order_payment_status_id')
            ->whereIn('line.work_order_id', $workOrders->pluck('id')->all())
            ->orderBy('line.id')
            ->get(['line.work_order_id', 'status.old_id as status_code', 'line.payment_agreement', 'line.has_unpaid']);

        $payments = [];

        foreach ($lines as $line) {
            $payment = &$payments[$line->work_order_id];
            $payment ??= ['status' => '', 'agreement' => null, 'unpaid' => false];

            if ($payment['status'] === '' && $line->status_code !== null) {
                $payment['status'] = LegacyOrderLabels::PAYMENT_STATUS[(int) $line->status_code] ?? '';
            }

            $payment['agreement'] ??= $line->payment_agreement === '' ? null : $line->payment_agreement;
            $payment['unpaid'] = $payment['unpaid'] || (bool) $line->has_unpaid;
            unset($payment);
        }

        return $payments;
    }

    /**
     * qnet-2 user id => legacy user id (null for a user born in qnet-2).
     *
     * @param  Collection<int, WorkOrder>  $workOrders
     * @return array<int, int|null>
     */
    private function legacyUserIds(Collection $workOrders): array
    {
        $ids = [];

        foreach ($this->fields() as $field) {
            if ($field[0] !== self::USER_LEGACY_ID) {
                continue;
            }

            foreach ($workOrders as $workOrder) {
                $id = $this->attributes->integer($workOrder, $field[1]);

                if ($id !== null) {
                    $ids[] = (int) $id;
                }
            }
        }

        return $ids === [] ? [] : DB::table('users')->whereIn('id', array_unique($ids))->pluck('old_id', 'id')->all();
    }

    /** @return array<string, string> option value => ISO code (the legacy `isos.id` => `isos.code`) */
    private function isoStandardLabels(): array
    {
        return DB::table('attribute_options as option')
            ->join('attributes as attribute', 'attribute.id', '=', 'option.attribute_id')
            ->where('attribute.code', self::ISO_STANDARD_ATTRIBUTE)
            ->pluck('option.label', 'option.value')
            ->all();
    }

    /**
     * `GROUP_CONCAT(DISTINCT isos.code ORDER BY isos.code SEPARATOR ', ')`: distinct,
     * ordered case-insensitively like utf8mb4_unicode_ci, null when none is left.
     *
     * @param  array<string, string>  $labels
     */
    private function isoStandards(WorkOrder $workOrder, string $code, array $labels): ?string
    {
        $selected = $this->attributes->value($workOrder, $code);
        $codes = [];

        foreach (is_array($selected) ? $selected : [$selected] as $value) {
            $label = $labels[(string) $value] ?? null;

            if ($label !== null) {
                $codes[$label] = $label;
            }
        }

        usort($codes, static fn (string $a, string $b): int => strcmp(mb_strtolower($a), mb_strtolower($b)));

        return $codes === [] ? null : implode(self::ISO_STANDARD_SEPARATOR, $codes);
    }

    /** The date of the active inspection, else of the first one (`ORDER BY attivo DESC, id ASC LIMIT 1`). */
    private function verificationDate(WorkOrder $workOrder, string $code): ?string
    {
        $table = $this->attributes->value($workOrder, $code);
        $rows = is_array($table) ? ($table['rows'] ?? []) : [];

        $chosen = collect($rows)->first(static fn (mixed $row): bool => is_array($row) && ($row['attivo'] ?? false) === true)
            ?? ($rows[0] ?? null);

        $date = is_array($chosen) ? ($chosen['data_verifica'] ?? null) : null;

        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}/', $date) === 1 ? substr($date, 0, 10) : null;
    }
}
