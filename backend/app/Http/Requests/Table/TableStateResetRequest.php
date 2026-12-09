<?php

declare(strict_types=1);

namespace App\Http\Requests\Table;

use App\Http\Requests\Table\Concerns\ValidatesCategoryBranchScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates DELETE /api/tables/{domain}/preferences and /filters: the OPTIONAL
 * category tab the reset applies to (spec 0452), as a query parameter. Without
 * one the grid-level state is reset ("Tutte", and every grid without tabs).
 *
 * Authorization stays in the controller via the definition's viewAny.
 */
class TableStateResetRequest extends FormRequest
{
    use ValidatesCategoryBranchScope;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('product_categories', 'id')],
            ...$this->categoryBranchRules(),
        ];
    }

    public function productCategoryId(): ?int
    {
        $value = $this->validated('product_category_id');

        return $value === null ? null : (int) $value;
    }
}
