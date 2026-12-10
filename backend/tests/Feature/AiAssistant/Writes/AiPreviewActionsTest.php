<?php

use App\Enums\AiPreviewOutcome;
use App\Enums\AiTurnStatus;
use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
});

/** The answer of the connector to the confirmation of a group, `azioni` as `group-outcome.ts` writes them. */
function group_answer(string $esito, array $actions, ?string $code = null): string
{
    return json_encode([
        'connettore' => array_filter(['esito' => $esito, 'codice' => $code]),
        'dati' => ['azioni' => $actions],
    ], JSON_THROW_ON_ERROR);
}

it('saves and returns the action by action outcome of a confirmed group', function (string $answer, string $state, string $outcome, array $expected) {
    [$turn] = aiapi_waiting_turn(confirmResults: [$answer]);
    Queue::fake();

    aiapi_decide($turn, 'confirm')->assertStatus(202)
        ->assertJsonPath('data.preview.state', $state)
        ->assertJsonPath('data.preview.outcome', $outcome)
        ->assertJsonPath('data.preview.actions', $expected);
})->with([
    'all sent' => [
        group_answer('riuscita', [['numero' => 1, 'esito' => 'partita', 'id' => 5], ['numero' => 2, 'esito' => 'partita']]),
        'confirmed', 'succeeded',
        [['number' => 1, 'state' => 'sent', 'code' => null], ['number' => 2, 'state' => 'sent', 'code' => null]],
    ],
    'partial group is no longer rejected' => [
        group_answer('fallita', [['numero' => 1, 'esito' => 'partita'], ['numero' => 2, 'esito' => 'non_partita', 'codice' => 'limite_orario', 'testo' => 'x'], ['numero' => 3, 'esito' => 'non_partita', 'codice' => 'gruppo_interrotto']], 'gruppo_parziale'),
        'confirmed', 'succeeded',
        [['number' => 1, 'state' => 'sent', 'code' => null], ['number' => 2, 'state' => 'not_sent', 'code' => 'limite_orario'], ['number' => 3, 'state' => 'not_sent', 'code' => 'gruppo_interrotto']],
    ],
    'an uncertain action makes the group uncertain' => [
        group_answer('fallita', [['numero' => 1, 'esito' => 'partita'], ['numero' => 2, 'esito' => 'incerta', 'codice' => 'esito_incerto']], 'gruppo_parziale'),
        'uncertain', 'uncertain',
        [['number' => 1, 'state' => 'sent', 'code' => null], ['number' => 2, 'state' => 'uncertain', 'code' => 'esito_incerto']],
    ],
    'uncertain action as the connector really writes it (data.esito overrides the envelope)' => [
        group_answer('fallita', [['numero' => 1, 'esito' => 'partita'], ['numero' => 2, 'esito' => 'incerto', 'codice' => 'esito_incerto', 'testo' => 'x', 'verifica' => ['risultato' => 'non_verificabile']], ['numero' => 3, 'esito' => 'non_partita', 'codice' => 'gruppo_interrotto']], 'gruppo_parziale'),
        'uncertain', 'uncertain',
        [['number' => 1, 'state' => 'sent', 'code' => null], ['number' => 2, 'state' => 'uncertain', 'code' => 'esito_incerto'], ['number' => 3, 'state' => 'not_sent', 'code' => 'gruppo_interrotto']],
    ],
    'limit that does not allow the write' => [
        group_answer('fallita', [['numero' => 1, 'esito' => 'non_partita', 'codice' => 'limite_non_ammette']], 'gruppo_parziale'),
        'rejected', 'rejected',
        [['number' => 1, 'state' => 'not_sent', 'code' => 'limite_non_ammette']],
    ],
    'nothing sent stays rejected' => [
        group_answer('fallita', [['numero' => 1, 'esito' => 'non_partita', 'codice' => 'record_cambiato']], 'gruppo_parziale'),
        'rejected', 'rejected',
        [['number' => 1, 'state' => 'not_sent', 'code' => 'record_cambiato']],
    ],
]);

it('has no actions for a single write or a malformed list', function (string $answer) {
    [$turn] = aiapi_waiting_turn(confirmResults: [$answer]);
    Queue::fake();

    aiapi_decide($turn, 'confirm')->assertStatus(202)->assertJsonPath('data.preview.actions', null);
})->with([
    'single' => ['{"connettore":{"esito":"riuscita"},"dati":{"testo":"Scritto.","codice_http":201}}'],
    'not a list' => ['{"connettore":{"esito":"riuscita"},"dati":{"azioni":"x"}}'],
    'duplicate numbers' => ['{"connettore":{"esito":"riuscita"},"dati":{"azioni":[{"numero":1,"esito":"partita"},{"numero":1,"esito":"partita"}]}}'],
    'zero number' => ['{"connettore":{"esito":"riuscita"},"dati":{"azioni":[{"numero":0,"esito":"partita"}]}}'],
    'unknown outcome' => ['{"connettore":{"esito":"riuscita"},"dati":{"azioni":[{"numero":1,"esito":"boh"}]}}'],
]);

it('reads the outcome of an envelope without actions as before', function () {
    expect(AiPreviewOutcome::fromEnvelope(['connettore' => ['esito' => 'fallita', 'codice' => 'anteprima_scaduta']]))->toBe(AiPreviewOutcome::Expired);
});

it('confirms with the operating parameters in force, the ones the decision lock is sized on', function () {
    app(AiOperatingParametersService::class)->save(['connector.timeout_seconds' => 77]);
    $timeouts = [];
    Http::fake(['connector.test/assistant/confirm' => function ($request, array $options) use (&$timeouts) {
        $timeouts[] = $options['timeout'] ?? null;

        return Http::response('{"connettore":{"esito":"riuscita"},"dati":{"testo":"Scritto."}}', 200);
    }]);
    [$turn] = aiapi_waiting_turn();
    Queue::fake();

    aiapi_decide($turn, 'confirm')->assertStatus(202);

    expect($timeouts)->toBe([77]);
});

it('closes a preview opened by the previous version, whose saved state has no settings, instead of confirming it', function () {
    [$turn] = aiapi_waiting_turn();
    $turn->update(['resume_state' => ['messages' => []]]);

    aiapi_decide($turn, 'confirm')->assertStatus(409);

    expect($turn->fresh()->status)->toBe(AiTurnStatus::Cancelled)
        ->and($turn->fresh()->preview['state'])->toBe('expired')
        ->and(aiapi_sent('connector.test/assistant/confirm'))->toBe([]);
});

it('does not touch the turn of a click that finds the decision lock taken, even after the expiry', function (string $action) {
    [$turn] = aiapi_waiting_turn();
    $this->travel(11)->minutes();
    $lock = Cache::lock("ai-assistant:preview-decision:{$turn->id}", 60);
    $lock->get();

    aiapi_decide($turn, $action)->assertStatus(409);

    expect($turn->fresh()->status)->toBe(AiTurnStatus::AwaitingConfirmation);
    $lock->release();
})->with(['confirm', 'cancel']);
