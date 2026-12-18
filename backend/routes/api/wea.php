<?php

/*
|--------------------------------------------------------------------------
| WeA adapter (spec 0464)
|--------------------------------------------------------------------------
|
| Registered by bootstrap/app.php under the `api/wea` prefix with the `api`,
| `auth:sanctum` and EnsureApiClientKey middleware. Each route replicates the
| legacy QNet `api/v2` endpoint of the same path, computed from qnet-2 data.
|
*/

use App\Http\Controllers\Wea\CustomerController;
use App\Http\Controllers\Wea\OfferController;
use App\Http\Controllers\Wea\OrderController;
use App\Http\Controllers\Wea\OrderStudentController;
use App\Http\Controllers\Wea\TrainingOpportunityController;
use Illuminate\Support\Facades\Route;

Route::get('customers', [CustomerController::class, 'index']);
Route::get('offers', [OfferController::class, 'index']);
Route::get('opportunities/formazione', [TrainingOpportunityController::class, 'index']);
Route::get('orders', [OrderController::class, 'index']);
Route::get('orders/by-qnet2/{qnet2Id}', [OrderController::class, 'showByQnet2Id'])->whereNumber('qnet2Id');
Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
Route::get('orders/{id}/students', [OrderStudentController::class, 'index'])->whereNumber('id');
Route::get('orders/by-qnet2/{qnet2Id}/students', [OrderStudentController::class, 'indexByQnet2Id'])->whereNumber('qnet2Id');
