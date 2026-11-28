<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CustomFieldController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EntryController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\NewsletterAdminController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\ContentResolverController;
use App\Http\Controllers\LlmsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel Routes (/admin)
|--------------------------------------------------------------------------
*/

// Fallback login route for Laravel auth redirects
Route::get('login', fn() => redirect()->route('admin.login'))->name('login');

Route::prefix('admin')->group(function () {
    // Auth Routes
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('login', [AuthController::class, 'login'])->name('admin.login.submit');
    Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');

    // Authenticated Admin Routes
    Route::middleware('auth')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

        // Entries & Pages Manager
        Route::get('entries', [EntryController::class, 'index'])->name('admin.entries.index');
        Route::get('entries/create', [EntryController::class, 'create'])->name('admin.entries.create');
        Route::post('entries', [EntryController::class, 'store'])->name('admin.entries.store');
        Route::get('entries/{id}/edit', [EntryController::class, 'edit'])->name('admin.entries.edit');
        Route::put('entries/{id}', [EntryController::class, 'update'])->name('admin.entries.update');
        Route::delete('entries/{id}', [EntryController::class, 'destroy'])->name('admin.entries.destroy');
        Route::get('entries/{id}/preview/{locale}', [EntryController::class, 'preview'])->name('admin.entries.preview');

        // Languages
        Route::get('languages', [LanguageController::class, 'index'])->name('admin.languages.index');
        Route::post('languages', [LanguageController::class, 'store'])->name('admin.languages.store');
        Route::post('languages/{id}/toggle', [LanguageController::class, 'toggle'])->name('admin.languages.toggle');
        Route::post('languages/{id}/default', [LanguageController::class, 'setDefault'])->name('admin.languages.default');

        // Themes
        Route::get('themes', [ThemeController::class, 'index'])->name('admin.themes.index');
        Route::post('themes/{slug}/activate', [ThemeController::class, 'activate'])->name('admin.themes.activate');
        Route::post('themes/upload', [ThemeController::class, 'upload'])->name('admin.themes.upload');

        // Modules
        Route::get('modules', [ModuleController::class, 'index'])->name('admin.modules.index');
        Route::post('modules/{slug}/toggle', [ModuleController::class, 'toggle'])->name('admin.modules.toggle');
        Route::post('modules/upload', [ModuleController::class, 'upload'])->name('admin.modules.upload');

        // Custom Fields
        Route::get('custom-fields', [CustomFieldController::class, 'index'])->name('admin.custom_fields.index');
        Route::post('custom-fields', [CustomFieldController::class, 'store'])->name('admin.custom_fields.store');
        Route::delete('custom-fields/{id}', [CustomFieldController::class, 'destroy'])->name('admin.custom_fields.destroy');

        // Newsletter Subscribers
        Route::get('newsletter', [NewsletterAdminController::class, 'index'])->name('admin.newsletter.index');
    });
});

/*
|--------------------------------------------------------------------------
| Public Front-end Routes (Dual-Engine / Liquid / Decoupled)
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Public SEO, GEO & AIO Manifest Endpoints
|--------------------------------------------------------------------------
*/
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('cms.sitemap');
Route::get('llms.txt', [LlmsController::class, 'index'])->name('cms.llms');

// Root redirect to default locale (e.g. / -> /tr)
Route::get('/', [ContentResolverController::class, 'rootRedirect']);

// Localized dynamic page resolver: /{locale}/{slug?}
Route::middleware([SetLocaleMiddleware::class])
    ->prefix('{locale}')
    ->group(function () {
        Route::get('/{slug?}', [ContentResolverController::class, 'resolve'])
            ->where('slug', '^[a-zA-Z0-9_\-\/]*$')
            ->name('cms.resolve');
    });
