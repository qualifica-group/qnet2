<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\AgentTurnLimitException;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use Closure;

/**
 * Runs the model call down the chain (ADR 0031, rules 1 and 3): the main model first, then each reserve.
 * Only an outage moves to the next model; a rejected key or a bad request ends the call, and so does the
 * end of the turn time. One instance serves one turn: it keeps the register of attempts and starts each
 * call from the model that answered the last one. `$deadlineAt` and the clock are in seconds.
 */
final class FallbackChain implements AiModelClient
{
    /** @var list<FallbackAttempt> */
    private array $attempts = [];

    private int $start = 0;

    private bool $brokenStream = false;

    private readonly Closure $clock;

    /**
     * @param  list<FallbackLink>  $links  main model first
     */
    public function __construct(private readonly array $links, private readonly float $deadlineAt, ?Closure $clock = null)
    {
        $this->clock = $clock ?? fn (): float => microtime(true);
    }

    public function service(): AiService
    {
        return $this->links[0]->client->service();
    }

    /**
     * @return list<FallbackAttempt>
     */
    public function attempts(): array
    {
        return $this->attempts;
    }

    public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
    {
        // The broken stream of an earlier call, already answered by a reserve, does not label this one
        $this->brokenStream = false;

        foreach (array_slice($this->links, $this->start, null, true) as $index => $link) {
            // Step 1: the end of the turn time stops the chain before any new attempt
            if (($this->clock)() >= $this->deadlineAt) {
                throw new ModelCallException(ModelFailureKind::Outage, __('ai_fallback.time_up'), brokenStream: $this->brokenStream);
            }

            // Step 2: call the model; an outage falls through to the next link
            $response = $this->attempt($link, $index === 0 ? $request : $this->forReserve($request, $link), $onText);
            if ($response !== null) {
                $this->start = $index;

                return $response;
            }
        }

        throw new ModelCallException(ModelFailureKind::Outage, __('ai_fallback.all_failed'), brokenStream: $this->brokenStream);
    }

    private function attempt(FallbackLink $link, ModelRequest $request, ?callable $onText): ?ModelResponse
    {
        $startedAt = ($this->clock)();
        try {
            $response = $link->client->complete($request, $onText);
        } catch (ModelCallException $e) {
            $this->record($link, FallbackOutcome::fromFailure($e->kind), $startedAt);
            if ($e->kind->movesToNextModel()) {
                $this->brokenStream = $this->brokenStream || $e->brokenStream;

                return null;
            }

            throw $e->kind === ModelFailureKind::KeyRejected
                ? new ModelCallException($e->kind, __('ai_fallback.key_rejected'))
                : $e;
        } catch (AgentTurnLimitException $e) {
            // A monthly cap that stops the turn after the cost of a call made: the attempt is registered
            if ($e->callMade) {
                $this->record($link, FallbackOutcome::Answered, $startedAt);
            }

            throw $e;
        }
        $this->record($link, FallbackOutcome::Answered, $startedAt);

        return $response;
    }

    private function record(FallbackLink $link, FallbackOutcome $outcome, float $startedAt): void
    {
        $this->attempts[] = new FallbackAttempt(
            $link->modelId,
            $outcome,
            (int) round((($this->clock)() - $startedAt) * 1000),
        );
    }

    /** A reserve answers with the level and the provider of its own position; the common routing rules stay. */
    private function forReserve(ModelRequest $request, FallbackLink $link): ModelRequest
    {
        return new ModelRequest(
            $link->modelId,
            $request->system,
            $request->messages,
            $request->tools,
            $request->maxOutputTokens,
            $request->timeoutSeconds,
            $request->connectTimeoutSeconds,
            $link->reasoningEffort,
            $link->preferredProviders,
            routing: $request->routing,
            sessionId: $request->sessionId,
        );
    }
}
