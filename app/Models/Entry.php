<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Entry extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'template',
        'parent_id',
        'status',
        'published_at',
        'sort_order',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(EntryTranslation::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Entry::class, 'parent_id')->orderBy('sort_order');
    }

    public function customFieldValues(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    public function translation(?string $locale = null): ?EntryTranslation
    {
        $locale = $locale ?? app()->getLocale();

        if ($this->relationLoaded('translations')) {
            $matched = $this->translations->firstWhere('locale', $locale);
            if ($matched) {
                return $matched;
            }
            $defaultLang = Language::getDefault();
            if ($defaultLang && $defaultLang->code !== $locale) {
                return $this->translations->firstWhere('locale', $defaultLang->code);
            }
            return $this->translations->first();
        }

        $translation = $this->translations()->where('locale', $locale)->first();
        if (!$translation) {
            $defaultLang = Language::getDefault();
            if ($defaultLang && $defaultLang->code !== $locale) {
                $translation = $this->translations()->where('locale', $defaultLang->code)->first();
            }
        }

        return $translation ?? $this->translations()->first();
    }

    public function getCustomFieldsArray(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $values = $this->customFieldValues()->with('field')->get();
        $result = [];

        foreach ($values as $cfv) {
            if (!$cfv->field) {
                continue;
            }
            $key = $cfv->field->field_key;
            if ($cfv->field->is_translatable) {
                if ($cfv->locale === $locale) {
                    $result[$key] = $this->castCustomFieldValue($cfv);
                } elseif (!isset($result[$key]) && ($cfv->locale === null || $cfv->locale === config('app.fallback_locale', 'en'))) {
                    $result[$key] = $this->castCustomFieldValue($cfv);
                }
            } else {
                $result[$key] = $this->castCustomFieldValue($cfv);
            }
        }

        return $result;
    }

    protected function castCustomFieldValue(CustomFieldValue $cfv): mixed
    {
        $type = $cfv->field->field_type ?? 'text';
        $val = $cfv->value;

        if ($val === null) {
            return null;
        }

        return match ($type) {
            'repeater', 'json' => json_decode($val, true) ?? $val,
            'boolean' => filter_var($val, FILTER_VALIDATE_BOOLEAN),
            'number', 'integer' => is_numeric($val) ? (int) $val : $val,
            default => $val,
        };
    }

    public function isPublished(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }
        if ($this->published_at !== null && $this->published_at->isFuture()) {
            return false;
        }
        return true;
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
