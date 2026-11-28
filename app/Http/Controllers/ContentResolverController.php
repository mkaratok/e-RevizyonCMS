<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Language;
use App\Services\LiquidService;
use App\Services\PreviewTokenService;
use App\Services\SeoGeoAioService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContentResolverController extends Controller
{
    public function __construct(
        protected LiquidService $liquidService,
        protected PreviewTokenService $previewTokenService,
        protected SeoGeoAioService $seoService
    ) {}

    /**
     * Resolves localized entry and renders with sandboxed Liquid template.
     */
    public function resolve(Request $request, string $locale, ?string $slug = null)
    {
        // 1. Validate locale
        $language = Language::where('code', $locale)->where('status', 'active')->first();
        if (!$language) {
            throw new NotFoundHttpException("Language '{$locale}' is not supported or inactive.");
        }

        // 2. Locate entry translation
        $translation = null;

        if (empty($slug)) {
            // Homepage resolution
            $translation = EntryTranslation::where('locale', $locale)
                ->whereIn('slug', ['', 'home', 'anasayfa', 'index'])
                ->first();

            if (!$translation) {
                // If no empty/home slug, find entry with template 'index'
                $homeEntry = Entry::where('template', 'index')->first();
                if ($homeEntry) {
                    $translation = $homeEntry->translation($locale);
                }
            }
        } else {
            $translation = EntryTranslation::where('locale', $locale)
                ->where('slug', $slug)
                ->first();
        }

        if (!$translation) {
            throw new NotFoundHttpException("Page not found for slug '{$slug}' in locale '{$locale}'.");
        }

        $entry = $translation->entry;
        if (!$entry) {
            throw new NotFoundHttpException("Entry record missing for translation #{$translation->id}.");
        }

        // 3. Status and Preview Mode Check
        $previewToken = $request->query('preview_token') ?? $request->query('token');
        $isPreview = false;

        if ($previewToken) {
            $payload = $this->previewTokenService->verifyToken($previewToken);
            if ($payload && (int) $payload['entry_id'] === $entry->id) {
                $isPreview = true;
            }
        }

        if (!$isPreview && !$entry->isPublished()) {
            throw new NotFoundHttpException("This content is not published.");
        }

        // 4. Build template name
        $template = !empty($entry->template) ? $entry->template : 'default';
        $templatePath = "templates/{$template}";

        // 5. Build rich page context for Liquid
        $customFields = $entry->getCustomFieldsArray($locale);

        // Fetch parent hierarchy / breadcrumbs
        $breadcrumbs = [];
        $curr = $entry->parent;
        while ($curr) {
            $currTrans = $curr->translation($locale);
            if ($currTrans) {
                $breadcrumbs[] = [
                    'id' => $curr->id,
                    'title' => $currTrans->title,
                    'slug' => $currTrans->slug,
                    'url' => url("/{$locale}/{$currTrans->slug}"),
                ];
            }
            $curr = $curr->parent;
        }
        $breadcrumbs = array_reverse($breadcrumbs);

        // Fetch alternate translations for language switcher & hreflang
        $translationsMap = [];
        foreach ($entry->translations as $t) {
            $tUrl = ($t->slug === '' || $t->slug === 'home' || $t->slug === 'anasayfa')
                ? url("/{$t->locale}")
                : url("/{$t->locale}/{$t->slug}");
            $translationsMap[$t->locale] = [
                'locale' => $t->locale,
                'slug' => $t->slug,
                'title' => $t->title,
                'url' => $tUrl,
            ];
        }

        // Generate complete SEO, GEO, AIO & Schema.org JSON-LD tags
        $seoHeadTags = $this->seoService->renderHeadTags($entry, $translation, $locale);

        $context = [
            'seo_head_tags' => $seoHeadTags,
            'page' => [
                'id' => $entry->id,
                'type' => $entry->type,
                'template' => $entry->template,
                'status' => $entry->status,
                'title' => $translation->title,
                'slug' => $translation->slug,
                'summary' => $translation->summary,
                'seo_title' => $translation->seo_title ?: $translation->title,
                'seo_description' => $translation->seo_description ?: $translation->summary,
                'seo_keywords' => $translation->seo_keywords,
                'canonical_url' => $translation->canonical_url,
                'og_image' => $translation->og_image,
                'schema_type' => $translation->schema_type,
                'geo' => [
                    'region' => $translation->geo_region,
                    'placename' => $translation->geo_placename,
                    'latitude' => $translation->geo_latitude,
                    'longitude' => $translation->geo_longitude,
                ],
                'ai_summary' => $translation->ai_summary,
                'faq_items' => $translation->faq_items ?? [],
                'blocks' => $translation->content_blocks ?? [],
                'published_at' => $entry->published_at?->format('d.m.Y H:i') ?? $entry->created_at->format('d.m.Y H:i'),
                'fields' => $customFields,
                'breadcrumbs' => $breadcrumbs,
                'is_preview' => $isPreview,
            ],
            'page_translations' => $translationsMap,
            'blocks' => $translation->content_blocks ?? [],
        ];

        // 6. Render via Liquid engine
        $html = $this->liquidService->render($templatePath, $context);

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Redirects bare root '/' to default language URL.
     */
    public function rootRedirect()
    {
        $defaultLang = Language::getDefault();
        $code = $defaultLang ? $defaultLang->code : 'tr';
        return redirect("/{$code}");
    }
}
