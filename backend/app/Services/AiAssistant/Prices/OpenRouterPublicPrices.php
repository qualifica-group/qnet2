<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Prices;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Catalog\OpenRouterHttp;
use App\Services\AiAssistant\Catalog\OpenRouterModelMapper;
use App\Services\AiAssistant\OpenAi\OpenAiModelMatcher;
use Illuminate\Support\Facades\Cache;

/**
 * Prices of the models of Anthropic and OpenAI read from the public OpenRouter catalog (no key): a model
 * matches when its id is `<service>/<id>` there, with dots and dashes taken as the same character (Anthropic
 * writes `4-5`, OpenRouter `4.5`); a dated snapshot (`-YYYYMMDD`, `-YYYY-MM-DD`) that is not listed takes the
 * price of the undated model, as `OpenAiModelMatcher` does; variants (`:batch`) are never read, as there. Null means «prezzo non disponibile».
 */
final class OpenRouterPublicPrices
{
    public const string CACHE_KEY = 'ai-assistant:public-prices';

    /** Present for a short window after a failed read, so an outage costs one attempt per window for every process. */
    public const string FAILURE_KEY = 'ai-assistant:public-prices:failed';

    private const array PREFIX = [AiService::Anthropic->value => 'anthropic', AiService::OpenAi->value => 'openai'];

    public function forModel(AiService $service, string $modelId): ?ModelPrices
    {
        $prefix = self::PREFIX[$service->value] ?? null;

        if ($prefix === null) {
            return null;
        }
        $index = $this->index();
        $id = $prefix.'/'.$this->normalise($modelId);

        return $index[$id] ?? $index[preg_replace(OpenAiModelMatcher::DATE_SUFFIX, '', $id)] ?? null;
    }

    /**
     * Whether the price list could be read (from the cache or from OpenRouter): a list built while it was not must not be cached.
     */
    public function reachable(): bool
    {
        return $this->rows() !== null;
    }

    /**
     * @return array<string, ModelPrices>
     */
    private function index(): array
    {
        $rows = $this->rows();

        return array_map(fn (array $row): ModelPrices => new ModelPrices(...$row), $rows ?? []);
    }

    /**
     * @return array<string, array<string, string|null>>|null
     */
    private function rows(): ?array
    {
        $rows = Cache::get(self::CACHE_KEY);
        if ($rows !== null || Cache::has(self::FAILURE_KEY)) {
            return $rows;
        }

        $rows = $this->fetch();
        if ($rows === null) {
            Cache::put(self::FAILURE_KEY, true, (int) config('ai-assistant.settings.public_prices_failure_seconds'));
        } else {
            Cache::put(self::CACHE_KEY, $rows, (int) config('ai-assistant.settings.models_cache_seconds'));
        }

        return $rows;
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
            // A variant (`:batch`, `:free`) has its own price and shares the canonical slug of the model: it never prices the model
            $pricing = is_array($model) && is_string($model['id'] ?? null) && ! str_contains($model['id'], ':') && is_array($model['pricing'] ?? null) ? $model['pricing'] : null;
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
