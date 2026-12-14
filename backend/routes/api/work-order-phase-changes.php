<?php

use App\Http\Controllers\WorkOrders\WorkOrderPhaseChangeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Work Order phase history (spec 0459)
|--------------------------------------------------------------------------
|
| Required from routes/api/work-orders.php, inside the `auth:sanctum` group.
| No throttle (backend.md §2). Authorization (WorkOrderPolicy view) is enforced
| in the controller. The bulk read is the `work-order-phase-changes` table domain.
*/

Route::get('work-orders/{workOrder}/phase-changes', [WorkOrderPhaseChangeController::class, 'index']);
