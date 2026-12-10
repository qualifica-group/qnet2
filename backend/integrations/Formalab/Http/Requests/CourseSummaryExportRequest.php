<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Requests;

use App\Http\Requests\Export\CreateExportRequest;
use App\Models\WorkOrder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Integrations\Formalab\Services\CategoryFieldMapResolver;

/**
 * Grid state of the "Riepilogo corsi formazione" download (spec 0456): the generic export's own
 * state validation over the `work-orders` domain (route default), without `format`/`columns`, plus
 * the page scope. The file carries the commesse costs, so `viewCosts` is needed on top of `export`.
 * It starts only from the page of a training parent category: a root linked to Formalab (D-8).
 */
class CourseSummaryExportRequest extends CreateExportRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && Gate::forUser($user)->allows('export', WorkOrder::class)
            && $user->can('work-orders.viewCosts');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Arr::except(parent::rules(), ['format', 'columns', 'columns.*.colId', 'columns.*.header']),
            'columns' => ['sometimes', 'array'],
            'productCategoryBranchId' => ['required', 'integer', Rule::in(app(CategoryFieldMapResolver::class)->enabledRootIds())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'productCategoryBranchId.required' => __('formalab::messages.course_summary.training_page_only'),
            'productCategoryBranchId.in' => __('formalab::messages.course_summary.training_page_only'),
        ];
    }

    /**
     * The grid state and page scope the commesse are selected with.
     *
     * @return array<string, mixed>
     */
    public function gridState(): array
    {
        return $this->safe()->only(['sortModel', 'filterModel', 'advancedFilters', 'customFilterRules', 'search', 'productCategoryBranchId', 'work_order_type']);
    }
}
