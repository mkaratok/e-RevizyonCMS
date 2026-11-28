<?php

namespace App\Liquid\Tags;

use App\Models\Entry;
use Liquid\AbstractTag;
use Liquid\Context;
use Liquid\FileSystem;

class TagEntries extends AbstractTag
{
    protected array $tagAttributes = [];

    public function __construct($markup, array &$tokens, ?FileSystem $fileSystem = null)
    {
        parent::__construct($markup, $tokens, $fileSystem);
        $this->parseAttributes($markup);
    }

    protected function parseAttributes(string $markup): void
    {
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
        $from = $this->resolveAttribute('from', $context, 'post');
        $limit = (int) $this->resolveAttribute('limit', $context, 6);
        $locale = $this->resolveAttribute('locale', $context, app()->getLocale());
        $as = $this->resolveAttribute('as', $context, 'entries');

        $entries = Entry::ofType($from)
            ->published()
            ->with(['translations' => function ($q) use ($locale) {
                $q->where('locale', $locale);
            }, 'customFieldValues.field'])
            ->orderBy('sort_order', 'asc')
            ->orderBy('published_at', 'desc')
            ->take($limit)
            ->get();

        $result = [];
        foreach ($entries as $entry) {
            $translation = $entry->translations->first();
            if (!$translation) {
                $translation = $entry->translations()->first();
            }

            $slug = $translation?->slug ?? '';
            $url = ($slug === '' || $slug === 'home' || $slug === 'anasayfa')
                ? url("/{$locale}")
                : url("/{$locale}/{$slug}");

            $result[] = [
                'id' => $entry->id,
                'type' => $entry->type,
                'template' => $entry->template,
                'title' => $translation?->title ?? '',
                'slug' => $slug,
                'url' => $url,
                'summary' => $translation?->summary ?? '',
                'content_blocks' => $translation?->content_blocks ?? [],
                'published_at' => $entry->published_at?->format('d.m.Y H:i') ?? $entry->created_at->format('d.m.Y H:i'),
                'fields' => $entry->getCustomFieldsArray($locale),
            ];
        }

        $context->set($as, $result);
        return '';
    }

    protected function resolveAttribute(string $key, Context $context, mixed $default = null): mixed
    {
        if (!isset($this->tagAttributes[$key])) {
            return $default;
        }

        $val = $this->tagAttributes[$key];

        if ($context->hasKey($val)) {
            return $context->get($val);
        }

        return $val;
    }
}
