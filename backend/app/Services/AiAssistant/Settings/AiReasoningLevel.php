<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Services\AiAssistant\Catalog\ModelDescriptor;

/**
 * The reasoning level of the main model (spec 0456, ticket 18). The levels come from the catalog descriptor of
 * the model, never from a list in the code. A saved value of null means "the default of the model"; `none`
 * is an explicit choice to reason no more and is offered only when the model does not require reasoning.
 */
final class AiReasoningLevel
{
    public const string NONE = 'none';

    /**
     * What the administrator may choose: the levels of the model, then "none" unless reasoning is mandatory.
     * Empty when the model takes no level (the selector is not shown).
     *
     * @return list<string>
     */
    public static function allowed(ModelDescriptor $model): array
    {
        $levels = array_values(array_filter($model->reasoningLevels, fn (string $level): bool => $level !== self::NONE));

        if ($levels === []) {
            return [];
        }

        return $model->reasoningRequired ? $levels : [...$levels, self::NONE];
    }

    /** The level preselected for the model; null when it has none or its default is not an allowed level. */
    public static function defaultFor(ModelDescriptor $model): ?string
    {
        $allowed = self::allowed($model);

        if ($model->reasoningDefault !== null && in_array($model->reasoningDefault, $allowed, true)) {
            return $model->reasoningDefault;
        }

        // Mandatory reasoning has no "none": fall back to the first level the model lists.
        return $model->reasoningRequired ? ($allowed[0] ?? null) : null;
    }

    /** The saved level kept when the model allows it, else null: a change of main model resets a level it does not take. */
    public static function sanitize(ModelDescriptor $model, ?string $saved): ?string
    {
        return $saved !== null && in_array($saved, self::allowed($model), true) ? $saved : null;
    }

    /** The level a call uses: the saved one if allowed, else the default of the model. */
    public static function resolve(ModelDescriptor $model, ?string $saved): ?string
    {
        return self::sanitize($model, $saved) ?? self::defaultFor($model);
    }

    /**
     * The `reasoning` object of an OpenRouter request. Only the main model gets it; fallback models are
     * sent without the parameter and keep their own default.
     *
     * @return array{effort: string}|null
     */
    public static function requestOption(ModelDescriptor $model, ?string $saved, bool $main): ?array
    {
        $level = $main ? self::resolve($model, $saved) : null;

        return $level === null ? null : ['effort' => $level];
    }
}
