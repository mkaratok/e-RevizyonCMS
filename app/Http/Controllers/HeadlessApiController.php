<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Language;
use App\Services\LinkResolverService;
use App\Services\PreviewTokenService;
use App\Services\SeoGeoAioService;
use App\Services\WebhookDispatcherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeadlessApiController extends Controller
{
    public function __construct(
        protected LinkResolverService $linkResolver,
        protected PreviewTokenService $previewTokenService,
        protected WebhookDispatcherService $webhookDispatcher,
        protected SeoGeoAioService $seoService
    ) {}

    /**
     * GET /api/v1/{locale}/resolve?slug={slug}
     * Resolves page data, translated blocks, and custom fields as a single unified JSON object.
     */
    public function resolve(Request $request, string $locale): JsonResponse
    {
        $slug = $request->query('slug', '');
        $previewToken = $request->query('token') ?? $request->query('preview_token');

        // Validate Language
        $language = Language::where('code', $locale)->where('status', 'active')->first();
        if (!$language) {
            return response()->json([
                'error' => 'language_not_found',
                'message' => "Language '{$locale}' is not supported or inactive.",
            ], 404);
        }

        // Find Translation
        $translation = null;
        if (empty($slug) || in_array($slug, ['home', 'anasayfa', 'index'])) {
            $translation = EntryTranslation::where('locale', $locale)
                ->whereIn('slug', ['', 'home', 'anasayfa', 'index'])
                ->first();

            if (!$translation) {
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
            return response()->json([
                'error' => 'not_found',
                'message' => "Content not found for slug '{$slug}' in locale '{$locale}'.",
            ], 404);
        }

        $entry = $translation->entry;
        if (!$entry) {
            return response()->json([
                'error' => 'entry_missing',
                'message' => 'Associated entry record is missing.',
            ], 404);
        }

        // Preview Mode Check
        $isPreview = false;
        if ($previewToken) {
            $payload = $this->previewTokenService->verifyToken($previewToken);
            if ($payload && (int) $payload['entry_id'] === $entry->id) {
                $isPreview = true;
            } else {
                return response()->json([
                    'error' => 'invalid_preview_token',
                    'message' => 'The provided preview token is invalid or has expired.',
                ], 403);
            }
        }

        if (!$isPreview && !$entry->isPublished()) {
            return response()->json([
                'error' => 'not_published',
                'message' => 'This entry is not published.',
            ], 403);
        }

        // Resolve entity links inside blocks
        $blocks = $translation->content_blocks ?? [];
        $resolvedBlocks = $this->linkResolver->resolveBlocks($blocks, $locale);

        // Fetch custom fields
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

        // Alternate translations for language switcher
        $alternateLocales = [];
        foreach ($entry->translations as $t) {
            $alternateLocales[$t->locale] = [
                'locale' => $t->locale,
                'slug' => $t->slug,
                'title' => $t->title,
                'path' => ($t->slug === '' || $t->slug === 'home' || $t->slug === 'anasayfa')
                    ? "/{$t->locale}"
                    : "/{$t->locale}/{$t->slug}",
            ];
        }

        return response()->json([
            'id' => $entry->id,
            'type' => $entry->type,
            'template' => $entry->template,
            'status' => $entry->status,
            'is_preview' => $isPreview,
            'published_at' => $entry->published_at?->toISOString() ?? $entry->created_at->toISOString(),
            'locale' => $locale,
            'title' => $translation->title,
            'slug' => $translation->slug,
            'summary' => $translation->summary,
            'seo' => [
                'title' => $translation->seo_title ?: $translation->title,
                'description' => $translation->seo_description ?: $translation->summary,
                'keywords' => $translation->seo_keywords,
                'canonical_url' => $translation->canonical_url,
                'og_image' => $translation->og_image,
                'robots' => $translation->robots ?: 'index, follow',
            ],
            'geo' => [
                'region' => $translation->geo_region,
                'placename' => $translation->geo_placename,
                'latitude' => $translation->geo_latitude ? (float) $translation->geo_latitude : null,
                'longitude' => $translation->geo_longitude ? (float) $translation->geo_longitude : null,
            ],
            'aio' => [
                'ai_summary' => $translation->ai_summary,
                'schema_type' => $translation->schema_type,
                'is_ai_optimized' => !empty($translation->ai_summary),
                'faq_items' => $translation->faq_items ?? [],
            ],
            'seo_geo_aio' => $this->seoService->getSeoPayload($entry, $translation, $locale),
            'blocks' => $resolvedBlocks,
            'fields' => $customFields,
            'breadcrumbs' => $breadcrumbs,
            'alternate_locales' => $alternateLocales,
        ]);
    }

    /**
     * GET /api/v1/{locale}/navigation
     * Returns hierarchical navigation tree for active locale.
     */
    public function navigation(string $locale): JsonResponse
    {
        $language = Language::where('code', $locale)->where('status', 'active')->first();
        if (!$language) {
            return response()->json(['error' => 'language_not_found'], 404);
        }

        $pages = Entry::ofType('page')
            ->whereNull('parent_id')
            ->published()
            ->with(['children' => function ($q) {
                $q->published()->orderBy('sort_order', 'asc');
            }, 'translations' => function ($q) use ($locale) {
                $q->where('locale', $locale);
            }])
            ->orderBy('sort_order', 'asc')
            ->get();

        $nav = [];
        foreach ($pages as $page) {
            $trans = $page->translations->first() ?? $page->translations()->first();
            $slug = $trans?->slug ?? '';
            $path = ($slug === '' || $slug === 'home' || $slug === 'anasayfa')
                ? "/{$locale}"
                : "/{$locale}/{$slug}";

            $children = [];
            foreach ($page->children as $child) {
                $childTrans = $child->translations()->where('locale', $locale)->first() ?? $child->translations()->first();
                $childSlug = $childTrans?->slug ?? '';
                $children[] = [
                    'id' => $child->id,
                    'title' => $childTrans?->title ?? '',
                    'slug' => $childSlug,
                    'path' => "/{$locale}/{$childSlug}",
                ];
            }

            $nav[] = [
                'id' => $page->id,
                'title' => $trans?->title ?? '',
                'slug' => $slug,
                'path' => $path,
                'children' => $children,
            ];
        }

        return response()->json([
            'locale' => $locale,
            'items' => $nav,
        ]);
    }

    /**
     * GET /api/v1/{locale}/entries
     * Filtered listing of entries (for blogs, news, products).
     */
    public function entries(Request $request, string $locale): JsonResponse
    {
        $type = $request->query('type', 'post');
        $limit = min((int) $request->query('limit', 10), 50);

        $entries = Entry::ofType($type)
            ->published()
            ->with(['translations' => function ($q) use ($locale) {
                $q->where('locale', $locale);
            }, 'customFieldValues.field'])
            ->orderBy('published_at', 'desc')
            ->paginate($limit);

        $items = [];
        foreach ($entries->items() as $entry) {
            $trans = $entry->translations->first() ?? $entry->translations()->first();
            $slug = $trans?->slug ?? '';
            $items[] = [
                'id' => $entry->id,
                'type' => $entry->type,
                'template' => $entry->template,
                'title' => $trans?->title ?? '',
                'slug' => $slug,
                'path' => "/{$locale}/{$slug}",
                'summary' => $trans?->summary ?? '',
                'published_at' => $entry->published_at?->toISOString() ?? $entry->created_at->toISOString(),
                'fields' => $entry->getCustomFieldsArray($locale),
            ];
        }

        return response()->json([
            'locale' => $locale,
            'type' => $type,
            'current_page' => $entries->currentPage(),
            'last_page' => $entries->lastPage(),
            'total' => $entries->total(),
            'data' => $items,
        ]);
    }

    /**
     * POST /api/v1/preview/token
     * Generates a signed preview token for an entry.
     */
    public function generatePreviewToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entry_id' => 'required|integer|exists:entries,id',
            'locale' => 'required|string|exists:languages,code',
        ]);

        $entry = Entry::findOrFail($validated['entry_id']);
        $translation = $entry->translation($validated['locale']);
        $slug = $translation?->slug ?? 'draft';

        $token = $this->previewTokenService->generateToken(
            $entry->id,
            $validated['locale'],
            $slug,
            config('cms.headless.preview_ttl_minutes', 60)
        );

        $frontendUrl = config('cms.headless.frontend_url', 'http://localhost:3000');
        $previewUrl = "{$frontendUrl}/api/preview?token={$token}&slug={$slug}&locale={$validated['locale']}";

        return response()->json([
            'token' => $token,
            'expires_in_minutes' => 60,
            'preview_url' => $previewUrl,
            'local_preview_url' => url("/{$validated['locale']}/{$slug}?preview_token={$token}"),
        ]);
    }

    /**
     * GET /api/v1/preview/verify
     * Used by Node.js frontend to verify the preview token and fetch draft data.
     */
    public function verifyPreviewToken(Request $request): JsonResponse
    {
        $token = $request->query('token');
        if (!$token) {
            return response()->json(['error' => 'missing_token'], 400);
        }

        $payload = $this->previewTokenService->verifyToken($token);
        if (!$payload) {
            return response()->json(['error' => 'invalid_or_expired_token'], 403);
        }

        $entry = Entry::find($payload['entry_id']);
        if (!$entry) {
            return response()->json(['error' => 'entry_not_found'], 404);
        }

        $locale = $payload['locale'];
        $translation = $entry->translation($locale);

        return response()->json([
            'valid' => true,
            'payload' => $payload,
            'entry' => [
                'id' => $entry->id,
                'type' => $entry->type,
                'status' => $entry->status,
                'title' => $translation?->title,
                'slug' => $translation?->slug,
                'summary' => $translation?->summary,
                'blocks' => $this->linkResolver->resolveBlocks($translation?->content_blocks ?? [], $locale),
                'fields' => $entry->getCustomFieldsArray($locale),
            ],
        ]);
    }
}
