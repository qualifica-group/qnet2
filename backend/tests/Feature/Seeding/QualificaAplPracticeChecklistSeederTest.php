<?php

use App\Enums\AttributeContext;
use App\Enums\LayoutFormScope;
use App\Models\Attribute;
use App\Models\AttributeLayout;
use App\Models\ProductCategory;
use App\Models\Quote;
use Database\Seeders\QualificaAplPracticeChecklistSeeder;
use Database\Seeders\QualificaCatalog\AplInternshipAttributeCatalogue;
use Database\Seeders\QualificaCatalog\ApprenticeshipAttributeCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * "Tirocinio" and "Apprendistato" swap their offer fields for the "Prima
 * della lavorazione" checklists (user request 2026-11-30).
 */
uses(RefreshDatabase::class);

/**
 * A category as the previous revision left it: $codes assigned on the offer,
 * laid out in one section.
 *
 * @param  list<string>  $codes
 */
function aplChecklistOldPractice(string $name, array $codes): ProductCategory
{
    $category = ProductCategory::factory()->create(['name' => $name]);

    foreach ($codes as $code) {
        $attribute = Attribute::query()->firstOrCreate(['code' => $code], ['name' => $code, 'type' => 'text']);
        $category->attributes()->attach($attribute->id, ['context' => AttributeContext::Quote->value, 'is_required' => false, 'sort_order' => 0]);
    }

    AttributeLayout::query()->create([
        'product_category_id' => $category->id,
        'context' => AttributeContext::Quote,
        'form_mode' => LayoutFormScope::All,
        'layout' => ['sections' => [[
            'id' => 'old', 'title' => 'Dati pratica', 'description' => null, 'variant' => 'default', 'collapsible' => false,
            'default_collapsed' => false, 'columns' => 2, 'sort_order' => 0,
            'rows' => [['id' => 'old-0', 'items' => array_map(static fn (string $code): array => ['attribute_code' => $code, 'width' => 'half'], $codes)]],
        ]]],
    ]);

    return $category;
}

/**
 * @return list<string>
 */
function aplChecklistCodes(ProductCategory $category): array
{
    return $category->attributes()->wherePivot('context', AttributeContext::Quote->value)->orderBy('attributes.id')->pluck('code')->all();
}

/**
 * @return list<list<string>> the codes of each section of the category's offer form
 */
function aplChecklistForm(ProductCategory $category): array
{
    $layout = AttributeLayout::query()->where('product_category_id', $category->id)->where('context', AttributeContext::Quote->value)->sole()->layout;

    return array_map(
        static fn (array $section): array => array_merge(...array_map(static fn (array $row): array => array_column($row['items'], 'attribute_code'), $section['rows'])),
        $layout['sections'],
    );
}

it('replaces the internship and apprenticeship offer fields with the checklists, form included', function (): void {
    $internship = aplChecklistOldPractice(AplInternshipAttributeCatalogue::CATEGORY, ['reporting_id', 'decree_id', 'internship_type', 'host_registry']);
    $apprenticeship = aplChecklistOldPractice(ApprenticeshipAttributeCatalogue::CATEGORY, ['decree_status', 'teaching_tutor', 'apprenticeship_y1_uf1_sessions']);

    test()->seed(QualificaAplPracticeChecklistSeeder::class);

    expect(aplChecklistCodes($internship))->toBe(['internship_host_documents', 'internship_trainee_documents'])
        ->and(aplChecklistForm($internship))->toBe([['internship_host_documents', 'internship_trainee_documents']])
        ->and(aplChecklistCodes($apprenticeship))->toBe(['apprenticeship_company_documents', 'apprenticeship_apprentice_documents', 'apprenticeship_training_mode'])
        ->and(aplChecklistForm($apprenticeship))->toBe([
            ['apprenticeship_company_documents', 'apprenticeship_apprentice_documents'],
            ['apprenticeship_training_mode'],
        ]);

    $hostDocuments = Attribute::query()->where('code', 'internship_host_documents')->sole();
    $trainingMode = Attribute::query()->where('code', 'apprenticeship_training_mode')->sole();

    expect($hostDocuments->config)->toBe(['display' => 'checklist'])
        ->and($hostDocuments->options()->orderBy('sort_order')->pluck('label')->all())->toBe([
            'Checklist compilata in ogni sua parte', 'Convenzione firmata', 'Visura camerale', 'C.I. del legale rappresentante',
            'C.I. del tutor aziendale, se diverso dal datore di lavoro, con cellulare ed email', 'Inail',
        ])
        ->and(Attribute::query()->where('code', 'apprenticeship_apprentice_documents')->sole()->options()->orderBy('sort_order')->pluck('label')->all())
        ->toBe(['PSP', 'C2', 'C.I.', 'C.V.', 'Cellulare ed email. Se non presenti sul CV.'])
        ->and($trainingMode->config)->toBe(['display' => 'radio'])
        ->and($trainingMode->options()->count())->toBe(3);
});

it('leaves the old fields to the other categories and their values to the offers', function (): void {
    $internship = aplChecklistOldPractice(AplInternshipAttributeCatalogue::CATEGORY, ['decree_id', 'internship_type']);
    $other = aplChecklistOldPractice('Somministrazione', ['decree_id', 'teaching_tutor']);
    $quote = Quote::factory()->create(['attribute_values' => ['internship_type' => 'Extracurriculare']]);

    test()->seed(QualificaAplPracticeChecklistSeeder::class);

    expect(aplChecklistCodes($other))->toBe(['decree_id', 'teaching_tutor'])
        ->and(aplChecklistForm($other))->toBe([['decree_id', 'teaching_tutor']])
        ->and(Attribute::query()->where('code', 'internship_type')->exists())->toBeTrue()
        ->and($quote->fresh()->attribute_values)->toBe(['internship_type' => 'Extracurriculare'])
        ->and(aplChecklistCodes($internship))->not->toContain('decree_id', 'internship_type');
});

it('changes nothing on a second run and skips a missing category', function (): void {
    $internship = aplChecklistOldPractice(AplInternshipAttributeCatalogue::CATEGORY, ['internship_type']);

    test()->seed(QualificaAplPracticeChecklistSeeder::class);
    $layout = AttributeLayout::query()->where('product_category_id', $internship->id)->sole()->layout;

    test()->seed(QualificaAplPracticeChecklistSeeder::class);

    expect(aplChecklistCodes($internship))->toBe(['internship_host_documents', 'internship_trainee_documents'])
        ->and(AttributeLayout::query()->where('product_category_id', $internship->id)->sole()->layout)->toBe($layout)
        ->and(Attribute::query()->where('code', 'internship_host_documents')->sole()->options()->count())->toBe(6)
        ->and(ProductCategory::query()->where('name', ApprenticeshipAttributeCatalogue::CATEGORY)->exists())->toBeFalse();
});
