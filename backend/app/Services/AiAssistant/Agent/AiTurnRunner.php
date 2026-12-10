<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiMessageRole;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Enums\AiTurnStepState;
use App\Models\AiTurn;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Guides\GuideTool;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolResultPart;
use App\Services\AiAssistant\Preview\AiPreviewResults;
use App\Services\AiAssistant\Preview\AiTurnSuspension;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\McpLinks\AssistantClientNotConfiguredException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use stdClass;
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

    private const string INVALID_ARGUMENTS_RESULT = '{"connettore":{"esito":"fallita","codice":"parametri_non_validi"},"dati":null}';

    public function __construct(
        private readonly AiTurnLink $link,
        private readonly ConnectorClient $connector,
        private readonly TurnModelCall $model,
        private readonly AgentTurnMemory $memory,
        private readonly AiAssistantSettingsService $settings,
        private readonly AiTurnSuspension $suspension,
        private readonly GuideTool $guide,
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
            [$status, $code] = $this->failureOf($exception);

            if ($code === AiTurnErrorCode::Internal) {
                Log::error('AI agent turn crashed', ['exception' => $exception::class, 'turn_id' => $turnId]);
            }

            $this->close($run, $status, $code);
        }
    }

    /**
     * Closes a turn the queue gave up on (job crash, timeout): same close as a failure of the loop.
     */
    public function fail(int $turnId, AiTurnErrorCode $code): void
    {
        $turn = AiTurn::query()->with('conversation')->find($turnId);

        if ($turn === null) {
            return;
        }

        $note = $this->suspension->unreportedOutcome($turn);

        DB::transaction(function () use ($turn, $code, $note): void {
            $closed = AiTurn::query()->whereKey($turn->id)->whereIn('status', AiTurnStatus::activeValues())->update([
                'status' => AiTurnStatus::Failed,
                'error_code' => $code,
                'resume_state' => null,
                'finished_at' => now(),
            ] + ($note === null ? [] : ['assistant_text' => $note]));

            if ($closed === 1 && $note !== null) {
                $this->saveAnswer($turn, $note, null);
            }
        });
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
        $tools = [...$this->connector->tools($credential, $settings->writePolicy, $settings->operatingParameters), $this->guide->definition()];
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
                $this->complete($run, $settings, $result);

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

            $result = match (true) {
                $call->name === AssistantTools::PREPARE_WRITE => $this->prepareWrite($run, $settings, $credential, $call, $prompt, array_map(fn (ToolCallPart $later): string => $later->id, array_slice($calls, $position + 1))),
                AssistantTools::isLocal($call->name) => $this->readGuide($run, $call),
                default => $this->runTool($run, $settings, $credential, $call),
            };

            if ($result === null) {
                return null;
            }

            $prompt = $prompt->withMessages(NeutralHistory::withResult($prompt->messages, $result));
        }

        return $run->aborted ? null : $prompt;
    }

    /**
     * `prepare_write` under the lock of the link: check, call and wait are one step, so two writes of the
     * same link can not both pass the check before either has saved its wait (D-3). A valid preview saves
     * the turn and waits for the button, nothing stays running (D-17).
     *
     * @param  TurnPrompt  $prompt  the history up to the call, its result excluded
     * @param  list<string>  $laterCallIds  later calls of the same round, left out
     * @return ToolResultPart|null the result for the model, or null when the turn is now waiting (or was closed elsewhere)
     */
    private function prepareWrite(AgentRun $run, AiEffectiveSettings $settings, string $credential, ToolCallPart $call, TurnPrompt $prompt, array $laterCallIds): ?ToolResultPart
    {
        $lock = $this->suspension->linkLock($run->turn, $settings->operatingParameters);

        if (! $lock->get()) {
            return new ToolResultPart($call->id, AiPreviewResults::busy($run->turn->locale), isError: true);
        }

        try {
            if ($this->suspension->anotherPreviewIsOpen($run->turn)) {
                return new ToolResultPart($call->id, AiPreviewResults::busy($run->turn->locale), isError: true);
            }

            $issuedAt = CarbonImmutable::now();
            $result = $this->runTool($run, $settings, $credential, $call);
            $preview = $this->suspension->previewFrom($call->name, $result->content, $issuedAt, $settings->operatingParameters);

            if ($preview === null) {
                return $result;
            }

            $this->suspension->suspend($run, $settings, $prompt, $preview, $call->id, $laterCallIds);

            return null;
        } finally {
            $lock->release();
        }
    }

    /**
     * What ends a turn that threw, as the status and the fixed code it closes with.
     *
     * @return array{0: AiTurnStatus, 1: AiTurnErrorCode}
     */
    private function failureOf(Throwable $exception): array
    {
        return match (true) {
            $exception instanceof AgentModelException, $exception instanceof AgentTurnLimitException => [
                in_array($exception->errorCode, [AiTurnErrorCode::LimitPerson, AiTurnErrorCode::LimitTotal], true) ? AiTurnStatus::LimitReached : AiTurnStatus::Failed,
                $exception->errorCode,
            ],
            AiTurnLink::isLost($exception) => [AiTurnStatus::Cancelled, AiTurnErrorCode::LinkLost],
            $exception instanceof ConnectorUnavailableException, $exception instanceof AssistantClientNotConfiguredException => [AiTurnStatus::Failed, AiTurnErrorCode::ConnectorUnavailable],
            default => [AiTurnStatus::Failed, AiTurnErrorCode::Internal],
        };
    }

    private function modelRound(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt): ModelResponse
    {
        $run->modelCalls++;
        $run->text = '';

        $result = $this->model->call($run, $settings, $prompt, fn (string $fragment) => $this->streamText($run, $fragment));

        $run->model = $result->model ?? $run->model;

        // The preamble of a tool round is not the answer: the text shown restarts empty.
        if ($result->toolCalls !== []) {
            $run->text = '';
            $this->save($run, ['assistant_text' => '']);
        }

        return $result;
    }

    private function streamText(AgentRun $run, string $fragment): void
    {
        $run->text .= $fragment;

        if (microtime(true) - $run->lastFlushAt >= self::TEXT_FLUSH_SECONDS) {
            $run->lastFlushAt = microtime(true);
            $this->save($run, ['assistant_text' => $run->text]);
        }
    }

    private function runTool(AgentRun $run, AiEffectiveSettings $settings, string $credential, ToolCallPart $call): ToolResultPart
    {
        // Closed list: anything else never reaches the connector and leaves no step.
        if (! AssistantTools::isAllowed($call->name)) {
            Log::warning('AI agent discarded a tool call that is not allowed');

            return new ToolResultPart($call->id, ConnectorClient::REJECTED_RESULT, isError: true);
        }

        $arguments = $this->decodeArguments($call->arguments);

        if ($arguments === null) {
            return new ToolResultPart($call->id, self::INVALID_ARGUMENTS_RESULT, isError: true);
        }

        $index = $this->openStep($run, $call->name, AssistantTools::operation($arguments));

        try {
            $result = $this->connector->call($credential, $settings->writePolicy, $call->name, $arguments, $settings->operatingParameters);
        } catch (ConnectorUnavailableException|ConnectorLinkRejectedException $exception) {
            $this->closeStep($run, $index, AiTurnStepState::Failed);

            throw $exception;
        }

        $this->closeStep($run, $index, $result['is_error'] ? AiTurnStepState::Failed : AiTurnStepState::Done);

        return new ToolResultPart($call->id, $result['text'], $result['is_error']);
    }

    /**
     * `read_guide`: a local, read-only tool. The turn answers it from the guide bundle for a key of the
     * index the message carried; the connector is never called and no data is read. Like any step it stays on the turn.
     */
    private function readGuide(AgentRun $run, ToolCallPart $call): ToolResultPart
    {
        $arguments = $this->decodeArguments($call->arguments) ?? new stdClass;
        $step = $this->openStep($run, $call->name, AssistantTools::operation($arguments));

        $key = $arguments->key ?? null;
        $index = array_map(GuideIndexEntry::fromArray(...), $run->turn->guide_index ?? []);
        $text = is_string($key) ? $this->guide->run($key, $index, $run->turn->locale) : GuideTool::REFUSAL;
        $refused = $text === GuideTool::REFUSAL;

        $this->closeStep($run, $step, $refused ? AiTurnStepState::Failed : AiTurnStepState::Done);

        return new ToolResultPart($call->id, $text, $refused);
    }

    /**
     * Decoded as objects so an empty `{}` of the model stays an object when sent on; null when it is not one.
     */
    private function decodeArguments(string $json): ?stdClass
    {
        $arguments = $json === '' ? new stdClass : json_decode($json);

        if (is_array($arguments) && $arguments === []) {
            $arguments = new stdClass;
        }

        return $arguments instanceof stdClass ? $arguments : null;
    }

    private function complete(AgentRun $run, AiEffectiveSettings $settings, ModelResponse $result): void
    {
        $text = trim($result->text);

        if ($text === '') {
            throw new AgentModelException(AiTurnErrorCode::StreamError);
        }

        $turn = $run->turn;

        // One transaction: the turn leaves `running` only together with its stored answer, and the
        // saved state of the wait is spent with it.
        DB::transaction(function () use ($run, $settings, $turn, $text): void {
            $closed = AiTurn::query()->whereKey($turn->id)->where('status', AiTurnStatus::Running)->update([
                'status' => AiTurnStatus::Completed,
                'assistant_text' => $text,
                'usage' => json_encode($run->usageForStorage()),
                'resume_state' => null,
                'finished_at' => now(),
            ]);

            // Cancelled while the model was answering: nothing to keep.
            if ($closed === 1) {
                $this->saveAnswer($turn, $text, $run->model ?? $settings->modelId, $run->inputTokens, $run->outputTokens);
            }
        });
    }

    /**
     * Stores the answer of the turn as a message of the conversation and links the turn to it.
     */
    private function saveAnswer(AiTurn $turn, string $text, ?string $model, ?int $inputTokens = null, ?int $outputTokens = null): void
    {
        $message = $turn->conversation->messages()->create([
            'role' => AiMessageRole::Assistant,
            'content' => $text,
            'model' => $model,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
        ]);

        AiTurn::query()->whereKey($turn->id)->update(['assistant_message_id' => $message->id]);
        $turn->conversation->update(['last_message_at' => now()]);
    }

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

    private function openStep(AgentRun $run, string $tool, ?string $operation): int
    {
        $index = count($run->steps);
        $run->steps[] = [
            'index' => $index,
            'tool' => $tool,
            'label' => AssistantTools::label($tool, $run->turn->locale),
            'state' => AiTurnStepState::Running->value,
            'operation' => $operation,
        ];
        $this->save($run, ['steps' => $run->steps]);

        return $index;
    }

    private function closeStep(AgentRun $run, int $index, AiTurnStepState $state): void
    {
        $run->steps[$index]['state'] = $state->value;
        $this->save($run, ['steps' => $run->steps]);
    }

    /**
     * Closes the turn with a status and a fixed code; when the turn had a write outcome nobody has
     * been told yet, the person gets it as the fixed message of the assistant (D-18).
     */
    private function close(AgentRun $run, AiTurnStatus $status, AiTurnErrorCode $code): void
    {
        foreach ($run->steps as $index => $step) {
            if ($step['state'] === AiTurnStepState::Running->value) {
                $run->steps[$index]['state'] = AiTurnStepState::Failed->value;
            }
        }

        $note = $this->suspension->unreportedOutcome($run->turn);

        DB::transaction(function () use ($run, $status, $code, $note): void {
            $closed = AiTurn::query()->whereKey($run->turn->id)->whereIn('status', AiTurnStatus::activeValues())->update([
                'status' => $status,
                'error_code' => $code,
                'assistant_text' => $note ?? ($run->text === '' ? null : $run->text),
                'steps' => json_encode($run->steps),
                'usage' => json_encode($run->usageForStorage()),
                'resume_state' => null,
                'finished_at' => now(),
            ]);

            if ($closed === 1 && $note !== null) {
                $this->saveAnswer($run->turn, $note, $run->model, $run->inputTokens, $run->outputTokens);
            }
        });
    }

    /**
     * Saves while the turn is still running; a turn closed elsewhere (conversation deleted,
     * link fallen) stops the run at the next check.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function save(AgentRun $run, array $attributes): void
    {
        $attributes = array_map(static fn (mixed $value): mixed => is_array($value) ? json_encode($value) : $value, $attributes);

        $saved = AiTurn::query()->whereKey($run->turn->id)->where('status', AiTurnStatus::Running)->update($attributes);

        if ($saved === 0) {
            $run->aborted = true;
        }
    }
}
