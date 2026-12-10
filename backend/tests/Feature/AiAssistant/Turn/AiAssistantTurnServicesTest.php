<?php

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Models\AiCostEntry;
use App\Models\AiCostReservation;
use App\Models\AiDirectModelPrice;
use App\Models\AiServiceCredential;
use App\Models\AiTurn;
use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Spec 0456, tickets 15 and 16: the turn runs on the service in force, its chain included, and the direct
// services are metered with the configured prices.

beforeEach(function () {
    Storage::fake('local');
    Cache::flush();
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
});

/** @param array<string, string|null> $prices */
function services_use(AiService $service, string $modelId, ?array $prices = ['input_usd_per_million' => '3', 'output_usd_per_million' => '15']): void
{
    app(AiAssistantSettingsService::class)->current()->update(['service' => $service->value, 'model_id' => $modelId]);
    AiServiceCredential::query()->updateOrCreate(['service' => $service->value], ['api_key' => 'sk-fake-'.$service->value.'-key-0000']);
    if ($prices !== null) {
        AiDirectModelPrice::query()->create(['service' => $service, 'model_id' => $modelId] + $prices);
    }
}

function services_run_turn(): AiTurn
{
    $user = aiapi_user();
    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    return AiTurn::query()->latest('id')->firstOrFail();
}

function services_anthropic_tool_round(): string
{
    return anthropic_stream(
        [[['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'search_operations', 'input' => []], [['type' => 'input_json_delta', 'partial_json' => '{"domain":"x"}']]]],
        'tool_use',
    );
}

it('runs the whole turn on Anthropic and costs each call with the configured prices', function () {
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    services_use(AiService::Anthropic, 'claude-opus-5-5');
    anthropic_fake([services_anthropic_tool_round(), anthropic_text_stream(['Ciao'])]);
    aiapi_fake_agent([], ['{"connettore":{"esito":"riuscita"},"dati":[]}']);

    $turn = services_run_turn();

    $second = json_decode(Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/v1/messages'))->last()[0]->body(), true);
    $lastMessage = end($second['messages']);
    expect($turn->status)->toBe(AiTurnStatus::Completed)
        ->and($turn->assistant_text)->toBe('Ciao')
        ->and($lastMessage['role'])->toBe('user')
        ->and($lastMessage['content'][0])->toMatchArray(['type' => 'tool_result', 'tool_use_id' => 'toolu_1'])
        // 25 input tokens at $3 and 15 output tokens at $15 per million, twice
        ->and(AiCostEntry::query()->pluck('cost_usd')->map(fn ($cost) => (float) $cost)->all())->toBe([0.0003, 0.0003])
        ->and(AiCostEntry::query()->pluck('model_id')->unique()->all())->toBe(['claude-opus-5-5'])
        ->and(AiCostReservation::query()->count())->toBe(0);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'chat/completions'));
});

it('runs the whole turn on OpenAI and costs it with the configured prices', function () {
    config()->set('ai-assistant.openai.base_url', 'https://openai.test/v1');
    services_use(AiService::OpenAi, 'gpt-6.1-terra', ['input_usd_per_million' => '2', 'output_usd_per_million' => '8']);
    Http::fake([
        'openai.test/v1/models' => Http::response(['data' => [['id' => 'gpt-6.1-terra', 'object' => 'model']]]),
        'openai.test/v1/responses' => Http::response(
            'event: response.output_text.delta'."\n".'data: '.json_encode(['type' => 'response.output_text.delta', 'item_id' => 'msg_1', 'output_index' => 0, 'delta' => 'Ciao'])."\n\n"
            .'event: response.completed'."\n".'data: '.json_encode(['type' => 'response.completed', 'response' => ['status' => 'completed', 'model' => 'gpt-6.1-terra', 'usage' => ['input_tokens' => 1000, 'output_tokens' => 200]]])."\n\n",
            200,
            ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    aiapi_fake_agent([]);

    $turn = services_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Completed)
        ->and($turn->assistant_text)->toBe('Ciao')
        // 1000 input tokens at $2 and 200 output tokens at $8 per million
        ->and((float) AiCostEntry::query()->sole()->cost_usd)->toBe(0.0036);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'chat/completions'));
});

it('prices a direct call with the model asked for, also when the answer names a dated id', function () {
    config()->set('ai-assistant.openai.base_url', 'https://openai.test/v1');
    services_use(AiService::OpenAi, 'gpt-6.1-terra', ['input_usd_per_million' => '2', 'output_usd_per_million' => '8']);
    Http::fake([
        'openai.test/v1/models' => Http::response(['data' => [['id' => 'gpt-6.1-terra', 'object' => 'model']]]),
        'openai.test/v1/responses' => Http::response(
            'event: response.output_text.delta'."\n".'data: '.json_encode(['type' => 'response.output_text.delta', 'item_id' => 'msg_1', 'output_index' => 0, 'delta' => 'Ciao'])."\n\n"
            .'event: response.completed'."\n".'data: '.json_encode(['type' => 'response.completed', 'response' => ['status' => 'completed', 'model' => 'gpt-6.1-terra-2026-12-01', 'usage' => ['input_tokens' => 1000, 'output_tokens' => 200]]])."\n\n",
            200,
            ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    aiapi_fake_agent([]);

    $turn = services_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Completed)
        ->and((float) AiCostEntry::query()->sole()->cost_usd)->toBe(0.0036)
        ->and(AiCostEntry::query()->sole()->model_id)->toBe('gpt-6.1-terra-2026-12-01');
});

it('stops with a fixed text and no call when the price of the model is not set', function () {
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    services_use(AiService::Anthropic, 'claude-opus-5-5', null);
    anthropic_fake([anthropic_text_stream()]);
    aiapi_fake_agent([]);

    $turn = services_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Failed)
        ->and($turn->error_code)->toBe(AiTurnErrorCode::ModelPriceMissing)
        ->and(AiCostEntry::query()->count())->toBe(0)
        ->and(AiCostReservation::query()->count())->toBe(0);
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/v1/messages'));
});

it('hands the state an adapter returned to the next call of the turn, also after the wait for a confirmation', function () {
    $state = ['anthropic' => ['thinking' => [['type' => 'thinking', 'thinking' => 'step', 'signature' => 'sig-1']]]];
    $adapter = new class(AiService::OpenRouter, [new ModelResponse('', [new ToolCallPart('call_1', 'prepare_write', '{"operation_id":"POST /api/time-entries","body":{}}')], 'tool_calls', new NormalizedTokenUsage(10, 5), providerState: $state), new ModelResponse('Done.', [], 'stop', new NormalizedTokenUsage(10, 5))]) implements AiModelClient
    {
        /** @var list<ModelRequest> */
        public array $requests = [];

        public function __construct(private AiService $service, private array $responses) {}

        public function service(): AiService
        {
            return $this->service;
        }

        public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
        {
            $this->requests[] = $request;

            return array_shift($this->responses);
        }
    };
    app()->instance(OpenRouterAgentClient::class, $adapter);
    aiapi_fake_agent([], [aiapi_preview_result(AIAPI_PREVIEW_ID)]);

    $user = aiapi_user();
    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);
    $turn = AiTurn::query()->latest('id')->firstOrFail();
    expect($turn->status)->toBe(AiTurnStatus::AwaitingConfirmation)->and($adapter->requests)->toHaveCount(1);

    aiapi_decide($turn, 'confirm')->assertStatus(202);

    $assistant = collect($adapter->requests[1]->messages)->first(fn ($message) => $message->providerState !== []);
    expect($turn->fresh()->status)->toBe(AiTurnStatus::Completed)
        ->and($adapter->requests)->toHaveCount(2)
        ->and($assistant->providerState)->toBe($state);
});
