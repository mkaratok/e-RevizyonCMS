<?php

use Illuminate\Support\Facades\Route;
use Modules\Newsletter\Http\Controllers\NewsletterController;

Route::prefix('v1/newsletter')->group(function () {
    Route::post('subscribe', [NewsletterController::class, 'subscribe']);
    Route::get('subscribers', [NewsletterController::class, 'list']);
});
