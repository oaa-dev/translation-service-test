<?php

declare(strict_types=1);

use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\ExportController;
use App\Http\Controllers\API\V1\LocaleController;
use App\Http\Controllers\API\V1\TranslationController;
use App\Http\Controllers\API\V1\TranslationGroupController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ─── Auth ────────────────────────────────────────────────────────────────
    Route::post('auth/login', [AuthController::class, 'login']);

    // ─── OpenAPI docs (public) ───────────────────────────────────────────────
    Route::get('docs', fn () => response()->file(
        storage_path('api-docs/api.yaml'),
        ['Content-Type' => 'application/yaml']
    ));

    // ─── Protected routes ────────────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::apiResource('locales', LocaleController::class);

        Route::apiResource('translation-groups', TranslationGroupController::class);

        Route::apiResource('translations', TranslationController::class);

        Route::get('export/{locale}', ExportController::class)
            ->middleware('throttle:30,1');
    });
});
