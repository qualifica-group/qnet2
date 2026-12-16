<?php

declare(strict_types=1);

namespace App\Migrations\Support;

use App\Models\PaymentMethod;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\VatRate;
use App\Models\WorkOrderPaymentStatus;

/**
 * What a legacy "Società / sedi" record becomes on a company site (spec 0462):
 * the six native responsibles and the custom-field values in their qnet-2
 * shape. The legacy sends names, booleans and cleaned IBANs already; here only
 * the `old_id` lookups and the rule that keeps a value chosen in qnet-2.
 *
 * A stored value is "still the legacy one" when it is empty or equal to the
 * legacy raw value: only then it is converted, so a value picked in qnet-2
 * survives and converting twice gives the same result.
 */
final class LegacyCompanySiteSettings
{
    /**
     * Native column => [legacy record key, former custom-field key]. The
     * proforma manager exists only in qnet-2: it has no legacy key.
     *
     * @var array<string, array{0: string|null, 1: string}>
     */
    public const array RESPONSIBLES = [
        'accounting_manager_id' => ['accounting_manager_id', 'accounting_manager_id'],
        'responsible_rda_id' => ['responsible_rda', 'responsible_rda'],
        'responsible_tickets_id' => ['responsible_tickets', 'responsible_tickets'],
        'responsible_validation_contracts_id' => ['responsible_validation_contracts', 'responsible_validation_contracts'],
        'responsible_validation_contracts_two_id' => ['responsible_validation_contracts_two', 'responsible_validation_contracts_two'],
        'responsible_proforma_id' => [null, 'responsible_proforma'],
    ];

    /**
     * Custom fields holding a legacy id, by the model resolving it through `old_id`.
     *
     * @var array<string, class-string>
     */
    public const array LEGACY_REFERENCES = [
        'default_payment_id' => PaymentMethod::class,
        'default_vat_id' => VatRate::class,
        'payment_status_assign_technician' => WorkOrderPaymentStatus::class,
        'payment_status_deposit' => WorkOrderPaymentStatus::class,
        'payment_status_balance' => WorkOrderPaymentStatus::class,
        'other_category_id' => ProductCategory::class,
        'iso_category_id' => ProductCategory::class,
        'soa_category_id' => ProductCategory::class,
        'sic_category_id' => ProductCategory::class,
        'avv_category_id' => ProductCategory::class,
        'gdpr_category_id' => ProductCategory::class,
        'res_category_id' => ProductCategory::class,
        'pal_category_id' => ProductCategory::class,
        'quattro_category_id' => ProductCategory::class,
        'finage_category_id' => ProductCategory::class,
        'fondi_category_id' => ProductCategory::class,
        'gare_category_id' => ProductCategory::class,
        'partnership_category_id' => ProductCategory::class,
        'progetti_category_id' => ProductCategory::class,
    ];

    /** Custom fields the legacy sends by name (no qnet-2 catalogue). */
    public const array NAMES = ['store_id', 'quotation_layout', 'quotation_header', 'quotation_footer'];

    public const array FLAGS = ['commissions', 'order_sites'];

    /** Counters of the legacy: they only grow. */
    public const array PROGRESSIVES = ['proforma_progressive', 'invoice_progressive'];

    /**
     * The responsibles for the empty native columns.
     *
     * @param  array<string, mixed>  $record  the legacy record
     * @param  array<string, mixed>  $stored  the site's custom-field values before spec 0462
     * @param  array<string, int|null>  $current  the native columns as they are now
     * @param  list<string>  $warnings
     * @return array<string, int|null> only the columns to write
     */
    public function responsibles(array $record, array $stored, array $current, array &$warnings): array
    {
        $columns = [];

        foreach (self::RESPONSIBLES as $column => [$legacyKey, $customKey]) {
            if (($current[$column] ?? null) !== null) {
                continue;
            }

            $legacy = $legacyKey === null ? null : ($record[$legacyKey] ?? null);
            $kept = $stored[$customKey] ?? null;
            $id = $this->isStillLegacy($kept, $legacy)
                ? $this->resolve(User::class, $legacy, $column, $warnings)
                : $this->existingUser($kept, $column, $warnings);

            if ($id !== null) {
                $columns[$column] = $id;
            }
        }

        return $columns;
    }

    /**
     * The custom-field values in their qnet-2 shape; keys the legacy does not send are left as stored.
     *
     * @param  array<string, mixed>  $record
     * @param  array<string, mixed>  $stored
     * @param  list<string>  $warnings
     * @return array<string, mixed>
     */
    public function customFieldValues(array $record, array $stored, array &$warnings): array
    {
        $values = $stored;

        foreach (self::LEGACY_REFERENCES as $key => $model) {
            if (array_key_exists($key, $record) && $this->isStillLegacy($stored[$key] ?? null, $record[$key])) {
                $values[$key] = $this->resolve($model, $record[$key], $key, $warnings);
            }
        }

        foreach (self::NAMES as $key) {
            $current = $stored[$key] ?? null;

            if (array_key_exists($key, $record) && ($current === null || is_int($current) || is_numeric($current))) {
                $values[$key] = $record[$key];
            }
        }

        foreach (self::FLAGS as $key) {
            if (array_key_exists($key, $record) && ! is_bool($stored[$key] ?? null)) {
                $values[$key] = (bool) $record[$key];
            }
        }

        foreach (self::PROGRESSIVES as $key) {
            if (is_numeric($record[$key] ?? null) && (int) $record[$key] > (int) ($stored[$key] ?? 0)) {
                $values[$key] = (int) $record[$key];
            }
        }

        return $values;
    }

    /** Empty, or the very value the legacy sends: never touched in qnet-2. */
    private function isStillLegacy(mixed $stored, mixed $legacy): bool
    {
        return $stored === null || $stored === '' || (string) $stored === (string) $legacy;
    }

    /**
     * @param  class-string  $model
     * @param  list<string>  $warnings
     */
    private function resolve(string $model, mixed $legacyId, string $field, array &$warnings): ?int
    {
        if ($legacyId === null || $legacyId === '' || (int) $legacyId === 0) {
            return null;
        }

        $id = $model::query()->where('old_id', $legacyId)->value('id');

        if ($id === null) {
            $warnings[] = "{$field}: legacy id {$legacyId} not migrated.";
        }

        return $id === null ? null : (int) $id;
    }

    /**
     * @param  list<string>  $warnings
     */
    private function existingUser(mixed $id, string $field, array &$warnings): ?int
    {
        if (is_numeric($id) && User::query()->whereKey((int) $id)->exists()) {
            return (int) $id;
        }

        $warnings[] = "{$field}: user {$id} chosen in qnet-2 no longer exists.";

        return null;
    }
}
