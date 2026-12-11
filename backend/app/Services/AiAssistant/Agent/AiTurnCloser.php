<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiMessageRole;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Enums\AiTurnStepState;
use App\Models\AiTurn;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Preview\AiTurnSuspension;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\McpLinks\AssistantClientNotConfiguredException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * How a turn ends (spec 0433, D-16, D-18): the answer stored with the turn in one transaction, or a fixed
 * status and code, with the outcome of a write nobody has been told yet as the fixed message of the assistant.
 * The person's message is never touched.
 */
final class AiTurnCloser
{
    public function __construct(private readonly AiTurnSuspension $suspension) {}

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

    /**
     * What ends a turn that threw, as the status and the fixed code it closes with.
     *
     * @return array{0: AiTurnStatus, 1: AiTurnErrorCode}
     */
    public function failureOf(Throwable $exception): array
    {
        return match (true) {
            $exception instanceof AgentModelException, $exception instanceof AgentTurnLimitException => [
                $exception->errorCode->isLimit() ? AiTurnStatus::LimitReached : AiTurnStatus::Failed,
                $exception->errorCode,
            ],
            AiTurnLink::isLost($exception) => [AiTurnStatus::Cancelled, AiTurnErrorCode::LinkLost],
            $exception instanceof ConnectorUnavailableException, $exception instanceof AssistantClientNotConfiguredException => [AiTurnStatus::Failed, AiTurnErrorCode::ConnectorUnavailable],
            default => [AiTurnStatus::Failed, AiTurnErrorCode::Internal],
        };
    }

    public function complete(AgentRun $run, AiEffectiveSettings $settings, ModelResponse $result): void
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

    /**
     * Closes the turn with a status and a fixed code; when the turn had a write outcome nobody has
     * been told yet, the person gets it as the fixed message of the assistant (D-18). A limit stop also
     * saves when the limit resets and, for a function's limit, the name of the function (spec 0458).
     */
    public function close(AgentRun $run, AiTurnStatus $status, AiTurnErrorCode $code, ?CarbonInterface $limitResetsAt = null, ?string $limitFunctionName = null): void
    {
        foreach ($run->steps as $index => $step) {
            if ($step['state'] === AiTurnStepState::Running->value) {
                $run->steps[$index]['state'] = AiTurnStepState::Failed->value;
            }
        }

        // The outcome of a write comes first, then the paid answer of a call that passed a limit: one message holds both
        $saved = implode("\n\n", array_filter([$this->suspension->unreportedOutcome($run->turn), $run->limitAnswer])) ?: null;

        DB::transaction(function () use ($run, $status, $code, $saved, $limitResetsAt, $limitFunctionName): void {
            $closed = AiTurn::query()->whereKey($run->turn->id)->whereIn('status', AiTurnStatus::activeValues())->update([
                'status' => $status,
                'error_code' => $code,
                'limit_resets_at' => $limitResetsAt,
                'limit_function_name' => $limitFunctionName,
                'assistant_text' => $saved ?? ($run->text === '' ? null : $run->text),
                'steps' => json_encode($run->steps),
                'usage' => json_encode($run->usageForStorage()),
                'resume_state' => null,
                'finished_at' => now(),
            ]);

            if ($closed === 1 && $saved !== null) {
                $this->saveAnswer($run->turn, $saved, $run->model, $run->inputTokens, $run->outputTokens);
            }
        });
    }
}
