<?php

use App\Http\Controllers\PublicDocs\PublicDocsController;
use Illuminate\Support\Facades\Route;

/*
| Spec 0461: the in-app guides published for AI readers. PUBLIC by design (no
| auth, no throttle): read-only documentation text, no data.
*/

Route::prefix('docs')->name('public-docs.')->group(function () {
    Route::get('llms.txt', [PublicDocsController::class, 'index'])->name('index');
    Route::get('llms-full.txt', [PublicDocsController::class, 'full'])->name('full');
    Route::get('{key}.md', [PublicDocsController::class, 'show'])
        ->where('key', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('show');
});
