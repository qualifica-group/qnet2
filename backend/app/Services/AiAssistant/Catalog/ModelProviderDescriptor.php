<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * One provider that serves a model on OpenRouter (spec 0456): latency and tokens per second are the p50
 * of the last 30 minutes; null when OpenRouter has no figure.
 */
final readonly class ModelProviderDescriptor
{
    public function __construct(
        public string $name,
        public string $tag,
        public ?int $latencyMs,
        public ?float $throughputTps,
        public ?float $uptimePct,
        public ?string $quantization,
        public bool $zdr,
        public ModelPrices $prices,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'tag' => $this->tag,
            'latency_ms' => $this->latencyMs,
            'throughput_tps' => $this->throughputTps,
            'uptime_pct' => $this->uptimePct,
            'quantization' => $this->quantization,
            'zdr' => $this->zdr,
            'prices' => $this->prices->toArray(),
        ];
    }
}
