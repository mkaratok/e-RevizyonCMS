<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\EntryTranslation;
use Illuminate\Support\Facades\Cache;

class LinkResolverService
{
    /**
     * Resolves all entity:// URIs within HTML or plain text string.
     * Pattern: entity://[type]/[id] (e.g. entity://page/2, entity://entry/5)
     */
    public function resolveHtml(string $content, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return preg_replace_callback(
            '#entity://([a-zA-Z0-9_-]+)/(\d+)#',
            function ($matches) use ($locale) {
                $type = $matches[1];
                $id = (int) $matches[2];
                return $this->resolveEntityUrl($type, $id, $locale);
            },
            $content
        );
    }

    /**
     * Resolves a single entity URI to localized URL.
     */
    public function resolveUri(string $uri, ?string $locale = null): string
    {
        if (preg_match('#^entity://([a-zA-Z0-9_-]+)/(\d+)$#', $uri, $matches)) {
            return $this->resolveEntityUrl($matches[1], (int) $matches[2], $locale);
        }
        return $uri;
    }

    /**
     * Resolves an entity type and ID to localized URL.
     */
    public function resolveEntityUrl(string $type, int $id, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        // Check translation cache or query
        $translation = EntryTranslation::where('entry_id', $id)
            ->where('locale', $locale)
            ->first();

        if (!$translation) {
            // Fallback to any translation for this entry
            $translation = EntryTranslation::where('entry_id', $id)->first();
        }

        if (!$translation) {
            return '#broken-link';
        }

        $slug = $translation->slug;
        $activeLocale = $translation->locale;

        // If homepage slug
        if ($slug === '' || $slug === 'home' || $slug === 'anasayfa' || $slug === 'index') {
            return url("/{$activeLocale}");
        }

        return url("/{$activeLocale}/{$slug}");
    }

    /**
     * Helper to convert an array of content blocks, resolving entity links in all string values.
     */
    public function resolveBlocks(array $blocks, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        array_walk_recursive($blocks, function (&$value) use ($locale) {
            if (is_string($value) && str_contains($value, 'entity://')) {
                $value = $this->resolveHtml($value, $locale);
            }
        });

        return $blocks;
    }
}
