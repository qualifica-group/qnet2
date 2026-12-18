<?php

use App\Models\DocumentLayout;
use App\Models\User;
use App\Services\DocumentLayouts\DocumentLayoutConfigValidator;
use Database\Seeders\QualificaAplLayoutsRevisionSeeder;
use Database\Seeders\QualificaCatalog\QuoteDocumentLayoutCatalogue;
use Database\Seeders\QualificaQuoteDocumentLayoutSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

// The 03.12.2026 revisions of the three APL layouts reach an installation
// already seeded. What is pinned: the one-shot overwrites config and
// description of those layouts only (hand edits included), keeps name and
// flags, reuses the images each owns, and a re-run changes nothing.
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake(config('attachments.disk'));
    test()->seed(QualificaQuoteDocumentLayoutSeeder::class);
});

/**
 * @return array<int, string>
 */
function aplLayoutCodes(): array
{
    return array_map(
        fn (string $key): string => QuoteDocumentLayoutCatalogue::CODE_PREFIX.$key,
        QualificaAplLayoutsRevisionSeeder::REVISED_LAYOUTS,
    );
}

/**
 * Text of every text block, table cells included.
 *
 * @param  array<int, array<string, mixed>>  $blocks
 * @return Collection<int, string>
 */
function aplLayoutTexts(array $blocks): Collection
{
    return collect($blocks)->flatMap(fn (array $block): array => match ($block['type']) {
        'text' => [implode('', array_column($block['runs'], 'text'))],
        'table' => collect($block['rows'])
            ->flatMap(fn (array $row): array => $row['cells'])
            ->flatMap(fn (array $cell): array => aplLayoutTexts($cell['blocks'])->all())
            ->all(),
        default => [],
    });
}

it('replaces config and description of every APL layout, hand edits included', function (): void {
    $layouts = DocumentLayout::query()->whereIn('code', aplLayoutCodes())->get();
    $ownedImages = $layouts->mapWithKeys(fn (DocumentLayout $layout): array => [$layout->code => $layout->images()->pluck('id')->all()]);
    $layouts->each(fn (DocumentLayout $layout) => $layout->update([
        'name' => "{$layout->name} rinominato",
        'is_active' => false,
        'description' => 'Ritoccato a mano',
        'config' => [...$layout->config, 'body' => ['blocks' => []]],
    ]));

    test()->seed(QualificaAplLayoutsRevisionSeeder::class);

    $validator = app(DocumentLayoutConfigValidator::class);
    $actor = User::factory()->create();

    expect($layouts)->toHaveCount(3);

    foreach (QualificaAplLayoutsRevisionSeeder::REVISED_LAYOUTS as $key) {
        [$name, $sourceFile] = QuoteDocumentLayoutCatalogue::LAYOUTS[$key];
        $layout = DocumentLayout::query()->where('code', QuoteDocumentLayoutCatalogue::CODE_PREFIX.$key)->sole();
        $texts = aplLayoutTexts($layout->config['body']['blocks']);

        expect($sourceFile)->toContain('03.12.2026')
            ->and($layout->name)->toBe("{$name} rinominato")
            ->and($layout->is_active)->toBeFalse()
            ->and($layout->description)->toBe(QuoteDocumentLayoutCatalogue::DESCRIPTION_PREFIX.$sourceFile)
            ->and($texts)->toContain('ALLEGATO A')
            ->and($texts)->toContain('INFORMATIVA SUL TRATTAMENTO DEI DATI PERSONALI')
            ->and($texts)->toContain('10. DIRITTI DELL\'INTERESSATO')
            ->and($texts)->toContain('DICHIARAZIONE DI PRESA VISIONE')
            ->and($texts->contains(fn (string $text): bool => str_contains($text, '${')))->toBeFalse($key)
            ->and($layout->images()->pluck('id')->all())->toBe($ownedImages[$layout->code])
            ->and($layout->config['header']['blocks'][0]['attachment_id'])->toBe($ownedImages[$layout->code][0])
            ->and($validator->validate($layout->config, $layout, $layout->module, $actor))->toBe([], $key);
    }
});

it('adds the personal-data clauses to the contracts and keeps their products table', function (): void {
    test()->seed(QualificaAplLayoutsRevisionSeeder::class);

    $apprenticeship = DocumentLayout::query()->where('code', QuoteDocumentLayoutCatalogue::CODE_PREFIX.'apprenticeship_contract')->sole();
    $recruitment = DocumentLayout::query()->where('code', QuoteDocumentLayoutCatalogue::CODE_PREFIX.'recruitment_contract')->sole();

    expect(aplLayoutTexts($apprenticeship->config['body']['blocks']))->toContain('Articolo 7 - Trattamento dei Dati Personali')
        ->and(aplLayoutTexts($recruitment->config['body']['blocks']))->toContain('Art 9) Riservatezza e Trattamento dei Dati Personali:')
        ->and(collect($apprenticeship->config['body']['blocks'])->where('type', 'products_table'))->toHaveCount(1)
        ->and(collect($recruitment->config['body']['blocks'])->where('type', 'products_table'))->toHaveCount(1);
});

it('leaves the other quote layouts untouched', function (): void {
    $others = DocumentLayout::query()->whereNotIn('code', aplLayoutCodes())->pluck('config', 'code');
    DocumentLayout::query()->whereNotIn('code', aplLayoutCodes())->update(['description' => 'Ritoccato a mano']);

    test()->seed(QualificaAplLayoutsRevisionSeeder::class);

    expect(DocumentLayout::query()->whereNotIn('code', aplLayoutCodes())->pluck('config', 'code')->all())->toBe($others->all())
        ->and(DocumentLayout::query()->whereNotIn('code', aplLayoutCodes())->pluck('description')->unique()->all())->toBe(['Ritoccato a mano']);
});

it('skips an APL layout that is not present instead of recreating it', function (): void {
    $code = QuoteDocumentLayoutCatalogue::CODE_PREFIX.'private_internship';
    DocumentLayout::query()->where('code', $code)->delete();

    test()->seed(QualificaAplLayoutsRevisionSeeder::class);

    expect(DocumentLayout::query()->where('code', $code)->exists())->toBeFalse()
        ->and(DocumentLayout::query()->whereIn('code', aplLayoutCodes())->count())->toBe(2);
});

it('changes nothing when re-run', function (): void {
    test()->seed(QualificaAplLayoutsRevisionSeeder::class);
    $first = DocumentLayout::query()->whereIn('code', aplLayoutCodes())->with('images')->get()->keyBy('code');

    test()->seed(QualificaAplLayoutsRevisionSeeder::class);

    foreach (DocumentLayout::query()->whereIn('code', aplLayoutCodes())->get() as $layout) {
        expect($layout->config)->toBe($first[$layout->code]->config)
            ->and($layout->images()->count())->toBe($first[$layout->code]->images->count());
    }
});
