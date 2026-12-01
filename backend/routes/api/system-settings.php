<?php

/*
|--------------------------------------------------------------------------
| System settings (spec 0440)
|--------------------------------------------------------------------------
|
| Required from WITHIN the `auth:sanctum` group of routes/api.php; every route
| is super-admin only. {module} binds to ParentCategoryListModule (unknown
| value -> 404).
|
*/

use App\Http\Controllers\SystemSettings\ParentCategoryMenuSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('super-admin')->group(function () {
    Route::get('system-settings/parent-category-menus', [ParentCategoryMenuSettingsController::class, 'index']);
    Route::put('system-settings/parent-category-menus/{module}', [ParentCategoryMenuSettingsController::class, 'update']);
});
