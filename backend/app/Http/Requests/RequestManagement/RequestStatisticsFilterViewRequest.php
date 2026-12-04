<?php

declare(strict_types=1);

namespace App\Http\Requests\RequestManagement;

use App\Enums\FilterViewVisibility;
use App\Enums\RequestManagementReportRowMode;
use App\Http\Requests\Concerns\ValidatesFilterViewRecipients;
use App\RequestManagement\RequestModule;
use App\Services\RequestManagement\Report\ReportBranchResolver;
use App\Services\RequestManagement\Report\ReportOperatorAvailabilityResolver;
use App\Services\RequestManagement\Report\ReportSiteAvailabilityResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates POST /api/request-management/report/filter-views (spec 0454):
 * a name unique per user, the visibility, and the report selection validated
 * against the SAME allow-lists as the report itself (D-7, RequestReportRequest).
 * `operator_keys`/`site_keys` null or absent mean "every one" (D-2).
 * `recipient_ids` for a filter shared with specific people (spec 0455).
 *
 * Authorization stays in the controller (statistics gate, publish permission
 * for `shared`/`users`).
 */
class RequestStatisticsFilterViewRequest extends FormRequest
{
    use ValidatesFilterViewRecipients;

    public const int NAME_MAX_LENGTH = 80;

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
            ...$this->recipientRules(),
            'name' => [
                'required',
                'string',
                'max:'.self::NAME_MAX_LENGTH,
                Rule::unique('report_filter_views', 'name')->where('user_id', $this->user()?->id),
            ],
            'visibility' => ['required', Rule::enum(FilterViewVisibility::class)],
            'filters' => ['required', 'array'],
            'filters.category_keys' => ['required', 'array', 'min:1'],
            'filters.category_keys.*' => ['required', 'string', 'distinct', Rule::in(app(ReportBranchResolver::class)->keys())],
            'filters.row_mode' => ['required', 'string', Rule::enum(RequestManagementReportRowMode::class)],
            'filters.operator_keys' => ['nullable', 'array', 'min:1'],
            // The allow-lists cost a query: resolved only when a list was sent.
            'filters.operator_keys.*' => ['required', 'string', 'distinct', Rule::in(
                $this->filled('filters.operator_keys') ? $this->allowedOperatorKeys() : [],
            )],
            'filters.site_keys' => ['nullable', 'array', 'min:1'],
            'filters.site_keys.*' => ['required', 'string', 'distinct', Rule::in(
                $this->filled('filters.site_keys') ? $this->allowedSiteKeys() : [],
            )],
        ];
    }

    public function nameInput(): string
    {
        return trim((string) $this->validated('name'));
    }

    public function visibilityInput(): FilterViewVisibility
    {
        return FilterViewVisibility::from((string) $this->validated('visibility'));
    }

    /**
     * The selection in its stored shape: only the contract keys, the two
     * narrowing lists as null when "every one".
     *
     * @return array{category_keys: array<int, string>, row_mode: string, operator_keys: array<int, string>|null, site_keys: array<int, string>|null}
     */
    public function filtersInput(): array
    {
        $filters = (array) $this->validated('filters');

        return [
            'category_keys' => array_values(array_map(strval(...), $filters['category_keys'])),
            'row_mode' => (string) $filters['row_mode'],
            'operator_keys' => $this->keyList($filters['operator_keys'] ?? null),
            'site_keys' => $this->keyList($filters['site_keys'] ?? null),
        ];
    }

    /**
     * @return array<int, string>|null
     */
    private function keyList(mixed $keys): ?array
    {
        return is_array($keys) ? array_values(array_map(strval(...), $keys)) : null;
    }

    /**
     * @return array<int, string>
     */
    private function allowedOperatorKeys(): array
    {
        return array_column(
            app(ReportOperatorAvailabilityResolver::class)->available($this->user(), RequestModule::fromRequest($this)),
            'key',
        );
    }

    /**
     * @return array<int, string>
     */
    private function allowedSiteKeys(): array
    {
        return array_column(
            app(ReportSiteAvailabilityResolver::class)->available($this->user(), RequestModule::fromRequest($this)),
            'key',
        );
    }
}
