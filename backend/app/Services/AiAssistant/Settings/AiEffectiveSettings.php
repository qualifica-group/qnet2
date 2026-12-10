<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Enums\AiService;
use App\Services\AiAssistant\Fallback\ChainPosition;

/**
 * The settings in force for an assistant turn (spec 0433): what the turn reads
 * instead of the .env. `routing` is already in the OpenRouter `provider` shape.
 * The fields from `$service` on are those of spec 0456; their defaults are today's behaviour
 * (OpenRouter, no fallback, no reasoning level, fastest provider, the values of the configuration).
 * `$modelId` is the main model; `$reserves` follow it in order, all of the same service, each with its own
 * reasoning level and provider.
 */
final readonly class AiEffectiveSettings
{
    /**
     * @param  array{zdr: bool, data_collection: string, require_parameters: bool}  $routing
     * @param  list<ChainPosition>  $reserves
     * @param  list<string>  $preferredProviders  empty: the fastest provider at the moment (OpenRouter only)
     */
    public function __construct(
        public bool $enabled,
        public string $modelId,
        public array $routing,
        public ?string $spendCapPersonUsd,
        public ?string $spendCapTotalUsd,
        public AiService $service = AiService::OpenRouter,
        public array $reserves = [],
        public ?string $reasoningEffort = null,
        public array $preferredProviders = [],
        public AiWritePolicy $writePolicy = new AiWritePolicy,
        public AiOperatingParameters $operatingParameters = new AiOperatingParameters,
        public AiInstructionSections $instructionSections = new AiInstructionSections,
        public ?AiEmptyScreen $emptyScreen = null,
        public AiSurfaces $surfaces = new AiSurfaces,
    ) {}

    /**
     * The main model followed by the reserves, in the order the turn tries them.
     *
     * @return list<ChainPosition>
     */
    public function chain(): array
    {
        return [new ChainPosition($this->modelId, $this->reasoningEffort, $this->preferredProviders), ...$this->reserves];
    }
}
