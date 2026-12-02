<?php

use App\Http\Controllers\Opportunities\OpportunityController;
use App\Http\Controllers\Opportunities\OpportunityForSelectController;
use App\Http\Controllers\Opportunities\OpportunityOpenCheckController;
use App\Http\Controllers\Tree\TreeController;
use App\Http\Controllers\Tree\TreeRecordsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Opportunities (spec 0040)
|--------------------------------------------------------------------------
|
| Extracted out of routes/api.php (file-size split, engineering.md §6 — the
| host file is already near the 500-line hard limit). Required from
| routes/api.php INSIDE the existing `auth:sanctum` group, so every route
| below inherits that same middleware/prefix context.
|
| for-select (spec 0059/MT-10): initially out of scope (spec 0040), added to
| feed the `rewarded-referents` "opportunity" advanced filter. Declared
| ABOVE opportunities/{opportunity} so the literal segment wins over the
| route-model-binding wildcard (mirrors leads/for-select, products/for-select).
*/

Route::get('opportunities/for-select', OpportunityForSelectController::class);
// Spec 0447: the "Albero" of the Opportunita' page (authorized in the controller, OpportunityPolicy::viewAny).
Route::get('opportunities/tree', TreeController::class)->defaults('module', 'opportunities');
Route::get('opportunities/tree/records', TreeRecordsController::class)->defaults('module', 'opportunities');
// Spec 0396, D-6: read-only duplicate pre-check (POST, so no wildcard clash).
Route::post('opportunities/open-check', OpportunityOpenCheckController::class);

// Opportunities CRUD. Authorization (opportunities.view/create/update/
// delete) is enforced server-side in OpportunityController via
// OpportunityPolicy on every endpoint.
Route::get('opportunities/{opportunity}', [OpportunityController::class, 'show']);
Route::post('opportunities', [OpportunityController::class, 'store']);
Route::match(['put', 'patch'], 'opportunities/{opportunity}', [OpportunityController::class, 'update']);
Route::delete('opportunities/{opportunity}', [OpportunityController::class, 'destroy']);
