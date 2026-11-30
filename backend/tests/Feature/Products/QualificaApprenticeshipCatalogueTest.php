<?php

use App\Enums\AttributeContext;
use App\Enums\FormMode;
use App\Models\Attribute;
use App\Models\Opportunity;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteWorkflow;
use App\Models\QuoteWorkflowStatus;
use App\Services\ProductCategories\AttributeLayoutService;
use App\Services\ProductCategories\CategoryHierarchy;
use App\Services\Quotes\QuoteWorkflowResolver;
use Database\Seeders\QualificaCatalog\AplInternshipAttributeCatalogue;
use Database\Seeders\QualificaCatalog\AplOrientationAttributeCatalogue;
use Database\Seeders\QualificaCatalog\ApprenticeshipAttributeCatalogue;
use Database\Seeders\QualificaCatalog\WorkflowStatusCatalogue;
use Database\Seeders\QualificaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

// The apprenticeship practices (user directive 2026-10-05): "Apprendistato"
// gets its own offer fields, form and working states. The fields are the
// "Prima della lavorazione" checklists since the user directive 2026-11-30.
uses(RefreshDatabase::class);

beforeEach(function (): void {
    // Keeps the catalogue step from offering the q-crm import.
    config(['migrations.base_url' => null]);
});

/**
 * @return list<list<string>> the attribute codes of each resolved offer section
 */
function apprenticeshipSectionCodes(array $sections): array
{
    return array_map(
        static fn (array $section): array => array_merge(...array_map(
            static fn (array $row): array => array_column($row['items'], 'attribute_code'),
            $section['rows'],
        )),
        $sections,
    );
}

it('gives the apprenticeships their own offer fields, cut off the APL root', function (): void {
    test()->seed(QualificaCatalogSeeder::class);
    test()->seed(QualificaCatalogSeeder::class); // re-run: no duplicates.

    $apl = ProductCategory::query()->where('name', 'APL')->whereNull('parent_id')->sole();
    $category = ProductCategory::query()->where('name', ApprenticeshipAttributeCatalogue::CATEGORY)->sole();
    $ownCodes = array_column(ApprenticeshipAttributeCatalogue::ATTRIBUTES, 'code');

    expect($category->parent_id)->toBe($apl->id)
        ->and($category->is_selectable)->toBeTrue()
        ->and($category->inherits_quote_attributes)->toBeFalse()
        ->and(app(CategoryHierarchy::class)->effectiveAttributes($category, AttributeContext::Quote)->pluck('code')->sort()->values()->all())
        ->toBe(collect($ownCodes)->sort()->values()->all())
        ->and($ownCodes)->toBe(['apprenticeship_company_documents', 'apprenticeship_apprentice_documents', 'apprenticeship_training_mode']);

    // "Decreto" stays on the orientation work order alone: the apprenticeship
    // dropped it (user directive 2026-11-30), as the internship did before.
    expect(Attribute::query()->where('code', 'decree_status')->sole()->categories()->pluck('name')->all())
        ->toBe([AplOrientationAttributeCatalogue::CATEGORY]);

    expect(Attribute::query()->where('code', 'apprenticeship_company_documents')->sole()->config)->toBe(['display' => 'checklist'])
        ->and(Attribute::query()->where('code', 'apprenticeship_company_documents')->sole()->options()->count())->toBe(5)
        ->and(Attribute::query()->where('code', 'apprenticeship_training_mode')->sole()->config)->toBe(['display' => 'radio'])
        ->and(Attribute::query()->where('code', 'apprenticeship_training_mode')->sole()->options()->orderBy('sort_order')->pluck('value')->all())
        ->toBe(['internal', 'external_with_internal_capacity', 'external_without_internal_capacity']);
});

it('lays the apprenticeship offer form out as the sheet, leaving the internship form alone', function (): void {
    test()->seed(QualificaCatalogSeeder::class);

    $layouts = app(AttributeLayoutService::class);
    $category = ProductCategory::query()->where('name', ApprenticeshipAttributeCatalogue::CATEGORY)->sole();
    $sections = $layouts->resolveWithFallback($category, AttributeContext::Quote, FormMode::Create)['sections'];

    expect(array_column($sections, 'title'))->toBe(['Prima della lavorazione', 'Dati da inserire sulla checklist'])
        ->and(array_unique(array_column($sections, 'variant')))->toBe(['default'])
        ->and(apprenticeshipSectionCodes($sections))->toBe([
            ['apprenticeship_company_documents', 'apprenticeship_apprentice_documents'],
            ['apprenticeship_training_mode'],
        ])
        ->and($sections[0]['description'])->toContain('REGOLA CHIAVE: prima il CPI, poi l\'UNILAV.');

    // Each practice keeps its own checklist, not the other's.
    $internship = ProductCategory::query()->where('name', AplInternshipAttributeCatalogue::CATEGORY)->sole();
    $internshipSections = $layouts->resolveWithFallback($internship, AttributeContext::Quote, FormMode::Create)['sections'];

    expect(apprenticeshipSectionCodes($internshipSections))->toBe([['internship_host_documents', 'internship_trainee_documents']]);
});

it('gives the apprenticeships their own working states, winning over the APL branch set', function (): void {
    test()->seed(QualificaCatalogSeeder::class);

    $category = ProductCategory::query()->where('name', ApprenticeshipAttributeCatalogue::CATEGORY)->sole();
    $workflow = QuoteWorkflow::query()->where('name', ApprenticeshipAttributeCatalogue::CATEGORY)->with('criteria')->sole();
    $statuses = QuoteWorkflowStatus::query()->where('quote_workflow_id', $workflow->id)->orderBy('sort_order')->get();

    // The sheet lists no loss: the pinned closed_lost row keeps its default.
    expect($workflow->criteria)->toHaveCount(1)
        ->and($workflow->criteria->first()->field)->toBe(WorkflowStatusCatalogue::DEFAULT_CRITERION_FIELD)
        ->and($workflow->criteria->first()->value_id)->toBe($category->id)
        ->and($statuses->pluck('name')->all())->toBe([
            'Attesa Abilitazione CPI', 'Inserimento Politiche attive', 'Attesa Unilav',
            'Lavorazione portale apprendistati', 'Attesa firma documenti', 'Pratica conclusa', 'Chiusa negativa',
        ])
        ->and($statuses->map(fn (QuoteWorkflowStatus $status): ?string => $status->system_key)->all())
        ->toBe(['open', null, null, null, null, 'closed_won', 'closed_lost'])
        ->and($statuses->firstWhere('name', 'Attesa Unilav')->group->value)->toBe('pending');

    // An offer on the category resolves its own set, not the "APL" branch one.
    $product = Product::factory()->create(['category_id' => $category->id]);
    $quote = Quote::factory()->create(['opportunity_id' => Opportunity::factory()->create()->id]);
    QuoteLine::factory()->create(['quote_id' => $quote->id, 'product_id' => $product->id]);

    expect(app(QuoteWorkflowResolver::class)->resolve($quote->fresh())?->is($workflow))->toBeTrue();
});
