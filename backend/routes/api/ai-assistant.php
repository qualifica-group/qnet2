<?php

use App\Http\Controllers\AiAssistant\AiAssistantConfigController;
use App\Http\Controllers\AiAssistant\AiAssistantCostsController;
use App\Http\Controllers\AiAssistant\AiAssistantModelCatalogController;
use App\Http\Controllers\AiAssistant\AiAssistantSettingsController;
use App\Http\Controllers\AiAssistant\AiAttachmentController;
use App\Http\Controllers\AiAssistant\AiConversationController;
use App\Http\Controllers\AiAssistant\AiMessageController;
use App\Http\Controllers\AiAssistant\AiPreviewController;
use App\Http\Controllers\AiAssistant\AiProviderCatalogController;
use App\Http\Controllers\AiAssistant\AiRestrictionController;
use App\Http\Controllers\AiAssistant\AiServiceKeyController;
use App\Http\Controllers\AiAssistant\AiSpendLimitController;
use App\Http\Controllers\AiAssistant\AiTurnController;
use App\Http\Middleware\EnsureAiAssistantEnabled;
use App\Policies\AiConversationPolicy;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AI assistant (spec 0347)
|--------------------------------------------------------------------------
|
| Required from WITHIN the auth:sanctum group of routes/api.php. The whole
| prefix needs the `ai-assistant.use` permission; conversation ownership is
| enforced per record by AiConversationPolicy. No throttle (backend.md §2).
| /config stays reachable so the UI learns which surfaces are on (D-16);
| everything else answers 404 while both surfaces are off.
|
*/

// Specs 0433, 0457, 0458: settings, model lists, costs, restrictions and spend limits for the `super-admin` only (no assignable permission);
// they do not depend on the surface switches, so the admin can fix them while the assistant is off.
Route::prefix('ai-assistant')->middleware('super-admin')->group(function () {
    Route::get('settings', [AiAssistantSettingsController::class, 'show']);
    Route::put('settings/{section}', [AiAssistantSettingsController::class, 'update']);
    Route::get('models', [AiAssistantModelCatalogController::class, 'index']);
    Route::get('catalog/providers', [AiProviderCatalogController::class, 'index']);
    Route::get('costs', [AiAssistantCostsController::class, 'index']);
    Route::put('service-keys/{service}', [AiServiceKeyController::class, 'update']);
    Route::delete('service-keys/{service}', [AiServiceKeyController::class, 'destroy']);
    Route::get('restrictions/roles', [AiRestrictionController::class, 'roles']);
    Route::put('restrictions/roles', [AiRestrictionController::class, 'updateRoles']);
    Route::get('restrictions/users', [AiRestrictionController::class, 'users']);
    Route::put('restrictions/users', [AiRestrictionController::class, 'updateUsers']);
    Route::get('spend-limits/company', [AiSpendLimitController::class, 'company']);
    Route::put('spend-limits/company', [AiSpendLimitController::class, 'updateCompany']);
    Route::post('spend-limits/company/reset', [AiSpendLimitController::class, 'resetCompany']);
    Route::get('spend-limits/functions', [AiSpendLimitController::class, 'functions']);
    Route::put('spend-limits/functions', [AiSpendLimitController::class, 'updateFunctions']);
    Route::post('spend-limits/functions/{businessFunction}/reset', [AiSpendLimitController::class, 'resetFunction']);
    Route::get('spend-limits/users', [AiSpendLimitController::class, 'users']);
    Route::put('spend-limits/users', [AiSpendLimitController::class, 'updateUsers']);
    Route::post('spend-limits/users/{user}/reset', [AiSpendLimitController::class, 'resetUser']);
});

Route::prefix('ai-assistant')->middleware('can:'.AiConversationPolicy::PERMISSION)->group(function () {
    Route::get('config', AiAssistantConfigController::class);

    Route::middleware(EnsureAiAssistantEnabled::class)->group(function () {
        Route::get('conversations', [AiConversationController::class, 'index']);
        Route::post('conversations', [AiConversationController::class, 'store']);
        Route::get('conversations/{conversation}', [AiConversationController::class, 'show']);
        Route::delete('conversations/{conversation}', [AiConversationController::class, 'destroy']);
        Route::post('conversations/{conversation}/messages', [AiMessageController::class, 'store']);

        Route::scopeBindings()->get(
            'conversations/{conversation}/turns/{turn}',
            [AiTurnController::class, 'show'],
        );

        Route::scopeBindings()->post(
            'conversations/{conversation}/turns/{turn}/confirm',
            [AiPreviewController::class, 'confirm'],
        );

        Route::scopeBindings()->post(
            'conversations/{conversation}/turns/{turn}/cancel',
            [AiPreviewController::class, 'cancel'],
        );

        Route::scopeBindings()->get(
            'messages/{message}/attachments/{attachment}',
            [AiAttachmentController::class, 'download'],
        );
    });
});
