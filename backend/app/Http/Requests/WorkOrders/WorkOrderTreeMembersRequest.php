<?php

declare(strict_types=1);

namespace App\Http\Requests\WorkOrders;

use App\Enums\WorkOrderTreeDimension;
use App\Services\WorkOrders\Tree\WorkOrderTreeBuilder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates GET /api/work-orders/tree/work-orders (spec 0445, D-15): the path
 * of an Albero node (`<dimension>:<key>` steps, each dimension once, none for
 * the Totale row) and the optional parent category of the menu page. The
 * resource permission is checked in WorkOrderTreeMembersController.
 */
class WorkOrderTreeMembersRequest extends FormRequest
{
    /** A step key: an id, an enum value or "none". */
    private const string KEY_PATTERN = '[a-z0-9_]+';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $dimensions = implode('|', WorkOrderTreeDimension::values());
        $separator = WorkOrderTreeBuilder::STEP_SEPARATOR;

        return [
            'path' => ['sometimes', 'array', 'max:'.WorkOrderTreeBuilder::MAX_LEVELS],
            'path.*' => ['required', 'string', "regex:/^({$dimensions}){$separator}".self::KEY_PATTERN.'$/'],
            'parent_category' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $dimensions = array_map(static fn (array $step): string => $step[0]->value, $this->steps());

            if (count($dimensions) !== count(array_unique($dimensions))) {
                $validator->errors()->add('path', 'Each level may appear once in the path.');
            }
        });
    }

    /**
     * @return array<int, array{0: WorkOrderTreeDimension, 1: string}>
     */
    public function steps(): array
    {
        /** @var array<int, string> $path */
        $path = $this->validated('path') ?? [];

        return array_map(static function (string $step): array {
            [$dimension, $key] = explode(WorkOrderTreeBuilder::STEP_SEPARATOR, $step, 2);

            return [WorkOrderTreeDimension::from($dimension), $key];
        }, array_values($path));
    }

    public function parentCategoryId(): ?int
    {
        $value = $this->validated('parent_category');

        return $value === null ? null : (int) $value;
    }
}
