<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Language;
use Illuminate\Http\Response;

class LlmsController extends Controller
{
    /**
     * Standard /llms.txt for AI bots and LLM scrapers.
     */
    public function index(): Response
    {
        $siteName = config('app.name', 'e-RevizyonCMS');
        $siteUrl = rtrim(config('app.url', url('/')), '/');

        $entries = Entry::published()
            ->with(['translations'])
            ->orderBy('sort_order', 'asc')
            ->get();

        $text = "# {$siteName} (AI & LLM Manifest)\n\n";
        $text .= "> Kurumsal Çok Dilli, Modüler ve Hibrit (Liquid + Headless Node.js) İçerik Yönetim Sistemi.\n\n";
        $text .= "## Sistem Mimarisi & Yetenekler\n\n";
        $text .= "- **Dual-Engine:** Dahili AST tabanlı Liquid motoru (Monolitik) ve Decoupled Headless REST API (Node.js/Next.js/Astro).\n";
        $text .= "- **Güvenlik Modeli:** Dışarıdan yüklenen temalarda PHP kod yürütülmesini engelleyen kat'i AST sandbox.\n";
        $text .= "- **Çok Dillilik:** Dile özgü içerik ve slug yapısını tam izole eden Translation Tablosu yaklaşımı.\n";
        $text .= "- **Kırık Link Koruması:** `entity://[type]/[id]` dahili varlık çözümleme motoru.\n";
        $text .= "- **Anti-Scraping:** Otomatik JavaScript ASCII/Hex e-posta karartması.\n\n";

        $text .= "## Dizine Eklenmiş Sayfalar & Yapay Zeka Özetleri\n\n";

        foreach ($entries as $entry) {
            foreach ($entry->translations as $t) {
                $url = ($t->slug === '' || in_array($t->slug, ['home', 'anasayfa', 'index']))
                    ? "{$siteUrl}/{$t->locale}"
                    : "{$siteUrl}/{$t->locale}/{$t->slug}";

                $text .= "### [{$t->title}]({$url})\n";
                $text .= "- **Dil:** `{$t->locale}`\n";
                $text .= "- **Tip:** `{$entry->type}` ({$entry->template})\n";
                if ($t->ai_summary) {
                    $text .= "- **Yapay Zeka Özeti:** {$t->ai_summary}\n";
                } elseif ($t->summary) {
                    $text .= "- **Özet:** {$t->summary}\n";
                }
                if ($t->geo_placename) {
                    $text .= "- **Konum / GEO:** {$t->geo_placename} ({$t->geo_region})\n";
                }
                $text .= "\n";
            }
        }

        $text .= "## API & Entegrasyon Uç Noktaları\n\n";
        $text .= "- Headless Resolve: `GET {$siteUrl}/api/v1/{locale}/resolve?slug={slug}`\n";
        $text .= "- Navigation Tree: `GET {$siteUrl}/api/v1/{locale}/navigation`\n";
        $text .= "- Entries Listing: `GET {$siteUrl}/api/v1/{locale}/entries?type={type}`\n";
        $text .= "- Sitemap: `GET {$siteUrl}/sitemap.xml`\n";

        return response($text, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
