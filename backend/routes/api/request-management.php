<?php

use App\Http\Controllers\Quotes\QuoteRegistryTransferController;
use App\Http\Controllers\RequestManagement\CategoryTabPreferencesController;
use App\Http\Controllers\RequestManagement\ProductCategoryTabsController;
use App\Http\Controllers\RequestManagement\RequestManagementController;
use App\Http\Controllers\RequestManagement\RequestManagementDashboardController;
use App\Http\Controllers\RequestManagement\RequestManagementReportController;
use App\Http\Controllers\RequestManagement\RequestStatisticsCategoryPreferencesController;
use App\Http\Controllers\RequestManagement\RequestStatisticsColumnStatusesController;
use App\Http\Controllers\RequestManagement\RequestStatisticsFilterViewsController;
use App\Http\Controllers\RequestManagement\RequestStatisticsFormatRulesController;
use App\RequestManagement\RequestModule;
use Illuminate\Support\Facades\Route;

// Request Management work panel (spec 0049; migrated onto the Quote by spec
// 0086).
//
// Dedicated create/show/update/delete plus bulk-assign endpoints for the
// operative "Gestione Richieste" panel: the record IS a Quote (spec 0086,
// D-1/D-2 — a grid row is a `quotes` record, not an `opportunities` one any
// more), but authorization/scoping run through the request-management
// permission set (RequestManagementPolicy/Scope), never the opportunities or
// quotes CRUD. Required from routes/api.php INSIDE the existing
// `auth:sanctum` group, so both routes inherit that middleware/prefix
// context. No list/export/activity route here: those are served by the
// generic tables/exports/activity-log framework (ADR 0002).
//
// Line comments only in this file, deliberately: a block comment (`/* */`)
// citing a permission-key glob like `resource.*` is one stray `/` away from
// closing itself early and invalidating the whole file (every route in it
// silently disappears, booting no error until something 404s).
//
// Spec 0130: every route below is registered once PER `RequestModule` case
// (`request-management/...` AND `enrollee-management/...`) with a loop over
// literal path segments — never a `{requestModule}` wildcard segment
// (constraints: "path letterali, niente segmento jolly") — so a 404 on an
// unknown module surfaces as a routing failure, not a controller one. Each
// route carries its module on `->defaults(RequestModule::ROUTE_DEFAULT, ...)`
// so `RequestModule::fromRequest()` resolves it server-side from the MATCHED
// route, never from client input (constraints). `store`/`formContext` are
// registered ONLY for a module whose `allowsCreate()` is true (D-8): Gestione
// Iscritti has no creation surface, so those two paths never exist under
// `enrollee-management` — not even for a super-admin (AC-018).
foreach (RequestModule::cases() as $module) {
    // Declared BEFORE the {quote} routes: a POST to the literal segment must
    // never be swallowed by the wildcard.
    Route::post("{$module->value}/assign-operators", [RequestManagementController::class, 'assignOperators'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    // Spec 0104 (direttiva utente 2026-09-07, moved onto position 1 by the
    // direttiva utente 2026-09-08): the bulk GA1 assignment, the Sede-less
    // sibling of assign-operators above. Same "declared before the
    // wildcard" rule as every literal segment in this file.
    Route::post("{$module->value}/assign-manager-ga1", [RequestManagementController::class, 'assignManagerGa1'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    // Spec 0079: same "declared before the wildcard" rule as assign-operators
    // above — a POST to this literal segment must never be swallowed by the
    // GET/PUT/DELETE `{quote}` routes.
    Route::post("{$module->value}/transfer", [RequestManagementController::class, 'transfer'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    // Spec 0064 (M3): the category tab strip's data source — declared BEFORE
    // GET {module}/{quote} for the same reason as assign-operators above,
    // otherwise "product-categories" is swallowed by the wildcard's route
    // model binding.
    Route::get("{$module->value}/product-categories", ProductCategoryTabsController::class)
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    // Spec 0184: the actor's favourite categories on that strip. Same
    // "declared before the wildcard" rule.
    Route::get("{$module->value}/category-tab-preferences", [CategoryTabPreferencesController::class, 'show'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    Route::put("{$module->value}/category-tab-preferences", [CategoryTabPreferencesController::class, 'update'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);

    // Spec 0130, D-8: no creation surface at all for a module that does not
    // allow it — Gestione Iscritti's rows come to exist only by a status
    // transition, never a POST here (AC-018).
    if ($module->allowsCreate()) {
        // User directive 2026-08-07: the create form's "Informazioni
        // aggiuntive" preview. Same "declared before the wildcard" rule as
        // every literal segment above.
        Route::post("{$module->value}/form-context", [RequestManagementController::class, 'formContext'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0057: the bare POST, gated by `{module}.create` — no {quote}
        // to conflict with (creation), but declared here too for consistency
        // with the file's own convention.
        Route::post($module->value, [RequestManagementController::class, 'store'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    }

    // Spec 0185 D-1: the statistics (dashboard + report) belong to Gestione
    // Richieste only — Gestione Iscritti registers none of these routes, so
    // they 404 there instead of answering an unused surface.
    if ($module->hasStatistics()) {
        // Spec 0106: the CSV report's own create/poll/download endpoints. Same
        // "declared before the wildcard" rule as every literal segment above.
        Route::post("{$module->value}/report", [RequestManagementReportController::class, 'store'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0106 rev-2 (D-14): the branch picker's data source. Declared
        // BEFORE report/{exportRun} below — otherwise this literal segment is
        // swallowed by that route's own wildcard, resolving to show() with
        // exportRun="categories".
        Route::get("{$module->value}/report/categories", [RequestManagementReportController::class, 'categories'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0107 (D-1/D-5): the dashboard's own synchronous endpoint — same
        // "declared before report/{exportRun}" rule as report/categories above.
        Route::get("{$module->value}/report/dashboard", RequestManagementDashboardController::class)
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);

        // Spec 0108: the GA2 Operatore the report may be filtered by. Same
        // "declared before report/{exportRun}" rule as the two literal segments above.
        Route::get("{$module->value}/report/operators", [RequestManagementReportController::class, 'operators'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0112: the Sede operativa the report may be filtered by. Same
        // "declared before report/{exportRun}" rule as the three literal segments above.
        Route::get("{$module->value}/report/sites", [RequestManagementReportController::class, 'sites'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0385: the statistics strip's favourite categories, under the
        // statistics permission rather than the module's own (spec 0184). Same
        // "declared before report/{exportRun}" rule as the literal segments above.
        Route::get("{$module->value}/report/category-tab-preferences", [RequestStatisticsCategoryPreferencesController::class, 'show'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        Route::put("{$module->value}/report/category-tab-preferences", [RequestStatisticsCategoryPreferencesController::class, 'update'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0391: which statuses the status-based columns count. Same
        // "declared before report/{exportRun}" rule as the literal segments above.
        Route::get("{$module->value}/report/column-statuses", [RequestStatisticsColumnStatusesController::class, 'show'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        Route::put("{$module->value}/report/column-statuses", [RequestStatisticsColumnStatusesController::class, 'update'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0453: the conditional formatting rules. Same "declared before
        // report/{exportRun}" rule as the literal segments above.
        Route::get("{$module->value}/report/format-rules", [RequestStatisticsFormatRulesController::class, 'show'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        Route::put("{$module->value}/report/format-rules", [RequestStatisticsFormatRulesController::class, 'update'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // Spec 0454: the saved statistics filters. Same "declared before
        // report/{exportRun}" rule as the literal segments above.
        Route::get("{$module->value}/report/filter-views", [RequestStatisticsFilterViewsController::class, 'index'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        Route::post("{$module->value}/report/filter-views", [RequestStatisticsFilterViewsController::class, 'store'])
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        Route::delete("{$module->value}/report/filter-views/{reportFilterView}", [RequestStatisticsFilterViewsController::class, 'destroy'])
            ->whereNumber('reportFilterView')
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        // ->whereNumber() on top of the declaration order (rev-2 routing_trap):
        // the order alone works until the file gets reorganised, the constraint
        // does not.
        Route::get("{$module->value}/report/{exportRun}", [RequestManagementReportController::class, 'show'])
            ->whereNumber('exportRun')
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
        Route::get("{$module->value}/report/{exportRun}/download", [RequestManagementReportController::class, 'download'])
            ->whereNumber('exportRun')
            ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    }

    // Spec 0404, part B: move the offer to another anagrafica, under this
    // module's own permission set.
    Route::post("{$module->value}/{quote}/transfer-registry", [QuoteRegistryTransferController::class, 'forRequestModule'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);

    Route::get("{$module->value}/{quote}", [RequestManagementController::class, 'show'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    Route::delete("{$module->value}/{quote}", [RequestManagementController::class, 'destroy'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
    Route::match(['put', 'patch'], "{$module->value}/{quote}", [RequestManagementController::class, 'update'])
        ->defaults(RequestModule::ROUTE_DEFAULT, $module->value);
}
