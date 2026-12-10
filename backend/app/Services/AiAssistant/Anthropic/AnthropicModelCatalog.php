<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Anthropic;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The models of the saved Anthropic key (`GET /v1/models`, active ones). The API gives no prices and no
 * default effort: `prices` come from the public OpenRouter catalog and stay empty («prezzo non disponibile»)
 * when it has none; the default stays null. The raw list is cached per key for `settings.models_cache_seconds`.
 */
final class AnthropicModelCatalog implements ModelCatalog
{
    private const PAGE_SIZE = 1000;

    private const MAX_PAGES = 10;

    private const EFFORT_LEVELS = ['low', 'medium', 'high', 'xhigh', 'max'];

    private const UNKNOWN_FAMILY = 'Claude';

    /** @var array<string, list<array<string, mixed>>> */
    private array $loaded = [];

    public function __construct(private readonly ApiKeySource $keys, private readonly AnthropicConnection $connection, private readonly DirectModelPriceService $directPrices) {}

    public function service(): AiService
    {
        return AiService::Anthropic;
    }

    public function models(): array
    {
        $raw = $this->raw();
        $prices = $this->directPrices->pricesOf(AiService::Anthropic, array_column($raw, 'id')) ?? [];

        return array_map(fn (array $model): ModelDescriptor => $this->descriptor($model, $prices[$model['id']] ?? null), $raw);
    }

    public function find(string $modelId): ?ModelDescriptor
    {
        foreach ($this->models() as $model) {
            if ($model->id === $modelId) {
                return $model;
            }
        }

        return null;
    }

    /**
     * Whether the model takes `thinking: {type: adaptive}` (read by the adapter before it sends a level).
     */
    public function adaptiveThinking(string $modelId): bool
    {
        foreach ($this->raw() as $model) {
            if ($model['id'] === $modelId) {
                return (bool) ($model['capabilities']['thinking']['types']['adaptive']['supported'] ?? false);
            }
        }

        return false;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws ModelCatalogUnavailableException
     */
    private function raw(): array
    {
        $key = $this->keys->keyFor(AiService::Anthropic);
        if (blank($key)) {
            throw new ModelCatalogUnavailableException('anthropic_key_missing');
        }

        $cacheKey = 'ai-assistant:anthropic:models:'.hash('sha256', $key);

        return $this->loaded[$cacheKey] ??= Cache::remember(
            $cacheKey,
            (int) config('ai-assistant.settings.models_cache_seconds'),
            fn (): array => $this->fetch($key),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetch(string $key): array
    {
        $models = [];
        $after = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $body = $this->page($key, $after);
            if (! is_array($body['data'] ?? null)) {
                throw new ModelCatalogUnavailableException('anthropic_malformed_answer');
            }

            foreach ($body['data'] as $model) {
                if (is_array($model) && is_string($model['id'] ?? null)) {
                    $models[] = $model;
                }
            }

            $after = $body['last_id'] ?? null;
            if (! ($body['has_more'] ?? false) || ! is_string($after)) {
                break;
            }
        }

        return $models;
    }

    /**
     * @return array<string, mixed>
     */
    private function page(string $key, ?string $after): array
    {
        $query = 'limit='.self::PAGE_SIZE.'&lifecycle%5B%5D=active'.($after === null ? '' : '&after_id='.rawurlencode($after));

        try {
            $response = $this->connection->request($key)
                ->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))
                ->get($this->connection->url('/v1/models').'?'.$query);
        } catch (Throwable) {
            throw new ModelCatalogUnavailableException('anthropic_unreachable');
        }

        if (! $response->successful()) {
            throw new ModelCatalogUnavailableException(in_array($response->status(), [401, 403], true) ? 'anthropic_key_rejected' : 'anthropic_http_'.$response->status());
        }

        return (array) $response->json();
    }

    /**
     * @param  array<string, mixed>  $model
     */
    private function descriptor(array $model, ?ModelPrices $prices): ModelDescriptor
    {
        $caps = (array) ($model['capabilities'] ?? []);
        $family = filled($model['line'] ?? null) ? ucfirst((string) $model['line']) : self::UNKNOWN_FAMILY;
        $released = (string) ($model['created_at'] ?? '');

        return new ModelDescriptor(
            id: (string) $model['id'],
            name: $this->shortName((string) ($model['display_name'] ?? $model['id']), $family),
            family: $family,
            releasedAt: $released === '' || str_starts_with($released, '1970') ? null : $released,
            contextLength: (int) ($model['max_input_tokens'] ?? 0),
            maxOutputTokens: isset($model['max_tokens']) ? (int) $model['max_tokens'] : null,
            inputs: $this->inputs($caps),
            reasoningLevels: $this->levels($caps),
            reasoningDefault: null,
            reasoningRequired: ($caps['thinking']['supported'] ?? false)
                && ! ($caps['thinking']['types']['disabled']['supported'] ?? false)
                && ! ($caps['thinking']['types']['between_tools']['supported'] ?? false),
            supportsTools: true,
            prices: $prices ?? new ModelPrices,
        );
    }

    private function shortName(string $displayName, string $family): string
    {
        $short = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/\b(claude|'.preg_quote($family, '/').')\b/i', '', $displayName)));

        return $short === '' ? $displayName : $short;
    }

    /**
     * @param  array<string, mixed>  $caps
     * @return list<ModelInput>
     */
    private function inputs(array $caps): array
    {
        return array_values(array_filter([
            ModelInput::Text,
            ($caps['pdf_input']['supported'] ?? false) ? ModelInput::Document : null,
            ($caps['image_input']['supported'] ?? false) ? ModelInput::Image : null,
        ]));
    }

    /**
     * @param  array<string, mixed>  $caps
     * @return list<string>
     */
    private function levels(array $caps): array
    {
        if (! ($caps['effort']['supported'] ?? false)) {
            return [];
        }

        return array_values(array_filter(self::EFFORT_LEVELS, fn (string $level): bool => (bool) ($caps['effort'][$level]['supported'] ?? false)));
    }
}
