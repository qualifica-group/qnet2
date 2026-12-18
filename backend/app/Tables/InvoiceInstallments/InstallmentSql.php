<?php

namespace App\Tables\InvoiceInstallments;

use App\Tables\Invoices\InvoiceDerivedQuery;
use App\Tables\Support\OperationalSiteLabelSql;
use Illuminate\Support\Facades\DB;

/**
 * Every SQL fragment the `invoice-installments` table uses beyond plain column
 * references (spec 0197). They are constants of this class and are the only
 * text that reaches GROUP BY / ORDER BY / WHERE as raw SQL: request values
 * travel as bound parameters. The status mirrors InstallmentStatus exactly.
 */
final class InstallmentSql
{
    private const string COLLECTED = 'invoice_installments.collected_amount';

    private const string WRITE_OFF = 'invoice_installments.write_off_amount';

    private const string AMOUNT = 'invoice_installments.amount';

    private const string DUE_DATE = 'invoice_installments.due_date';

    /** Plain columns of the joined query by column id (qualified: the joins repeat names). */
    public const array PLAIN_COLUMNS = [
        'id' => 'invoice_installments.id',
        'invoice_document_date' => 'invoices.document_date',
        'sequence' => 'invoice_installments.sequence',
        'due_date' => self::DUE_DATE,
        'payment_method_code' => 'invoice_installments.payment_method_code',
        'amount' => self::AMOUNT,
        'collected_amount' => self::COLLECTED,
        'residual_amount' => 'invoice_installments.residual_amount',
        'collected_at' => 'invoice_installments.collected_at',
        'write_off_amount' => self::WRITE_OFF,
        'write_off_reason' => 'invoice_installments.write_off_reason',
        'customer' => 'registries.name',
        'company' => 'companies.denomination',
        'company_site' => 'company_sites.name',
        'financial_account' => 'financial_accounts.name',
    ];

    /** No collection and no write-off recorded. */
    public static function unpaid(): string
    {
        return '(COALESCE('.self::COLLECTED.', 0) <= 0 AND COALESCE('.self::WRITE_OFF.', 0) <= 0)';
    }

    /** Any collection or write-off recorded: it closes the installment (spec 0361). */
    public static function paid(): string
    {
        return '('.self::COLLECTED.' > 0 OR COALESCE('.self::WRITE_OFF.', 0) > 0)';
    }

    /** Unpaid and due before the bound date (one binding). */
    public static function overdue(): string
    {
        return '('.self::unpaid().' AND '.self::DUE_DATE.' < ?)';
    }

    /**
     * Whole days an unpaid installment is past due, 0 otherwise.
     *
     * @return array{0: string, 1: int} expression and the number of bindings (all the same date)
     */
    public static function daysOverdue(): array
    {
        $difference = DB::getDriverName() === 'sqlite'
            ? 'CAST(julianday(?) - julianday('.self::DUE_DATE.') AS INTEGER)'
            : 'DATEDIFF(?, '.self::DUE_DATE.')';

        return ['CASE WHEN '.self::overdue().' THEN '.$difference.' ELSE 0 END', 2];
    }

    /** Sort key of the derived status: unpaid, paid. */
    public static function statusRank(): string
    {
        return 'CASE WHEN '.self::unpaid().' THEN 0 ELSE 1 END';
    }

    /** "YYYY-MM" of the due date. */
    public static function dueMonth(): string
    {
        return 'SUBSTR('.self::DUE_DATE.', 1, 7)';
    }

    /** The work order as "CODE - title". */
    public static function workOrderLabel(): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "work_orders.code || ' - ' || work_orders.title"
            : "CONCAT(work_orders.code, ' - ', work_orders.title)";
    }

    /** The operational site alias, else its primary address (see OperationalSiteLabelSql). */
    public static function operationalSiteLabel(): string
    {
        return OperationalSiteLabelSql::expression();
    }

    /**
     * Value shown for a set-filter / group / value-list column, as one SQL expression.
     */
    public static function label(string $columnId): ?string
    {
        return match ($columnId) {
            'invoice_number_label' => InvoiceDerivedQuery::numberLabelSql(),
            'work_order' => self::workOrderLabel(),
            'operational_site' => self::operationalSiteLabel(),
            'due_month' => self::dueMonth(),
            default => self::PLAIN_COLUMNS[$columnId] ?? null,
        };
    }
}
