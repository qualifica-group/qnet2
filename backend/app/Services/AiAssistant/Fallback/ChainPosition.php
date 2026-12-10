<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

/**
 * One position of the chain of models: the model with its own reasoning level and preferred providers, in order.
 * Null level is the default of the model; no provider is "the fastest at the moment".
 */
final readonly class ChainPosition
{
    /** @param list<string> $preferredProviders */
    public function __construct(
        public string $modelId,
        public ?string $reasoningEffort = null,
        public array $preferredProviders = [],
    ) {}

    /**
     * @return array{model_id: string, reasoning_effort: string|null, preferred_providers: list<string>}
     */
    public function toArray(): array
    {
        return [
            'model_id' => $this->modelId,
            'reasoning_effort' => $this->reasoningEffort,
            'preferred_providers' => $this->preferredProviders,
        ];
    }
}
