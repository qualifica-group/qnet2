<?php

use App\Models\DocumentLayout;
use App\Models\User;
use App\Services\DocumentLayouts\DocumentLayoutConfigValidator;
use Database\Seeders\QualificaCatalog\QuoteDocumentLayoutCatalogue;
use Database\Seeders\QualificaQuoteDocumentLayoutSeeder;
use Database\Seeders\QualificaTenderLayoutsRevisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

// The 30.11.2026 revisions of the seven tender quote layouts reach an
// installation already seeded. What is pinned: the one-shot overwrites
// config and description of those layouts only (hand edits included), keeps
// name and flags, reuses the letterhead each owns, and a re-run changes nothing.
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake(config('attachments.disk'));
    test()->seed(QualificaQuoteDocumentLayoutSeeder::class);
});

/**
 * @return array<int, string>
 */
function tenderLayoutCodes(): array
{
    return array_map(
        fn (string $key): string => QuoteDocumentLayoutCatalogue::CODE_PREFIX.$key,
        QualificaTenderLayoutsRevisionSeeder::REVISED_LAYOUTS,
    );
}

/**
 * @return Collection<int, string>
 */
function tenderLayoutTexts(DocumentLayout $layout): Collection
{
    return collect($layout->config['body']['blocks'])
        ->where('type', 'text')
        ->map(fn (array $block): string => implode('', array_column($block['runs'], 'text')));
}

it('replaces config and description of every tender layout, hand edits included', function (): void {
    $layouts = DocumentLayout::query()->whereIn('code', tenderLayoutCodes())->get();
    $ownedImages = $layouts->mapWithKeys(fn (DocumentLayout $layout): array => [$layout->code => $layout->images()->pluck('id')->all()]);
    $layouts->each(fn (DocumentLayout $layout) => $layout->update([
        'name' => "{$layout->name} rinominato",
        'is_active' => false,
        'description' => 'Ritoccato a mano',
        'config' => [...$layout->config, 'body' => ['blocks' => []]],
    ]));

    test()->seed(QualificaTenderLayoutsRevisionSeeder::class);

    $validator = app(DocumentLayoutConfigValidator::class);
    $actor = User::factory()->create();

    expect($layouts)->toHaveCount(7);

    foreach (QualificaTenderLayoutsRevisionSeeder::REVISED_LAYOUTS as $key) {
        [$name, $sourceFile] = QuoteDocumentLayoutCatalogue::LAYOUTS[$key];
        $layout = DocumentLayout::query()->where('code', QuoteDocumentLayoutCatalogue::CODE_PREFIX.$key)->sole();
        $texts = tenderLayoutTexts($layout);

        expect($sourceFile)->toContain('30.11.2026')
            ->and($layout->name)->toBe("{$name} rinominato")
            ->and($layout->is_active)->toBeFalse()
            ->and($layout->description)->toBe(QuoteDocumentLayoutCatalogue::DESCRIPTION_PREFIX.$sourceFile)
            ->and($texts->contains(fn (string $text): bool => str_starts_with($text, 'INFORMATIVA SUL TRATTAMENTO DEI DATI PERSONALI')))->toBeTrue($key)
            ->and($texts)->toContain('10. DIRITTI DELL\'INTERESSATO')
            ->and($texts)->not->toContain('Informativa breve per gli interessati')
            ->and(collect($layout->config['body']['blocks'])->where('type', 'products_table'))->toHaveCount(1)
            ->and($layout->images()->pluck('id')->all())->toBe($ownedImages[$layout->code])
            ->and($layout->config['header']['blocks'][0]['attachment_id'])->toBe($ownedImages[$layout->code][0])
            ->and($validator->validate($layout->config, $layout, $layout->module, $actor))->toBe([], $key);
    }
});

it('drops the success-fee brackets from the MEPA layout', function (): void {
    test()->seed(QualificaTenderLayoutsRevisionSeeder::class);

    $layout = DocumentLayout::query()->where('code', QuoteDocumentLayoutCatalogue::CODE_PREFIX.'mepa')->sole();

    expect(tenderLayoutTexts($layout)->contains(fn (string $text): bool => str_contains($text, '1.033.000,00')))->toBeFalse();
});

it('leaves the other quote layouts untouched', function (): void {
    $others = DocumentLayout::query()->whereNotIn('code', tenderLayoutCodes())->pluck('config', 'code');
    DocumentLayout::query()->whereNotIn('code', tenderLayoutCodes())->update(['description' => 'Ritoccato a mano']);

    test()->seed(QualificaTenderLayoutsRevisionSeeder::class);

    expect(DocumentLayout::query()->whereNotIn('code', tenderLayoutCodes())->pluck('config', 'code')->all())->toBe($others->all())
        ->and(DocumentLayout::query()->whereNotIn('code', tenderLayoutCodes())->pluck('description')->unique()->all())->toBe(['Ritoccato a mano']);
});

it('skips a tender layout that is not present instead of recreating it', function (): void {
    $code = QuoteDocumentLayoutCatalogue::CODE_PREFIX.'mepa';
    DocumentLayout::query()->where('code', $code)->delete();

    test()->seed(QualificaTenderLayoutsRevisionSeeder::class);

    expect(DocumentLayout::query()->where('code', $code)->exists())->toBeFalse()
        ->and(DocumentLayout::query()->whereIn('code', tenderLayoutCodes())->count())->toBe(6);
});

it('changes nothing when re-run', function (): void {
    test()->seed(QualificaTenderLayoutsRevisionSeeder::class);
    $first = DocumentLayout::query()->whereIn('code', tenderLayoutCodes())->with('images')->get()->keyBy('code');

    test()->seed(QualificaTenderLayoutsRevisionSeeder::class);

    foreach (DocumentLayout::query()->whereIn('code', tenderLayoutCodes())->get() as $layout) {
        expect($layout->config)->toBe($first[$layout->code]->config)
            ->and($layout->images()->count())->toBe($first[$layout->code]->images->count());
    }
});
