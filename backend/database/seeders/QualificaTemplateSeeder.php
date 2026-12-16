<?php

namespace Database\Seeders;

use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldOption;
use App\Models\CustomFieldValue;
use Illuminate\Database\Seeder;

/**
 * The client's "template": the shape their installation starts from, as
 * opposed to the reference DATA it is filled with. Two parts:
 *   - the per-module custom field definitions (spec 0021), one entry per
 *     entity_type in TEMPLATES:
 *       - company-sites: the former flat "Altro" columns, PLUS the former
 *         client-specific ERP settings (proforma/invoice progressives,
 *         quotation_*), now dynamic fields;
 *       - products: the validity in months and the filing folder;
 *       - registries: the tags, a multi-select over the `tags` lookup;
 *   - the document layout they print quotes on, delegated to
 *     QualificaDocumentLayoutSeeder (a `document_layouts` row plus its
 *     letterhead binary — see that class for why it is not inlined here),
 *     then their other quote layouts, delegated to
 *     QualificaQuoteDocumentLayoutSeeder.
 *
 * It creates no reference row of its own: no source, no reward type, no
 * product category, no product. Those are hard-coded data and live in
 * QualificaCatalogSeeder; the legacy catalogues live in
 * QualificaLegacyImportSeeder. All three are steps of
 * QualificaProductionDataSeeder, which is the entry point.
 *
 * Definitions write no per-row values either (that is user data). Idempotent:
 * `updateOrCreate` on (entity_type, key), so a re-run never duplicates a
 * definition nor overwrites manual edits. Adding a module's template = one
 * more entry in TEMPLATES.
 */
class QualificaTemplateSeeder extends Seeder
{
    /** @var array<string, string> */
    private const array PAYMENT_METHOD_RELATION_TARGET = [
        'entity_type' => 'payment-methods',
        'cardinality' => 'one',
        'for_select_resource' => 'payment-methods',
    ];

    /** @var array<string, string> */
    private const array VAT_RATE_RELATION_TARGET = [
        'entity_type' => 'vat-rates',
        'cardinality' => 'one',
        'for_select_resource' => 'vat-rates',
    ];

    /** @var array<string, string> */
    private const array CATEGORY_RELATION_TARGET = [
        'entity_type' => 'product-categories',
        'cardinality' => 'one',
        'for_select_resource' => 'product-categories',
    ];

    /** @var array<string, string> */
    private const array PAYMENT_STATUS_RELATION_TARGET = [
        'entity_type' => 'work-order-payment-statuses',
        'cardinality' => 'one',
        'for_select_resource' => 'work-order-payment-statuses',
    ];

    /**
     * The registry tags: a multi-select over the `tags` lookup, kept as a
     * custom field (the native polymorphic tagging was retired with the
     * `taggables` pivot). `tags` is a registered custom-fieldable entity with
     * its own for-select endpoint.
     *
     * @var array<string, mixed>
     */
    private const array TAGS_RELATION_TARGET = [
        'entity_type' => 'tags',
        'cardinality' => 'many',
        'for_select_resource' => 'tags',
    ];

    /**
     * entity_type => ordered list of field specs [key, label, type, ?relation_target].
     * On company sites (spec 0462) the former legacy references are relations
     * to the qnet-2 catalogues, the names with no counterpart are text and the
     * flags are booleans; the six responsibles are native columns, not here.
     * On products the expiration is a
     * duration in months (`integer`), not a fixed date, and the folder is an
     * `enum` whose discrete options are seeded with the definition.
     *
     * @var array<string, list<array{key: string, label: string, type: string, relation_target?: array<string, mixed>}>>
     */
    private const array TEMPLATES = [
        'company-sites' => [
            ['key' => 'store_id', 'label' => 'Negozio', 'type' => 'text'],
            ['key' => 'commissions', 'label' => 'Commissioni', 'type' => 'boolean'],
            ['key' => 'order_sites', 'label' => 'Ordine sedi', 'type' => 'boolean'],
            ['key' => 'payment_status_assign_technician', 'label' => 'Stato pagamento (assegna tecnico)', 'type' => 'relation', 'relation_target' => self::PAYMENT_STATUS_RELATION_TARGET],
            ['key' => 'payment_status_deposit', 'label' => 'Stato pagamento (acconto)', 'type' => 'relation', 'relation_target' => self::PAYMENT_STATUS_RELATION_TARGET],
            ['key' => 'payment_status_balance', 'label' => 'Stato pagamento (saldo)', 'type' => 'relation', 'relation_target' => self::PAYMENT_STATUS_RELATION_TARGET],
            ['key' => 'default_payment_id', 'label' => 'Pagamento predefinito', 'type' => 'relation', 'relation_target' => self::PAYMENT_METHOD_RELATION_TARGET],
            ['key' => 'default_vat_id', 'label' => 'IVA predefinita', 'type' => 'relation', 'relation_target' => self::VAT_RATE_RELATION_TARGET],
            ['key' => 'other_category_id', 'label' => 'Categoria altro', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'iso_category_id', 'label' => 'Categoria ISO', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'soa_category_id', 'label' => 'Categoria SOA', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'sic_category_id', 'label' => 'Categoria SIC', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'avv_category_id', 'label' => 'Categoria AVV', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'gdpr_category_id', 'label' => 'Categoria GDPR', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'res_category_id', 'label' => 'Categoria RES', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'pal_category_id', 'label' => 'Categoria PAL', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'quattro_category_id', 'label' => 'Categoria 4.0', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'finage_category_id', 'label' => 'Categoria Finage', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'fondi_category_id', 'label' => 'Categoria fondi', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'gare_category_id', 'label' => 'Categoria gare', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'partnership_category_id', 'label' => 'Categoria partnership', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'progetti_category_id', 'label' => 'Categoria progetti', 'type' => 'relation', 'relation_target' => self::CATEGORY_RELATION_TARGET],
            ['key' => 'color', 'label' => 'Colore', 'type' => 'text'],
            ['key' => 'surface_sqm', 'label' => 'Superficie (mq)', 'type' => 'integer'],
            // ERP settings of the legacy with no qnet-2 counterpart: the legacy progressives
            // and the names of its quote layout/header/footer (spec 0462).
            ['key' => 'proforma_progressive', 'label' => 'Progressivo proforma', 'type' => 'integer'],
            ['key' => 'invoice_progressive', 'label' => 'Progressivo fattura', 'type' => 'integer'],
            ['key' => 'quotation_layout', 'label' => 'Layout preventivo', 'type' => 'text'],
            ['key' => 'quotation_header', 'label' => 'Header preventivo', 'type' => 'text'],
            ['key' => 'quotation_footer', 'label' => 'Footer preventivo', 'type' => 'text'],
        ],
        'products' => [
            ['key' => 'expiration_months', 'label' => 'Mesi scadenza', 'type' => 'integer'],
            ['key' => 'folder', 'label' => 'Cartella', 'type' => 'enum', 'options' => [
                ['value' => 'ente', 'label' => 'Ente'],
                ['value' => 'consulenza', 'label' => 'Consulenza'],
            ]],
        ],
        'registries' => [
            ['key' => 'tags', 'label' => 'Tag', 'type' => 'relation', 'relation_target' => self::TAGS_RELATION_TARGET],
        ],
    ];

    /**
     * Template fields replaced by a later revision: the definition is dropped
     * and the key stripped from the stored JSON payloads, so a re-seed
     * converges instead of leaving an orphan field on the module.
     * `products.expiration_date` (a date) became `expiration_months` (a
     * duration): the old values are NOT convertible, hence discarded. The
     * company-site responsibles became native columns (spec 0462 D-1, values
     * carried over by QualificaCompanySiteLegacyDataSeeder before this prune);
     * `status` became the native default site, `company_type` was never used.
     *
     * @var array<string, list<string>>
     */
    public const array SUPERSEDED_FIELDS = [
        'products' => ['expiration_date'],
        'company-sites' => [
            'accounting_manager_id', 'responsible_rda', 'responsible_tickets',
            'responsible_validation_contracts', 'responsible_validation_contracts_two',
            'responsible_proforma', 'company_type', 'status',
        ],
    ];

    public function run(): void
    {
        // Step 1: the per-module custom field definitions, then drop what
        // previous revisions of the template defined.
        foreach (array_keys(self::TEMPLATES) as $entityType) {
            $this->applyTemplate($entityType);
        }

        // Step 3: the client's document layout. Delegated, not inlined: it
        // uploads a binary and owns the D-7 default invariant, neither of
        // which belongs in a custom-field template.
        $this->call(QualificaDocumentLayoutSeeder::class);

        // Step 4: the client's other quote layouts, once the standard one
        // holds the `quotes` default they must not take.
        $this->call(QualificaQuoteDocumentLayoutSeeder::class);
    }

    /**
     * One module's template alone: its definitions, then the prune of its
     * superseded fields. Public for the one-shot seeders that must not re-run
     * the whole template (it also resets the document layouts).
     */
    public function applyTemplate(string $entityType): void
    {
        $this->seedTemplate($entityType, self::TEMPLATES[$entityType]);
        $this->pruneSupersededFields($entityType, self::SUPERSEDED_FIELDS[$entityType] ?? []);
    }

    /**
     * @param  list<array{key: string, label: string, type: string, relation_target?: array<string, mixed>, options?: list<array{value: string, label: string}>}>  $fields
     */
    private function seedTemplate(string $entityType, array $fields): void
    {
        $sortOrder = 0;

        foreach ($fields as $field) {
            $definition = CustomFieldDefinition::updateOrCreate(
                ['entity_type' => $entityType, 'key' => $field['key']],
                [
                    'type' => $field['type'],
                    'label' => $field['label'],
                    'sort_order' => $sortOrder++,
                    'is_indexed' => false,
                    'is_active' => true,
                    'relation_target' => $field['relation_target'] ?? null,
                ],
            );

            $this->seedOptions($definition, $field['options'] ?? []);
        }
    }

    /**
     * @param  list<array{value: string, label: string}>  $options
     */
    private function seedOptions(CustomFieldDefinition $definition, array $options): void
    {
        $sortOrder = 0;

        foreach ($options as $option) {
            CustomFieldOption::updateOrCreate(
                ['definition_id' => $definition->id, 'value' => $option['value']],
                ['label' => $option['label'], 'sort_order' => $sortOrder++],
            );
        }
    }

    /**
     * @param  list<string>  $keys
     */
    private function pruneSupersededFields(string $entityType, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        // Step 1: drop the definitions (options cascade on delete).
        CustomFieldDefinition::query()
            ->where('entity_type', $entityType)
            ->whereIn('key', $keys)
            ->get()
            ->each->delete();

        // Step 2: strip the keys from the stored per-entity payloads, so
        // no value survives its definition.
        CustomFieldValue::query()
            ->where('entity_type', $entityType)
            ->each(function (CustomFieldValue $row) use ($keys): void {
                $values = (array) $row->values;

                if (empty(array_intersect_key($values, array_flip($keys)))) {
                    return;
                }

                $row->update(['values' => array_diff_key($values, array_flip($keys))]);
            });
    }
}
