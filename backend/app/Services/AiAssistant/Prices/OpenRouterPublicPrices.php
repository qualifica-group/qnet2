<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Prices;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Catalog\OpenRouterHttp;
use App\Services\AiAssistant\Catalog\OpenRouterModelMapper;
use Illuminate\Support\Facades\Cache;

/**
 * Prices of the models of Anthropic and OpenAI read from the public OpenRouter catalog (no key), to
 * prefill the price editor (spec 0456): a model matches when its id is `<service>/<id>` there, with dots
 * and dashes taken as the same character (Anthropic writes `4-5`, OpenRouter `4.5`).
 */
final class OpenRouterPublicPrices
{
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
        $models = OpenRouterHttp::get('/models')['data'] ?? null;
        if (! is_array($models)) {
            return null;
        }

        $index = [];
        foreach ($models as $model) {
            $pricing = is_array($model) && is_string($model['id'] ?? null) && is_array($model['pricing'] ?? null) ? $model['pricing'] : null;
            $input = OpenRouterModelMapper::perMillion($pricing['prompt'] ?? null);
            $output = OpenRouterModelMapper::perMillion($pricing['completion'] ?? null);
            // A negative price marks a variable-price router: it cannot prefill anything.
            if ($input === null || $output === null) {
                continue;
            }
            $row = [
                'input' => $input,
                'output' => $output,
                'cacheRead' => OpenRouterModelMapper::perMillion($pricing['input_cache_read'] ?? null),
                'cacheWrite' => OpenRouterModelMapper::perMillion($pricing['input_cache_write'] ?? null),
                'reasoning' => OpenRouterModelMapper::perMillion($pricing['internal_reasoning'] ?? null),
            ];
            // The dated snapshot (`openai/gpt-4o-2024-05-13`) is the canonical slug, the alias is the id
            foreach (array_filter([$model['id'], $model['canonical_slug'] ?? null], is_string(...)) as $id) {
                $index[$this->normalise($id)] ??= $row;
            }
        }

        return $index;
    }

    private function normalise(string $id): string
    {
        return str_replace('.', '-', mb_strtolower($id));
    }
}
