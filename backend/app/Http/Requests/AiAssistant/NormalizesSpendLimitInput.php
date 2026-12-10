<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

/**
 * Brings the JSON numbers of a spend limit form to the types the services take (spec 0458): amounts as strings, ids as integers.
 * A value that is not a number is left as it is, for the rules to refuse.
 */
trait NormalizesSpendLimitInput
{
    /**
     * @param  list<string>  $amountKeys  amounts at the top of the body
     * @param  list<string>  $rowAmountKeys  amounts of each row of `items`
     */
    protected function normalizeSpendLimitInput(array $amountKeys, array $rowAmountKeys = []): void
    {
        $input = $this->only($amountKeys);
        $input = array_map(fn (mixed $value): mixed => $this->amountAsString($value), $input);

        if (is_array($this->input('items'))) {
            $input['items'] = array_map(fn (mixed $row): mixed => is_array($row) ? $this->normalizedRow($row, $rowAmountKeys) : $row, $this->input('items'));
        }

        $this->merge($input);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $amountKeys
     * @return array<string, mixed>
     */
    private function normalizedRow(array $row, array $amountKeys): array
    {
        if (isset($row['id']) && is_string($row['id']) && ctype_digit($row['id'])) {
            $row['id'] = (int) $row['id'];
        }
        foreach ($amountKeys as $key) {
            if (array_key_exists($key, $row)) {
                $row[$key] = $this->amountAsString($row[$key]);
            }
        }

        return $row;
    }

    private function amountAsString(mixed $value): mixed
    {
        return is_int($value) || is_float($value) ? (string) $value : $value;
    }
}
