<?php

declare(strict_types=1);

namespace App\Http\Requests\Tree;

use App\Enums\TreeDimension;
use App\Services\Tree\TreeBuilder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates GET /api/{module}/tree/records (specs 0445 D-15, 0447): the path of
 * an "Albero" node (`<dimension>:<key>` steps on the module's levels, each
 * dimension once, none for the Totale row) and the optional parent category of
 * the menu page. The resource permission is checked in TreeRecordsController.
 */
class TreeRecordsRequest extends FormRequest
{
    use ResolvesTreeSource;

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
        $dimensions = implode('|', $this->dimensionValues());
        $separator = TreeBuilder::STEP_SEPARATOR;

        return [
            'path' => ['sometimes', 'array', 'max:'.TreeBuilder::MAX_LEVELS],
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
     * @return array<int, array{0: TreeDimension, 1: string}>
     */
    public function steps(): array
    {
        /** @var array<int, string> $path */
        $path = $this->validated('path') ?? [];

        return array_map(static function (string $step): array {
            [$dimension, $key] = explode(TreeBuilder::STEP_SEPARATOR, $step, 2);

            return [TreeDimension::from($dimension), $key];
        }, array_values($path));
    }
}
