<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiAction;
use App\Services\RoleAssignmentGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The rows of the roles changed in the page (spec 0457). Authorization is the `super-admin` route middleware.
 */
class SaveRoleRestrictionsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('roles', 'id')->where(fn ($query) => $query->where('name', '!=', RoleAssignmentGuard::PRIVILEGED_ROLE))],
            'items.*.forbidden' => ['present', 'array'],
            'items.*.forbidden.*' => ['distinct', Rule::enum(AiAction::class)],
        ];
    }
}
