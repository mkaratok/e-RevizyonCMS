<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Language;

class SeoGeoAioService
{
    /**
     * Generates complete HTML <head> metadata including:
     * - Standard SEO tags (title, description, canonical, robots, keywords)
     * - Multilingual hreflang alternates (SEO)
     * - Open Graph & Twitter Cards
     * - Geotargeting meta (geo.region, geo.placename, geo.position, ICBM)
     * - AIO / LLM meta tags (AI content tags, direct citations)
     * - Schema.org JSON-LD structured data (@graph with WebSite, Org, Breadcrumbs, Article/WebPage, FAQ)
     */
    public function renderHeadTags(Entry $entry, EntryTranslation $translation, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $siteName = config('app.name', 'e-RevizyonCMS');
        $siteUrl = rtrim(config('app.url', url('/')), '/');

        $pageUrl = $this->resolveEntryUrl($translation, $locale);
        $title = $translation->seo_title ?: $translation->title;
        $description = $translation->seo_description ?: ($translation->summary ?: $title);
        $keywords = $translation->seo_keywords;
        $robots = $translation->robots ?: 'index, follow';
        $canonical = $translation->canonical_url ?: $pageUrl;
        $ogImage = $translation->og_image ?: asset('themes/default/images/og-default.jpg');

        $html = [];

        // 1. Standard Title & Primary Meta
        $html[] = sprintf('<title>%s | %s</title>', htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<meta name="description" content="%s">', htmlspecialchars($description, ENT_QUOTES, 'UTF-8'));
        if ($keywords) {
            $html[] = sprintf('<meta name="keywords" content="%s">', htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8'));
        }
        $html[] = sprintf('<meta name="robots" content="%s">', htmlspecialchars($robots, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<link rel="canonical" href="%s">', htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8'));

        // 2. Multilingual Hreflang Tags (Search Engine Localization)
        $defaultLang = Language::getDefault();
        foreach ($entry->translations as $t) {
            $tUrl = $this->resolveEntryUrl($t, $t->locale);
            $html[] = sprintf('<link rel="alternate" hreflang="%s" href="%s">', htmlspecialchars($t->locale, ENT_QUOTES, 'UTF-8'), htmlspecialchars($tUrl, ENT_QUOTES, 'UTF-8'));
            if ($defaultLang && $defaultLang->code === $t->locale) {
                $html[] = sprintf('<link rel="alternate" hreflang="x-default" href="%s">', htmlspecialchars($tUrl, ENT_QUOTES, 'UTF-8'));
            }
        }

        // 3. GEO-Targeting & Local SEO Meta Tags
        $geoRegion = $translation->geo_region ?: ($locale === 'tr' ? 'TR-34' : null);
        $geoPlacename = $translation->geo_placename ?: ($locale === 'tr' ? 'İstanbul' : null);
        $geoLat = $translation->geo_latitude ?: ($locale === 'tr' ? '41.078440' : null);
        $geoLng = $translation->geo_longitude ?: ($locale === 'tr' ? '29.012520' : null);

        if ($geoRegion) {
            $html[] = sprintf('<meta name="geo.region" content="%s">', htmlspecialchars($geoRegion, ENT_QUOTES, 'UTF-8'));
        }
        if ($geoPlacename) {
            $html[] = sprintf('<meta name="geo.placename" content="%s">', htmlspecialchars($geoPlacename, ENT_QUOTES, 'UTF-8'));
        }
        if ($geoLat && $geoLng) {
            $html[] = sprintf('<meta name="geo.position" content="%s;%s">', $geoLat, $geoLng);
            $html[] = sprintf('<meta name="ICBM" content="%s, %s">', $geoLat, $geoLng);
        }

        // 4. Open Graph (Facebook, LinkedIn, WhatsApp)
        $ogLocale = $locale === 'tr' ? 'tr_TR' : 'en_US';
        $html[] = sprintf('<meta property="og:site_name" content="%s">', htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<meta property="og:title" content="%s">', htmlspecialchars($title, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<meta property="og:description" content="%s">', htmlspecialchars($description, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<meta property="og:url" content="%s">', htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<meta property="og:type" content="%s">', $entry->type === 'post' ? 'article' : 'website');
        $html[] = sprintf('<meta property="og:locale" content="%s">', $ogLocale);
        if ($ogImage) {
            $html[] = sprintf('<meta property="og:image" content="%s">', htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8'));
            $html[] = sprintf('<meta property="og:image:alt" content="%s">', htmlspecialchars($title, ENT_QUOTES, 'UTF-8'));
        }

        // 5. Twitter / X Cards
        $html[] = '<meta name="twitter:card" content="summary_large_image">';
        $html[] = sprintf('<meta name="twitter:title" content="%s">', htmlspecialchars($title, ENT_QUOTES, 'UTF-8'));
        $html[] = sprintf('<meta name="twitter:description" content="%s">', htmlspecialchars($description, ENT_QUOTES, 'UTF-8'));
        if ($ogImage) {
            $html[] = sprintf('<meta name="twitter:image" content="%s">', htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8'));
        }

        // 6. AIO (Artificial Intelligence Optimization / Generative Search Citation)
        $html[] = '<meta name="ai-content-declaration" content="human-curated-verified">';
        if ($translation->ai_summary) {
            $html[] = sprintf('<meta name="ai.summary" content="%s">', htmlspecialchars($translation->ai_summary, ENT_QUOTES, 'UTF-8'));
        }

        // 7. Schema.org JSON-LD Structured Data
        $schemaJson = $this->generateSchemaJsonLd($entry, $translation, $locale, $pageUrl, $siteName, $siteUrl, $title, $description, $ogImage, $geoLat, $geoLng, $geoPlacename);
        $html[] = sprintf('<script type="application/ld+json">%s</script>', json_encode($schemaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        return implode("\n    ", $html);
    }

    /**
     * Generates rich Schema.org JSON-LD graph.
     */
    public function generateSchemaJsonLd(
        Entry $entry,
        EntryTranslation $translation,
        string $locale,
        string $pageUrl,
        string $siteName,
        string $siteUrl,
        string $title,
        string $description,
        ?string $image = null,
        ?string $geoLat = null,
        ?string $geoLng = null,
        ?string $geoCity = null
    ): array {
        $graph = [];

        // 1. WebSite Schema
        $graph[] = [
            '@type' => 'WebSite',
            '@id' => $siteUrl . '/#website',
            'url' => $siteUrl,
            'name' => $siteName,
            'inLanguage' => $locale,
            'description' => 'Kurumsal Çok Dilli ve Hibrit CMS Platformu',
            'publisher' => [
                '@id' => $siteUrl . '/#organization',
            ],
        ];

        // 2. Organization / LocalBusiness Schema (with GEO coordinates)
        $orgSchema = [
            '@type' => 'LocalBusiness',
            '@id' => $siteUrl . '/#organization',
            'name' => $siteName,
            'url' => $siteUrl,
            'logo' => asset('themes/default/images/logo.svg'),
            'telephone' => '+90-212-555-0199',
            'email' => 'destek@kurumsal-cms.com',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Teknoloji Vadisi No:42, Levent',
                'addressLocality' => $geoCity ?? 'İstanbul',
                'addressRegion' => 'Marmara',
                'postalCode' => '34394',
                'addressCountry' => 'TR',
            ],
        ];

        if ($geoLat && $geoLng) {
            $orgSchema['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $geoLat,
                'longitude' => (float) $geoLng,
            ];
        }
        $graph[] = $orgSchema;

        // 3. BreadcrumbList Schema
        $breadcrumbElements = [];
        $breadcrumbElements[] = [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => $locale === 'tr' ? 'Anasayfa' : 'Home',
            'item' => url("/{$locale}"),
        ];

        $pos = 2;
        $curr = $entry->parent;
        $chain = [];
        while ($curr) {
            $t = $curr->translation($locale);
            if ($t) {
                $chain[] = [
                    'name' => $t->title,
                    'item' => $this->resolveEntryUrl($t, $locale),
                ];
            }
            $curr = $curr->parent;
        }
        foreach (array_reverse($chain) as $c) {
            $breadcrumbElements[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $c['name'],
                'item' => $c['item'],
            ];
        }

        $breadcrumbElements[] = [
            '@type' => 'ListItem',
            'position' => $pos,
            'name' => $title,
            'item' => $pageUrl,
        ];

        $graph[] = [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => $breadcrumbElements,
        ];

        // 4. Primary Content Schema (Article or WebPage)
        $schemaType = $translation->schema_type ?: ($entry->type === 'post' ? 'Article' : 'WebPage');

        if ($schemaType === 'Article' || $entry->type === 'post') {
            $articleSchema = [
                '@type' => 'BlogPosting',
                '@id' => $pageUrl . '#article',
                'isPartOf' => ['@id' => $siteUrl . '/#website'],
                'headline' => $title,
                'description' => $description,
                'mainEntityOfPage' => $pageUrl,
                'url' => $pageUrl,
                'inLanguage' => $locale,
                'datePublished' => $entry->published_at ? $entry->published_at->toISOString() : $entry->created_at->toISOString(),
                'dateModified' => $entry->updated_at->toISOString(),
                'publisher' => ['@id' => $siteUrl . '/#organization'],
                'author' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'url' => $siteUrl,
                ],
            ];
            if ($image) {
                $articleSchema['image'] = $image;
            }
            if ($translation->ai_summary) {
                $articleSchema['abstract'] = $translation->ai_summary;
            }
            $graph[] = $articleSchema;
        } else {
            $webPageSchema = [
                '@type' => $schemaType,
                '@id' => $pageUrl . '#webpage',
                'url' => $pageUrl,
                'name' => $title,
                'description' => $description,
                'inLanguage' => $locale,
                'isPartOf' => ['@id' => $siteUrl . '/#website'],
                'breadcrumb' => ['@id' => $pageUrl . '#breadcrumb'],
            ];
            if ($translation->ai_summary) {
                $webPageSchema['abstract'] = $translation->ai_summary;
            }
            $graph[] = $webPageSchema;
        }

        // 5. FAQPage Schema (if faq_items present)
        if (!empty($translation->faq_items) && is_array($translation->faq_items)) {
            $faqEntities = [];
            foreach ($translation->faq_items as $faq) {
                if (!empty($faq['question']) && !empty($faq['answer'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq['answer'],
                        ],
                    ];
                }
            }
            if (count($faqEntities) > 0) {
                $graph[] = [
                    '@type' => 'FAQPage',
                    '@id' => $pageUrl . '#faq',
                    'mainEntity' => $faqEntities,
                ];
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * Returns structured SEO/GEO/AIO array payload for Headless REST API consumers.
     */
    public function getSeoPayload(Entry $entry, EntryTranslation $translation, string $locale): array
    {
        $pageUrl = $this->resolveEntryUrl($translation, $locale);
        $siteName = config('app.name', 'e-RevizyonCMS');
        $siteUrl = rtrim(config('app.url', url('/')), '/');

        $title = $translation->seo_title ?: $translation->title;
        $description = $translation->seo_description ?: ($translation->summary ?: $title);
        $ogImage = $translation->og_image ?: asset('themes/default/images/og-default.jpg');

        $geoLat = $translation->geo_latitude ?: ($locale === 'tr' ? '41.078440' : null);
        $geoLng = $translation->geo_longitude ?: ($locale === 'tr' ? '29.012520' : null);
        $geoCity = $translation->geo_placename ?: ($locale === 'tr' ? 'İstanbul' : null);

        $jsonLd = $this->generateSchemaJsonLd($entry, $translation, $locale, $pageUrl, $siteName, $siteUrl, $title, $description, $ogImage, $geoLat, $geoLng, $geoCity);

        return [
            'meta' => [
                'title' => $title,
                'description' => $description,
                'keywords' => $translation->seo_keywords,
                'canonical_url' => $translation->canonical_url ?: $pageUrl,
                'robots' => $translation->robots ?: 'index, follow',
            ],
            'geo' => [
                'region' => $translation->geo_region ?: ($locale === 'tr' ? 'TR-34' : null),
                'placename' => $geoCity,
                'latitude' => $geoLat ? (float) $geoLat : null,
                'longitude' => $geoLng ? (float) $geoLng : null,
            ],
            'open_graph' => [
                'title' => $title,
                'description' => $description,
                'url' => $pageUrl,
                'type' => $entry->type === 'post' ? 'article' : 'website',
                'image' => $ogImage,
                'locale' => $locale === 'tr' ? 'tr_TR' : 'en_US',
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $title,
                'description' => $description,
                'image' => $ogImage,
            ],
            'aio' => [
                'ai_summary' => $translation->ai_summary,
                'schema_type' => $translation->schema_type ?: ($entry->type === 'post' ? 'Article' : 'WebPage'),
                'is_ai_optimized' => !empty($translation->ai_summary),
                'faq_items' => $translation->faq_items ?? [],
            ],
            'schema_json_ld' => $jsonLd,
        ];
    }

    protected function resolveEntryUrl(EntryTranslation $translation, string $locale): string
    {
        $slug = $translation->slug;
        if ($slug === '' || $slug === 'home' || $slug === 'anasayfa' || $slug === 'index') {
            return url("/{$locale}");
        }
        return url("/{$locale}/{$slug}");
    }
}
