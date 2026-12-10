<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Services\AiAssistant\Catalog\ModelDescriptor;

/**
 * The reasoning level of the main model (spec 0456, ticket 18). The levels come from the catalog descriptor of
 * the model, never from a list in the code. A saved value of null means "the default of the model": the
 * parameter is not sent and the service decides. `none` is an explicit choice to reason no more: it is offered
 * only when the model declares it and does not require reasoning (the services do not accept it on every model).
 */
final class AiReasoningLevel
{
    public const string NONE = 'none';

    /**
     * What the administrator may choose: the levels the model declares, `none` included only when declared and
     * reasoning is not mandatory. Empty when the model takes no level (the selector is not shown).
     *
     * @return list<string>
     */
    public static function allowed(ModelDescriptor $model): array
    {
        return array_values(array_filter(
            $model->reasoningLevels,
            fn (string $level): bool => $level !== self::NONE || ! $model->reasoningRequired,
        ));
    }

    /** The level preselected for the model: its own default when it is an allowed level, else null (the service decides). */
    public static function defaultFor(ModelDescriptor $model): ?string
    {
        return $model->reasoningDefault !== null && in_array($model->reasoningDefault, self::allowed($model), true) ? $model->reasoningDefault : null;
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
