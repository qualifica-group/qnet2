<?php

use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldOption;
use App\Models\CustomFieldValue;
use App\Models\DocumentLayout;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Source;
use Database\Seeders\QualificaDocumentLayoutSeeder;
use Database\Seeders\QualificaTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

// De-verticalization (point 1): QualificaTemplateSeeder now provisions, on
// top of the former "Altro" section, the 9 former client-specific ERP
// settings columns (responsible_*, proforma/invoice progressives,
// quotation_*) as company-sites custom fields.
//
// The client's reference DATA (sources, reward types, category tree, courses)
// is not here: it moved to QualificaCatalogSeeder, covered by
// tests/Feature/Products/QualificaCatalogSeederTest.php. Its document layout
// IS a step of this seeder, but only its presence is asserted here — the
// transcription itself is covered by
// tests/Feature/Seeding/QualificaDocumentLayoutSeederTest.php.
uses(RefreshDatabase::class);

beforeEach(function (): void {
    // The layout step uploads the letterhead: without this, every run of this
    // suite would leave a real binary under storage/app.
    Storage::fake(config('attachments.disk'));
});

it('provisions the company-sites template with qnet-2 references, names and flags, idempotently', function (): void {
    test()->seed(QualificaTemplateSeeder::class);
    test()->seed(QualificaTemplateSeeder::class); // re-run: updateOrCreate, no duplicates.

    $definitions = CustomFieldDefinition::query()
        ->where('entity_type', 'company-sites')
        ->get()
        ->keyBy('key');

    // REQUIREMENT CHANGED (spec 0462): the six responsibles are native columns,
    // `company_type` and `status` are gone; the legacy references became relations.
    expect($definitions)->toHaveCount(29)
        ->and($definitions->keys()->intersect([
            'accounting_manager_id', 'responsible_rda', 'responsible_tickets', 'responsible_proforma',
            'responsible_validation_contracts', 'responsible_validation_contracts_two', 'company_type', 'status',
        ]))->toBeEmpty();

    foreach ([
        'default_payment_id' => 'payment-methods',
        'default_vat_id' => 'vat-rates',
        'iso_category_id' => 'product-categories',
        'payment_status_deposit' => 'work-order-payment-statuses',
    ] as $key => $target) {
        expect($definitions[$key]->type)->toBe('relation')
            ->and($definitions[$key]->relation_target)->toBe([
                'entity_type' => $target,
                'cardinality' => 'one',
                'for_select_resource' => $target,
            ]);
    }

    foreach (['quotation_layout', 'quotation_header', 'quotation_footer', 'store_id'] as $key) {
        expect($definitions[$key]->type)->toBe('text');
    }

    expect($definitions['commissions']->type)->toBe('boolean')
        ->and($definitions['order_sites']->type)->toBe('boolean')
        ->and($definitions['proforma_progressive']->type)->toBe('integer');
});

it('provisions the product template: months of validity plus the folder enum, idempotently', function (): void {
    test()->seed(QualificaTemplateSeeder::class);
    test()->seed(QualificaTemplateSeeder::class); // re-run: updateOrCreate, no duplicates.

    $definitions = CustomFieldDefinition::query()
        ->where('entity_type', 'products')
        ->get()
        ->keyBy('key');

    expect($definitions)->toHaveCount(2)
        ->and($definitions['expiration_months']->type)->toBe('integer')
        ->and($definitions['expiration_months']->label)->toBe('Mesi scadenza')
        ->and($definitions['folder']->type)->toBe('enum')
        ->and($definitions['folder']->label)->toBe('Cartella');

    $options = $definitions['folder']->options()->get();

    expect($options->pluck('value')->all())->toBe(['ente', 'consulenza'])
        ->and($options->pluck('label')->all())->toBe(['Ente', 'Consulenza']);
});

it('provisions the registry tags as a multi-select relation over the tags lookup, idempotently', function (): void {
    test()->seed(QualificaTemplateSeeder::class);
    test()->seed(QualificaTemplateSeeder::class); // re-run: updateOrCreate, no duplicates.

    $definitions = CustomFieldDefinition::query()->where('entity_type', 'registries')->get();

    expect($definitions)->toHaveCount(1);

    $tags = $definitions->sole();

    expect($tags->key)->toBe('tags')
        ->and($tags->label)->toBe('Tag')
        ->and($tags->type)->toBe('relation')
        ->and($tags->is_active)->toBeTrue()
        ->and($tags->relation_target)->toBe([
            'entity_type' => 'tags',
            'cardinality' => 'many',
            'for_select_resource' => 'tags',
        ]);
});

it('prunes the superseded product expiration date, definition and stored values', function (): void {
    $superseded = CustomFieldDefinition::factory()->create([
        'entity_type' => 'products',
        'key' => 'expiration_date',
        'type' => 'date',
        'label' => 'Data scadenza',
    ]);

    CustomFieldOption::factory()->create(['definition_id' => $superseded->id]);

    $values = CustomFieldValue::factory()->create([
        'entity_type' => 'products',
        'entity_id' => 1,
        'values' => ['expiration_date' => '2025-04-30', 'expiration_months' => 24],
    ]);

    test()->seed(QualificaTemplateSeeder::class);

    expect(CustomFieldDefinition::query()->where('entity_type', 'products')->where('key', 'expiration_date')->exists())->toBeFalse()
        ->and(CustomFieldOption::query()->where('definition_id', $superseded->id)->exists())->toBeFalse()
        ->and($values->fresh()->values)->toBe(['expiration_months' => 24]);
});

it('seeds no reference row: no source, category or product', function (): void {
    test()->seed(QualificaTemplateSeeder::class);

    // The client's reference data belongs to QualificaCatalogSeeder: this
    // seeder defines fields, and provisions the quote layouts below.
    expect(Source::query()->count())->toBe(0)
        ->and(ProductCategory::query()->count())->toBe(0)
        ->and(Product::query()->count())->toBe(0);
});

it('provisions the client document layout, with its letterhead attached', function (): void {
    test()->seed(QualificaTemplateSeeder::class);
    test()->seed(QualificaTemplateSeeder::class); // re-run: keyed on `code`, no duplicates.

    $layout = DocumentLayout::query()->where('code', QualificaDocumentLayoutSeeder::LAYOUT_CODE)->sole();

    expect($layout->module->value)->toBe('quotes')
        ->and($layout->images()->count())->toBe(1)
        ->and($layout->config['header']['blocks'][0]['attachment_id'])->toBe($layout->images()->sole()->id);
});
