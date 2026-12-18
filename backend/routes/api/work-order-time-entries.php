<?php

use App\Http\Controllers\WorkOrders\WorkOrderTimeEntryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Work Order segnatempo view (spec 0467)
|--------------------------------------------------------------------------
|
| Required from routes/api/work-orders.php, so it inherits the same
| `auth:sanctum` group. Authorization is enforced server-side
| (WorkOrderPolicy::viewInvoices, cost behind time-entries.viewCost);
| read-only, no throttle (backend.md §2).
*/

Route::get('work-orders/{workOrder}/time-entries', [WorkOrderTimeEntryController::class, 'index']);
