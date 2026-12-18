<?php

declare(strict_types=1);

namespace App\Http\Requests\TimeEntries;

use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\Http\Requests\TimeEntries\Concerns\ValidatesTimeEntryFilters;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/time-entries/exports/active-users (spec 0444, D-3): the same
 * filters F as the filtered export, without `user_id`, since the report
 * covers every active user. `time-entries.exportActiveUsers` is authorized in
 * the controller.
 */
class ExportActiveUsersTimeEntriesRequest extends FormRequest
{
    use ValidatesTimeEntryFilters;

    private const string USER_FIELD = 'user_id';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_diff_key($this->timeEntryFilterRules(), [self::USER_FIELD => true]);
    }

    public function withValidator(Validator $validator): void
    {
        $this->withTimeEntryFilterValidation($validator);
    }

    public function filter(): TimeEntryFilterData
    {
        return $this->timeEntryFilterData();
    }
}
