<?php

use App\Http\Controllers\TimeTravelController;
use Illuminate\Support\Facades\Route;

// Note: Laravel automatically applies the /api prefix to this file's routes.
Route::middleware(['auth:api'])->group(function () {
    Route::post('{user}/travel',  [TimeTravelController::class, 'travel'])->name('api.travel');
    Route::post('{user}/return',  [TimeTravelController::class, 'return'])->name('api.return');
    Route::post('{user}/forward', [TimeTravelController::class, 'forward'])->name('api.forward');
    Route::post('{user}/back',    [TimeTravelController::class, 'back'])->name('api.back');
});