<?php

use App\Services\AiAssistant\Agent\ConnectorClient;
use App\Services\AiAssistant\Agent\ConnectorUnavailableException;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => aiapi_configure(openLinks: false));

it('reports an uncertain outcome when the answer of prepare_write is lost after the send', function (Closure $fake) {
    Http::fake(['*' => $fake]);

    $result = app(ConnectorClient::class)->call('credential', new AiWritePolicy, 'prepare_write', (object) []);

    expect($result['is_error'])->toBeTrue()
        ->and(json_decode($result['text'], true)['connettore'])->toBe(['esito' => 'incerto', 'codice' => 'esito_incerto']);
})->with([
    'timeout' => [fn () => throw new ConnectionException('cURL error 28: timed out')],
    'server error' => [fn () => Http::response('', 500)],
]);

it('keeps a lost read an unavailable connector', function () {
    Http::fake(['*' => fn () => throw new ConnectionException('cURL error 28: timed out')]);

    expect(fn () => app(ConnectorClient::class)->call('credential', new AiWritePolicy, 'list_records', (object) []))->toThrow(ConnectorUnavailableException::class);
});
