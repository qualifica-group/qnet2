<?php

use App\Http\Requests\AiAssistant\StoreAiMessageRequest;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => aiapi_configure());

function guide_entry(array $overrides = []): array
{
    return ['key' => 'work-orders', 'title' => 'Commesse', 'group' => 'Produzione', 'path' => 'Produzione > Commesse', ...$overrides];
}

it('hands the guide index of the message to the action as entries', function () {
    $request = (new class extends StoreAiMessageRequest
    {
        public function authorize(): bool
        {
            return true;
        }
    })::create('/messages', 'POST', [
        'content' => 'How do I do this?',
        'locale' => 'it',
        'guide_index' => [guide_entry(), guide_entry(['key' => 'quotes', 'title' => 'Preventivi'])],
    ]);
    $request->setContainer(app())->setRedirector(app('redirect'))->validateResolved();

    $data = $request->toData();

    expect($data->guideIndex)->toHaveCount(2)
        ->and($data->guideIndex[0])->toBeInstanceOf(GuideIndexEntry::class)
        ->and($data->guideIndex[1]->key)->toBe('quotes');
});

it('has an empty guide index when the message carries none', function () {
    $request = (new class extends StoreAiMessageRequest
    {
        public function authorize(): bool
        {
            return true;
        }
    })::create('/messages', 'POST', ['content' => 'hi', 'locale' => 'it']);
    $request->setContainer(app())->setRedirector(app('redirect'))->validateResolved();

    expect($request->toData()->guideIndex)->toBe([]);
});

it('refuses a guide index of the wrong shape or size with zero turns queued', function (array $guideIndex) {
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['guide_index' => $guideIndex])->assertStatus(422);
})->with([
    'key not kebab-case' => [[guide_entry(['key' => '../etc'])]],
    'key too long' => [[guide_entry(['key' => str_repeat('a', GuideIndexEntry::KEY_MAX + 1)])]],
    'missing path' => [[['key' => 'quotes', 'title' => 'Preventivi', 'group' => 'Vendite']]],
    'text too long' => [[guide_entry(['title' => str_repeat('x', GuideIndexEntry::TEXT_MAX + 1)])]],
    'same key twice' => [[guide_entry(), guide_entry()]],
    'too many entries' => [fn () => array_map(fn (int $i) => guide_entry(['key' => "guide-{$i}"]), range(1, 201))],
]);
