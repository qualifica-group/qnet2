<?php

declare(strict_types=1);

namespace App\Http\Requests\Tree;

use App\Enums\TreeDimension;
use App\Services\Tree\TreeBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates GET /api/{module}/tree (specs 0445, 0447): one to five distinct
 * levels among the module's own and the optional parent category of the menu
 * page. The resource permission is checked in TreeController.
 */
class TreeRequest extends FormRequest
{
    use ResolvesTreeSource;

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
            'levels' => ['required', 'array', 'min:1', 'max:'.TreeBuilder::MAX_LEVELS],
            'levels.*' => ['required', 'string', 'distinct', Rule::in($this->dimensionValues())],
            'parent_category' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, TreeDimension>
     */
    public function levels(): array
    {
        /** @var array<int, string> $levels */
        $levels = $this->validated('levels');

        return array_map(static fn (string $level): TreeDimension => TreeDimension::from($level), array_values($levels));
    }
}
