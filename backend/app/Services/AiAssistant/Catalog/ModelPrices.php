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
     * @param  array<string, string|null>  $data  the shape of toArray()
     */
    public static function fromArray(array $data): self
    {
        return new self($data['input'], $data['output'], $data['cache_read'], $data['cache_write'], $data['reasoning']);
    }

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
