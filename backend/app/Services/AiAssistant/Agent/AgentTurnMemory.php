<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Memory\AiConversationMemory;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\AiOperatingParameters;

/**
 * The messages a turn starts from (spec 0433, D-5): the memory plans them inside the context
 * window of the chosen model and, when the old part no longer fits, the turn summarises it
 * first with a metered call of the same model. Whatever the turn exchanges with the tools
 * afterwards is appended by the loop and is never summarised inside the turn.
 */
final class AgentTurnMemory
{
    public function __construct(
        private readonly AiConversationMemory $memory,
        private readonly AgentMessageBuilder $messages,
        private readonly TurnModelCall $model,
        private readonly ModelCatalogs $catalogs,
    ) {}

    /**
     * @param  list<ToolDefinition>  $tools
     *
     * @throws AgentModelException
     * @throws AgentTurnLimitException
     */
    public function messages(AgentRun $run, AiEffectiveSettings $settings, array $tools): TurnPrompt
    {
        $turn = $run->turn;
        $window = $this->contextWindow($settings);
        $definitions = array_map(static fn (ToolDefinition $tool): array => ['name' => $tool->name, 'description' => $tool->description, 'parameters' => $tool->parameters], $tools);

        // Step 1: plan inside the window
        $plan = $this->memory->plan($this->messages->input($turn, $settings->instructionSections->compose(), $definitions, $window, $settings->operatingParameters));

        // Step 2: too long: fold the old part into the summary, then plan again from the cut
        if ($plan->needsSummary) {
            $this->memory->summarize($turn->conversation, $plan, new SummaryModelCall($this->model, $run, $settings));
            $plan = $this->memory->plan($this->messages->input($turn, $settings->instructionSections->compose(), $definitions, $window, $settings->operatingParameters));
        }

        return $this->messages->request($plan, $tools, $turn);
    }

    /** The window the service lists for the model, or the prudent configured one when it does not say. */
    private function contextWindow(AiEffectiveSettings $settings): int
    {
        try {
            $length = $this->catalogs->for($settings->service)->find($settings->modelId)?->contextLength;
        } catch (ModelCatalogUnavailableException) {
            $length = null;
        }

        return $length > 0 ? $length : (int) $settings->operatingParameters->get('memory.fallback_context_tokens');
    }
}
