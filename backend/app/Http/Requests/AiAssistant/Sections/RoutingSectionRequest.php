<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use Illuminate\Validation\Rule;

/** Validation of the routing section. */
class RoutingSectionRequest extends SettingsSectionRequest
{
    private const array SORTS = ['throughput', 'price', 'latency'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'zdr' => ['sometimes', 'boolean'],
            'data_collection' => ['sometimes', Rule::in(['deny', 'allow'])],
            'require_parameters' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(self::SORTS)],
        ];
    }
}
