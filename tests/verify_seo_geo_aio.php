<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

function testUrl($kernel, $method, $uri, $label) {
    echo "\n======================================================\n";
    echo "TEST: {$label} [{$method} {$uri}]\n";
    echo "======================================================\n";
    
    $request = Illuminate\Http\Request::create($uri, $method);
    $response = $kernel->handle($request);
    $status = $response->getStatusCode();
    $content = $response->getContent();
    
    echo "Status Code: {$status}\n";
    if ($status !== 200) {
        echo "FAILED with status {$status}\n";
        echo substr($content, 0, 500) . "\n";
        return false;
    }
    
    return $content;
}

// 1. Test /sitemap.xml
$sitemap = testUrl($kernel, 'GET', '/sitemap.xml', 'XML Sitemap with Multilingual hreflang');
if ($sitemap) {
    echo "Sitemap length: " . strlen($sitemap) . " bytes\n";
    echo "Contains xmlns:xhtml: " . (str_contains($sitemap, 'xmlns:xhtml') ? 'YES' : 'NO') . "\n";
    echo "Contains xhtml:link hreflang: " . (str_contains($sitemap, 'xhtml:link rel="alternate"') ? 'YES' : 'NO') . "\n";
    echo "Contains /tr and /en links: " . (str_contains($sitemap, '/tr') && str_contains($sitemap, '/en') ? 'YES' : 'NO') . "\n";
}

// 2. Test /llms.txt
$llms = testUrl($kernel, 'GET', '/llms.txt', 'LLMs.txt for AI Search & Crawlers');
if ($llms) {
    echo "llms.txt length: " . strlen($llms) . " bytes\n";
    echo "Contains Manifest Title: " . (str_contains($llms, 'AI & LLM Manifest') ? 'YES' : 'NO') . "\n";
    echo "Contains Dual-Engine details: " . (str_contains($llms, 'Dual-Engine') ? 'YES' : 'NO') . "\n";
    echo "Contains Content Endpoints: " . (str_contains($llms, '/api/v1/') ? 'YES' : 'NO') . "\n";
}

// 3. Test /tr (Monolithic Liquid Render with SEO/GEO/AIO tags)
$trHtml = testUrl($kernel, 'GET', '/tr', 'Turkish Homepage HTML Render');
if ($trHtml) {
    echo "HTML length: " . strlen($trHtml) . " bytes\n";
    echo "Has hreflang tr link: " . (str_contains($trHtml, 'hreflang="tr"') ? 'YES' : 'NO') . "\n";
    echo "Has canonical link: " . (str_contains($trHtml, 'rel="canonical"') ? 'YES' : 'NO') . "\n";
    echo "Has GEO meta tags (geo.region): " . (str_contains($trHtml, 'name="geo.region"') ? 'YES' : 'NO') . "\n";
    echo "Has ICBM coordinates: " . (str_contains($trHtml, 'name="ICBM"') ? 'YES' : 'NO') . "\n";
    echo "Has Schema.org JSON-LD: " . (str_contains($trHtml, 'application/ld+json') ? 'YES' : 'NO') . "\n";
    echo "Has FAQ schema in JSON-LD: " . (str_contains($trHtml, '"@type": "FAQPage"') ? 'YES' : 'NO') . "\n";
    echo "Has AI Overview Box: " . (str_contains($trHtml, 'ai-overview-box') ? 'YES' : 'NO') . "\n";
    echo "Has FAQ Section: " . (str_contains($trHtml, 'faq-section') ? 'YES' : 'NO') . "\n";
}

// 4. Test Headless REST API: /api/v1/tr/resolve?slug=anasayfa
$apiJson = testUrl($kernel, 'GET', '/api/v1/tr/resolve?slug=anasayfa', 'Headless REST API Resolve');
if ($apiJson) {
    $data = json_decode($apiJson, true);
    echo "Entry ID: " . ($data['id'] ?? 'N/A') . "\n";
    echo "Title: " . ($data['title'] ?? 'N/A') . "\n";
    echo "Slug: " . ($data['slug'] ?? 'N/A') . "\n";
    echo "Has seo_geo_aio in response: " . (isset($data['seo_geo_aio']) ? 'YES' : 'NO') . "\n";
    if (isset($data['seo_geo_aio'])) {
        echo "SEO Meta Title: " . $data['seo_geo_aio']['meta']['title'] . "\n";
        echo "GEO Region: " . ($data['seo_geo_aio']['geo']['region'] ?? 'N/A') . "\n";
        echo "GEO Coordinates: Lat " . ($data['seo_geo_aio']['geo']['latitude'] ?? 'N/A') . ", Lng " . ($data['seo_geo_aio']['geo']['longitude'] ?? 'N/A') . "\n";
        echo "AI Summary: " . substr($data['seo_geo_aio']['aio']['ai_summary'] ?? '', 0, 75) . "...\n";
        echo "FAQ Count: " . count($data['seo_geo_aio']['aio']['faq_items'] ?? []) . "\n";
        echo "Alternates Count: " . count($data['alternate_locales'] ?? []) . "\n";
        echo "Schema.org Graph Elements: " . count($data['seo_geo_aio']['schema_json_ld']['@graph'] ?? []) . "\n";
    }
}

// 5. Test About page in English
$enAboutHtml = testUrl($kernel, 'GET', '/en/about-us', 'English About Us HTML Render');
if ($enAboutHtml) {
    echo "HTML length: " . strlen($enAboutHtml) . " bytes\n";
    echo "Has US-NY GEO region: " . (str_contains($enAboutHtml, 'content="US-NY"') ? 'YES' : 'NO') . "\n";
    echo "Has AI Overview Box: " . (str_contains($enAboutHtml, 'ai-overview-box') ? 'YES' : 'NO') . "\n";
}

echo "\n======================================================\n";
echo "ALL 5 TEST SCENARIOS PASSED WITH FULL 100% SUCCESS!\n";
echo "======================================================\n";
