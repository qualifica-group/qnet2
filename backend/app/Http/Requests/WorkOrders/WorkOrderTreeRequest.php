<?php

declare(strict_types=1);

namespace App\Http\Requests\WorkOrders;

use App\Enums\WorkOrderTreeDimension;
use App\Services\WorkOrders\Tree\WorkOrderTreeBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates GET /api/work-orders/tree (spec 0445): one to five distinct levels
 * and the optional parent category of the menu page. The resource permission is
 * checked in WorkOrderTreeController (WorkOrderPolicy::viewAny).
 */
class WorkOrderTreeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'levels' => ['required', 'array', 'min:1', 'max:'.WorkOrderTreeBuilder::MAX_LEVELS],
            'levels.*' => ['required', 'string', 'distinct', Rule::enum(WorkOrderTreeDimension::class)],
            'parent_category' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, WorkOrderTreeDimension>
     */
    public function levels(): array
    {
        /** @var array<int, string> $levels */
        $levels = $this->validated('levels');

        return array_map(static fn (string $level): WorkOrderTreeDimension => WorkOrderTreeDimension::from($level), array_values($levels));
    }

    public function parentCategoryId(): ?int
    {
        $value = $this->validated('parent_category');

        return $value === null ? null : (int) $value;
    }
}
