<?php

use App\Http\Controllers\Webhooks\DocumentiOkWebhookController;
use App\Http\Middleware\VerifyDocumentiOkSignature;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Inbound webhooks (spec 0428)
|--------------------------------------------------------------------------
|
| Registered from bootstrap/app.php under the `api` middleware and the /api
| prefix, WITHOUT auth:sanctum: the caller is authenticated by the HMAC
| signature of the body. No throttle (backend.md section 2).
*/

Route::post('webhooks/documenti-ok', DocumentiOkWebhookController::class)
    ->middleware(VerifyDocumentiOkSignature::class)
    ->name('webhooks.documenti-ok');
