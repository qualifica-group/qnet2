<?php

use App\Http\Controllers\DocumentiOk\DocumentiOkSettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DocumentiOk connection (spec 0403, D-2)
|--------------------------------------------------------------------------
|
| Single base URL + token used by the document checklists sync. Required from
| routes/api.php INSIDE the existing `auth:sanctum` group. No throttle
| (backend.md section 2). Authorization: document-checklists.manageConnection,
| enforced in the controller.
*/

Route::get('documenti-ok/settings', [DocumentiOkSettingsController::class, 'show']);
Route::put('documenti-ok/settings', [DocumentiOkSettingsController::class, 'update']);
Route::post('documenti-ok/settings/test', [DocumentiOkSettingsController::class, 'test']);

// Document requests of the work orders (spec 0428) go through the same connection.
require __DIR__.'/document-requests.php';
