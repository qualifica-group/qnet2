<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

/**
 * One operating parameter of the assistant (spec 0456, ADR 0029): the only source for the validation of
 * the saved value and for the field of the "Avanzate" form. `name` is the path of the value under
 * `config('ai-assistant')`, so the default is the value in force today.
 */
final readonly class AiOperatingParameterDefinition
{
    public const string TYPE_INT = 'int';

    public const string TYPE_FLOAT = 'float';

    public function __construct(
        public string $name,
        public string $type,
        public int|float $min,
        public int|float $max,
        public string $unit,
        public string $group,
    ) {}

    public function default(): int|float
    {
        $value = config('ai-assistant.'.$this->name);

        return $this->type === self::TYPE_INT ? (int) $value : (float) $value;
    }

    public function accepts(mixed $value): bool
    {
        $typed = $this->type === self::TYPE_INT ? is_int($value) : (is_int($value) || is_float($value));

        return $typed && $value >= $this->min && $value <= $this->max;
    }

    /**
     * @return array{name: string, type: string, default: int|float, min: int|float, max: int|float, unit: string, group: string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'default' => $this->default(),
            'min' => $this->min,
            'max' => $this->max,
            'unit' => $this->unit,
            'group' => $this->group,
        ];
    }
}
