# e-RevizyonCMS - Sistem Mimarisi ve Headless Node.js API Entegrasyon Rehberi

Bu belge, çift motorlu (Dual-Engine: Dahili Sandboxed Liquid + Decoupled Headless Node.js), çok dilli ve izole modüler **e-RevizyonCMS** sisteminin uçtan uca mimarisini ve API standartlarını açıklar.

---

## 1. GENEL MİMARİ VE ÇİFT MOTORLU (DUAL-ENGINE) YAPI

Sistem iki farklı sunum modelini eşzamanlı olarak destekleyecek şekilde tasarlanmıştır:

```
                                ┌─────────────────────────┐
                                │     CMS Veritabanı      │
                                │   (Translation Table)   │
                                └────────────┬────────────┘
                                             │
                       ┌─────────────────────┴─────────────────────┐
                       ▼                                           ▼
             [ Monolitik Motor ]                         [ Headless Motor ]
       Laravel + Sandboxed Liquid AST               REST API + Webhooks (ISR)
                       │                                           │
                       ▼                                           ▼
             Canlı HTML Çıktısı                         Node.js (Next.js/Astro)
          (themes/{active_theme})                        Uygulama Sunucusu
```

### 1.1 Monolitik Mod (Dahili Liquid AST)
- Laravel doğrudan HTML üretir.
- Şablonlar AST tabanlı güvenli Liquid motoruyla ayrıştırılır.
- Dışarıdan yüklenen temalarda doğrudan PHP yürütülmesi engellenir (Strict Sandbox).

### 1.2 Headless / Decoupled Mod (Node.js Frontend)
- Laravel API sunucusu olarak çalışır (örn: `api.domain.com`).
- Node.js frontend (Next.js, Nuxt, Astro vb.) `GET /api/v1/{locale}/resolve?slug={slug}` üzerinden sayfaları tek bir JSON nesnesi olarak çeker.
- Laravel'de içerik güncellendiğinde bir `EntryObserver` tetiklenir ve Node.js sunucusuna HMAC imzalı (`X-CMS-Signature: sha256`) ISR geçersiz kılma (revalidation) webhook'u gönderilir.

---

## 2. VERİTABANI VE İÇERİK MODELİ (TRANSLATION TABLOSU)

Tüm içerik varlıkları ana kayıt (dil-bağımsız kimlik/durum) ve çeviri kaydı (dile özgü içerik/slug) olarak ikiye ayrılmıştır.

```mermaid
erDiagram
    LANGUAGES ||--o{ ENTRY_TRANSLATIONS : "locale"
    ENTRIES ||--o{ ENTRY_TRANSLATIONS : "has many"
    ENTRIES ||--o{ ENTRIES : "parent_id"
    ENTRIES ||--o{ CUSTOM_FIELD_VALUES : "has many"
    CUSTOM_FIELDS ||--o{ CUSTOM_FIELD_VALUES : "defines"

    LANGUAGES {
        bigint id PK
        varchar code UK "tr, en, de"
        varchar name "Türkçe, English"
        enum direction "ltr, rtl"
        boolean is_default
        enum status "active, inactive"
    }

    ENTRIES {
        bigint id PK
        varchar type "page, post, product"
        varchar template "index, page, post"
        bigint parent_id FK
        enum status "draft, published, scheduled"
        timestamp published_at
        int sort_order
    }

    ENTRY_TRANSLATIONS {
        bigint id PK
        bigint entry_id FK
        varchar locale FK
        varchar title
        varchar slug
        text summary
        json content_blocks
        varchar seo_title
        text seo_description
    }

    CUSTOM_FIELDS {
        bigint id PK
        varchar target_type "entry, theme, global"
        varchar field_key "announcement_banner"
        varchar field_type "text, textarea, repeater"
        boolean is_translatable
    }

    CUSTOM_FIELD_VALUES {
        bigint id PK
        bigint custom_field_id FK
        bigint entry_id FK
        varchar locale "tr, en or null"
        longtext value
    }
```

---

## 3. HEADLESS REST API UÇ NOKTALARI (v1)

### 3.1 Sayfa Çözümleme API'si
**Uç Nokta:** `GET /api/v1/{locale}/resolve?slug={slug}`

İlgili dil ve slug'a ait tüm sayfa verisini, çözümlenmiş blokları, özel alanları ve alternatif dil linklerini tek JSON nesnesi olarak döner.

#### Örnek İstek:
```bash
curl -X GET "http://localhost:8000/api/v1/tr/resolve?slug=hakkimizda" -H "Accept: application/json"
```

#### Örnek Yanıt:
```json
{
  "id": 2,
  "type": "page",
  "template": "page",
  "status": "published",
  "is_preview": false,
  "published_at": "2026-10-29T10:51:00.000000Z",
  "locale": "tr",
  "title": "Hakkımızda",
  "slug": "hakkimizda",
  "summary": "Kurumsal CMS vizyonumuz ve mimari tercihlerimiz.",
  "seo": {
    "title": "Hakkımızda | Kurumsal CMS",
    "description": "Kurumsal CMS mimarisi ve arkasındaki teknolojik kararlar.",
    "keywords": null
  },
  "blocks": [
    {
      "type": "rich_text",
      "heading": "Modern İçerik Yönetimi İçin Tasarlandı",
      "body": "<p>Çift motorlu hibrit bir sistem inşa ettik...</p>"
    },
    {
      "type": "cards_grid",
      "cards": [
        {"icon": "⚡", "title": "Yüksek Performans", "description": "Optimize edilmiş sorgular."},
        {"icon": "🔒", "title": "Kat'i Güvenlik", "description": "Sıkı sandbox ve uzantı kontrolü."}
      ]
    }
  ],
  "fields": {
    "announcement_banner": "Sürüm 2.0 Yayında!",
    "badge_text": "Kurumsal CMS",
    "accent_color": "#2563eb"
  },
  "breadcrumbs": [
    {"id": 1, "title": "Anasayfa", "slug": "anasayfa", "url": "http://localhost:8000/tr"}
  ],
  "alternate_locales": {
    "tr": {"locale": "tr", "slug": "hakkimizda", "title": "Hakkımızda", "path": "/tr/hakkimizda"},
    "en": {"locale": "en", "slug": "about-us", "title": "About Us", "path": "/en/about-us"}
  }
}
```

---

### 3.2 Menü & Navigasyon Ağacı API'si
**Uç Nokta:** `GET /api/v1/{locale}/navigation`

Aktif dilin hiyerarşik menü ağacını döner:

#### Örnek İstek:
```bash
curl -X GET "http://localhost:8000/api/v1/tr/navigation"
```

#### Örnek Yanıt:
```json
{
  "locale": "tr",
  "items": [
    {"id": 1, "title": "Anasayfa", "slug": "anasayfa", "path": "/tr", "children": []},
    {"id": 2, "title": "Hakkımızda", "slug": "hakkimizda", "path": "/tr/hakkimizda", "children": []},
    {"id": 3, "title": "Hizmetlerimiz", "slug": "hizmetlerimiz", "path": "/tr/hizmetlerimiz", "children": []},
    {"id": 4, "title": "İletişim", "slug": "iletisim", "path": "/tr/iletisim", "children": []}
  ]
}
```

---

### 3.3 İçerik Listeleme API'si (Blog / Ürünler)
**Uç Nokta:** `GET /api/v1/{locale}/entries?type={type}&limit={limit}`

Blog yazıları, haberler veya ürünler gibi içerik tiplerini sayfalanmış olarak listeler.

#### Örnek İstek:
```bash
curl -X GET "http://localhost:8000/api/v1/tr/entries?type=post&limit=5"
```

---

## 4. ISR VE WEBHOOK SENKRONİZASYONU (NODE.JS / NEXT.JS)

İçerik kaydedildiğinde veya yayınlandığında `App\Observers\EntryObserver` devreye girer ve tanımlı frontend URL'ine imzalı bir webhook fırlatır:

### Webhook Başlıkları:
- `Content-Type: application/json`
- `X-CMS-Signature: sha256={hmac_sha256_hash}`
- `X-CMS-Event: entry.updated`

### Webhook Gövdesi:
```json
{
  "event": "entry.updated",
  "entry_id": 2,
  "type": "page",
  "locale": "tr",
  "slug": "hakkimizda",
  "paths": ["/tr/hakkimizda", "/tr"],
  "timestamp": "2026-10-29T10:55:00.000Z"
}
```

### Next.js App Router Webhook İşleyici Örneği (`app/api/revalidate/route.ts`):

```typescript
import { NextRequest, NextResponse } from 'next/server';
import crypto from 'crypto';
import { revalidatePath } from 'next/cache';

const WEBHOOK_SECRET = process.env.CMS_WEBHOOK_SECRET || 'your-secret-key';

export async function POST(request: NextRequest) {
  const bodyText = await request.text();
  const signature = request.headers.get('x-cms-signature');

  // 1. HMAC İmza Doğrulama
  const expectedSig = 'sha256=' + crypto
    .createHmac('sha256', WEBHOOK_SECRET)
    .update(bodyText)
    .digest('hex');

  if (signature !== expectedSig) {
    return NextResponse.json({ error: 'Geçersiz imza' }, { status: 401 });
  }

  // 2. Önbellek Yenileme (On-Demand ISR Revalidation)
  const payload = JSON.parse(bodyText);
  if (Array.isArray(payload.paths)) {
    for (const path of payload.paths) {
      revalidatePath(path);
      console.log(`[CMS ISR] Önbellek yenilendi: ${path}`);
    }
  }

  return NextResponse.json({ revalidated: true, paths: payload.paths });
}
```

---

## 5. GÜVENLİ ÖNİZLEME (PREVIEW MODE)

1. Panelden editör "Taslağı Önizle" dediğinde:
   `POST /api/v1/preview/token` çağrılır:
   ```json
   {
     "entry_id": 7,
     "locale": "tr"
   }
   ```
   Laravel süreli ve HMAC imzalı bir token döner:
   ```json
   {
     "token": "eyJlbnRyeV9pZCI...4817ed412",
     "preview_url": "http://localhost:3000/api/preview?token=...&slug=gelecek-ozellikler&locale=tr"
   }
   ```

2. Node.js frontend gelen token'ı doğrulatmak için:
   `GET /api/v1/preview/verify?token=...` çağrısı yapar.
   Laravel imza ve süre denetimini gerçekleştirerek taslak haldeki içeriği frontend'e iletir.
   Canlı arayüzde sayfa "Canlı Önizleme Modu" başlığı altında görüntülenir.

---

## 6. SEO, GEO VE AIO (ARTIFICIAL INTELLIGENCE OPTIMIZATION) ALTYAPISI

Sistem, klasik arama motoru optimizasyonunun (SEO) ötesine geçerek yerel coğrafi hedefleme (GEO) ve üretken yapay zeka arama motorları (AIO - Google SGE, Perplexity AI, SearchGPT, Claude, Gemini) için tam uyumlu bir mimari sunar.

### 6.1 Gelişmiş SEO & Hreflang Standardı
- **Çok Dilli Hreflang Alternateleri:** Tüm sayfalar için diller arası `link rel="alternate" hreflang="tr"` ve `x-default` bağlantıları otomatik üretilir.
- **Canonical & Robots:** Otomatik canonical URL ve dile göre özelleştirilebilir robots direktifleri.
- **OpenGraph & Twitter Card:** Facebook, LinkedIn ve X için görsel, başlık, açıklama ve locale (`tr_TR`, `en_US`) etiketleri.

### 6.2 Coğrafi Hedefleme (GEO / Yerel Arama)
Yerel arama motoru algoritmaları ve harita entegrasyonları için:
- `meta name="geo.region" content="TR-34"` (ISO-3166-2 bölge kodu)
- `meta name="geo.placename" content="İstanbul, Maslak"`
- `meta name="geo.position" content="41.1105;29.0234"`
- `meta name="ICBM" content="41.1105, 29.0234"`

### 6.3 Yapay Zeka Optimizasyonu (AIO / LLM)
- **Doğrudan Yanıt Özeti (AI Summary):** Sayfa içeriğinin ana fikrini özetleyen, LLM modellerinin doğrudan alıntı yapabileceği optimize edilmiş yapılandırılmış özet.
- **Sayfa İçi AI Direct-Answer Bloğu:** Ön yüzde `ai-overview-box` ve `data-ai-content="direct-answer"` özniteliği ile işaretlenmiş görsel ve semantik blok.
- **Sıkça Sorulan Sorular (FAQ Accordion):** Sayfa bazında soru-cevap çiftleri (`faq_items`).
- **Schema.org `@graph` JSON-LD:**
  - `WebSite` & `LocalBusiness` (Coğrafi `GeoCoordinates` ile)
  - `BreadcrumbList` (Dinamik hiyerarşik yapı)
  - `Article` / `BlogPosting` / `WebPage` (Yapay zeka için `abstract` alanı dahil)
  - `FAQPage` (Google Rich Snippets ve LLM SSS ayrıştırması için)

### 6.4 Çok Dilli Dinamik XML Sitemap (`GET /sitemap.xml`)
- Tüm aktif dillerdeki yayınlanmış sayfaları ve gönderileri listeler.
- W3C / Google standartlarına tam uyumlu `xmlns:xhtml="http://www.w3.org/1999/xhtml"` ile her URL için diğer dillerdeki karşılıklarını (`xhtml:link rel="alternate" hreflang="..."`) otomatik ilişkilendirir.

### 6.5 LLM Arama ve Tarayıcı Manifestosu (`GET /llms.txt`)
- Perplexity, ChatGPT, Claude ve Gemini crawler'ları için `/llms.txt` dosyasını dinamik olarak sunar.
- Sitenin yeteneklerini, REST API uç noktalarını ve tüm yayınlanmış sayfaların doğrudan API/Web URL'lerini makine tarafından okunabilir Markdown formatında listeler.

### 6.6 Headless API `seo_geo_aio` JSON Nesnesi
Decoupled Node.js tüketicileri için `GET /api/v1/{locale}/resolve?slug=...` isteğinde zengin `seo_geo_aio` nesnesi sunulur:
```json
{
  "id": 1,
  "title": "Çok Dilli CMS",
  "seo_geo_aio": {
    "meta": {
      "title": "Kurumsal Çok Dilli Hibrit CMS",
      "description": "...",
      "canonical_url": "http://localhost:8000/tr",
      "robots": "index, follow"
    },
    "geo": {
      "region": "TR-34",
      "placename": "İstanbul",
      "latitude": 41.1105,
      "longitude": 29.0234
    },
    "aio": {
      "ai_summary": "Kurumsal CMS mimarisi...",
      "schema_type": "WebSite",
      "is_ai_optimized": true,
      "faq_items": [
        { "question": "...", "answer": "..." }
      ]
    },
    "schema_json_ld": {
      "@context": "https://schema.org",
      "@graph": [ ... ]
    }
  }
}
```
