<?php

use App\Enums\AiPreviewOutcome;
use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Services\AiAssistant\Preview\AiPreview;
use App\Services\AiAssistant\Preview\AiPreviewView;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/*
| The card of a preview shows what the connector sends in `anteprima_strutturata` (the structured view for the
| assistant channel): per action the title and the values that will be written, the consequences once. Nothing is
| read out of the Markdown `anteprima`; without the field the card shows that Markdown as it came.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
});

/** @return array<string, mixed> */
function structured_preview(int $count = 2): array
{
    return [
        'azioni' => array_map(fn (int $n): array => [
            'titolo' => 'Creare una categoria',
            'righe' => [['etichetta' => 'Nome', 'valore' => "Prova {$n}"], ['etichetta' => 'Attivo', 'valore' => 'sì']],
        ], range(1, $count)),
        'conseguenze' => ["Nasce 1 categoria in coda all'ordine. Si può annullare."],
        'avvisi' => ['Attenzione, possibile duplicato: alle 10:40 una scrittura identica ha avuto un esito incerto.'],
        'motivo_non_confermabile' => 'manca 1 campo obbligatorio.',
    ];
}

it('maps the structured view of the connector to the view of the card', function () {
    $view = AiPreviewView::fromConnector(structured_preview());

    expect($view['actions'])->toHaveCount(2)
        ->and($view['actions'][0])->toBe(['title' => 'Creare una categoria', 'rows' => [['label' => 'Nome', 'value' => 'Prova 1'], ['label' => 'Attivo', 'value' => 'sì']]])
        ->and($view['consequences'])->toBe(["Nasce 1 categoria in coda all'ordine. Si può annullare."])
        ->and($view['warnings'])->toHaveCount(1)
        ->and($view['blocked_reason'])->toBe('manca 1 campo obbligatorio.');
});

it('has no blocked reason and no warnings when the connector sends none', function () {
    $view = AiPreviewView::fromConnector([...structured_preview(1), 'avvisi' => [], 'motivo_non_confermabile' => null]);

    expect($view['warnings'])->toBe([])->and($view['blocked_reason'])->toBeNull();
});

it('has no view when the field is missing or has another shape', function (mixed $structured) {
    expect(AiPreviewView::fromConnector($structured))->toBeNull();
})->with([
    'missing' => [null],
    'text' => ['### Anteprima'],
    'no actions' => [['azioni' => [], 'conseguenze' => [], 'avvisi' => []]],
    'title is not text' => [['azioni' => [['titolo' => 3, 'righe' => []]], 'conseguenze' => [], 'avvisi' => []]],
    'row without label' => [['azioni' => [['titolo' => 'A', 'righe' => [['valore' => 'x']]]], 'conseguenze' => [], 'avvisi' => []]],
    'consequences are not a list' => [['azioni' => [['titolo' => 'A', 'righe' => []]], 'conseguenze' => 'x', 'avvisi' => []]],
]);

it('keeps the view of the preview through the stored state and the decisions', function () {
    $result = aiapi_preview_result(structured: structured_preview(1));
    $preview = AiPreview::fromToolResult($result, CarbonImmutable::now()->addMinutes(10));
    $stored = AiPreview::fromArray(json_decode(json_encode($preview->toArray()), true));

    expect($stored->view['actions'][0]['title'])->toBe('Creare una categoria')
        ->and($stored->settled(AiPreviewOutcome::Cancelled)->view)->toBe($preview->view);
});

it('the state of the turn carries the view of the preview, and the view is null without the structured field', function (?array $structured, ?string $title) {
    [$turn] = aiapi_waiting_turn(previewResult: aiapi_preview_result(structured: $structured));

    aiapi_turn_state($turn)->assertOk()->assertJsonPath('data.preview.view.actions.0.title', $title);
})->with([
    'structured' => [structured_preview(1), 'Creare una categoria'],
    'markdown only' => [null, null],
]);
