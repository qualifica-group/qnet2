<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * The providers of a model after the data collection criteria, and whether their speed figures arrived.
 */
final readonly class ProviderListing
{
    /**
     * @param  list<ModelProviderDescriptor>  $providers
     * @param  list<array{tag: string, name: string}>  $excluded  Serve the model but are out of the data rules
     */
    public function __construct(
        public array $providers,
        public ProviderSpeedStatus $speed,
        public array $excluded = [],
    ) {}

    /**
     * @return array{items: list<array<string, mixed>>, speed: string, excluded: list<array{tag: string, name: string}>}
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(fn (ModelProviderDescriptor $provider): array => $provider->toArray(), $this->providers),
            'speed' => $this->speed->value,
            'excluded' => $this->excluded,
        ];
    }
}
