<?php

namespace Modules\Newsletter\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class NewsletterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Load Module Migrations
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // Load Routes
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        // API Routes
        $apiRoutes = __DIR__ . '/../../routes/api.php';
        if (file_exists($apiRoutes)) {
            Route::prefix('api')
                ->middleware('api')
                ->group($apiRoutes);
        }

        // Web Routes
        $webRoutes = __DIR__ . '/../../routes/web.php';
        if (file_exists($webRoutes)) {
            Route::middleware('web')
                ->group($webRoutes);
        }
    }
}
