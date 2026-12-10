<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Services\AiAssistant\Catalog\ModelDescriptor;

/**
 * The reasoning level of the main model (spec 0456, ticket 18). The levels come from the catalog descriptor of
 * the model, never from a list in the code. A saved value of null means "the default of the model": the call
 * sends the level the catalog declares as default, or none when it declares none. `none` is an explicit choice to
 * reason no more: it is offered only when the model declares it and does not require reasoning (the services do not
 * accept it on every model).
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
     * The `reasoning` option of a request: the saved level of the main model, else the default of the model. A
     * fallback model is given none here: it keeps its own default, and one that cannot go without reasoning gets
     * the default of the catalog from `MeteredLinkClient`.
     *
     * @return array{effort: string}|null
     */
    public static function requestOption(ModelDescriptor $model, ?string $saved, bool $main): ?array
    {
        $level = $main ? self::resolve($model, $saved) : null;

        return $level === null ? null : ['effort' => $level];
    }
}
