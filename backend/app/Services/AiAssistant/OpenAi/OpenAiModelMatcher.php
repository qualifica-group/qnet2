<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\OpenAi;

/**
 * Finds the entry of the public OpenRouter catalog (`openai/*`) that describes a model of the OpenAI key
 * (ADR 0031 rule 6). The two services name models alike but not identically, so the rule is declared:
 * 1. the OpenAI id equals the OpenRouter id without `openai/`;
 * 2. else it equals the OpenRouter `canonical_slug` (the dated name, `-YYYYMMDD`) once its own date is
 *    written the same way;
 * 3. else, for a dated snapshot (`-YYYY-MM-DD` or `-YYYYMMDD`), the id without the date equals the OpenRouter id.
 * Variants such as `:batch` are never matched; no other similarity is tried, so a model without a match is
 * listed with minimal data instead of getting the data of a different one.
 */
final class OpenAiModelMatcher
{
    private const string VENDOR_PREFIX = 'openai/';

    private const string DATE_SUFFIX = '/-(\d{4})-?(\d{2})-?(\d{2})$/';

    /** @var array<string, array<string, mixed>> */
    private array $byId = [];

    /** @var array<string, array<string, mixed>> */
    private array $byCanonical = [];

    /**
     * @param  list<array<string, mixed>>  $routerModels  the `data` of the OpenRouter catalog
     */
    public function __construct(array $routerModels)
    {
        foreach ($routerModels as $model) {
            $id = is_string($model['id'] ?? null) ? $this->bare($model['id']) : '';
            if ($id === '' || str_contains($id, ':')) {
                continue;
            }
            $this->byId[$id] = $model;
            if (is_string($model['canonical_slug'] ?? null)) {
                $this->byCanonical[$this->bare($model['canonical_slug'])] = $model;
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $openAiId): ?array
    {
        return $this->byId[$openAiId]
            ?? $this->byCanonical[preg_replace(self::DATE_SUFFIX, '-$1$2$3', $openAiId)]
            ?? $this->byId[preg_replace(self::DATE_SUFFIX, '', $openAiId)]
            ?? null;
    }

    private function bare(string $id): string
    {
        return str_starts_with($id, self::VENDOR_PREFIX) ? substr($id, strlen(self::VENDOR_PREFIX)) : $id;
    }
}
