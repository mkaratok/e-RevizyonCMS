<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Language;
use App\Services\PreviewTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EntryController extends Controller
{
    public function __construct(
        protected PreviewTokenService $previewTokenService
    ) {}

    public function index(Request $request)
    {
        $type = $request->query('type');
        $status = $request->query('status');

        $query = Entry::with(['translations', 'parent.translations'])->orderBy('sort_order')->latest('id');

        if ($type) {
            $query->where('type', $type);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $entries = $query->paginate(15);
        $languages = Language::active()->get();

        return view('admin.entries.index', compact('entries', 'languages', 'type', 'status'));
    }

    public function create()
    {
        $languages = Language::active()->get();
        $parentEntries = Entry::ofType('page')->with('translations')->get();
        $customFields = CustomField::where('target_type', 'entry')->get();

        return view('admin.entries.form', [
            'entry' => new Entry([
                'type' => 'page',
                'template' => 'page',
                'status' => 'draft',
                'sort_order' => 0,
            ]),
            'languages' => $languages,
            'parentEntries' => $parentEntries,
            'customFields' => $customFields,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string|max:50',
            'template' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:entries,id',
            'status' => 'required|in:draft,published,scheduled',
            'published_at' => 'nullable|date',
            'sort_order' => 'nullable|integer',
            'translations' => 'required|array',
            'translations.*.title' => 'required|string|max:255',
            'translations.*.slug' => 'nullable|string|max:255',
            'translations.*.summary' => 'nullable|string',
            'translations.*.content_blocks' => 'nullable|string',
            'translations.*.seo_title' => 'nullable|string|max:255',
            'translations.*.seo_description' => 'nullable|string',
            'translations.*.seo_keywords' => 'nullable|string|max:255',
            'translations.*.canonical_url' => 'nullable|string|max:500',
            'translations.*.og_image' => 'nullable|string|max:500',
            'translations.*.schema_type' => 'nullable|string|max:50',
            'translations.*.robots' => 'nullable|string|max:50',
            'translations.*.geo_region' => 'nullable|string|max:50',
            'translations.*.geo_placename' => 'nullable|string|max:100',
            'translations.*.geo_latitude' => 'nullable|string|max:30',
            'translations.*.geo_longitude' => 'nullable|string|max:30',
            'translations.*.ai_summary' => 'nullable|string',
            'translations.*.faq_items' => 'nullable|string',
            'fields' => 'nullable|array',
        ]);

        $entry = Entry::create([
            'type' => $validated['type'],
            'template' => $validated['template'],
            'parent_id' => $validated['parent_id'] ?? null,
            'status' => $validated['status'],
            'published_at' => $validated['published_at'] ?? ($validated['status'] === 'published' ? now() : null),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        // Save Translations
        foreach ($validated['translations'] as $locale => $transData) {
            $slug = !empty($transData['slug']) ? Str::slug($transData['slug']) : Str::slug($transData['title']);
            
            // Check slug uniqueness for this locale
            $existing = EntryTranslation::where('locale', $locale)->where('slug', $slug)->exists();
            if ($existing) {
                $slug .= '-' . $entry->id;
            }

            $blocks = null;
            if (!empty($transData['content_blocks'])) {
                $blocks = json_decode($transData['content_blocks'], true);
            }

            $faqItems = null;
            if (!empty($transData['faq_items'])) {
                $faqItems = is_array($transData['faq_items']) ? $transData['faq_items'] : json_decode($transData['faq_items'], true);
            }

            EntryTranslation::create([
                'entry_id' => $entry->id,
                'locale' => $locale,
                'title' => $transData['title'],
                'slug' => $slug,
                'summary' => $transData['summary'] ?? null,
                'content_blocks' => $blocks,
                'seo_title' => $transData['seo_title'] ?? null,
                'seo_description' => $transData['seo_description'] ?? null,
                'seo_keywords' => $transData['seo_keywords'] ?? null,
                'canonical_url' => $transData['canonical_url'] ?? null,
                'og_image' => $transData['og_image'] ?? null,
                'schema_type' => $transData['schema_type'] ?? 'WebPage',
                'robots' => $transData['robots'] ?? 'index, follow',
                'geo_region' => $transData['geo_region'] ?? null,
                'geo_placename' => $transData['geo_placename'] ?? null,
                'geo_latitude' => $transData['geo_latitude'] ?? null,
                'geo_longitude' => $transData['geo_longitude'] ?? null,
                'ai_summary' => $transData['ai_summary'] ?? null,
                'faq_items' => $faqItems,
            ]);
        }

        // Save Custom Fields
        $this->saveCustomFields($entry, $request->input('fields', []));

        return redirect()->route('admin.entries.index')
            ->with('success', 'İçerik başarıyla oluşturuldu.');
    }

    public function edit(int $id)
    {
        $entry = Entry::with(['translations', 'customFieldValues.field'])->findOrFail($id);
        $languages = Language::active()->get();
        $parentEntries = Entry::ofType('page')->where('id', '!=', $id)->with('translations')->get();
        $customFields = CustomField::where('target_type', 'entry')->get();

        return view('admin.entries.form', [
            'entry' => $entry,
            'languages' => $languages,
            'parentEntries' => $parentEntries,
            'customFields' => $customFields,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $entry = Entry::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|string|max:50',
            'template' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:entries,id',
            'status' => 'required|in:draft,published,scheduled',
            'published_at' => 'nullable|date',
            'sort_order' => 'nullable|integer',
            'translations' => 'required|array',
            'translations.*.title' => 'required|string|max:255',
            'translations.*.slug' => 'nullable|string|max:255',
            'translations.*.summary' => 'nullable|string',
            'translations.*.content_blocks' => 'nullable|string',
            'translations.*.seo_title' => 'nullable|string|max:255',
            'translations.*.seo_description' => 'nullable|string',
            'translations.*.seo_keywords' => 'nullable|string|max:255',
            'translations.*.canonical_url' => 'nullable|string|max:500',
            'translations.*.og_image' => 'nullable|string|max:500',
            'translations.*.schema_type' => 'nullable|string|max:50',
            'translations.*.robots' => 'nullable|string|max:50',
            'translations.*.geo_region' => 'nullable|string|max:50',
            'translations.*.geo_placename' => 'nullable|string|max:100',
            'translations.*.geo_latitude' => 'nullable|string|max:30',
            'translations.*.geo_longitude' => 'nullable|string|max:30',
            'translations.*.ai_summary' => 'nullable|string',
            'translations.*.faq_items' => 'nullable|string',
            'fields' => 'nullable|array',
        ]);

        $entry->update([
            'type' => $validated['type'],
            'template' => $validated['template'],
            'parent_id' => $validated['parent_id'] ?? null,
            'status' => $validated['status'],
            'published_at' => $validated['published_at'] ?? ($validated['status'] === 'published' && !$entry->published_at ? now() : $entry->published_at),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        // Update Translations
        foreach ($validated['translations'] as $locale => $transData) {
            $slug = !empty($transData['slug']) ? Str::slug($transData['slug']) : Str::slug($transData['title']);

            $existing = EntryTranslation::where('locale', $locale)
                ->where('slug', $slug)
                ->where('entry_id', '!=', $entry->id)
                ->exists();
            if ($existing) {
                $slug .= '-' . $entry->id;
            }

            $blocks = null;
            if (!empty($transData['content_blocks'])) {
                $blocks = json_decode($transData['content_blocks'], true);
            }

            $faqItems = null;
            if (!empty($transData['faq_items'])) {
                $faqItems = is_array($transData['faq_items']) ? $transData['faq_items'] : json_decode($transData['faq_items'], true);
            }

            EntryTranslation::updateOrCreate(
                ['entry_id' => $entry->id, 'locale' => $locale],
                [
                    'title' => $transData['title'],
                    'slug' => $slug,
                    'summary' => $transData['summary'] ?? null,
                    'content_blocks' => $blocks,
                    'seo_title' => $transData['seo_title'] ?? null,
                    'seo_description' => $transData['seo_description'] ?? null,
                    'seo_keywords' => $transData['seo_keywords'] ?? null,
                    'canonical_url' => $transData['canonical_url'] ?? null,
                    'og_image' => $transData['og_image'] ?? null,
                    'schema_type' => $transData['schema_type'] ?? 'WebPage',
                    'robots' => $transData['robots'] ?? 'index, follow',
                    'geo_region' => $transData['geo_region'] ?? null,
                    'geo_placename' => $transData['geo_placename'] ?? null,
                    'geo_latitude' => $transData['geo_latitude'] ?? null,
                    'geo_longitude' => $transData['geo_longitude'] ?? null,
                    'ai_summary' => $transData['ai_summary'] ?? null,
                    'faq_items' => $faqItems,
                ]
            );
        }

        // Save Custom Fields
        $this->saveCustomFields($entry, $request->input('fields', []));

        return redirect()->route('admin.entries.index')
            ->with('success', 'İçerik başarıyla güncellendi.');
    }

    public function destroy(int $id)
    {
        $entry = Entry::findOrFail($id);
        $entry->delete();

        return redirect()->route('admin.entries.index')
            ->with('success', 'İçerik başarıyla silindi.');
    }

    public function preview(int $id, string $locale)
    {
        $entry = Entry::findOrFail($id);
        $translation = $entry->translation($locale);
        $slug = $translation?->slug ?? '';

        $token = $this->previewTokenService->generateToken($entry->id, $locale, $slug, 120);

        return redirect("/{$locale}/{$slug}?preview_token={$token}");
    }

    protected function saveCustomFields(Entry $entry, array $fields): void
    {
        foreach ($fields as $fieldKey => $val) {
            $cf = CustomField::where('field_key', $fieldKey)->first();
            if (!$cf) {
                continue;
            }

            if (is_array($val)) {
                // If keyed by locale (translatable)
                foreach ($val as $loc => $subVal) {
                    CustomFieldValue::updateOrCreate(
                        ['custom_field_id' => $cf->id, 'entry_id' => $entry->id, 'locale' => $loc],
                        ['value' => is_array($subVal) ? json_encode($subVal) : $subVal]
                    );
                }
            } else {
                CustomFieldValue::updateOrCreate(
                    ['custom_field_id' => $cf->id, 'entry_id' => $entry->id, 'locale' => null],
                    ['value' => $val]
                );
            }
        }
    }
}
