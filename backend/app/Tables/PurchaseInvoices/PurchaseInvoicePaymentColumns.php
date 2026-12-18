<?php

declare(strict_types=1);

namespace App\Tables\PurchaseInvoices;

use App\Enums\InvoicePaymentStatus;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceInstallment;
use App\Services\Table\FilterApplier;
use App\Tables\PurchaseInvoiceInstallments\PurchaseInstallmentSql;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The computed columns of the purchase invoices grid: paid and residual
 * amounts (sums of the installments), the payment status (state of the first
 * unpaid installment) and the linked order codes. Filters run in SQL on the
 * same rules the cells show; statuses come from the enum allow-list and every
 * value is bound. Mirror of the active side (InvoicePaymentColumns).
 */
final class PurchaseInvoicePaymentColumns
{
    public const string FIRST_UNPAID_DUE_DATE = 'first_unpaid_due_date';

    private const string PAYMENT_STATUS = 'payment_status';

    private const string PURCHASE_ORDERS = 'purchase_orders';

    /** Amount columns filtered on the derived table built by amountsTable(). */
    private const array AMOUNT_COLUMNS = ['paid_amount', 'residual_amount'];

    private const array NUMBER_COLUMN = ['type' => 'number', 'filterType' => 'number'];

    private const array TEXT_COLUMN = ['type' => 'text', 'filterType' => 'text'];

    /**
     * Due date of the first unpaid installment by sequence; null when every
     * installment is paid or written off (spec 0361).
     *
     * @return Builder<PurchaseInvoiceInstallment>
     */
    public static function firstUnpaidDueDate(): Builder
    {
        return self::unpaidInstallments()->select('due_date')->orderBy('sequence')->limit(1);
    }

    /**
     * @param  Builder<PurchaseInvoice>  $query
     * @param  array<string, mixed>  $filter
     */
    public static function applyFilter(Builder $query, string $columnId, array $filter): bool
    {
        if (in_array($columnId, self::AMOUNT_COLUMNS, true)) {
            self::whereInDerived($query, self::amountsTable(), $columnId, self::NUMBER_COLUMN, $filter);

            return true;
        }

        if ($columnId === self::PURCHASE_ORDERS) {
            $derived = DB::table('purchase_invoices')
                ->select('purchase_invoices.id')
                ->selectRaw('COALESCE('.PurchaseInstallmentSql::purchaseOrderCodes('purchase_invoices.id').", '') as purchase_orders");
            self::whereInDerived($query, $derived, $columnId, self::TEXT_COLUMN, $filter);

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
     * Same rules as the cell: a document with no schedule has nothing due,
     * one with every installment closed is paid, otherwise the first unpaid
     * installment decides (InvoicePaymentStatusResolver::forDueDate thresholds).
     *
     * @param  Builder<PurchaseInvoice>  $query
     */
    private static function whereStatus(Builder $query, InvoicePaymentStatus $status): void
    {
        $today = Carbon::today()->toDateString();
        $seriousLimit = Carbon::today()->subDays(InvoicePaymentStatus::SERIOUSLY_OVERDUE_DAYS)->toDateString();

        match ($status) {
            InvoicePaymentStatus::Paid => $query->whereHas('installments')->whereNotExists(self::unpaidInstallments()),
            InvoicePaymentStatus::NotDue => $query->where(static fn (Builder $notDue) => $notDue
                ->whereDoesntHave('installments')
                ->orWhere(self::firstUnpaidDueDate(), '>=', $today)),
            InvoicePaymentStatus::Overdue => $query->where(self::firstUnpaidDueDate(), '<', $today)
                ->where(self::firstUnpaidDueDate(), '>=', $seriousLimit),
            InvoicePaymentStatus::SeriouslyOverdue => $query->where(self::firstUnpaidDueDate(), '<', $seriousLimit),
        };
    }

    /**
     * @return Builder<PurchaseInvoiceInstallment>
     */
    private static function unpaidInstallments(): Builder
    {
        return PurchaseInvoiceInstallment::query()
            ->whereColumn('purchase_invoice_installments.purchase_invoice_id', 'purchase_invoices.id')
            ->where(static function (Builder $unpaid): void {
                $unpaid->whereNull('paid_amount')->orWhere('paid_amount', '<=', 0);
            })
            // Spec 0361: a write-off closes the installment, also a full one with paid_amount 0.
            ->whereNull('write_off_amount');
    }

    /**
     * One row per document with the paid and residual amounts the grid shows
     * (residual = payable - paid - written off), rounded to cents.
     */
    private static function amountsTable(): QueryBuilder
    {
        $sums = DB::table('purchase_invoice_installments')
            ->select('purchase_invoice_id')
            ->selectRaw('SUM(COALESCE(paid_amount, 0)) as paid, SUM(COALESCE(write_off_amount, 0)) as written_off')
            ->groupBy('purchase_invoice_id');

        return DB::table('purchase_invoices')
            ->leftJoinSub($sums, 'sums', 'sums.purchase_invoice_id', '=', 'purchase_invoices.id')
            ->select('purchase_invoices.id')
            ->selectRaw('ROUND(COALESCE(sums.paid, 0), 2) as paid_amount')
            ->selectRaw('ROUND(purchase_invoices.total_amount - purchase_invoices.withholding_amount - purchase_invoices.enasarco_amount'
                .' - COALESCE(sums.paid, 0) - COALESCE(sums.written_off, 0), 2) as residual_amount');
    }

    /**
     * @param  Builder<PurchaseInvoice>  $query
     * @param  array<string, string>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    private static function whereInDerived(Builder $query, QueryBuilder $derived, string $columnId, array $columnConfig, array $filter): void
    {
        $matching = PurchaseInvoice::query()->fromSub($derived, 'derived')->select('derived.id');
        app(FilterApplier::class)->apply($matching, 'derived.'.$columnId, $columnConfig, $filter);
        $query->whereIn('purchase_invoices.id', $matching);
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
