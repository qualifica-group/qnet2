<?php

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Agent\AgentTurnLimitException;
use App\Services\AiAssistant\Fallback\FallbackChain;
use App\Services\AiAssistant\Fallback\FallbackLink;
use App\Services\AiAssistant\Fallback\FallbackOutcome;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

// Spec 0456 (chain of fallbacks), ADR 0031 rules 1 and 3: only an outage moves to the next model.

/** A client that answers or fails as told, and remembers the requests it got. */
function scriptedClient(ModelFailureKind|string $result, ?Closure $onCall = null, bool $brokenStream = false): AiModelClient
{
    return new class($result, $onCall, $brokenStream) implements AiModelClient
    {
        /** @var list<ModelRequest> */
        public array $requests = [];

        public function __construct(private ModelFailureKind|string $result, private ?Closure $onCall, private bool $brokenStream) {}

        public function service(): AiService
        {
            return AiService::OpenRouter;
        }

        public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
        {
            $this->requests[] = $request;
            if ($this->onCall) {
                ($this->onCall)();
            }
            if ($this->result instanceof ModelFailureKind) {
                throw new ModelCallException($this->result, brokenStream: $this->brokenStream);
            }

            return new ModelResponse($this->result, [], 'stop', new NormalizedTokenUsage, model: $request->modelId);
        }
    };
}

function chainRequest(): ModelRequest
{
    return new ModelRequest('main/model', 'system', [], [], 1000, 120, 10, reasoningEffort: 'high', preferredProviders: ['acme']);
}

/** @param  list<array{0: string, 1: AiModelClient, 2?: ?string, 3?: ?string}>  $links  model, client, level, provider */
function chainOf(array $links, float $deadlineAt = 1000.0, ?Closure $clock = null): FallbackChain
{
    return new FallbackChain(
        array_map(fn (array $link) => new FallbackLink($link[0], $link[1], $link[2] ?? null, $link[3] ?? []), $links),
        $deadlineAt,
        $clock ?? fn () => 0.0,
    );
}

it('answers with the main model and records one attempt', function () {
    $main = scriptedClient('hello');
    $chain = chainOf([['main/model', $main], ['res/one', scriptedClient('never')]]);

    $response = $chain->complete(chainRequest());

    expect($response->text)->toBe('hello')
        ->and($chain->attempts())->toHaveCount(1)
        ->and($chain->attempts()[0]->modelId)->toBe('main/model')
        ->and($chain->attempts()[0]->outcome)->toBe(FallbackOutcome::Answered);
});

it('moves to the next reserve on an outage and records every attempt', function () {
    $chain = chainOf([
        ['main/model', scriptedClient(ModelFailureKind::Outage)],
        ['res/one', scriptedClient(ModelFailureKind::Outage)],
        ['res/two', scriptedClient('from two')],
    ]);

    $response = $chain->complete(chainRequest());

    expect($response->text)->toBe('from two')
        ->and(array_map(fn ($a) => [$a->modelId, $a->outcome], $chain->attempts()))->toBe([
            ['main/model', FallbackOutcome::Outage],
            ['res/one', FallbackOutcome::Outage],
            ['res/two', FallbackOutcome::Answered],
        ]);
});

it('sends a reserve with no choices no level and the fastest provider', function () {
    $main = scriptedClient(ModelFailureKind::Outage);
    $reserve = scriptedClient('ok');

    chainOf([['main/model', $main], ['res/one', $reserve]])->complete(chainRequest());

    expect($main->requests[0]->modelId)->toBe('main/model')
        ->and($main->requests[0]->reasoningEffort)->toBe('high')
        ->and($main->requests[0]->preferredProviders)->toBe(['acme'])
        ->and($reserve->requests[0]->modelId)->toBe('res/one')
        ->and($reserve->requests[0]->reasoningEffort)->toBeNull()
        ->and($reserve->requests[0]->preferredProviders)->toBe([])
        ->and($reserve->requests[0]->timeoutSeconds)->toBe(120)
        ->and($reserve->requests[0]->connectTimeoutSeconds)->toBe(10);
});

it('sends every position its own level and provider', function () {
    $main = scriptedClient(ModelFailureKind::Outage);
    $one = scriptedClient(ModelFailureKind::Outage);
    $two = scriptedClient('ok');

    chainOf([['main/model', $main], ['res/one', $one, 'low', ['beta']], ['res/two', $two, 'medium', []]])->complete(chainRequest());

    expect([$main->requests[0]->reasoningEffort, $main->requests[0]->preferredProviders])->toBe(['high', ['acme']])
        ->and([$one->requests[0]->reasoningEffort, $one->requests[0]->preferredProviders])->toBe(['low', ['beta']])
        ->and([$two->requests[0]->reasoningEffort, $two->requests[0]->preferredProviders])->toBe(['medium', []]);
});

it('keeps the common routing rules and the limits on every position', function () {
    $reserve = scriptedClient('ok');
    $request = new ModelRequest('main/model', 'system', [], [], 1000, 120, 10, routing: ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true], sessionId: 'conv-1');

    chainOf([['main/model', scriptedClient(ModelFailureKind::Outage)], ['res/one', $reserve, 'low', ['beta']]])->complete($request);

    expect($reserve->requests[0]->routing)->toBe(['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true])
        ->and($reserve->requests[0]->sessionId)->toBe('conv-1')
        ->and($reserve->requests[0]->maxOutputTokens)->toBe(1000);
});

it('does not move on for a rejected key or a bad request, whatever the level of the next position', function () {
    $reserve = scriptedClient('never');

    expect(fn () => chainOf([['main/model', scriptedClient(ModelFailureKind::BadRequest)], ['res/one', $reserve, 'low', ['beta']]])->complete(chainRequest()))
        ->toThrow(ModelCallException::class)
        ->and($reserve->requests)->toBe([]);
});

it('stops on a rejected key with a fixed text and tries no reserve', function () {
    $reserve = scriptedClient('never');
    $chain = chainOf([['main/model', scriptedClient(ModelFailureKind::KeyRejected)], ['res/one', $reserve]]);

    try {
        $chain->complete(chainRequest());
        $this->fail('expected an exception');
    } catch (ModelCallException $e) {
        expect($e->kind)->toBe(ModelFailureKind::KeyRejected)
            ->and($e->getMessage())->toBe(__('ai_fallback.key_rejected'));
    }

    expect($reserve->requests)->toBe([])
        ->and($chain->attempts()[0]->outcome)->toBe(FallbackOutcome::KeyRejected);
});

it('stops on a bad request and tries no reserve', function () {
    $reserve = scriptedClient('never');
    $chain = chainOf([['main/model', scriptedClient(ModelFailureKind::BadRequest)], ['res/one', $reserve]]);

    expect(fn () => $chain->complete(chainRequest()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === ModelFailureKind::BadRequest);
    expect($reserve->requests)->toBe([])
        ->and($chain->attempts()[0]->outcome)->toBe(FallbackOutcome::BadRequest);
});

it('fails with a fixed outage text when every model is down', function () {
    $chain = chainOf([
        ['main/model', scriptedClient(ModelFailureKind::Outage)],
        ['res/one', scriptedClient(ModelFailureKind::Outage)],
    ]);

    try {
        $chain->complete(chainRequest());
        $this->fail('expected an exception');
    } catch (ModelCallException $e) {
        expect($e->kind)->toBe(ModelFailureKind::Outage)->and($e->getMessage())->toBe(__('ai_fallback.all_failed'));
    }
    expect($chain->attempts())->toHaveCount(2);
});

it('keeps the broken stream of an earlier attempt when a later one fails otherwise', function () {
    $chain = chainOf([
        ['main/model', scriptedClient(ModelFailureKind::Outage, null, true)],
        ['res/one', scriptedClient(ModelFailureKind::Outage)],
    ]);

    try {
        $chain->complete(chainRequest());
        $this->fail('expected an exception');
    } catch (ModelCallException $e) {
        expect($e->brokenStream)->toBeTrue();
    }
});

it('carries the broken stream into the exception of the turn time', function () {
    $now = 0.0;
    $chain = chainOf([
        ['main/model', scriptedClient(ModelFailureKind::Outage, function () use (&$now) {
            $now = 10.0;
        }, true)],
        ['res/one', scriptedClient('never')],
    ], 5.0, function () use (&$now) {
        return $now;
    });

    try {
        $chain->complete(chainRequest());
        $this->fail('expected an exception');
    } catch (ModelCallException $e) {
        expect($e->brokenStream)->toBeTrue();
    }
});

it('does not try the next model once the turn time is over', function () {
    $now = 0.0;
    $reserve = scriptedClient('never');
    $main = scriptedClient(ModelFailureKind::Outage, function () use (&$now) {
        $now = 50.0;
    });
    $chain = chainOf([['main/model', $main], ['res/one', $reserve]], deadlineAt: 40.0, clock: function () use (&$now) {
        return $now;
    });

    try {
        $chain->complete(chainRequest());
        $this->fail('expected an exception');
    } catch (ModelCallException $e) {
        expect($e->getMessage())->toBe(__('ai_fallback.time_up'));
    }

    expect($reserve->requests)->toBe([])->and($chain->attempts())->toHaveCount(1);
});

it('records the duration of each attempt in milliseconds', function () {
    $now = 10.0;
    $main = scriptedClient(ModelFailureKind::Outage, function () use (&$now) {
        $now += 1.5;
    });
    $reserve = scriptedClient('ok', function () use (&$now) {
        $now += 0.25;
    });
    $chain = chainOf([['main/model', $main], ['res/one', $reserve]], clock: function () use (&$now) {
        return $now;
    });

    $chain->complete(chainRequest());

    expect(array_map(fn ($a) => $a->durationMs, $chain->attempts()))->toBe([1500, 250]);
});

it('starts the next call of the turn from the model that answered', function () {
    $main = scriptedClient(ModelFailureKind::Outage);
    $reserve = scriptedClient('ok');
    $chain = chainOf([['main/model', $main], ['res/one', $reserve]]);

    $chain->complete(chainRequest());
    $chain->complete(chainRequest());

    expect($main->requests)->toHaveCount(1)->and($reserve->requests)->toHaveCount(2);
});

it('reports the service of the main client', function () {
    expect(chainOf([['main/model', scriptedClient('x')]])->service())->toBe(AiService::OpenRouter);
});

// Giudice giro 2, A3-4: a broken stream already recovered by a reserve does not label the next exhaustion.
it('does not carry the broken stream of a recovered call into the next call', function () {
    $calls = 0;
    $reserve = new class(function () use (&$calls) {
        return ++$calls === 1;
    }) implements AiModelClient
    {
        public function __construct(private Closure $answers) {}

        public function service(): AiService
        {
            return AiService::OpenRouter;
        }

        public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
        {
            if (($this->answers)()) {
                return new ModelResponse('ok', [], 'stop', new NormalizedTokenUsage);
            }
            throw new ModelCallException(ModelFailureKind::Outage);
        }
    };
    $chain = chainOf([['main/model', scriptedClient(ModelFailureKind::Outage, null, true)], ['res/one', $reserve]]);
    $chain->complete(chainRequest());

    try {
        $chain->complete(chainRequest());
        $this->fail('expected an exception');
    } catch (ModelCallException $e) {
        expect($e->brokenStream)->toBeFalse();
    }
});

// Giudice giro 2, A1-5: a call charged and then stopped by a monthly cap is still an attempt of the register.
it('records the attempt of a call that ends with a monthly cap', function () {
    $limit = new class implements AiModelClient
    {
        public function service(): AiService
        {
            return AiService::OpenRouter;
        }

        public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
        {
            throw new AgentTurnLimitException(AiTurnErrorCode::LimitTotal, callMade: true);
        }
    };
    $chain = chainOf([['main/model', $limit], ['res/one', scriptedClient('never')]]);

    expect(fn () => $chain->complete(chainRequest()))->toThrow(AgentTurnLimitException::class)
        ->and($chain->attempts())->toHaveCount(1)
        ->and($chain->attempts()[0]->outcome)->toBe(FallbackOutcome::Answered);
});

it('registers no attempt for a monthly cap that stops the call before it is made', function () {
    $limit = new class implements AiModelClient
    {
        public function service(): AiService
        {
            return AiService::OpenRouter;
        }

        public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
        {
            throw new AgentTurnLimitException(AiTurnErrorCode::LimitTotal);
        }
    };
    $chain = chainOf([['main/model', $limit]]);

    expect(fn () => $chain->complete(chainRequest()))->toThrow(AgentTurnLimitException::class)
        ->and($chain->attempts())->toBe([]);
});
