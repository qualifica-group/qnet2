<?php

use App\Http\Controllers\QuoteOfferLines\QuoteOfferLineForSelectController;
use App\Http\Controllers\Tree\TreeController;
use App\Http\Controllers\Tree\TreeRecordsController;
use App\Http\Controllers\WorkOrders\WorkOrderController;
use App\Http\Controllers\WorkOrders\WorkOrderCopyQuoteAttributesController;
use App\Http\Controllers\WorkOrders\WorkOrderForSelectController;
use App\Http\Controllers\WorkOrders\WorkOrderRequestUpdateController;
use App\Http\Controllers\WorkOrders\WorkOrderTaskTemplateReloadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Work Orders / "Commesse" (spec 0093)
|--------------------------------------------------------------------------
|
| Extracted out of routes/api.php from the start (file-size split,
| engineering.md §6), mirroring routes/api/quotes.php. Required from
| routes/api.php INSIDE the existing `auth:sanctum` group, so every route
| below inherits that same middleware/prefix context.
|
| next-code (D-1) and quote-offer-lines/for-select (D-8) are declared ABOVE
| work-orders/{workOrder} so their literal segments win over the
| route-model-binding wildcard (mirrors quotes/next-code).
*/

// Spec 0101 (T-04b): the Commessa option list the Task form's `work_order_id`
// picker consumes — spec 0093 never shipped one. Declared ABOVE
// work-orders/{workOrder} so the literal segment wins over the
// route-model-binding wildcard. Gated by auth:sanctum only (ADR 0011), but
// the rows are narrowed by WorkOrderVisibilityScope inside the Service, the
// same scope WorkOrdersTableDefinition::baseQuery() applies to the grid.
Route::get('work-orders/for-select', WorkOrderForSelectController::class);

Route::get('work-orders/next-code', [WorkOrderController::class, 'nextCode']);

// Specs 0445, 0447: the "Albero" of the Commesse page (authorized in the controller, WorkOrderPolicy::viewAny).
Route::get('work-orders/tree', TreeController::class)->defaults('module', 'work-orders');
Route::get('work-orders/tree/records', TreeRecordsController::class)->defaults('module', 'work-orders');
// The same "Albero" on Commesse di Progetto (user request 2026-12-09, gated by project-work-orders.viewAny).
Route::get('project-work-orders/tree', TreeController::class)->defaults('module', 'project-work-orders');
Route::get('project-work-orders/tree/records', TreeRecordsController::class)->defaults('module', 'project-work-orders');

// D-8: the selection-row endpoint feeding the WorkOrder form's multi-select,
// scoped to ONE quote's own REVENUE lines. Own top-level slug (not nested
// under work-orders/quotes): the semantics ("only offer lines of ONE quote")
// are narrow and the name must say so.
Route::get('quote-offer-lines/for-select', QuoteOfferLineForSelectController::class);

// Spec 0098, D-7: live preview of the dynamic "Informazioni aggiuntive" the
// composed `quote_line_ids` resolve to, for BOTH the WorkOrder form and the
// Contract's "Programma" dialog — declared ABOVE work-orders/{workOrder} so
// the literal segment wins over the route-model-binding wildcard (mirrors
// quotes/form-context).
Route::post('work-orders/form-context', [WorkOrderController::class, 'formContext']);

// WorkOrders CRUD. Authorization (work-orders.view/create/update/delete) is
// enforced server-side in WorkOrderController via WorkOrderPolicy on every
// endpoint.
Route::get('work-orders/{workOrder}', [WorkOrderController::class, 'show']);
Route::post('work-orders', [WorkOrderController::class, 'store']);
// Spec 0431: a project commessa born without any offer (authorized in the controller, WorkOrderPolicy::create).
Route::post('project-work-orders', [WorkOrderController::class, 'storeStandaloneProject']);
Route::match(['put', 'patch'], 'work-orders/{workOrder}', [WorkOrderController::class, 'update']);
Route::delete('work-orders/{workOrder}', [WorkOrderController::class, 'destroy']);

// Spec 0352: "Richiedi aggiornamento", notifications only (the record is never written).
Route::post('work-orders/{workOrder}/request-update', WorkOrderRequestUpdateController::class);

// Spec 0404 D-D2: "Copia dati dall'offerta", fills only the empty flexible fields.
Route::post('work-orders/{workOrder}/copy-quote-attributes', WorkOrderCopyQuoteAttributesController::class);

// Spec 0399: load or reload the Modello di Task, replacing the previous one's tasks.
Route::post('work-orders/{workOrder}/task-template/reload', WorkOrderTaskTemplateReloadController::class);

// Task board + "Fasi" (spec 0146): nested here rather than required directly
// from routes/api.php (which sits at engineering.md §6's own 500-line hard
// limit already) — required from WITHIN this file so every route in it still
// inherits the SAME `auth:sanctum` group api.php's own require already
// established, exactly as if inlined there.
require __DIR__.'/work-order-task-board.php';

// Commessa emails (spec 0175): same file-size-split reasoning as
// work-order-task-board.php above.
require __DIR__.'/work-order-emails.php';

// Commessa costs (spec 0190): same file-size-split reasoning as above.
require __DIR__.'/work-order-costs.php';

// Commessa proforma/invoices read-only view (spec 0282): same reasoning as above.
require __DIR__.'/work-order-invoices.php';

// Commessa segnatempo read-only view (spec 0467): same reasoning as above.
require __DIR__.'/work-order-time-entries.php';

// Commessa contract data and line payments (spec 0201): same file-size-split
// reasoning as above.
require __DIR__.'/work-order-contract-data.php';

// Manual progress entries (spec 0321).
require __DIR__.'/work-order-progress.php';

// Phase history (spec 0459).
require __DIR__.'/work-order-phase-changes.php';

// Project work order chat (spec 0359).
require __DIR__.'/work-order-chat.php';

// Project work order notes page (spec 0420).
require __DIR__.'/work-order-page.php';
