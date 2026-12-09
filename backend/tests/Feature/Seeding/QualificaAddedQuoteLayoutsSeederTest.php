<?php

use App\Enums\DocumentLayoutModule;
use App\Models\DocumentLayout;
use App\Models\User;
use App\Services\DocumentLayouts\DocumentLayoutConfigValidator;
use Database\Seeders\QualificaAddedQuoteLayoutsSeeder;
use Database\Seeders\QualificaCatalog\QuoteDocumentLayoutCatalogue;
use Database\Seeders\QualificaQuoteDocumentLayoutSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

// The quote layouts added to the catalogue after an installation was seeded
// reach it through this one-shot. What is pinned: it creates the listed
// layouts only (a deleted catalogue layout stays deleted), with the content
// of their `.docx`, and keeps its parent's create-only rules.
uses(RefreshDatabase::class);

const ISO_IQI_CODE = QuoteDocumentLayoutCatalogue::CODE_PREFIX.'iso_iqi';

beforeEach(function (): void {
    Storage::fake(config('attachments.disk'));
});

it('lists only catalogue layouts', function (): void {
    expect(array_diff(QualificaAddedQuoteLayoutsSeeder::ONLY_LAYOUTS, array_keys(QuoteDocumentLayoutCatalogue::LAYOUTS)))->toBe([]);
});

it('creates ISO_IQI on its own letterhead, active and not default', function (): void {
    test()->seed(QualificaAddedQuoteLayoutsSeeder::class);

    $layout = DocumentLayout::query()->where('code', ISO_IQI_CODE)->sole();
    $texts = collect($layout->config['body']['blocks'])
        ->where('type', 'text')
        ->map(fn (array $block): string => implode('', array_column($block['runs'], 'text')));

    expect($layout->name)->toBe('ISO_IQI')
        ->and($layout->module)->toBe(DocumentLayoutModule::Quotes)
        ->and($layout->is_active)->toBeTrue()
        ->and($layout->is_default)->toBeFalse()
        ->and($layout->description)->toBe(QuoteDocumentLayoutCatalogue::DESCRIPTION_PREFIX.'LAYOUT ISO_IQI.docx')
        ->and($texts)->toContain('CONTRATTO ECONOMICO DI CERTIFICAZIONE')
        ->and($texts)->toContain('Totale Offerta: {totals.revenue_gross}')
        ->and(collect($layout->config['body']['blocks'])->where('type', 'products_table'))->toHaveCount(1)
        ->and($layout->images()->pluck('original_name')->all())->toBe(['letterhead-7faeb88a859b.png'])
        ->and($layout->config['header']['blocks'][0]['attachment_id'])->toBe($layout->images()->value('id'))
        ->and(app(DocumentLayoutConfigValidator::class)->validate($layout->config, $layout, $layout->module, User::factory()->create()))->toBe([]);
});

it('creates the listed layouts only, never bringing back a deleted one', function (): void {
    test()->seed(QualificaQuoteDocumentLayoutSeeder::class);
    DocumentLayout::query()->where('code', '!=', ISO_IQI_CODE)->limit(1)->delete();
    DocumentLayout::query()->where('code', ISO_IQI_CODE)->delete();

    test()->seed(QualificaAddedQuoteLayoutsSeeder::class);

    expect(DocumentLayout::query()->where('code', 'like', QuoteDocumentLayoutCatalogue::CODE_PREFIX.'%')->count())
        ->toBe(count(QuoteDocumentLayoutCatalogue::LAYOUTS) - 1)
        ->and(DocumentLayout::query()->where('code', ISO_IQI_CODE)->exists())->toBeTrue();
});

it('is create-only: a re-run duplicates nothing and keeps an operator edit', function (): void {
    test()->seed(QualificaAddedQuoteLayoutsSeeder::class);
    $layout = DocumentLayout::query()->where('code', ISO_IQI_CODE)->sole();
    $layout->update(['name' => 'ISO IQI rivisto', 'config' => [...$layout->config, 'body' => ['blocks' => []]]]);

    test()->seed(QualificaAddedQuoteLayoutsSeeder::class);

    $layout->refresh();

    expect(DocumentLayout::query()->where('code', ISO_IQI_CODE)->count())->toBe(1)
        ->and($layout->name)->toBe('ISO IQI rivisto')
        ->and($layout->config['body']['blocks'])->toBe([])
        ->and($layout->images()->count())->toBe(1);
});
