<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiTurn;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Preview\AiTurnSuspension;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The loop of one agent turn (spec 0433, D-8, D-15, D-18): claim the turn, open the link of the
 * person, then alternate model rounds and connector tool calls until the model answers in text
 * or a cap stops it. Everything the browser shows is written on the turn row as it happens.
 * It never throws: every failure closes the turn with a fixed error code, and the person's
 * message is never touched (D-16).
 *
 * A turn that waited for a write and can not go on after the answer still tells the person what
 * became of the write (D-18): the outcome is a fixed message, and the saved state of the wait is
 * spent only when the turn closes.
 */
final class AiTurnRunner
{
    private const float TEXT_FLUSH_SECONDS = 0.3;

    public function __construct(
        private readonly AiTurnLink $link,
        private readonly TurnModelCall $model,
        private readonly AgentTurnMemory $memory,
        private readonly AiAssistantSettingsService $settings,
        private readonly AiTurnSuspension $suspension,
        private readonly AiTurnToolRunner $tools,
        private readonly AiTurnProgress $progress,
        private readonly AiTurnCloser $closer,
    ) {}

    public function run(int $turnId): void
    {
        // Step 1: claim the turn; a duplicate job finds it already taken and does nothing (D-18)
        $claimed = AiTurn::query()->whereKey($turnId)->where('status', AiTurnStatus::Queued)
            ->update(['status' => AiTurnStatus::Running, 'started_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $run = new AgentRun(AiTurn::query()->with(['conversation.user', 'userMessage'])->findOrFail($turnId));

        try {
            $this->execute($run);
        } catch (Throwable $exception) {
            [$status, $code] = $this->closer->failureOf($exception);

            if ($code === AiTurnErrorCode::Internal) {
                Log::error('AI agent turn crashed', ['exception' => $exception::class, 'turn_id' => $turnId]);
            }

            $limit = $exception instanceof AgentTurnLimitException ? $exception : null;

            $this->closer->close($run, $status, $code, $limit?->resetsAt, $limit?->functionName);
        }
    }

    /**
     * Closes a turn the queue gave up on (job crash, timeout): same close as a failure of the loop.
     */
    public function fail(int $turnId, AiTurnErrorCode $code): void
    {
        $this->closer->fail($turnId, $code);
    }

    private function execute(AgentRun $run): void
    {
        // Step 2: what the turn saved before it waited, so its counters and steps survive any failure below
        $resumed = $this->suspension->resume($run);

        // Step 3: a switched-off assistant makes no call, even to a turn that was waiting; the rest of the
        // settings are the snapshot taken when the turn began, kept through the wait
        if (! $this->settings->effective()->enabled) {
            throw new AgentTurnLimitException(AiTurnErrorCode::SwitchedOff);
        }

        $settings = $resumed?->settings ?? $this->settings->forTurn();

        // Step 4: the credential of the person's link, the tools and the first messages
        $credential = $this->link->credential($run->turn);
        $tools = $this->tools->definitions($credential, $settings);
        $prompt = $resumed === null ? $this->memory->messages($run, $settings, $tools) : new TurnPrompt($resumed->system, $resumed->messages, $tools);

        // Step 5: model rounds until a text answer
        $this->converse($run, $settings, $credential, $prompt);
    }

    private function converse(AgentRun $run, AiEffectiveSettings $settings, string $credential, TurnPrompt $prompt): void
    {
        while (true) {
            $this->assertCanCallModel($run, $settings);

            $result = $this->modelRound($run, $settings, $prompt);

            if ($run->aborted) {
                return;
            }

            if ($result->toolCalls === []) {
                $this->closer->complete($run, $settings, $result);

                return;
            }

            // Step 6: tool calls; the assistant message goes back with its reasoning blocks unchanged
            $prompt = $prompt->withMessages([...$prompt->messages, $this->assistantMessage($result)]);
            $prompt = $this->runToolCalls($run, $settings, $credential, $result->toolCalls, $prompt);

            if ($prompt === null) {
                return;
            }
        }
    }

    /**
     * Runs the calls of one round in order and adds each result to the messages.
     *
     * @param  list<ToolCallPart>  $calls
     * @return TurnPrompt|null the prompt with the results added; null when the turn must stop: it waits for a confirmation or was closed elsewhere
     */
    private function runToolCalls(AgentRun $run, AiEffectiveSettings $settings, string $credential, array $calls, TurnPrompt $prompt): ?TurnPrompt
    {
        foreach ($calls as $position => $call) {
            $this->assertCanCallTool($run, $settings);
            $run->toolCalls++;

            $result = $this->tools->run($run, $settings, $credential, $call, $prompt, array_map(fn (ToolCallPart $later): string => $later->id, array_slice($calls, $position + 1)));

            if ($result === null) {
                return null;
            }

            $prompt = $prompt->withMessages(NeutralHistory::withResult($prompt->messages, $result));
        }

        return $run->aborted ? null : $prompt;
    }

    private function modelRound(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt): ModelResponse
    {
        $run->modelCalls++;
        $run->text = '';

        try {
            $result = $this->model->call($run, $settings, $prompt, fn (string $fragment) => $this->streamText($run, $fragment));
        } catch (AgentTurnLimitException $exception) {
            $this->keepAnswerOfLimitStop($run, $exception);

            throw $exception;
        }

        $run->model = $result->model ?? $run->model;

        // The preamble of a tool round is not the answer: the text shown restarts empty.
        if ($result->toolCalls !== []) {
            $run->text = '';
            $this->progress->save($run, ['assistant_text' => '']);
        }

        return $result;
    }

    /**
     * A limit that passes after the call still pays for its answer: a text without tool calls is kept as the
     * answer of the turn; with tool calls the text is a preamble, and no tool runs (spec 0458).
     */
    private function keepAnswerOfLimitStop(AgentRun $run, AgentTurnLimitException $exception): void
    {
        $response = $exception->response;

        if ($response === null) {
            return;
        }

        $run->model = $response->model ?? $run->model;
        $text = trim($response->text);

        if ($response->toolCalls === [] && $text !== '') {
            $run->limitAnswer = $text;
        } else {
            $run->text = '';
        }
    }

    private function streamText(AgentRun $run, string $fragment): void
    {
        $run->text .= $fragment;

        if (microtime(true) - $run->lastFlushAt >= self::TEXT_FLUSH_SECONDS) {
            $run->lastFlushAt = microtime(true);
            $this->saveProgress($run);
        }
    }

    /**
     * The text shown while streaming is a courtesy: a failed save must not reach the adapter, which would
     * read it as a failure of the model and move to the next one.
     */
    private function saveProgress(AgentRun $run): void
    {
        try {
            $this->progress->save($run, ['assistant_text' => $run->text]);
        } catch (Throwable $exception) {
            Log::warning('AI turn could not save the streamed text', ['exception' => $exception::class]);
        }
    }

    /** `max_model_calls` counts the rounds of the turn, not the attempts down the chain: the money of a round is held by the reservation of each attempt. */
    private function assertCanCallModel(AgentRun $run, AiEffectiveSettings $settings): void
    {
        $this->assertWithinTime($run, $settings);

        if ($run->modelCalls >= (int) $settings->operatingParameters->get('agent.max_model_calls')) {
            throw new AgentTurnLimitException(AiTurnErrorCode::TooManySteps);
        }
    }

    private function assertCanCallTool(AgentRun $run, AiEffectiveSettings $settings): void
    {
        $this->assertWithinTime($run, $settings);

        if ($run->toolCalls >= (int) $settings->operatingParameters->get('agent.max_tool_calls')) {
            throw new AgentTurnLimitException(AiTurnErrorCode::TooManySteps);
        }
    }

    private function assertWithinTime(AgentRun $run, AiEffectiveSettings $settings): void
    {
        if ($run->elapsedSeconds() > (int) $settings->operatingParameters->get('agent.max_turn_seconds')) {
            throw new AgentTurnLimitException(AiTurnErrorCode::TurnTimeout);
        }
    }

    /**
     * The assistant message that goes back with its tool calls, and the reasoning the service wants unchanged.
     */
    private function assistantMessage(ModelResponse $result): NeutralMessage
    {
        return new NeutralMessage(
            NeutralRole::Assistant,
            [...($result->text === '' ? [] : [new TextPart($result->text)]), ...$result->toolCalls],
            $result->providerState,
        );
    }
}
