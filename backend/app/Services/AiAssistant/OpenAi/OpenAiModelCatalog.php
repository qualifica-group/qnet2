<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\OpenAi;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Catalog\OpenRouterHttp;
use App\Services\AiAssistant\Catalog\OpenRouterModelMapper;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The OpenAI view (ADR 0031 rule 6): the models of the key (`GET /v1/models`, which gives only id and date)
 * joined with the public OpenRouter catalog (`openai/*`) for context, inputs, levels and prices. A model of
 * the key with no match (see `OpenAiModelMatcher`) is listed with minimal data and no prices when it looks
 * like a chat model: the administrator enters its prices. If the public catalog is down the list is still
 * served, with minimal data, and is not cached.
 */
final class OpenAiModelCatalog implements ModelCatalog
{
    public const string FAMILY = 'openai';

    private const int TOKENS_PER_MILLION = 1_000_000;

    private const string CHAT_MODEL_PATTERN = '/^(gpt-|o\d|chatgpt-)/';

    /** Models of the key that never chat: images, speech, realtime, search, embeddings, moderation. */
    private const array NOT_CHAT_MARKERS = ['image', 'audio', 'realtime', 'transcribe', 'tts', 'search', 'embedding', 'moderation', 'instruct'];

    /** From the lightest to the heaviest: the order the levels are shown in. */
    private const array LEVEL_ORDER = ['none', 'minimal', 'low', 'medium', 'high', 'xhigh', 'max'];

    public function __construct(
        private readonly ApiKeySource $keys,
        #[Config('ai-assistant.openai.base_url')] private readonly string $baseUrl,
    ) {}

    public function service(): AiService
    {
        return AiService::OpenAi;
    }

    public function models(): array
    {
        $key = $this->keys->keyFor(AiService::OpenAi);
        if (blank($key)) {
            throw new ModelCatalogUnavailableException;
        }

        $cacheKey = 'ai-assistant:catalog:openai:'.substr(hash('sha256', $key), 0, 16);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return array_map(ModelDescriptor::fromArray(...), $cached);
        }

        $own = $this->ownModels($key);
        $router = $this->routerModels();
        $matcher = new OpenAiModelMatcher($router ?? []);

        $models = [];
        foreach ($own as $entry) {
            $descriptor = ($match = $matcher->find($entry['id'])) !== null ? $this->matched($entry, $match) : $this->unmatched($entry);
            if ($descriptor !== null) {
                $models[] = $descriptor;
            }
        }
        usort($models, fn (ModelDescriptor $a, ModelDescriptor $b): int => [$b->releasedAt ?? '', $a->name] <=> [$a->releasedAt ?? '', $b->name]);

        if ($router !== null) {
            Cache::put($cacheKey, array_map(fn (ModelDescriptor $model): array => $model->toArray(), $models), (int) config('ai-assistant.settings.models_cache_seconds'));
        }

        return $models;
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
     * @return list<array{id: string, created: int|null}>
     */
    private function ownModels(string $key): array
    {
        try {
            $response = $this->client()->withToken($key)->get(rtrim($this->baseUrl, '/').'/models');
        } catch (ConnectionException) {
            throw new ModelCatalogUnavailableException;
        }

        $body = $response->successful() ? $response->json() : null;
        if (! is_array($body)) {
            throw new ModelCatalogUnavailableException;
        }

        $models = [];
        foreach ($body['data'] ?? [] as $model) {
            if (is_array($model) && is_string($model['id'] ?? null)) {
                $models[] = ['id' => $model['id'], 'created' => is_int($model['created'] ?? null) ? $model['created'] : null];
            }
        }

        return $models;
    }

    /**
     * The public catalog, or null when it cannot be read (the list is then served without being cached).
     *
     * @return list<array<string, mixed>>|null
     */
    private function routerModels(): ?array
    {
        $data = OpenRouterHttp::get('/models', ['supported_parameters' => 'tools'])['data'] ?? null;

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : null;
    }

    /**
     * @param  array{id: string, created: int|null}  $own
     * @param  array<string, mixed>  $router
     */
    private function matched(array $own, array $router): ?ModelDescriptor
    {
        if (! in_array('tools', $router['supported_parameters'] ?? [], true)
            || ! in_array('text', $router['architecture']['output_modalities'] ?? [], true)) {
            return null;
        }

        $reasoning = is_array($router['reasoning'] ?? null) ? $router['reasoning'] : [];
        $levels = array_values(array_intersect(self::LEVEL_ORDER, $reasoning['supported_efforts'] ?? []));
        $released = $router['created'] ?? $own['created'];

        return new ModelDescriptor(
            id: $own['id'],
            name: (string) preg_replace('/^OpenAI:\s*/', '', (string) ($router['name'] ?? $own['id'])),
            family: self::FAMILY,
            releasedAt: is_int($released) ? CarbonImmutable::createFromTimestampUTC($released)->toIso8601String() : null,
            contextLength: (int) ($router['context_length'] ?? 0),
            maxOutputTokens: isset($router['top_provider']['max_completion_tokens']) ? (int) $router['top_provider']['max_completion_tokens'] : null,
            inputs: $this->inputs($router['architecture']['input_modalities'] ?? []),
            reasoningLevels: $levels,
            reasoningDefault: $levels !== [] && is_string($reasoning['default_effort'] ?? null) ? $reasoning['default_effort'] : null,
            reasoningRequired: $levels !== [] && ($reasoning['mandatory'] ?? false) === true,
            supportsTools: true,
            prices: $this->prices($router['pricing'] ?? []),
            outputs: OpenRouterModelMapper::outputs($router['architecture']['output_modalities'] ?? []),
        );
    }

    /**
     * @param  array{id: string, created: int|null}  $own
     */
    private function unmatched(array $own): ?ModelDescriptor
    {
        if (preg_match(self::CHAT_MODEL_PATTERN, $own['id']) !== 1 || str_replace(self::NOT_CHAT_MARKERS, '', $own['id']) !== $own['id']) {
            return null;
        }

        return new ModelDescriptor(
            id: $own['id'],
            name: $own['id'],
            family: self::FAMILY,
            releasedAt: $own['created'] === null ? null : CarbonImmutable::createFromTimestampUTC($own['created'])->toIso8601String(),
            contextLength: 0,
            maxOutputTokens: null,
            inputs: [ModelInput::Text],
            reasoningLevels: [],
            reasoningDefault: null,
            reasoningRequired: false,
            supportsTools: true,
            prices: new ModelPrices,
        );
    }

    /**
     * Audio is left out: the Responses API takes no audio input.
     *
     * @param  list<string>  $modalities
     * @return list<ModelInput>
     */
    private function inputs(array $modalities): array
    {
        $inputs = [ModelInput::Text];
        foreach ([ModelInput::Image->value => ModelInput::Image, 'file' => ModelInput::Document] as $modality => $input) {
            if (in_array($modality, $modalities, true)) {
                $inputs[] = $input;
            }
        }

        return $inputs;
    }

    /**
     * @param  array<string, mixed>  $pricing  dollars per token
     */
    private function prices(array $pricing): ModelPrices
    {
        return new ModelPrices(
            input: $this->perMillion($pricing['prompt'] ?? null),
            output: $this->perMillion($pricing['completion'] ?? null),
            cacheRead: $this->perMillion($pricing['input_cache_read'] ?? null),
            cacheWrite: $this->perMillion($pricing['input_cache_write'] ?? null),
        );
    }

    private function perMillion(mixed $perToken): ?string
    {
        if (! is_numeric($perToken) || (float) $perToken < 0) {
            return null;
        }
        $value = rtrim(rtrim(sprintf('%.6F', (float) $perToken * self::TOKENS_PER_MILLION), '0'), '.');

        return $value === '' ? '0' : $value;
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->timeout((int) config('ai-assistant.settings.catalog_timeout_seconds'))->withoutRedirecting();
    }
}
