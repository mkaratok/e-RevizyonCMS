<?php

namespace App\Liquid\Filters;

use App\Services\EmailObfuscatorService;
use App\Services\LinkResolverService;

class CmsFilters
{
    protected static ?EmailObfuscatorService $emailObfuscator = null;
    protected static ?LinkResolverService $linkResolver = null;
    public static string $activeThemeSlug = 'default';

    public function __construct(
        ?EmailObfuscatorService $emailObfuscator = null,
        ?LinkResolverService $linkResolver = null
    ) {
        if ($emailObfuscator) {
            static::$emailObfuscator = $emailObfuscator;
        }
        if ($linkResolver) {
            static::$linkResolver = $linkResolver;
        }
    }

    public static function obfuscate_email(?string $input): string
    {
        if (empty($input)) {
            return '';
        }
        $obfuscator = static::$emailObfuscator ?? app(EmailObfuscatorService::class);
        return $obfuscator->obfuscate($input);
    }

    public static function resolve_entity_url(?string $input): string
    {
        if (empty($input)) {
            return '';
        }
        $resolver = static::$linkResolver ?? app(LinkResolverService::class);
        return $resolver->resolveUri($input, app()->getLocale());
    }

    public static function resize(?string $image, int $width = 800, int $height = 600): string
    {
        if (empty($image)) {
            return "https://placehold.co/{$width}x{$height}?text=No+Image";
        }
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }
        return asset($image);
    }

    public static function asset(?string $path): string
    {
        if (empty($path)) {
            return '';
        }
        $theme = static::$activeThemeSlug;
        return asset("themes/{$theme}/" . ltrim($path, '/'));
    }

    public static function t(?string $key, ?string $locale = null): string
    {
        if (empty($key)) {
            return '';
        }
        $locale = $locale ?? app()->getLocale();
        return __($key, [], $locale);
    }

    public static function date_format($date, string $format = 'd.m.Y'): string
    {
        if (empty($date)) {
            return '';
        }
        try {
            if ($date instanceof \DateTimeInterface) {
                return $date->format($format);
            }
            return (new \DateTime($date))->format($format);
        } catch (\Throwable) {
            return (string) $date;
        }
    }
}
