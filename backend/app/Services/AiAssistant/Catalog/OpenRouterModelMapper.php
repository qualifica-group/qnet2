<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Turns the raw OpenRouter `/models` list into descriptors (spec 0456): keeps the models that call tools
 * and have text among their outputs, splits the family from the name and puts prices in dollars per million tokens.
 */
final class OpenRouterModelMapper
{
    private const int TOKENS_PER_MILLION = 1_000_000;

    private const string TOOLS_PARAMETER = 'tools';

    private const string FAMILY_SEPARATOR = ': ';

    /** OpenRouter input modality → input type; video is not an input the assistant takes. */
    private const array INPUT_MODALITIES = [
        'text' => ModelInput::Text,
        'file' => ModelInput::Document,
        'image' => ModelInput::Image,
        'audio' => ModelInput::Audio,
    ];

    /** OpenRouter output modality to output type; the assistant uses the text, the rest is shown in the catalog. */
    private const array OUTPUT_MODALITIES = [
        'text' => ModelOutput::Text,
        'image' => ModelOutput::Image,
        'audio' => ModelOutput::Audio,
    ];

    /**
     * @param  list<mixed>  $rawModels
     * @return list<ModelDescriptor> newest first, models without a date last
     */
    public function map(array $rawModels): array
    {
        $usable = array_values(array_filter($rawModels, $this->isTextWithTools(...)));
        $authorLabels = $this->authorLabels($usable);

        $descriptors = array_map(fn (array $model): ModelDescriptor => $this->descriptor($model, $authorLabels), $usable);
        usort($descriptors, fn (ModelDescriptor $a, ModelDescriptor $b): int => [(int) strtotime((string) $b->releasedAt), $a->name] <=> [(int) strtotime((string) $a->releasedAt), $b->name]);

        return $descriptors;
    }

    /** Dollars per million tokens as a decimal string; null when absent or negative (a variable price bounds nothing). */
    public static function perMillion(mixed $perToken): ?string
    {
        if (! is_numeric($perToken) || (float) $perToken < 0) {
            return null;
        }

        $value = rtrim(rtrim(sprintf('%.6F', (float) $perToken * self::TOKENS_PER_MILLION), '0'), '.');

        return $value === '' ? '0' : $value;
    }

    private function isTextWithTools(mixed $model): bool
    {
        return is_array($model) && is_string($model['id'] ?? null)
            && is_array($model['supported_parameters'] ?? null) && in_array(self::TOOLS_PARAMETER, $model['supported_parameters'], true)
            && is_array($model['architecture']['output_modalities'] ?? null) && in_array('text', $model['architecture']['output_modalities'], true);
    }

    /**
     * The family label of each author, from the models that state it ("Amazon: Nova" → amazon = "Amazon").
     *
     * @param  list<array<string, mixed>>  $models
     * @return array<string, string>
     */
    private function authorLabels(array $models): array
    {
        $labels = [];
        foreach ($models as $model) {
            $prefix = $this->prefix($model);
            if ($prefix !== null) {
                $labels[$this->author($model)] ??= $prefix;
            }
        }

        return $labels;
    }

    /**
     * @param  array<string, mixed>  $model
     * @param  array<string, string>  $authorLabels
     */
    private function descriptor(array $model, array $authorLabels): ModelDescriptor
    {
        $prefix = $this->prefix($model);
        $author = $this->author($model);
        $family = $prefix ?? $authorLabels[$author] ?? Str::headline($author);
        $reasoning = is_array($model['reasoning'] ?? null) ? $model['reasoning'] : [];

        return new ModelDescriptor(
            id: $model['id'],
            name: $this->nameWithoutFamily((string) ($model['name'] ?? $model['id']), $family, $prefix !== null),
            family: $family,
            releasedAt: is_numeric($model['created'] ?? null) && $model['created'] > 0 ? Carbon::createFromTimestampUTC((int) $model['created'])->toIso8601String() : null,
            contextLength: (int) ($model['context_length'] ?? 0),
            maxOutputTokens: ($max = (int) ($model['top_provider']['max_completion_tokens'] ?? 0)) > 0 ? $max : null,
            inputs: $this->inputs($model['architecture']['input_modalities'] ?? ['text']),
            reasoningLevels: array_values(array_filter(is_array($reasoning['supported_efforts'] ?? null) ? $reasoning['supported_efforts'] : [], is_string(...))),
            reasoningDefault: is_string($reasoning['default_effort'] ?? null) ? $reasoning['default_effort'] : null,
            reasoningRequired: ($reasoning['mandatory'] ?? false) === true,
            supportsTools: true,
            prices: $this->prices($model['pricing'] ?? []),
            outputs: self::outputs($model['architecture']['output_modalities']),
        );
    }

    private function nameWithoutFamily(string $name, string $family, bool $hasPrefix): string
    {
        $head = $hasPrefix ? $family.self::FAMILY_SEPARATOR : $family.' ';
        $rest = str_starts_with($name, $head) ? substr($name, strlen($head)) : '';
        // "DeepSeek: DeepSeek V3.1" repeats the family inside the name
        $repeat = $family.' ';
        $rest = str_starts_with($rest, $repeat) && strlen($rest) > strlen($repeat) ? substr($rest, strlen($repeat)) : $rest;

        return $rest === '' ? $name : $rest;
    }

    /** @param  array<string, mixed>  $model */
    private function prefix(array $model): ?string
    {
        $name = (string) ($model['name'] ?? '');

        return str_contains($name, self::FAMILY_SEPARATOR) ? strstr($name, self::FAMILY_SEPARATOR, true) : null;
    }

    /** @param  array<string, mixed>  $model */
    private function author(array $model): string
    {
        return ltrim(strstr($model['id'], '/', true) ?: $model['id'], '~');
    }

    /**
     * @return list<ModelInput>
     */
    private function inputs(mixed $modalities): array
    {
        $modalities = is_array($modalities) ? $modalities : ['text'];

        return array_values(array_filter(self::INPUT_MODALITIES, fn (string $modality): bool => in_array($modality, $modalities, true), ARRAY_FILTER_USE_KEY));
    }

    /**
     * @param  list<string>  $modalities
     * @return list<ModelOutput>
     */
    public static function outputs(array $modalities): array
    {
        return array_values(array_filter(self::OUTPUT_MODALITIES, fn (string $modality): bool => in_array($modality, $modalities, true), ARRAY_FILTER_USE_KEY));
    }

    private function prices(mixed $pricing): ModelPrices
    {
        $pricing = is_array($pricing) ? $pricing : [];

        return new ModelPrices(
            input: self::perMillion($pricing['prompt'] ?? null),
            output: self::perMillion($pricing['completion'] ?? null),
            cacheRead: self::perMillion($pricing['input_cache_read'] ?? null),
            cacheWrite: self::perMillion($pricing['input_cache_write'] ?? null),
            reasoning: self::perMillion($pricing['internal_reasoning'] ?? null),
        );
    }
}
