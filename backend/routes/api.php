<?php

use App\Http\Controllers\AdminLlmProviderController;
use App\Http\Controllers\AdminWorkerController;
use App\Http\Controllers\ArticleController;
use App\Http\Middleware\EnsureAdminKeyIsValid;
use App\Http\Middleware\EnsureApiKeyIsValid;
use Illuminate\Support\Facades\Route;

Route::get('articles', [ArticleController::class, 'index']);
Route::get('articles/{article}', [ArticleController::class, 'show']);

Route::prefix('admin')->withoutMiddleware(EnsureApiKeyIsValid::class)
    ->middleware(['throttle:admin-worker', EnsureAdminKeyIsValid::class])
    ->group(function (): void {
        Route::get('worker/providers', [AdminLlmProviderController::class, 'index']);
        Route::post('worker/providers/{provider}', [AdminLlmProviderController::class, 'update'])->middleware('throttle:admin-worker-settings');
        Route::get('worker/providers/{provider}/models', [AdminLlmProviderController::class, 'models'])->middleware('throttle:admin-worker-models');
        Route::get('worker', [AdminWorkerController::class, 'index'])->name('admin.worker.status');
        Route::post('worker/runs', [AdminWorkerController::class, 'store'])->name('admin.worker.start')->middleware('throttle:admin-worker-start');
    });
