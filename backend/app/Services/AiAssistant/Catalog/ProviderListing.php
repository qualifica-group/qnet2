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
     */
    public function __construct(
        public array $providers,
        public ProviderSpeedStatus $speed,
    ) {}

    /**
     * @return array{items: list<array<string, mixed>>, speed: string}
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(fn (ModelProviderDescriptor $provider): array => $provider->toArray(), $this->providers),
            'speed' => $this->speed->value,
        ];
    }
}
