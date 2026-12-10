<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Memory\AiMemoryEntry;
use App\Services\AiAssistant\Memory\AiSummaryExecutor;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;

/**
 * The summary request of the memory run on the model of the turn through the turn model call
 * (spec 0433, D-7): metered and capped like any other call, and counted as one of the turn.
 */
final class SummaryModelCall implements AiSummaryExecutor
{
    public function __construct(
        private readonly TurnModelCall $model,
        private readonly AgentRun $run,
        private readonly AiEffectiveSettings $settings,
    ) {}

    public function complete(array $request): string
    {
        $this->run->modelCalls++;

        $system = implode("\n\n", array_map(fn (AiMemoryEntry $entry): string => $entry->text, array_filter($request, fn (AiMemoryEntry $entry): bool => $entry->role === 'system')));
        $messages = array_map(
            fn (AiMemoryEntry $entry): NeutralMessage => new NeutralMessage(NeutralRole::from($entry->role), [new TextPart($entry->text)]),
            array_values(array_filter($request, fn (AiMemoryEntry $entry): bool => $entry->role !== 'system')),
        );
        $result = $this->model->call($this->run, $this->settings, new TurnPrompt($system, $messages), static fn (string $fragment) => null);

        // No text is the same failure as a stream that ends without an answer.
        if (trim($result->text) === '') {
            throw new AgentModelException(AiTurnErrorCode::StreamError);
        }

        return $result->text;
    }
}
