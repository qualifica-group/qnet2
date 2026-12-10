<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use InvalidArgumentException;

/**
 * The operating parameters in force (spec 0456, ADR 0029): the saved values over the declared list, a
 * missing value taking its default, which is the value of `config/ai-assistant.php` today.
 */
final readonly class AiOperatingParameters
{
    /** @var array<string, int|float> */
    private array $overrides;

    /**
     * @param  array<string, mixed>  $values  saved document: name => value
     *
     * @throws InvalidArgumentException a name outside the list, or a value of the wrong type or outside the range
     */
    public function __construct(array $values = [])
    {
        foreach ($values as $name => $value) {
            $definition = AiOperatingParameterCatalog::find((string) $name);
            if ($definition === null || ! $definition->accepts($value)) {
                throw new InvalidArgumentException('An operating parameter is unknown or out of its range.');
            }
        }
        $this->overrides = $values;
    }

    public function get(string $name): int|float
    {
        $definition = AiOperatingParameterCatalog::find($name) ?? throw new InvalidArgumentException('Unknown operating parameter.');

        return $this->overrides[$name] ?? $definition->default();
    }

    /**
     * Every parameter with its value in force.
     *
     * @return array<string, int|float>
     */
    public function all(): array
    {
        $values = [];
        foreach (AiOperatingParameterCatalog::definitions() as $definition) {
            $values[$definition->name] = $this->get($definition->name);
        }

        return $values;
    }

    /**
     * Only what is saved, without the defaults: the document stored in the settings table.
     *
     * @return array<string, int|float>
     */
    public function overrides(): array
    {
        return $this->overrides;
    }
}
