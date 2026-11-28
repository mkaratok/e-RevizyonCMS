<?php

namespace App\Services;

use App\Exceptions\SecurityException;
use App\Models\CmsTheme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

class ThemeManager
{
    protected array $allowedExtensions = [
        'liquid', 'html', 'json', 'css', 'js',
        'png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico',
        'woff', 'woff2', 'ttf', 'eot', 'map',
    ];

    protected array $forbiddenExtensions = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'sh', 'bash', 'exe', 'bat', 'cmd', 'ps1', 'vbs', 'com',
        'htaccess', 'htpasswd', 'env', 'config', 'cgi', 'pl', 'py',
    ];

    /**
     * Install a theme from a uploaded .zip file.
     *
     * @throws \SecurityException
     * @throws \RuntimeException
     */
    public function installFromZip(string $zipFilePath): CmsTheme
    {
        if (!file_exists($zipFilePath)) {
            throw new \RuntimeException("Theme zip file not found: {$zipFilePath}");
        }

        $tempId = Str::uuid()->toString();
        $tempExtractDir = storage_path("app/temp/themes/{$tempId}");
        File::ensureDirectoryExists($tempExtractDir);

        $zip = new ZipArchive();
        $openResult = $zip->open($zipFilePath);
        if ($openResult !== true) {
            File::deleteDirectory($tempExtractDir);
            throw new \RuntimeException("Failed to open theme zip archive. Code: {$openResult}");
        }

        $zip->extractTo($tempExtractDir);
        $zip->close();

        try {
            // Security & structural validation
            $themeData = $this->validateAndScanDirectory($tempExtractDir);

            $slug = Str::slug($themeData['slug'] ?? $themeData['name']);
            if (empty($slug)) {
                throw new \RuntimeException("Invalid theme slug or name in theme.json.");
            }

            $targetDir = base_path("themes/{$slug}");

            // If updating existing theme, clean target
            if (File::isDirectory($targetDir)) {
                File::deleteDirectory($targetDir);
            }

            // Move extracted contents to target theme directory
            // Handle if zip extracted into a subfolder
            $sourceDir = $this->locateThemeRoot($tempExtractDir);
            File::copyDirectory($sourceDir, $targetDir);

            // Deploy public assets
            $this->deployAssets($slug, $targetDir);

            // Save / Update in DB
            $theme = CmsTheme::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $themeData['name'] ?? ucfirst($slug),
                    'version' => $themeData['version'] ?? '1.0.0',
                    'description' => $themeData['description'] ?? '',
                    'author' => $themeData['author'] ?? 'Unknown',
                    'settings' => $themeData,
                ]
            );

            return $theme;
        } finally {
            // Always clean up temp directory
            if (File::isDirectory($tempExtractDir)) {
                File::deleteDirectory($tempExtractDir);
            }
        }
    }

    /**
     * Strictly scan directory:
     * - Whitelist check
     * - Immediate abort & wipe if any forbidden file is detected
     * - theme.json structure validation
     */
    protected function validateAndScanDirectory(string $directory): array
    {
        $allFiles = File::allFiles($directory);

        foreach ($allFiles as $file) {
            $filename = strtolower($file->getFilename());
            $extension = strtolower($file->getExtension());

            // Check forbidden extensions
            if (in_array($extension, $this->forbiddenExtensions, true) ||
                $filename === '.htaccess' ||
                str_starts_with($filename, '.env') ||
                str_contains($filename, '.php')) {
                
                // Immediately wipe temp directory and throw security exception!
                File::deleteDirectory($directory);
                throw new SecurityException("Security Violation: Malicious file [{$file->getFilename()}] detected in theme archive. Extraction aborted and purged.");
            }

            // Check strict whitelist
            if (!empty($extension) && !in_array($extension, $this->allowedExtensions, true)) {
                File::deleteDirectory($directory);
                throw new SecurityException("Security Violation: File extension [{$extension}] is not allowed in themes.");
            }
        }

        // Locate theme.json
        $themeJsonPath = $this->findThemeJson($directory);
        if (!$themeJsonPath || !file_exists($themeJsonPath)) {
            File::deleteDirectory($directory);
            throw new \RuntimeException("Structure Violation: 'theme.json' not found in theme root.");
        }

        $content = file_get_contents($themeJsonPath);
        $data = json_decode($content, true);
        if (!is_array($data) || empty($data['name'])) {
            File::deleteDirectory($directory);
            throw new \RuntimeException("Structure Violation: 'theme.json' is invalid or missing required 'name' field.");
        }

        return $data;
    }

    protected function findThemeJson(string $directory): ?string
    {
        if (file_exists($directory . '/theme.json')) {
            return $directory . '/theme.json';
        }

        // Look in immediate child folder if zip had a root directory
        $subDirs = File::directories($directory);
        if (count($subDirs) === 1 && file_exists($subDirs[0] . '/theme.json')) {
            return $subDirs[0] . '/theme.json';
        }

        return null;
    }

    protected function locateThemeRoot(string $directory): string
    {
        if (file_exists($directory . '/theme.json')) {
            return $directory;
        }

        $subDirs = File::directories($directory);
        if (count($subDirs) === 1 && file_exists($subDirs[0] . '/theme.json')) {
            return $subDirs[0];
        }

        return $directory;
    }

    /**
     * Deploy theme static assets to public/themes/{slug}.
     */
    public function deployAssets(string $slug, ?string $themeDir = null): void
    {
        $themeDir = $themeDir ?? base_path("themes/{$slug}");
        $assetsDir = "{$themeDir}/assets";
        $publicThemeDir = public_path("themes/{$slug}");

        File::ensureDirectoryExists($publicThemeDir);

        if (File::isDirectory($assetsDir)) {
            File::copyDirectory($assetsDir, $publicThemeDir);
        }

        // Also copy css, js, images if located directly under theme
        foreach (['css', 'js', 'images', 'fonts'] as $folder) {
            $src = "{$themeDir}/{$folder}";
            if (File::isDirectory($src)) {
                File::copyDirectory($src, "{$publicThemeDir}/{$folder}");
            }
        }
    }

    /**
     * Activate a theme by slug.
     */
    public function activateTheme(string $slug): bool
    {
        $theme = CmsTheme::where('slug', $slug)->first();
        if (!$theme) {
            $themeDir = base_path("themes/{$slug}");
            if (File::isDirectory($themeDir) && file_exists("{$themeDir}/theme.json")) {
                $data = json_decode(file_get_contents("{$themeDir}/theme.json"), true);
                $theme = CmsTheme::create([
                    'name' => $data['name'] ?? ucfirst($slug),
                    'slug' => $slug,
                    'version' => $data['version'] ?? '1.0.0',
                    'description' => $data['description'] ?? '',
                    'author' => $data['author'] ?? 'Unknown',
                    'is_active' => false,
                    'settings' => $data,
                ]);
            } else {
                return false;
            }
        }

        // Deactivate all others
        CmsTheme::query()->update(['is_active' => false]);
        $theme->update(['is_active' => true]);

        // Deploy assets
        $this->deployAssets($slug);

        return true;
    }

    /**
     * Get active theme.
     */
    public function getActiveTheme(): ?CmsTheme
    {
        return CmsTheme::getActiveTheme();
    }
}
