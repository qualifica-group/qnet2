<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiAction;
use App\Models\User;
use App\Services\RoleAssignmentGuard;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The rows of the people changed in the page (spec 0457). Authorization is the `super-admin` route middleware.
 * A person who is not active, a technical user or a `super-admin` is refused.
 */
class SaveUserRestrictionsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $actions = AiAction::values();

        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where(fn ($query) => $query->where('is_active', true)->where('is_service_account', false))],
            'items.*.overrides' => ['required', 'array:'.implode(',', $actions), 'required_array_keys:'.implode(',', $actions)],
            'items.*.overrides.*' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $ids = array_filter(array_column((array) $this->input('items'), 'id'), 'is_int');
            $privileged = User::query()->role(RoleAssignmentGuard::PRIVILEGED_ROLE)->whereIn('id', $ids)->pluck('id')->all();

            foreach ((array) $this->input('items') as $index => $item) {
                if (in_array($item['id'] ?? null, $privileged, true)) {
                    $validator->errors()->add("items.{$index}.id", __('validation.exists', ['attribute' => 'id']));
                }
            }
        }];
    }
}
