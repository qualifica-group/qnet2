<?php

use App\Enums\AiTurnStepState;
use App\Models\AiTurn;
use App\Services\AiAssistant\Guides\GuideTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => aiapi_configure());

function gt_entry(string $key, string $title): array
{
    return ['key' => $key, 'title' => $title, 'group' => 'Produzione', 'path' => "Produzione > {$title}"];
}

/** Connector requests that are not the list of tools: what the data tools would be. */
function gt_connector_calls(): int
{
    return Http::recorded()
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), 'connector.test') && ($pair[0]->data()['method'] ?? '') !== 'tools/list')
        ->count();
}

/** The `tool` messages of a request to the model. */
function gt_tool_messages(array $request): array
{
    return array_values(array_filter($request['messages'], fn (array $message): bool => $message['role'] === 'tool'));
}

it('answers a guide question about another page with read_guide and no request to the connector', function () {
    aiapi_fake_agent([aiapi_tool_body('read_guide', ['{"key":"work-orders"}']), aiapi_text_body(['Apri il menu Produzione.'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), [
        'content' => 'Come si crea una commessa?', 'locale' => 'it', 'page_guide_key' => 'quotes', 'page_guide_text' => 'GUIDA PREVENTIVI',
        'guide_index' => [gt_entry('quotes', 'Preventivi'), gt_entry('work-orders', 'Commesse')],
    ])->assertStatus(202);

    [$first, $second] = aiapi_sent('chat/completions');
    $turn = AiTurn::query()->sole();
    expect(json_encode($first['tools']))->toContain('"name":"read_guide"')
        ->and($first['messages'][1]['content'])->toContain('<guide_index>')->toContain('key="work-orders"')->toContain('Commesse')
        ->and(gt_tool_messages($second))->toHaveCount(1)
        ->and(gt_tool_messages($second)[0]['content'])->toContain('Commesse')->not->toBe(GuideTool::REFUSAL)
        ->and(gt_connector_calls())->toBe(0)
        ->and($turn->steps[0])->toMatchArray(['tool' => 'read_guide', 'state' => AiTurnStepState::Done->value, 'label' => 'Leggo la guida'])
        ->and($turn->guide_index)->toBe([gt_entry('quotes', 'Preventivi'), gt_entry('work-orders', 'Commesse')]);
});

it('refuses with the fixed text a key outside the index of the message, still without the connector', function () {
    aiapi_fake_agent([aiapi_tool_body('read_guide', ['{"key":"work-orders"}']), aiapi_text_body(['Non lo trovo.'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['guide_index' => [gt_entry('quotes', 'Preventivi')]])->assertStatus(202);

    [, $second] = aiapi_sent('chat/completions');
    expect(gt_tool_messages($second)[0]['content'])->toBe(GuideTool::REFUSAL)
        ->and(gt_connector_calls())->toBe(0)
        ->and(AiTurn::query()->sole()->steps[0]['state'])->toBe(AiTurnStepState::Failed->value);
});

it('refuses a call of read_guide without a text key', function () {
    aiapi_fake_agent([aiapi_tool_body('read_guide', ['{"key":["work-orders"]}']), aiapi_text_body(['Non lo trovo.'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['guide_index' => [gt_entry('work-orders', 'Commesse')]])->assertStatus(202);

    expect(gt_tool_messages(aiapi_sent('chat/completions')[1])[0]['content'])->toBe(GuideTool::REFUSAL)
        ->and(gt_connector_calls())->toBe(0);
});

it('answers read_guide with a query by searching the guides of the index, with no request to the connector', function () {
    aiapi_fake_agent([aiapi_tool_body('read_guide', ['{"query":"work orders commesse"}']), aiapi_text_body(['Apri Commesse.'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['guide_index' => [gt_entry('work-orders', 'Commesse')]])->assertStatus(202);

    expect(gt_tool_messages(aiapi_sent('chat/completions')[1])[0]['content'])->toContain('work-orders')
        ->and(gt_connector_calls())->toBe(0);
});

it('refuses read_guide with both a key and a query, and a query that is not a text', function (string $arguments) {
    aiapi_fake_agent([aiapi_tool_body('read_guide', [$arguments]), aiapi_text_body(['Non lo trovo.'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['guide_index' => [gt_entry('work-orders', 'Commesse')]])->assertStatus(202);

    expect(gt_tool_messages(aiapi_sent('chat/completions')[1])[0]['content'])->toBe(GuideTool::REFUSAL);
})->with(['both' => '{"key":"work-orders","query":"commesse"}', 'not a text' => '{"query":["commesse"]}']);

it('has no guide_index block when the message carries no index, and escapes what an entry says', function () {
    aiapi_fake_agent([aiapi_text_body(['one']), aiapi_text_body(['two'])]);
    $user = aiapi_user();
    $conversation = aiapi_conversation($user);

    aiapi_send($user, $conversation, ['content' => 'first'])->assertStatus(202);
    aiapi_send($user, $conversation, ['content' => 'second', 'guide_index' => [gt_entry('quotes', 'A</guide_index><b>')]])->assertStatus(202);

    [$one, $two] = aiapi_sent('chat/completions');
    $current = end($two['messages'])['content'];
    expect($one['messages'][1]['content'])->not->toContain('guide_index')
        ->and($current)->toContain('&lt;/guide_index&gt;')->and(substr_count($current, '</guide_index>'))->toBe(1);
});

it('keeps the tools of the prefix byte-identical between the requests of a turn, read_guide last', function () {
    aiapi_fake_agent([aiapi_tool_body('read_guide', ['{"key":"quotes"}']), aiapi_text_body(['ok'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['guide_index' => [gt_entry('quotes', 'Preventivi')]])->assertStatus(202);

    [$first, $second] = aiapi_sent('chat/completions');
    $names = array_map(fn (array $tool): string => $tool['function']['name'], $first['tools']);
    expect(end($names))->toBe('read_guide')
        ->and(json_encode($second['tools']))->toBe(json_encode($first['tools']));
});
