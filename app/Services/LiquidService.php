<?php

namespace App\Services;

use App\Liquid\FileSystem\ThemeFileSystem;
use App\Liquid\Filters\CmsFilters;
use App\Liquid\Tags\TagEntries;
use App\Liquid\Tags\TagMenu;
use App\Models\CmsTheme;
use App\Models\Language;
use Illuminate\Support\Facades\File;
use Liquid\Template;

class LiquidService
{
    protected static bool $tagsRegistered = false;

    public function __construct(
        protected LinkResolverService $linkResolver,
        protected EmailObfuscatorService $emailObfuscator
    ) {
        $this->registerCustomTags();
    }

    protected function registerCustomTags(): void
    {
        if (static::$tagsRegistered) {
            return;
        }

        Template::registerTag('entries', TagEntries::class);
        Template::registerTag('menu', TagMenu::class);

        static::$tagsRegistered = true;
    }

    /**
     * Renders a Liquid template within the active theme.
     */
    public function render(string $templateName, array $context = [], ?string $themeSlug = null): string
    {
        $themeSlug = $themeSlug ?? config('cms.active_theme', 'default');
        CmsFilters::$activeThemeSlug = $themeSlug;

        $themePath = base_path("themes/{$themeSlug}");
        if (!File::isDirectory($themePath)) {
            throw new \RuntimeException("Theme '{$themeSlug}' not found at: {$themePath}");
        }

        $fileSystem = new ThemeFileSystem($themePath);

        // Find the main template file
        $templateSource = $fileSystem->readTemplateFile($templateName);

        $template = new Template();
        $template->setFileSystem($fileSystem);
        $template->registerFilter(new CmsFilters($this->emailObfuscator, $this->linkResolver));

        // Parse template AST
        $template->parse($templateSource);

        // Prepare safe context
        $safeContext = $this->prepareSafeContext($context, $themeSlug);

        // Render HTML
        $renderedHtml = $template->render($safeContext);

        // Run security / output filters:
        // 1. Resolve broken entity links (entity://...)
        $locale = $safeContext['current_locale'] ?? app()->getLocale();
        $renderedHtml = $this->linkResolver->resolveHtml($renderedHtml, $locale);

        // 2. Email Obfuscation against spam harvesters
        $renderedHtml = $this->emailObfuscator->obfuscate($renderedHtml);

        return $renderedHtml;
    }

    /**
     * Prepares sanitized, whitelisted variables for Liquid rendering.
     * Prevents any leaking of PHP globals, superglobals, database credentials, etc.
     */
    protected function prepareSafeContext(array $context, string $themeSlug): array
    {
        $currentLocale = app()->getLocale();
        $languages = Language::active()->get()->map(function ($lang) {
            return [
                'code' => $lang->code,
                'name' => $lang->name,
                'direction' => $lang->direction,
                'is_default' => $lang->is_default,
                'url' => url("/{$lang->code}"),
            ];
        })->toArray();

        $defaultContext = [
            'site' => [
                'name' => config('app.name', 'CMS Core'),
                'url' => url('/'),
                'theme' => $themeSlug,
                'mode' => config('cms.mode', 'hybrid'),
            ],
            'current_locale' => $currentLocale,
            'languages' => $languages,
            'theme_asset_url' => asset("themes/{$themeSlug}"),
        ];

        return array_merge($defaultContext, $context);
    }
}
