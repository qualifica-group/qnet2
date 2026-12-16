<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Requests;

use App\Models\WorkOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The commesse selected in the Commesse grid for the bulk prospetto export
 * (spec 0460): the file carries their costs, so `viewCosts` is needed on top
 * of `export`; each commessa is re-checked against its own `viewCosts` later.
 */
class LearnerStatementsBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && Gate::forUser($user)->allows('export', WorkOrder::class)
            && $user->can('work-orders.viewCosts');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::max()],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.max' => __('formalab::messages.learner_statements.too_many', ['max' => self::max()]),
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map('intval', (array) $this->validated('ids')));
    }

    private static function max(): int
    {
        return (int) config('formalab.learner_statement.bulk_export_max');
    }
}
