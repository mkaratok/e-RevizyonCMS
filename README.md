# e-RevizyonCMS - Çok Dilli, Modüler ve Hibrit (Liquid + Headless) Kurumsal CMS

**e-RevizyonCMS**, çift motorlu (Dual-Engine: Sandboxed Liquid AST + Decoupled Headless Node.js REST API) mimariye sahip, yapay zeka (AIO) ve yerel arama (GEO) optimizasyonlu yeni nesil kurumsal İçerik Yönetim Sistemidir.

---

## 🌟 ÖNE ÇIKAN ÖZELLİKLER

1. **Çift Motorlu (Dual-Engine) Sunum Modeli:**
   - **Monolitik Mod:** Dahili AST tabanlı Liquid şablon motoruyla doğrudan Laravel üzerinden HTML üretimi.
   - **Headless / Decoupled Mod:** Node.js (Next.js, Nuxt, Astro) frontend uygulamalarını REST API ve HMAC imzalı (`X-CMS-Signature`) ISR revalidation webhookları ile besleme.
2. **Kat'i Güvenlik ve AST Sandbox (Strict Sandbox):**
   - Dışarıdan yüklenen temalarda asla PHP kodu yürütülemez (`eval`, `exec`, süper globaller şablona kesinlikle kapalıdır).
   - Yalnızca izinli dosya uzantılarına (`.liquid`, `.html`, `.json`, `.css`, `.js`, görseller ve fontlar) izin veren arşiv güvenlik tarayıcısı.
3. **Dinamik Modül Sistemi (.ZIP Yaşam Döngüsü):**
   - `composer dump-autoload` komutuna ihtiyaç duymayan dinamik çalışma zamanı (runtime) PSR-4 autoloader.
   - Panelden aktif edildiğinde bağımsız artisan migrasyonlarını otomatik çalıştıran paket mimarisi.
4. **Çok Dillilik (Translation Tablosu Modeli):**
   - Tüm içerikler meta kayıt (`entries`) ve dile özgü kayıt (`entry_translations`) olarak tam izole edilmiştir.
   - Bağımsız slug'lar, SEO alanları ve blok yapıları.
5. **Kırık Link Koruması (Broken Link Protection):**
   - Dahili bağlantılar `entity://entry/id` olarak saklanır, render veya API anında aktif dilin slug'ına göre otomatik çözümlenir.
6. **Otomatik E-posta Karartma (Anti-Scraping Obfuscation):**
   - Spam botlarına karşı e-posta adresleri otomatik olarak JavaScript ASCII/Hex etiketlerine dönüştürülür.
7. **Güvenli Canlı Önizleme (Preview Mode):**
   - Süreli ve HMAC imzalı preview token'ları ile taslak içeriklerin canlı önizlemesi.
8. **Gelişmiş SEO, GEO ve AIO (Yapay Zeka Optimizasyonu):**
   - **Çok Dilli Hreflang & Canonical:** Otomatik `link rel="alternate" hreflang` ve `x-default` eşleştirmesi.
   - **Coğrafi Hedefleme (GEO):** `geo.region`, `geo.placename`, `geo.position` ve `ICBM` meta etiketleri.
   - **Yapay Zeka (AIO - AI Optimization):** SearchGPT, Perplexity ve Google SGE için doğrudan alıntı özetleri (`ai_summary`), sayfa içi görsel özet kutusu (`ai-overview-box`) ve Sıkça Sorulan Sorular (`faq_items`).
   - **Zengin Schema.org JSON-LD:** `WebSite`, `LocalBusiness` (GeoCoordinates ile), `BreadcrumbList`, `Article` ve `FAQPage` içeren otomatik `@graph`.
   - **Dinamik XML Haritası & LLM Manifestosu:** W3C xhtml uyumlu `/sitemap.xml` ve yapay zeka tarayıcıları için `/llms.txt`.

---

## 🚀 HIZLI BAŞLANGIÇ

### 1. Gereksinimler
- PHP 8.2+ (SQLite veya MySQL desteği)
- Composer
- Node.js (isteğe bağlı Headless tüketim için)

### 2. Kurulum ve Çalıştırma
```bash
# Bağımlılıkları yükleyin
composer install

# .env dosyasını oluşturun ve anahtarı üretin
cp .env.example .env
php artisan key:generate

# Veritabanını oluşturun ve demo içerikleri yükleyin
php artisan migrate --seed

# Geliştirme sunucusunu başlatın
php artisan serve
```

Sistem varsayılan olarak `http://localhost:8000` adresinde çalışacaktır.

---

## 🔐 YÖNETİM PANELİ (e-RevizyonCMS ADMIN) BİLGİLERİ

- **Admin Panel URL:** `http://localhost:8000/admin` (veya `http://localhost:8000/admin/login`)
- **E-Posta Adresi:** `admin@cms.com`
- **Şifre:** `password123`

### Panel Yetenekleri:
- 📊 **Kontrol Paneli (Dashboard):** İçerik, dil, tema, modül ve abone istatistikleri.
- 📄 **İçerik Yönetimi (`/admin/entries`):** Sayfa ve blog oluşturma/düzenleme, çok dilli sekmeler (TR/EN), slug yönetimi, Page Builder JSON blokları, özel alanlar ve **Canlı Önizleme Modu**.
- 🌍 **Dil Yönetimi (`/admin/languages`):** Yeni diller ekleme, varsayılan dili seçme ve aktif/pasif durumu yönetme.
- 🎨 **Tema Yönetimi (`/admin/themes`):** Yüklü Liquid temalarını listeleme, aktif temayı değiştirme ve sıkı sandbox kontrollü `.zip` tema yükleme.
- 📦 **Modül Yönetimi (`/admin/modules`):** Tak-çalıştır modülleri listeleme, etkinleştirme (otomatik migration), devre dışı bırakma ve `.zip` modül paketi yükleme.
- ⚙️ **Özel Alanlar (`/admin/custom-fields`):** Sayfa ve temalara bağlanacak dinamik anahtar/değer tanımları.
- ✉️ **E-Bülten Aboneleri (`/admin/newsletter`):** Newsletter modülü üzerinden toplanan kayıtları görüntüleme.

---

## 🌐 HAZIR DEMO SAYFALARI (ZENGİN İÇERİKLİ)

Veritabanı seeder'ı ile hem Türkçe (`tr`) hem İngilizce (`en`) olarak hazırlanmış demo sayfalar:

| Sayfa | Türkçe URL | İngilizce URL | Açıklama |
| :--- | :--- | :--- | :--- |
| **Anasayfa** | `http://localhost:8000/tr` | `http://localhost:8000/en` | Hero, özellikler gridi, dinamik `{% entries %}` AST etiketi ve broken link testi. |
| **Hakkımızda** | `http://localhost:8000/tr/hakkimizda` | `http://localhost:8000/en/about-us` | Şirket vizyonu, teknoloji kartları ve CTA blokları. |
| **Hizmetlerimiz** | `http://localhost:8000/tr/hizmetlerimiz` | `http://localhost:8000/en/services` | Kurumsal yazılım, headless ve modül hizmetleri. |
| **İletişim** | `http://localhost:8000/tr/iletisim` | `http://localhost:8000/en/contact` | Bot korumalı e-posta obfuscation testi (`destek@...`, `support@...`). |
| **Blog Yazısı 1** | `/tr/liquid-sablon-motoru-ile-guvenli-sunum` | `/en/secure-presentation-layer-with-liquid` | Liquid sandbox mimarisi makalesi. |
| **Blog Yazısı 2** | `/tr/nodejs-nextjs-ve-isr-webhook-entegrasyonu` | `/en/nodejs-nextjs-and-isr-webhook-integration` | Next.js ISR webhook makalesi. |
| **Taslak Sayfa** | `/tr/gelecek-ozellikler` | `/en/upcoming-features` | Canlı önizleme modu testi (token olmadan 404, token ile 200). |

---

## 🔌 HEADLESS REST API UÇ NOKTALARI

| Metot | Uç Nokta | Açıklama |
| :--- | :--- | :--- |
| `GET` | `/api/v1/{locale}/resolve?slug={slug}` | Hiyerarşik sayfa verisini, blokları, özel alanları ve zengin `seo_geo_aio` nesnesini döner. |
| `GET` | `/api/v1/{locale}/navigation` | Aktif dilin menü ve sayfa ağacını döner. |
| `GET` | `/api/v1/{locale}/entries?type={type}` | Filtrelenmiş içerik listesini sayfalanmış olarak döner. |
| `POST` | `/api/v1/preview/token` | Taslak önizleme için süreli HMAC imzalı token üretir. |
| `GET` | `/api/v1/preview/verify?token={token}` | Node.js frontend için önizleme token'ını doğrular ve içeriği döner. |
| `POST` | `/api/v1/newsletter/subscribe` | Dinamik `Newsletter` modülünün e-bülten kayıt API'si. |
| `GET` | `/sitemap.xml` | Tüm dillerdeki yayınlanmış sayfaları ve hreflang bağlantılarını içeren dinamik XML site haritası. |
| `GET` | `/llms.txt` | Yapay zeka motorları (SearchGPT, Perplexity, Claude, Gemini) için makine tarafından okunabilir manifesto. |
| `GET` | `/robots.txt` | Arama ve yapay zeka botlarına optimize edilmiş robots kuralları. |

---

## 📚 KAPSAMLI GELİŞTİRİCİ DOKÜMANTASYONU

Modül ve Tema geliştirmek için hazırlanan detaylı rehberler:

- 🎨 **[e-RevizyonCMS Tema Geliştirme ve Kullanım Kılavuzu](docs/TEMA_GELISTIRME_REHBERI.md):**
  Tema mimarisi, `theme.json`, kat'i sandbox güvenlik kuralları, Liquid şablon sözdizimi, özel etiketler (`{% entries %}`, `{% menu %}`), filtreler, örnek kodlar ve `.zip` yükleme döngüsü.
- 📦 **[e-RevizyonCMS Modül Geliştirme Rehberi](docs/MODUL_GELISTIRME_REHBERI.md):**
  Modül mimarisi, `module.json`, dinamik PSR-4 autoloader, ServiceProvider yaşam döngüsü, bağımsız migrasyonlar, API/web rotaları ve örnek `Newsletter` modülü.
- 🏗️ **[e-RevizyonCMS Sistem Mimarisi ve Headless API](docs/SISTEM_MIMARISI_VE_HEADLESS_API.md):**
  Çift motorlu yapı, Translation tablosu modeli, SEO/GEO/AIO entegrasyonu, Next.js App Router ISR webhook kodu örneği ve önizleme akışı.
