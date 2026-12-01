<?php

declare(strict_types=1);

namespace App\Http\Controllers\SystemSettings;

use App\Enums\CategoryUsageArea;
use App\Enums\HttpStatusEnum;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\SystemSettings\UpdateParentCategoryMenuRequest;
use App\Services\Navigation\ParentCategoryMenus;
use App\Services\Navigation\ParentCategoryMenuSettings;
use App\Tables\Shared\ParentCategoryListModule;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET/PUT /api/system-settings/parent-category-menus (spec 0440): which parent
 * categories each list menu (Commesse, Opportunita', Offerte) shows and in
 * which order. The `super-admin` middleware on the routes is the authorization.
 */
class ParentCategoryMenuSettingsController extends BaseApiController
{
    public function __construct(
        private readonly ParentCategoryMenus $menus,
        private readonly ParentCategoryMenuSettings $settings,
    ) {}

    public function index(): JsonResponse
    {
        try {
            return $this->ok(['menus' => array_map($this->present(...), $this->menus->all())]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    public function update(UpdateParentCategoryMenuRequest $request, ParentCategoryListModule $module): JsonResponse
    {
        try {
            $menu = $this->menus->find($module);

            if ($menu === null) {
                return $this->fail('Menu not found', HttpStatusEnum::NOT_FOUND->value);
            }

            $this->settings->save($module, $request->validated('entries'));

            return $this->ok(['menu' => $this->present($menu)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['module' => $module->value]);
        }
    }

    /**
     * @param  array{module: ParentCategoryListModule, label: string, area: CategoryUsageArea|null}  $menu
     * @return array<string, mixed>
     */
    private function present(array $menu): array
    {
        return [
            'module' => $menu['module']->value,
            'label' => $menu['label'],
            'entries' => $this->settings->entries($menu['module'], $menu['area'])->all(),
        ];
    }
}
