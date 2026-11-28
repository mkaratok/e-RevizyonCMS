<?php

namespace App\Liquid\FileSystem;

use Liquid\Exception\NotFoundException;
use Liquid\Exception\ParseException;
use Liquid\FileSystem;

class ThemeFileSystem implements FileSystem
{
    protected string $themePath;

    public function __construct(string $themePath)
    {
        $real = realpath($themePath);
        if ($real === false) {
            throw new NotFoundException("Theme path not found: {$themePath}");
        }
        $this->themePath = $real;
    }

    /**
     * Read a template file.
     * Searches in:
     * 1. $themePath/$templatePath.liquid
     * 2. $themePath/$templatePath
     * 3. $themePath/partials/$templatePath.liquid
     * 4. $themePath/layouts/$templatePath.liquid
     * 5. $themePath/templates/$templatePath.liquid
     */
    public function readTemplateFile($templatePath)
    {
        $resolvedPath = $this->fullPath($templatePath);
        return file_get_contents($resolvedPath);
    }

    /**
     * Resolves template path securely within the theme directory.
     */
    public function fullPath($templatePath)
    {
        if (empty($templatePath)) {
            throw new ParseException("Empty template name");
        }

        // Clean quotes if passed as 'partials/header'
        $templatePath = trim($templatePath, "'\"");

        // Normalize separators
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $templatePath);

        // Security check against directory traversal
        if (str_contains($normalized, '..' . DIRECTORY_SEPARATOR) || str_starts_with($normalized, '..')) {
            throw new ParseException("Illegal path traversal detected: {$templatePath}");
        }

        $candidates = [
            $this->themePath . DIRECTORY_SEPARATOR . $normalized,
            $this->themePath . DIRECTORY_SEPARATOR . $normalized . '.liquid',
            $this->themePath . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . $normalized . '.liquid',
            $this->themePath . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . $normalized . '.liquid',
            $this->themePath . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . $normalized . '.liquid',
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate) && is_file($candidate)) {
                $real = realpath($candidate);
                // Ensure the file is strictly inside the theme directory
                if ($real && str_starts_with($real, $this->themePath)) {
                    return $real;
                }
            }
        }

        throw new NotFoundException("Template file not found: '{$templatePath}' in theme '{$this->themePath}'");
    }
}
