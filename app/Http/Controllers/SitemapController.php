<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Language;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Generates a dynamic XML sitemap with multilingual hreflang links.
     */
    public function index(): Response
    {
        $languages = Language::active()->get();
        $entries = Entry::published()
            ->with('translations')
            ->orderBy('sort_order', 'asc')
            ->get();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        foreach ($entries as $entry) {
            foreach ($entry->translations as $translation) {
                $loc = $this->buildUrl($translation->locale, $translation->slug);
                $lastmod = $entry->updated_at ? $entry->updated_at->toAtomString() : now()->toAtomString();
                $priority = ($translation->slug === '' || in_array($translation->slug, ['home', 'anasayfa', 'index'])) ? '1.0' : '0.8';
                $changefreq = $entry->type === 'post' ? 'weekly' : 'monthly';

                $xml .= "  <url>\n";
                $xml .= "    <loc>" . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
                $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
                $xml .= "    <changefreq>{$changefreq}</changefreq>\n";
                $xml .= "    <priority>{$priority}</priority>\n";

                // Multilingual hreflang alternates
                foreach ($entry->translations as $alt) {
                    $altUrl = $this->buildUrl($alt->locale, $alt->slug);
                    $xml .= '    <xhtml:link rel="alternate" hreflang="' . htmlspecialchars($alt->locale, ENT_XML1, 'UTF-8') . '" href="' . htmlspecialchars($altUrl, ENT_XML1, 'UTF-8') . '" />' . "\n";
                }

                $xml .= "  </url>\n";
            }
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    protected function buildUrl(string $locale, string $slug): string
    {
        if ($slug === '' || in_array($slug, ['home', 'anasayfa', 'index'])) {
            return url("/{$locale}");
        }
        return url("/{$locale}/{$slug}");
    }
}
