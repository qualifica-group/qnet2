<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnStatus;
use App\Enums\AiTurnStepState;
use App\Models\AiTurn;

/**
 * What the turn writes on its own row while it runs: the saved attributes and the steps the browser shows.
 * A save that finds the turn no longer running (conversation deleted, link fallen) marks the run aborted.
 */
final class AiTurnProgress
{
    public function openStep(AgentRun $run, string $tool, ?string $operation): int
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

    public function closeStep(AgentRun $run, int $index, AiTurnStepState $state): void
    {
        $run->steps[$index]['state'] = $state->value;
        $this->save($run, ['steps' => $run->steps]);
    }

    /**
     * Saves while the turn is still running; a turn closed elsewhere (conversation deleted,
     * link fallen) stops the run at the next check.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(AgentRun $run, array $attributes): void
    {
        $attributes = array_map(static fn (mixed $value): mixed => is_array($value) ? json_encode($value) : $value, $attributes);

        $saved = AiTurn::query()->whereKey($run->turn->id)->where('status', AiTurnStatus::Running)->update($attributes);

        if ($saved === 0) {
            $run->aborted = true;
        }
    }
}
