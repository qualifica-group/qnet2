<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnStepState;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Guides\GuideTool;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Model\ToolResultPart;
use App\Services\AiAssistant\Preview\AiPreviewResults;
use App\Services\AiAssistant\Preview\AiTurnSuspension;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use stdClass;

/**
 * The tool calls of a turn (spec 0433, D-3, D-17; spec 0456): the connector tools, the local `read_guide`, and
 * `prepare_write`, which saves the turn and waits for the confirmation. Each call leaves its step on the turn.
 */
final class AiTurnToolRunner
{
    private const string INVALID_ARGUMENTS_RESULT = '{"connettore":{"esito":"fallita","codice":"parametri_non_validi"},"dati":null}';

    public function __construct(
        private readonly ConnectorClient $connector,
        private readonly GuideTool $guide,
        private readonly AiTurnSuspension $suspension,
        private readonly AiTurnProgress $progress,
    ) {}

    /**
     * @return list<ToolDefinition> the tools of the connector (none when it is unreachable) and the local one
     */
    public function definitions(string $credential, AiEffectiveSettings $settings): array
    {
        // A question that only needs the guide must not fail because the connector is down: the guide is local.
        try {
            $connectorTools = $this->connector->tools($credential, $settings->writePolicy, $settings->operatingParameters);
        } catch (ConnectorUnavailableException) {
            $connectorTools = [];
        }

        return [...$connectorTools, $this->guide->definition()];
    }

    /**
     * @param  TurnPrompt  $prompt  the history up to the call, its result excluded
     * @param  list<string>  $laterCallIds  later calls of the same round, left out when the turn waits
     * @return ToolResultPart|null the result for the model, or null when the turn is now waiting (or was closed elsewhere)
     */
    public function run(AgentRun $run, AiEffectiveSettings $settings, string $credential, ToolCallPart $call, TurnPrompt $prompt, array $laterCallIds): ?ToolResultPart
    {
        return match (true) {
            $call->name === AssistantTools::PREPARE_WRITE => $this->prepareWrite($run, $settings, $credential, $call, $prompt, $laterCallIds),
            AssistantTools::isLocal($call->name) => $this->readGuide($run, $call),
            default => $this->runTool($run, $settings, $credential, $call),
        };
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

        $index = $this->progress->openStep($run, $call->name, AssistantTools::operation($arguments));

        try {
            $result = $this->connector->call($credential, $settings->writePolicy, $call->name, $arguments, $settings->operatingParameters);
        } catch (ConnectorUnavailableException|ConnectorLinkRejectedException $exception) {
            $this->progress->closeStep($run, $index, AiTurnStepState::Failed);

            throw $exception;
        }

        $this->progress->closeStep($run, $index, $result['is_error'] ? AiTurnStepState::Failed : AiTurnStepState::Done);

        return new ToolResultPart($call->id, $result['text'], $result['is_error']);
    }

    /**
     * `read_guide`: a local, read-only tool. The turn answers it from the guide bundle, for a key of the
     * index the message carried or a text search over the guides of that index; the connector is never called and no data is read. Like any step it stays on the turn.
     */
    private function readGuide(AgentRun $run, ToolCallPart $call): ToolResultPart
    {
        $arguments = $this->decodeArguments($call->arguments) ?? new stdClass;
        $step = $this->progress->openStep($run, $call->name, AssistantTools::operation($arguments));

        $key = $arguments->key ?? null;
        $query = $arguments->query ?? null;
        $index = array_map(GuideIndexEntry::fromArray(...), $run->turn->guide_index ?? []);
        $text = match (true) {
            is_string($key) && ! is_string($query) => $this->guide->run($key, $index, $run->turn->locale),
            is_string($query) && ! is_string($key) => $this->guide->search($query, $index, $run->turn->locale),
            default => GuideTool::REFUSAL,
        };
        $refused = in_array($text, [GuideTool::REFUSAL, GuideTool::SEARCH_REFUSAL], true);

        $this->progress->closeStep($run, $step, $refused ? AiTurnStepState::Failed : AiTurnStepState::Done);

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
}
