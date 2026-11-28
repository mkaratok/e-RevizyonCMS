<?php

namespace App\Providers;

use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Observers\EntryObserver;
use App\Observers\EntryTranslationObserver;
use App\Services\ModuleManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Dynamic PSR-4 Autoloader for Modules\
        ModuleManager::registerAutoloader();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Model Observers for Headless ISR Webhooks
        Entry::observe(EntryObserver::class);
        EntryTranslation::observe(EntryTranslationObserver::class);

        // Boot any active CMS modules
        $this->app->make(ModuleManager::class)->bootActiveModules();
    }
}
