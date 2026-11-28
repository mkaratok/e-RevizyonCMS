<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntryTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'entry_id',
        'locale',
        'title',
        'slug',
        'summary',
        'content_blocks',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'canonical_url',
        'og_image',
        'schema_type',
        'robots',
        'geo_region',
        'geo_placename',
        'geo_latitude',
        'geo_longitude',
        'ai_summary',
        'faq_items',
    ];

    protected $casts = [
        'content_blocks' => 'array',
        'faq_items' => 'array',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'locale', 'code');
    }
}
