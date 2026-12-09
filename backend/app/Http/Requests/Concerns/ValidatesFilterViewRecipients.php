<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Enums\FilterViewVisibility;
use Illuminate\Validation\Rule;

/**
 * The recipients of a saved filter shared with specific people (spec 0455
 * D-6): required with `visibility: users`, existing distinct users, never the
 * owner. Shared by the tables' and the statistics' filter-view requests.
 */
trait ValidatesFilterViewRecipients
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function recipientRules(): array
    {
        return [
            'recipient_ids' => [
                Rule::requiredIf(fn (): bool => $this->input('visibility') === FilterViewVisibility::Users->value),
                'nullable',
                'array',
                'min:1',
            ],
            'recipient_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id'),
                Rule::notIn([$this->user()?->id]),
            ],
        ];
    }

    /**
     * @return array<int, int>
     */
    public function recipientIdsInput(): array
    {
        return array_values(array_map(intval(...), (array) $this->validated('recipient_ids', [])));
    }
}
