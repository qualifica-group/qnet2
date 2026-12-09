<?php

declare(strict_types=1);

use App\Enums\CommissionRecipientRole;
use App\Enums\CommissionType;
use App\Enums\SupplierCommissionDirection;
use App\Models\Product;
use App\Models\ProductTypology;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;
use App\Models\User;
use App\Models\WorkOrder;
use Spatie\Permission\Models\Permission;

if (! function_exists('workOrderUserWith')) {
    /**
     * A user holding $abilities on `work-orders` who sees every commessa: the
     * `viewAll` of both modules (REQUIREMENT CHANGED 2026-12-09, the Commesse
     * one no longer reaches project commesse).
     *
     * @param  array<int, string>  $abilities
     */
    function workOrderUserWith(array $abilities): User
    {
        foreach (['viewAny', 'view', 'create', 'update', 'delete', 'export', 'import', 'viewActivity', 'viewAll'] as $ability) {
            Permission::findOrCreate("work-orders.{$ability}");
        }

        $user = User::factory()->create();

        foreach ($abilities as $ability) {
            $user->givePermissionTo("work-orders.{$ability}");
        }

        $user->givePermissionTo(['work-orders.viewAll', Permission::findOrCreate('project-work-orders.viewAll', 'web')]);

        return $user;
    }
}

if (! function_exists('workOrderEmailActor')) {
    /**
     * A user holding the given work-orders abilities on ONE specific
     * commessa, WITHOUT work-orders.viewAll (unlike workOrderUserWith()
     * above) — spec 0175 BE-05's own membership-scope enforcement
     * (WorkOrderPolicy::viewEmails/sendEmail, D-14) needs actors that are
     * genuinely in or out of a commessa's team, not ones the blanket
     * viewAll permission would let through regardless.
     *
     * @param  array<int, string>  $abilities  e.g. ['viewEmails'], ['sendEmail']
     */
    function workOrderEmailActor(WorkOrder $workOrder, array $abilities, bool $inScope = true): User
    {
        foreach (['view', 'viewEmails', 'sendEmail', 'viewDocuments'] as $ability) {
            Permission::findOrCreate("work-orders.{$ability}");
        }

        $user = User::factory()->create();

        foreach ($abilities as $ability) {
            $user->givePermissionTo("work-orders.{$ability}");
        }

        if ($inScope) {
            $workOrder->supervisors()->attach($user->id);
        }

        return $user;
    }
}

if (! function_exists('workOrderCostsUserWith')) {
    /**
     * A user holding the given work-orders abilities plus `viewAll` (so the
     * membership scoping never interferes), spec 0190.
     *
     * @param  array<int, string>  $abilities  e.g. ['viewCosts', 'manageCosts']
     */
    function workOrderCostsUserWith(array $abilities): User
    {
        foreach (['view', 'viewCosts', 'manageCosts', 'viewAll'] as $ability) {
            Permission::findOrCreate("work-orders.{$ability}");
        }

        $user = User::factory()->create();
        $user->givePermissionTo(array_map(fn (string $ability): string => "work-orders.{$ability}", [...$abilities, 'viewAll']));

        return $user;
    }
}

if (! function_exists('workOrderInvoicesUserWith')) {
    /**
     * A user holding the given work-orders abilities plus `view`/`viewAll`
     * (so the membership scoping never interferes), spec 0282.
     *
     * @param  array<int, string>  $abilities  e.g. ['viewInvoices']
     */
    function workOrderInvoicesUserWith(array $abilities, bool $viewAll = true): User
    {
        foreach (['view', 'viewInvoices', 'viewAll'] as $ability) {
            Permission::findOrCreate("work-orders.{$ability}");
        }

        $user = User::factory()->create();
        $user->givePermissionTo(array_map(fn (string $ability): string => "work-orders.{$ability}", [...$abilities, ...($viewAll ? ['viewAll'] : [])]));

        return $user;
    }
}

if (! function_exists('workOrderPaymentStatusUserWith')) {
    /**
     * A user holding the given work-order-payment-statuses abilities (spec 0201).
     *
     * @param  array<int, string>  $abilities
     */
    function workOrderPaymentStatusUserWith(array $abilities): User
    {
        foreach (['viewAny', 'view', 'create', 'update', 'delete', 'export', 'import', 'viewActivity'] as $ability) {
            Permission::findOrCreate("work-order-payment-statuses.{$ability}");
        }

        $user = User::factory()->create();

        foreach ($abilities as $ability) {
            $user->givePermissionTo("work-order-payment-statuses.{$ability}");
        }

        return $user;
    }
}

if (! function_exists('workOrderPaymentsUserWith')) {
    /**
     * A user holding the given work-orders abilities plus `viewAll` (so the
     * membership scoping never interferes), spec 0201, and `viewCosts`, which
     * the contract data and the payments require (spec 0380).
     *
     * @param  array<int, string>  $abilities  e.g. ['viewContractData', 'managePayments']
     */
    function workOrderPaymentsUserWith(array $abilities, bool $viewAll = true, bool $viewCosts = true): User
    {
        foreach (['view', 'viewContractData', 'managePayments', 'viewAll', 'viewCosts'] as $ability) {
            Permission::findOrCreate("work-orders.{$ability}");
        }

        $granted = [...$abilities, ...($viewAll ? ['viewAll'] : []), ...($viewCosts ? ['viewCosts'] : [])];
        $user = User::factory()->create();
        $user->givePermissionTo(array_map(fn (string $ability): string => "work-orders.{$ability}", $granted));

        return $user;
    }
}

if (! function_exists('contractDataLine')) {
    /**
     * Programs a REVENUE line of the given typology into $workOrder (spec 0201).
     *
     * @param  string  $typologyCode  any typology code; it never decides the calculation (spec 0202)
     * @param  SupplierCommissionDirection|null  $direction  the frozen Supplier commission snapshot of the line
     */
    function contractDataLine(WorkOrder $workOrder, string $typologyCode, float $net, ?SupplierCommissionDirection $direction = null): QuoteLine
    {
        $typology = ProductTypology::firstOrCreate(['code' => $typologyCode], ['name' => ucfirst($typologyCode)]);
        $product = Product::factory()->create(['product_typology_id' => $typology->id]);
        $line = QuoteLine::factory()->create([
            'quote_id' => $workOrder->quote_id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $net,
            'net_amount' => $net,
            'total_amount' => $net,
            'supplier_commission_direction' => $direction,
        ]);
        $workOrder->quoteLines()->attach($line->id);

        return $line;
    }
}

if (! function_exists('contractDataCommission')) {
    /**
     * A commission on a line with an explicitly persisted amount (spec 0201).
     */
    function contractDataCommission(QuoteLine $line, CommissionRecipientRole $role, CommissionType $type, float $value, float $amount): QuoteLineCommission
    {
        return QuoteLineCommission::factory()->create([
            'quote_line_id' => $line->id,
            'recipient_role' => $role,
            'commission_type' => $type,
            'value' => $value,
            'calculated_amount' => $amount,
        ]);
    }
}
