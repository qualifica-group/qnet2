<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\Attribute;

/**
 * The legacy `progress.description` of a commessa ("Stato lavorazione" of the consultancy
 * flow): each flow of qnet-2 has its own `stato_consulenza[_<root>]` select attribute whose
 * option value is the legacy `progress.id` and whose label is its description (spec 0464).
 */
final class ConsultancyStatusLabels
{
    private const string CODE_PREFIX = 'stato_consulenza';

    /** @var array<string, array<string, string>>|null attribute code => option value => label */
    private ?array $labels = null;

    /**
     * @return list<string>
     */
    public function attributeCodes(): array
    {
        return array_keys($this->labels());
    }

    /**
     * The label of the first filled `stato_consulenza*` attribute, null when none is.
     *
     * @param  array<string, mixed>|null  $attributeValues  `work_orders.attribute_values`
     */
    public function labelOf(?array $attributeValues): ?string
    {
        foreach ($this->labels() as $code => $options) {
            $value = $attributeValues[$code] ?? null;

            if ($value !== null && $value !== '') {
                return $options[(string) $value] ?? null;
            }
        }

        return null;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function labels(): array
    {
        if ($this->labels !== null) {
            return $this->labels;
        }

        $labels = [];

        foreach (Attribute::query()->where('code', 'like', self::CODE_PREFIX.'%')->with('options')->orderBy('id')->get() as $attribute) {
            $labels[$attribute->code] = $attribute->options->pluck('label', 'value')->map(static fn (mixed $label): string => (string) $label)->all();
        }

        return $this->labels = $labels;
    }
}
