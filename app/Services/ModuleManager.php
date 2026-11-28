<?php

namespace App\Services;

use App\Models\CmsModule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ZipArchive;

class ModuleManager
{
    protected static bool $autoloaderRegistered = false;

    /**
     * Registers PSR-4 autoloader for Modules\ namespace dynamically without composer dump-autoload.
     */
    public static function registerAutoloader(): void
    {
        if (static::$autoloaderRegistered) {
            return;
        }

        spl_autoload_register(function ($class) {
            $prefix = 'Modules\\';
            if (str_starts_with($class, $prefix)) {
                $relative = substr($class, strlen($prefix));
                $parts = explode('\\', $relative, 2);
                $moduleName = $parts[0];
                $subPath = isset($parts[1]) ? str_replace('\\', '/', $parts[1]) : '';

                // Check modules/{ModuleName}/src/{SubPath}.php
                $srcPath = base_path("modules/{$moduleName}/src/{$subPath}.php");
                if (file_exists($srcPath)) {
                    require_once $srcPath;
                    return;
                }

                // Check direct modules/{RelativePath}.php
                $directPath = base_path('modules/' . str_replace('\\', '/', $relative) . '.php');
                if (file_exists($directPath)) {
                    require_once $directPath;
                    return;
                }
            }
        });

        static::$autoloaderRegistered = true;
    }

    /**
     * Boots all active modules by registering their ServiceProviders and routes.
     */
    public function bootActiveModules(): void
    {
        self::registerAutoloader();

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('cms_modules')) {
                return;
            }

            $activeModules = CmsModule::active()->get();
            foreach ($activeModules as $module) {
                $this->bootModule($module->name);
            }
        } catch (\Throwable $e) {
            Log::warning("Error booting active CMS modules: " . $e->getMessage());
        }
    }

    /**
     * Boot a single module by name.
     */
    public function bootModule(string $moduleName): bool
    {
        self::registerAutoloader();

        $providerClass = "Modules\\{$moduleName}\\Providers\\{$moduleName}ServiceProvider";
        if (class_exists($providerClass)) {
            app()->register($providerClass);
            return true;
        }

        Log::warning("ServiceProvider [{$providerClass}] not found for module [{$moduleName}].");
        return false;
    }

    /**
     * Install a module from a uploaded .zip archive.
     */
    public function installFromZip(string $zipFilePath): CmsModule
    {
        if (!file_exists($zipFilePath)) {
            throw new \RuntimeException("Module zip archive not found: {$zipFilePath}");
        }

        $tempId = Str::uuid()->toString();
        $tempExtractDir = storage_path("app/temp/modules/{$tempId}");
        File::ensureDirectoryExists($tempExtractDir);

        $zip = new ZipArchive();
        $result = $zip->open($zipFilePath);
        if ($result !== true) {
            File::deleteDirectory($tempExtractDir);
            throw new \RuntimeException("Failed to open module zip archive. Code: {$result}");
        }

        $zip->extractTo($tempExtractDir);
        $zip->close();

        try {
            // Find module.json
            $moduleJsonPath = $this->findModuleJson($tempExtractDir);
            if (!$moduleJsonPath) {
                throw new \RuntimeException("Invalid module package: 'module.json' not found in archive root.");
            }

            $meta = json_decode(file_get_contents($moduleJsonPath), true);
            if (!is_array($meta) || empty($meta['name'])) {
                throw new \RuntimeException("Invalid 'module.json': 'name' field is required.");
            }

            $moduleName = Str::studly($meta['name']);
            $slug = Str::slug($meta['slug'] ?? $meta['name']);
            $targetDir = base_path("modules/{$moduleName}");

            // Clean existing if updating
            if (File::isDirectory($targetDir)) {
                File::deleteDirectory($targetDir);
            }

            $sourceDir = dirname($moduleJsonPath);
            File::copyDirectory($sourceDir, $targetDir);

            // Record in database as inactive by default
            $module = CmsModule::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $moduleName,
                    'version' => $meta['version'] ?? '1.0.0',
                    'description' => $meta['description'] ?? '',
                    'author' => $meta['author'] ?? 'Unknown',
                    'is_active' => false,
                    'settings' => $meta,
                ]
            );

            return $module;
        } finally {
            if (File::isDirectory($tempExtractDir)) {
                File::deleteDirectory($tempExtractDir);
            }
        }
    }

    /**
     * Enable / Activate module.
     */
    public function enableModule(string $slug): bool
    {
        $module = CmsModule::where('slug', $slug)->first();
        if (!$module) {
            return false;
        }

        $moduleName = $module->name;
        $migrationsPath = "modules/{$moduleName}/database/migrations";

        // Run migrations if directory exists
        if (File::isDirectory(base_path($migrationsPath))) {
            Artisan::call('migrate', [
                '--path' => $migrationsPath,
                '--force' => true,
            ]);
        }

        $module->update(['is_active' => true]);

        // Boot provider for current request
        $this->bootModule($moduleName);

        return true;
    }

    /**
     * Disable / Deactivate module.
     */
    public function disableModule(string $slug): bool
    {
        $module = CmsModule::where('slug', $slug)->first();
        if (!$module) {
            return false;
        }

        $module->update(['is_active' => false]);
        return true;
    }

    protected function findModuleJson(string $directory): ?string
    {
        if (file_exists($directory . '/module.json')) {
            return $directory . '/module.json';
        }

        $subDirs = File::directories($directory);
        if (count($subDirs) === 1 && file_exists($subDirs[0] . '/module.json')) {
            return $subDirs[0] . '/module.json';
        }

        return null;
    }
}
