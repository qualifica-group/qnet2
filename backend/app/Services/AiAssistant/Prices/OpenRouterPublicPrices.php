<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Prices;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ModelPrices;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Prices of the models of Anthropic and OpenAI read from the public OpenRouter catalog (no key), to
 * prefill the price editor (spec 0456): a model matches when its id is `<service>/<id>` there, with dots
 * and dashes taken as the same character (Anthropic writes `4-5`, OpenRouter `4.5`).
 */
final class OpenRouterPublicPrices
{
    private const int TOKENS_PER_MILLION = 1_000_000;

    private const array PREFIX = [AiService::Anthropic->value => 'anthropic', AiService::OpenAi->value => 'openai'];

    public function forModel(AiService $service, string $modelId): ?ModelPrices
    {
        $prefix = self::PREFIX[$service->value] ?? null;

        return $prefix === null ? null : ($this->index()[$prefix.'/'.$this->normalise($modelId)] ?? null);
    }

    /**
     * @return array<string, ModelPrices>
     */
    private function index(): array
    {
        $rows = Cache::remember('ai-assistant:public-prices', (int) config('ai-assistant.settings.models_cache_seconds'), fn (): ?array => $this->fetch());

        return array_map(fn (array $row): ModelPrices => new ModelPrices(...$row), $rows ?? []);
    }

    /**
     * @return array<string, array<string, string|null>>|null null when the catalog cannot be read
     */
    private function fetch(): ?array
    {
        try {
            $response = Http::acceptJson()->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))
                ->get(config('ai-assistant.openrouter.base_url').'/models');
        } catch (ConnectionException) {
            return null;
        }

        $models = $response->successful() ? $response->json('data') : null;
        if (! is_array($models)) {
            return null;
        }

        $index = [];
        foreach ($models as $model) {
            $pricing = is_array($model) && is_string($model['id'] ?? null) && is_array($model['pricing'] ?? null) ? $model['pricing'] : null;
            $input = $this->perMillion($pricing['prompt'] ?? null);
            $output = $this->perMillion($pricing['completion'] ?? null);
            // A negative price marks a variable-price router: it cannot prefill anything.
            if ($input === null || $output === null) {
                continue;
            }
            $index[$this->normalise($model['id'])] = [
                'input' => $input,
                'output' => $output,
                'cacheRead' => $this->perMillion($pricing['input_cache_read'] ?? null),
                'cacheWrite' => $this->perMillion($pricing['input_cache_write'] ?? null),
                'reasoning' => $this->perMillion($pricing['internal_reasoning'] ?? null),
            ];
        }

        return $index;
    }

    private function normalise(string $id): string
    {
        return str_replace('.', '-', mb_strtolower($id));
    }

    private function perMillion(mixed $perToken): ?string
    {
        if (! is_numeric($perToken) || (float) $perToken < 0) {
            return null;
        }

        $value = rtrim(rtrim(sprintf('%.6F', (float) $perToken * self::TOKENS_PER_MILLION), '0'), '.');

        return $value === '' ? '0' : $value;
    }
}
