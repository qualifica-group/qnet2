<?php

namespace App\Migrations\Sources;

use App\DataObjects\Products\CreateProductData;
use App\Enums\ProductType;
use App\Migrations\AbstractMigrationSource;
use App\Migrations\MigrationDependency;
use App\Migrations\MigrationImportContext;
use App\Migrations\MigrationRowOutcome;
use App\Migrations\Sources\Concerns\MapsExternalProductRecord;
use App\Migrations\Support\ExternalApiClient;
use App\Migrations\Support\UncategorizedProductCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTypology;
use App\Services\ProductService;
use RuntimeException;

/**
 * `products` migration source (spec 0013 / 0017): creates a product through
 * ProductService, tagged with `old_id` for idempotent re-import. `category_id`
 * is an EXTERNAL id remapped to the qnet category via `old_id` (product-categories
 * must be migrated first) — it is a REQUIRED FK, so a row whose category is not
 * migrated fails per-row (never created detached, unlike the self-referential
 * ProductCategoriesSource). A product of the legacy "[OLD] APL" branch stays
 * there, history only like the rest (user directive 2026-10-13).
 * `product_type` maps to the ProductType enum, falling
 * back to the default case on an absent/unknown value with a non-fatal warning.
 *
 * `vat_rate_id` IS remapped via `old_id` (vat-rates must be migrated first),
 * but unlike the category it is OPTIONAL: an unmigrated reference leaves the
 * column null with a non-fatal warning instead of failing the row.
 * The supplier is NOT written here: products come BEFORE the registries (which
 * carry the `old_id` the supplier resolves through). `cost` stays the product's
 * standard cost; the later ProductSuppliersSource creates the default
 * `product_suppliers` row once the registries are migrated (spec 0320, D-12).
 *
 * `code` (spec 0065, D-1) carries the external `code` as-is when present; an
 * absent/blank value leaves it null so ProductService::create() falls back to
 * the sequential PRD-0001 generator (mirrors every other optional passthrough
 * field here), never duplicating the sequence across re-imports.
 *
 * `folder` (the legacy Ente/Consulenza split) maps to `product_typology_id`,
 * resolved against the typology NAME case-insensitively: typologies are
 * ordinary editable records (spec 0099, AC-054), so no legacy label is
 * hard-coded here. Absent → the service default typology; unmatched → the
 * default plus a non-fatal warning, mirroring `product_type`.
 *
 * `old_source` (spec 0174, D-4) is always `services`: CostProductsSource
 * imports other legacy tables whose ids overlap, so idempotence is keyed on
 * (old_source, old_id), never on `old_id` alone.
 *
 * `spec_service` (spec 0464, D-10) is the legacy service code WeA filters the
 * commesse by, stored as `legacy_service_code` (an integer, or null). The products
 * imported before it are filled by the one-shot ProductLegacyServiceCodeSeeder.
 */
class ProductsSource extends AbstractMigrationSource
{
    use MapsExternalProductRecord;

    /**
     * The legacy table this source reads (the sellable catalogue).
     */
    public const string OLD_SOURCE = 'services';

    /**
     * The category a legacy product WITHOUT a category is filed under, seeded
     * by QualificaCatalogSeeder (user decision 2026-10-12): a holding place to
     * reclassify from, instead of a failed row (UncategorizedProductCategory).
     */
    public const string UNCATEGORIZED_CATEGORY = 'No categoria';

    public function __construct(
        ExternalApiClient $client,
        private readonly ProductService $service,
        private readonly UncategorizedProductCategory $uncategorized,
    ) {
        parent::__construct($client);
    }

    public function key(): string
    {
        return 'products';
    }

    public function label(): string
    {
        return 'Products';
    }

    /**
     * {@inheritDoc}
     */
    public function dependencies(): array
    {
        return [
            MigrationDependency::required('product-categories'),
            MigrationDependency::optional('vat-rates'),
        ];
    }

    public function endpoint(): string
    {
        return 'products';
    }

    /**
     * @return array<int, array{id: string, label: string, type: string}>
     */
    protected function nativeColumns(): array
    {
        return [
            ['id' => 'id', 'label' => 'ID', 'type' => 'number'],
            ['id' => 'code', 'label' => 'Code', 'type' => 'string'],
            ['id' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['id' => 'is_active', 'label' => 'Active', 'type' => 'boolean'],
            ['id' => 'description', 'label' => 'Description', 'type' => 'string'],
            ['id' => 'cost', 'label' => 'Cost', 'type' => 'number'],
            ['id' => 'price', 'label' => 'Price', 'type' => 'number'],
            ['id' => 'category_id', 'label' => 'Category (external id)', 'type' => 'number'],
            ['id' => 'product_type', 'label' => 'Product type', 'type' => 'string'],
            ['id' => 'vat_rate_id', 'label' => 'VAT rate (external id)', 'type' => 'number'],
            ['id' => 'supplier_id', 'label' => 'Supplier (external id, preview only)', 'type' => 'number'],
            ['id' => 'folder', 'label' => 'Folder (product typology)', 'type' => 'string'],
            ['id' => 'spec_service', 'label' => 'Service code (WeA)', 'type' => 'number'],
        ];
    }

    protected function externalId(array $record): int|string|null
    {
        return $record['id'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, string|int|bool|null>
     */
    protected function mapNativeRow(array $record): array
    {
        return [
            'id' => $record['id'] ?? null,
            'code' => $record['code'] ?? null,
            'name' => $record['name'] ?? null,
            'is_active' => $record['is_active'] ?? null,
            'description' => $record['description'] ?? null,
            'cost' => $record['cost'] ?? null,
            'price' => $record['price'] ?? null,
            'category_id' => $record['category_id'] ?? null,
            'product_type' => $record['product_type'] ?? null,
            'vat_rate_id' => $record['vat_rate_id'] ?? null,
            'supplier_id' => $record['supplier_id'] ?? null,
            'folder' => $record['folder'] ?? null,
            'spec_service' => $record['spec_service'] ?? null,
        ];
    }

    protected function processRow(MigrationImportContext $context, array $record): MigrationRowOutcome
    {
        $externalId = $this->externalId($record);

        if ($externalId === null) {
            throw new RuntimeException('External id is required.');
        }

        if (Product::query()->where('old_source', self::OLD_SOURCE)->where('old_id', $externalId)->exists()) {
            return MigrationRowOutcome::skipped();
        }

        $warnings = [];

        $product = $this->service->create(new CreateProductData(
            name: $this->productName($record['name'] ?? null),
            description: $record['description'] ?? null,
            cost: (float) ($record['cost'] ?? 0),
            price: (float) ($record['price'] ?? 0),
            categoryId: $this->resolveCategory($record['category_id'] ?? null, $warnings),
            productType: $this->mapProductType($record['product_type'] ?? null, $warnings),
            vatRateId: $this->resolveVatRate($record['vat_rate_id'] ?? null, $warnings),
            code: $this->trimmedText($record['code'] ?? null),
            productTypologyId: $this->resolveTypology($record['folder'] ?? null, $warnings),
            isActive: (bool) ($record['is_active'] ?? true),
        ));

        $product->old_id = $externalId;
        $product->old_source = self::OLD_SOURCE;
        $product->legacy_service_code = $this->serviceCode($record);
        $product->save();

        return MigrationRowOutcome::created($warnings, $product);
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function serviceCode(array $record): ?int
    {
        $code = $record['spec_service'] ?? null;

        return is_numeric($code) ? (int) $code : null;
    }

    /**
     * Remap the external category reference to the qnet category id via
     * `old_id`. A product cannot exist without a category: one the legacy left
     * without any goes under UNCATEGORIZED_CATEGORY with a warning, while an
     * unmigrated reference is a fatal per-row error (isolated by importRow()).
     *
     * @param  array<int, string>  $warnings
     */
    private function resolveCategory(mixed $externalRef, array &$warnings): int
    {
        if ($externalRef === null || $externalRef === '') {
            return $this->uncategorizedCategory($warnings);
        }

        $id = $this->resolveOldId(ProductCategory::class, $externalRef);

        if ($id === null) {
            throw new RuntimeException("Unresolved category_id (external id {$externalRef}); migrate product-categories first.");
        }

        return $id;
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function uncategorizedCategory(array &$warnings): int
    {
        $id = $this->uncategorized->id();
        $warnings[] = "No category in the legacy record; filed under '".self::UNCATEGORIZED_CATEGORY."'.";

        return $id;
    }

    /**
     * Resolve the legacy `folder` label to a product typology by name,
     * case-insensitively. Null lets ProductService apply the default typology:
     * silently when the legacy row carries no folder, with a non-fatal warning
     * when the label matches no configured typology.
     *
     * @param  array<int, string>  $warnings
     */
    private function resolveTypology(mixed $externalFolder, array &$warnings): ?int
    {
        $folder = $this->trimmedText($externalFolder);

        if ($folder === null) {
            return null;
        }

        $id = ProductTypology::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($folder)])->value('id');

        if ($id === null) {
            $warnings[] = "Unknown folder '{$folder}'; no product typology with that name, defaulted.";
        }

        return $id;
    }

    /**
     * Map the external product type string to the ProductType enum. An absent
     * value takes the default case silently; an unknown value takes the default
     * with a non-fatal warning rather than failing the row.
     *
     * @param  array<int, string>  $warnings
     */
    private function mapProductType(mixed $externalType, array &$warnings): ProductType
    {
        $default = ProductType::default() ?? ProductType::Service;

        if ($externalType === null || $externalType === '') {
            return $default;
        }

        $type = ProductType::tryFrom((string) $externalType);

        if ($type === null) {
            $warnings[] = "Unknown product_type '{$externalType}'; defaulted to '{$default->value}'.";

            return $default;
        }

        return $type;
    }
}
