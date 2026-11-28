<?php

namespace App\Liquid\Tags;

use App\Models\Entry;
use Liquid\AbstractTag;
use Liquid\Context;
use Liquid\FileSystem;

class TagMenu extends AbstractTag
{
    protected array $tagAttributes = [];

    public function __construct($markup, array &$tokens, ?FileSystem $fileSystem = null)
    {
        parent::__construct($markup, $tokens, $fileSystem);
        $regex = '/(\w+)\s*=\s*(?:["\']([^"\']*)["\']|([^\s]+))/';
        if (preg_match_all($regex, $markup, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $key = $match[1];
                $val = !empty($match[2]) ? $match[2] : ($match[3] ?? '');
                $this->tagAttributes[$key] = $val;
            }
        }
    }

    public function render(Context $context)
    {
        $as = $this->tagAttributes['as'] ?? 'menu';
        $locale = $context->get('current_locale') ?? app()->getLocale();

        $entries = Entry::ofType('page')
            ->whereNull('parent_id')
            ->published()
            ->with(['children' => function ($q) {
                $q->published()->orderBy('sort_order', 'asc');
            }, 'translations' => function ($q) use ($locale) {
                $q->where('locale', $locale);
            }])
            ->orderBy('sort_order', 'asc')
            ->get();

        $items = [];
        foreach ($entries as $entry) {
            $trans = $entry->translations->first() ?? $entry->translations()->first();
            $slug = $trans?->slug ?? '';
            $url = ($slug === '' || $slug === 'home' || $slug === 'anasayfa')
                ? url("/{$locale}")
                : url("/{$locale}/{$slug}");

            $childrenItems = [];
            foreach ($entry->children as $child) {
                $childTrans = $child->translations()->where('locale', $locale)->first() ?? $child->translations()->first();
                $childSlug = $childTrans?->slug ?? '';
                $childrenItems[] = [
                    'id' => $child->id,
                    'title' => $childTrans?->title ?? '',
                    'url' => url("/{$locale}/{$childSlug}"),
                    'slug' => $childSlug,
                ];
            }

            $items[] = [
                'id' => $entry->id,
                'title' => $trans?->title ?? '',
                'url' => $url,
                'slug' => $slug,
                'children' => $childrenItems,
            ];
        }

        $context->set($as, $items);
        return '';
    }
}
