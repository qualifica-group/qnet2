<?php

use App\Services\AiAssistant\Catalog\OpenRouterHttp;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// Giudice giro 2, A2-3: the lists are public; a refused key must not turn a public list into "unavailable".

beforeEach(function () {
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
});

it('reads the public list again without the key when the key is refused', function (int $status) {
    Http::fake(fn (Request $request) => $request->hasHeader('Authorization')
        ? Http::response('', $status)
        : Http::response(['data' => ['ok']]));

    expect(OpenRouterHttp::get('/models', key: 'sk-fake-refused-0000'))->toBe(['data' => ['ok']]);
    Http::assertSentCount(2);
})->with([401, 403]);

it('does not read again when the answer is another failure or the call had no key', function () {
    Http::fake(['*' => Http::response('', 500)]);

    expect(OpenRouterHttp::get('/models', key: 'sk-fake-key-0000'))->toBeNull()
        ->and(OpenRouterHttp::get('/models'))->toBeNull();
    Http::assertSentCount(2);
});
