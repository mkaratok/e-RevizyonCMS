<?php

use App\Http\Controllers\HeadlessApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Headless CMS API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Content Resolver
    Route::get('{locale}/resolve', [HeadlessApiController::class, 'resolve']);

    // Navigation Tree
    Route::get('{locale}/navigation', [HeadlessApiController::class, 'navigation']);

    // Entries listing (blogs, products, etc.)
    Route::get('{locale}/entries', [HeadlessApiController::class, 'entries']);

    // Preview Mode Verification
    Route::get('preview/verify', [HeadlessApiController::class, 'verifyPreviewToken']);
    Route::post('preview/token', [HeadlessApiController::class, 'generatePreviewToken']);
});
