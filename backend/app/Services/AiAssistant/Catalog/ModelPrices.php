<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * Prices in dollars per million tokens, as decimal strings; null when the service does not state one.
 */
final readonly class ModelPrices
{
    public function __construct(
        public ?string $input = null,
        public ?string $output = null,
        public ?string $cacheRead = null,
        public ?string $cacheWrite = null,
        public ?string $reasoning = null,
    ) {}

    /**
     * @return array{input: string|null, output: string|null, cache_read: string|null, cache_write: string|null, reasoning: string|null}
     */
    public function toArray(): array
    {
        return [
            'input' => $this->input,
            'output' => $this->output,
            'cache_read' => $this->cacheRead,
            'cache_write' => $this->cacheWrite,
            'reasoning' => $this->reasoning,
        ];
    }
}
