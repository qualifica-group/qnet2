<?php

declare(strict_types=1);

namespace App\Tables\Invoices;

use App\Enums\InvoicePaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Services\Table\FilterApplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The computed payment columns of the invoices grid: collected and residual
 * amounts (sums of the installments) and the payment status (state of the
 * first unpaid installment). Filters run in SQL on the same rules the cells
 * show; statuses come from the enum allow-list and every value is bound.
 */
final class InvoicePaymentColumns
{
    public const string FIRST_UNPAID_DUE_DATE = 'first_unpaid_due_date';

    private const string PAYMENT_STATUS = 'payment_status';

    /** Amount columns filtered on the derived table built by amountsTable(). */
    private const array AMOUNT_COLUMNS = ['collected_amount', 'residual_amount'];

    private const array NUMBER_COLUMN = ['type' => 'number', 'filterType' => 'number'];

    /**
     * Due date of the first unpaid installment by sequence; null when every
     * installment is paid or written off (spec 0361).
     *
     * @return Builder<InvoiceInstallment>
     */
    public static function firstUnpaidDueDate(): Builder
    {
        return self::unpaidInstallments()->select('due_date')->orderBy('sequence')->limit(1);
    }

    /**
     * @param  Builder<Invoice>  $query
     * @param  array<string, mixed>  $filter
     */
    public static function applyFilter(Builder $query, string $columnId, array $filter): bool
    {
        if (in_array($columnId, self::AMOUNT_COLUMNS, true)) {
            $matching = Invoice::query()->fromSub(self::amountsTable(), 'derived')->select('derived.id');
            app(FilterApplier::class)->apply($matching, 'derived.'.$columnId, self::NUMBER_COLUMN, $filter);
            $query->whereIn('invoices.id', $matching);

            return true;
        }

        if ($columnId !== self::PAYMENT_STATUS) {
            return false;
        }

        $statuses = self::statuses($filter);

        if ($statuses !== []) {
            $query->where(static function (Builder $group) use ($statuses): void {
                foreach ($statuses as $status) {
                    $group->orWhere(static fn (Builder $branch) => self::whereStatus($branch, $status));
                }
            });
        }

        return true;
    }

    /**
     * @return array<int, string>|null
     */
    public static function distinctValues(string $columnId): ?array
    {
        return $columnId === self::PAYMENT_STATUS ? InvoicePaymentStatus::values() : null;
    }

    /**
     * Same thresholds as InvoicePaymentStatusResolver::forDueDate(): not due
     * up to today, overdue for 1..SERIOUSLY_OVERDUE_DAYS days, then seriously.
     *
     * @param  Builder<Invoice>  $query
     */
    private static function whereStatus(Builder $query, InvoicePaymentStatus $status): void
    {
        $today = Carbon::today();
        $seriousLimit = $today->copy()->subDays(InvoicePaymentStatus::SERIOUSLY_OVERDUE_DAYS)->toDateString();

        match ($status) {
            InvoicePaymentStatus::Paid => $query->whereNotExists(self::unpaidInstallments()),
            InvoicePaymentStatus::NotDue => $query->where(self::firstUnpaidDueDate(), '>=', $today->toDateString()),
            InvoicePaymentStatus::Overdue => $query->where(self::firstUnpaidDueDate(), '<', $today->toDateString())
                ->where(self::firstUnpaidDueDate(), '>=', $seriousLimit),
            InvoicePaymentStatus::SeriouslyOverdue => $query->where(self::firstUnpaidDueDate(), '<', $seriousLimit),
        };
    }

    /**
     * @return Builder<InvoiceInstallment>
     */
    private static function unpaidInstallments(): Builder
    {
        return InvoiceInstallment::query()
            ->whereColumn('invoice_installments.invoice_id', 'invoices.id')
            ->where(static function (Builder $unpaid): void {
                $unpaid->whereNull('collected_amount')->orWhereColumn('collected_amount', '<', 'amount');
            })
            // Spec 0361: a write-off closes the installment (no arithmetic: SQLite sums REALs).
            ->whereNull('write_off_amount');
    }

    /**
     * One row per invoice with the collected and residual amounts the grid
     * shows, rounded to cents so a comparison matches the displayed value.
     */
    private static function amountsTable(): QueryBuilder
    {
        $sums = DB::table('invoice_installments')
            ->select('invoice_id')
            ->selectRaw('SUM(COALESCE(collected_amount, 0)) as collected, SUM(COALESCE(write_off_amount, 0)) as written_off')
            ->groupBy('invoice_id');

        return DB::table('invoices')
            ->leftJoinSub($sums, 'sums', 'sums.invoice_id', '=', 'invoices.id')
            ->select('invoices.id')
            ->selectRaw('ROUND(COALESCE(sums.collected, 0), 2) as collected_amount')
            ->selectRaw('ROUND(invoices.total_amount - COALESCE(sums.collected, 0) - COALESCE(sums.written_off, 0), 2) as residual_amount');
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, InvoicePaymentStatus>
     */
    private static function statuses(array $filter): array
    {
        $values = is_array($filter['values'] ?? null) ? $filter['values'] : [];
        $codes = array_unique(array_filter($values, 'is_string'));

        return array_values(array_filter(array_map(InvoicePaymentStatus::tryFrom(...), $codes)));
    }
}
