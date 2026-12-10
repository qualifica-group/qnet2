<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

/**
 * One position of the chain of models: the model with its own reasoning level and preferred provider.
 * Null level is the default of the model; null provider is "the fastest at the moment".
 */
final readonly class ChainPosition
{
    public function __construct(
        public string $modelId,
        public ?string $reasoningEffort = null,
        public ?string $preferredProvider = null,
    ) {}

    /**
     * @return array{model_id: string, reasoning_effort: string|null, preferred_provider: string|null}
     */
    public function toArray(): array
    {
        return [
            'model_id' => $this->modelId,
            'reasoning_effort' => $this->reasoningEffort,
            'preferred_provider' => $this->preferredProvider,
        ];
    }
}
