<?php

declare(strict_types=1);

namespace App\Http\Requests\SystemSettings;

use App\Services\Navigation\ParentCategoryMenus;
use App\Services\Navigation\ParentCategoryMenuSettings;
use App\Tables\Shared\ParentCategoryListModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates PUT /api/system-settings/parent-category-menus/{module} (spec
 * 0440): the menu's parent categories in display order, each with its switch.
 * Every id must be one of the menu's candidates (active parent categories of
 * its area, [OLD] ones included). Authorization is the `super-admin` route middleware.
 */
class UpdateParentCategoryMenuRequest extends FormRequest
{
    /** Upper bound on the list: far above the parent categories of a menu. */
    private const int MAX_ENTRIES = 500;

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
            'entries' => ['present', 'array', 'max:'.self::MAX_ENTRIES],
            'entries.*.product_category_id' => ['required', 'integer', 'distinct', Rule::in($this->candidateIds())],
            'entries.*.is_enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, int>
     */
    private function candidateIds(): array
    {
        $module = $this->route('module');
        $menu = $module instanceof ParentCategoryListModule ? app(ParentCategoryMenus::class)->find($module) : null;

        return $menu === null ? [] : app(ParentCategoryMenuSettings::class)->candidateIds($menu['area']);
    }
}
