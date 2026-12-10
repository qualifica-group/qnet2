<?php

use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Services\AiAssistant\Preview\AiPreviewView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/*
| The card of a preview shows, per action, the title and the values that will be written. What the card of the
| operation says for the connector (notes, origins, paths, tables, fields that do not apply) never reaches the person.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
});

const PREVIEW_VIEW_UNDO = 'Si può annullare con DELETE /api/task-categories/{taskCategory}. Dettaglio degli effetti: task_categories.';

function preview_view_action(int $n, int $count, string $name): string
{
    $position = $count > 1 ? "Azione {$n} di {$count}: " : '';

    return implode("\n\n", [
        '### Anteprima · nulla è stato ancora salvato',
        "**{$position}Creare una categoria**: Aggiungere al catalogo una nuova categoria, da usare nei task.",
        "| Campo | Valore |\n|---|---|\n| Nome | {$name} |\n| Attivo | true |\n| Posizione nell'ordine | non applicabile: campo vietato |\n| Chiave di sistema | non applicabile: campo vietato |",
        "**Da dove vengono i valori:** Nome: indicato dall'utente; Attivo, Posizione nell'ordine: valore predefinito di QNET2.",
        "**Obbligatori:** Nome, Posizione nell'ordine (obbligatorio se il campo è vietato).",
        '**Lasciati vuoti:** Categoria superiore, Icona.',
        '**Conseguenze:** nasce 1 categoria in coda all\'ordine. '.PREVIEW_VIEW_UNDO,
    ]);
}

function preview_view_group(int $count): string
{
    $texts = array_map(fn (int $n): string => preview_view_action($n, $count, "Prova {$n}"), range(1, $count));

    return implode("\n\n", [
        "**Gruppo di {$count} azioni.** Una sola conferma le autorizza tutte; ognuna è ricontrollata da sola prima di partire.",
        ...$texts,
        '**Per procedere usa il pulsante di conferma sotto l\'anteprima.** Per cambiare qualcosa, dimmi che cosa.',
        'Valida fino alle 10:42',
    ]);
}

it('keeps only the title and the values of each action of a group', function () {
    $view = AiPreviewView::fromContent(preview_view_group(2));

    expect($view['actions'])->toHaveCount(2)
        ->and($view['actions'][0]['title'])->toBe('Creare una categoria')
        ->and($view['actions'][1]['table'])->toBe("| Campo | Valore |\n|---|---|\n| Nome | Prova 2 |\n| Attivo | true |");
});

it('shows the consequences common to all the actions once and without paths or table names', function () {
    $view = AiPreviewView::fromContent(preview_view_group(12));

    expect($view['consequences'])->toBe('nasce 1 categoria in coda all\'ordine. Si può annullare.')
        ->and(array_column($view['actions'], 'consequences'))->each->toBeNull();
});

it('keeps the consequences of each action when they differ', function () {
    $content = str_replace('1 categoria', '2 categorie', preview_view_action(2, 2, 'B'));
    $view = AiPreviewView::fromContent(implode("\n\n", ['**Gruppo di 2 azioni.** x', preview_view_action(1, 2, 'A'), $content]));

    expect($view['consequences'])->toBeNull()
        ->and($view['actions'][1]['consequences'])->toBe('nasce 2 categorie in coda all\'ordine. Si può annullare.');
});

it('no text of the card of the operation reaches the view', function () {
    $json = json_encode(AiPreviewView::fromContent(preview_view_group(3)), JSON_UNESCAPED_UNICODE);

    foreach (['campo vietato', 'Posizione', 'Chiave di sistema', 'Obbligatori', 'Da dove', 'Lasciati', 'DELETE', 'task_categories', 'Dettaglio', 'nulla è stato', 'Valida fino', 'Per procedere', 'Gruppo di'] as $internal) {
        expect($json)->not->toContain($internal);
    }
});

it('keeps the warnings and the reason why a preview cannot be confirmed', function () {
    $blocked = preview_view_action(1, 1, 'A')."\n\n**Questa anteprima non si può confermare:** manca 1 campo obbligatorio.";
    $view = AiPreviewView::fromContent("Attenzione, possibile duplicato: alle 10:40 una scrittura identica ha avuto un esito incerto.\n\n".$blocked);

    expect($view['notes'])->toBe([
        'Attenzione, possibile duplicato: alle 10:40 una scrittura identica ha avuto un esito incerto.',
        '**Questa anteprima non si può confermare:** manca 1 campo obbligatorio.',
    ])->and($view['actions'])->toHaveCount(1);
});

it('has no view when the text has no action in the known shape', function () {
    expect(AiPreviewView::fromContent('Un testo qualsiasi.'))->toBeNull();
});

it('the state of the turn carries the view of the preview, and the view is null for a text of another shape', function (string $content, ?string $title) {
    [$turn] = aiapi_waiting_turn(previewResult: aiapi_preview_result(content: $content));

    aiapi_turn_state($turn)->assertOk()->assertJsonPath('data.preview.view.actions.0.title', $title);
})->with([
    'known shape' => [preview_view_action(1, 1, 'A'), 'Creare una categoria'],
    'other shape' => ['Un testo qualsiasi.', null],
]);
