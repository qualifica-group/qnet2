<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Models\AiFallbackModel;
use App\Models\AiOperatingParameterSetting;
use Illuminate\Validation\ValidationException;

/**
 * Reads and saves the operating parameters (spec 0456, ADR 0029): the saved document holds only the
 * values that differ from the default, validated against the declared list and against the queue.
 */
class AiOperatingParametersService
{
    public function current(): AiOperatingParameters
    {
        return new AiOperatingParameters(AiOperatingParameterSetting::query()->first()->values ?? []);
    }

    /**
     * Every definition with the value in force, as the "Avanzate" form draws it.
     *
     * @return list<array{name: string, type: string, default: int|float, min: int|float, max: int|float, unit: string, group: string, value: int|float}>
     */
    public function describe(): array
    {
        $parameters = $this->current();

        return array_map(
            fn (AiOperatingParameterDefinition $definition): array => [...$definition->toArray(), 'value' => $parameters->get($definition->name)],
            AiOperatingParameterCatalog::definitions(),
        );
    }

    /**
     * The fixed text when a chain of this many models, each at the saved model timeout, would not fit in the
     * saved turn duration; null when it fits. The reserves are saved by their own section, so it asks here.
     */
    public function chainViolation(int $chainLength): ?string
    {
        return AiOperatingParameterRules::chainViolation($this->current(), $chainLength);
    }

    /**
     * @param  array<string, mixed>  $changes  name => new value; null restores the default of that name
     *
     * @throws ValidationException a name or value outside the list, or a combination the queue cannot carry
     */
    public function save(array $changes): AiOperatingParameters
    {
        // Step 1: every change fits its definition
        $errors = [];
        foreach ($changes as $name => $value) {
            $definition = AiOperatingParameterCatalog::find((string) $name);
            if ($definition === null || ($value !== null && ! $definition->accepts($value))) {
                $errors[$name] = __('The value is outside the allowed range.');
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Step 2: the resulting document fits the queue
        $document = array_filter([...$this->current()->overrides(), ...$changes], static fn (mixed $value, string|int $name): bool => $value !== null && $value != AiOperatingParameterCatalog::find((string) $name)?->default(), ARRAY_FILTER_USE_BOTH);
        $parameters = new AiOperatingParameters($document);
        $violations = AiOperatingParameterRules::violations(
            $parameters,
            1 + AiFallbackModel::query()->count(),
            $this->queueSetting('ai-assistant.queue.process_timeout_seconds'),
            $this->queueSetting('queue.connections.'.config('queue.default').'.retry_after'),
        );
        if ($violations !== []) {
            throw ValidationException::withMessages(array_map(static fn (string $text): array => [$text], $violations));
        }

        // Step 3: store
        $row = AiOperatingParameterSetting::query()->first() ?? new AiOperatingParameterSetting;
        $row->values = $document;
        $row->save();

        return $parameters;
    }

    private function queueSetting(string $key): ?int
    {
        $value = config($key);

        return $value === null ? null : (int) $value;
    }
}
