# e-RevizyonCMS - Tema Geliştirme ve Kullanım Kılavuzu

Bu kılavuz, **e-RevizyonCMS** için sıfırdan modern, responsive ve yüksek performanslı temalar tasarlamak, geliştirmek ve sisteme yüklemek isteyen tasarımcılar ve yazılımcılar için hazırlanmış eksiksiz bir rehberdir.

---

## 📌 İÇİNDEKİLER
1. [e-RevizyonCMS Tema Mimarisi Nedir?](#1-e-revizyoncms-tema-mimarisi-nedir)
2. [Kat'i Güvenlik Modeli (Strict AST Sandbox)](#2-kati-güvenlik-modeli-strict-ast-sandbox)
3. [Standart Tema Klasör Yapısı](#3-standart-tema-klasör-yapısı)
4. [Ayar Dosyası: `theme.json`](#4-ayar-dosyası-themejson)
5. [Ana İskelet: `layouts/main.liquid`](#5-ana-iskelet-layoutsmainliquid)
6. [Sayfa Şablonları (`templates/`)](#6-sayfa-şablonları-templates)
   - [Anasayfa (`templates/index.liquid`)](#61-anasayfa-templatesindexliquid)
   - [Standart Sayfa (`templates/page.liquid`)](#62-standart-sayfa-templatespageliquid)
   - [Blog/Haber Detayı (`templates/post.liquid`)](#63-bloghaber-detayı-templatespostliquid)
7. [Parçalı Şablonlar (`partials/`) ve Menü Kullanımı](#7-parçalı-şablonlar-partials-ve-menü-kullanımı)
8. [Liquid Şablon Dili ve Özel e-RevizyonCMS Etiketleri](#8-liquid-şablon-dili-ve-özel-e-revizyoncms-etiketleri)
9. [Temayı Paketleme (.ZIP) ve Admin Panelinden Yükleme](#9-temayı-paketleme-zip-ve-admin-panelinden-yükleme)
10. [Hata Giderme ve En İyi Uygulamalar (Best Practices)](#10-hata-giderme-ve-en-iyi-uygulamalar-best-practices)

---

## 1. e-RevizyonCMS Tema Mimarisi Nedir?

e-RevizyonCMS, **çift motorlu (Dual-Engine)** modern bir içerik yönetim sistemidir:
- **Monolitik Liquid Motoru:** Temalar doğrudan güvenli AST (Abstract Syntax Tree) tabanlı Liquid şablon motoru ile derlenir.
- **Headless Node.js Uyumluluğu:** Aynı içerikler decoupled Next.js, Astro veya Nuxt ön yüzlerine REST API üzerinden `seo_geo_aio` zengin JSON verisi olarak da sunulabilir.

Temalar **yalnızca sunum (presentation) katmanıdır**. İş mantığı, veritabanı sorguları ve çekirdek işlemler CMS çekirdeği tarafından yönetilir; tema geliştiricisi yalnızca HTML, CSS, JavaScript ve Liquid etiketleriyle temiz bir arayüz inşa eder.

---

## 2. Kat'i Güvenlik Modeli (Strict AST Sandbox)

e-RevizyonCMS, üçüncü taraf tema geliştiricilerin veya kullanıcıların yüklediği temalarda **kesin sistem güvenliği** sağlar:

### ⚠️ Kesin Yasaklar:
1. **PHP Kod Yürütme Yasağı:** Şablonlar içerisinde hiçbir PHP kodu (`<?php ... ?>`, `<?= ... ?>`) çalıştırılamaz. `eval()`, `exec()`, `system()`, `file_get_contents()` veya süper global değişkenlere (`$_GET`, `$_POST`, `$_SERVER`) erişim imkansızdır.
2. **Yasaklı Dosya Uzantıları:** Zip arşivi içerisinde `.php`, `.phtml`, `.phar`, `.sh`, `.exe`, `.bat`, `.cmd`, `.htaccess`, `.env` dosyaları tespit edilirse arşiv **anında reddedilir**, dosyalar imha edilir ve güvenlik istisnası (`SecurityException`) fırlatılır.

### ✅ İzin Verilen Dosya Uzantıları (Whitelist):
- **Şablonlar:** `.liquid`, `.html`, `.json`
- **Stil & Script:** `.css`, `.js`, `.map`
- **Görseller:** `.png`, `.jpg`, `.jpeg`, `.webp`, `.svg`, `.gif`, `.ico`
- **Fontlar:** `.woff`, `.woff2`, `.ttf`, `.eot`

---

## 3. Standart Tema Klasör Yapısı

Yeni bir tema oluştururken klasör yapınız aşağıdaki düzende olmalıdır:

```text
themes/benim-yeni-temam/
├── theme.json                  # Temanın kimlik kartı ve şablon tanımları (Zorunlu)
├── layouts/                    # Genel sayfa iskeletleri
│   └── main.liquid             # Ana HTML5 kabuğu (DOCTYPE, head, header, footer)
├── templates/                  # Sayfa tiplerine göre özelleşmiş şablonlar
│   ├── index.liquid            # Anasayfa şablonu
│   ├── page.liquid             # Standart kurumsal sayfalar (Hakkımızda, İletişim vb.)
│   └── post.liquid             # Blog/Haber makale detay şablonu
├── partials/                   # Tekrar kullanılabilir arayüz parçaları
│   ├── header.liquid           # Logo, ana menü, dil değiştirici
│   └── footer.liquid           # Telif hakkı, alt bağlantılar, sosyal medya
└── assets/                     # Statik kaynaklar (CSS, JS, Fontlar, Görseller)
    ├── css/
    │   └── theme.css           # Temanın CSS stilleri
    ├── js/
    │   └── theme.js            # Temanın JavaScript kodları
    └── images/
        ├── logo.svg            # Tema varsayılan logosu
        └── hero-bg.jpg         # Görseller
```

> **Önemli Not:** Tema admin panelinden aktif edildiğinde, `assets/` klasöründeki tüm dosyalar otomatik olarak `public/themes/{tema-slug}/` dizinine kopyalanır. Şablonlarınızda CSS veya JS çağırırken `/themes/{{ site.theme }}/assets/css/theme.css` yolunu kullanabilirsiniz.

---

## 4. Ayar Dosyası: `theme.json`

Temanın kök dizininde yer alan `theme.json`, temanın adını, yazarını, desteklediği şablonları ve sayfa oluşturucu (Page Builder) bloklarını sisteme bildirir:

```json
{
    "name": "Minimal Kurumsal",
    "slug": "minimal-kurumsal",
    "version": "1.0.0",
    "author": "e-Revizyon Ekibi",
    "description": "Ultra hızlı, SEO & Yapay Zeka (AIO) uyumlu modern kurumsal Liquid teması.",
    "templates": {
        "index": "Anasayfa Şablonu",
        "page": "Standart Kurumsal Sayfa",
        "post": "Blog & Haber Detay Şablonu"
    },
    "blocks": [
        "hero",
        "features_grid",
        "rich_text",
        "contact_box",
        "cta_box"
    ]
}
```

- **`slug`**: Tema klasör adı ile birebir aynı ve küçük harf/tire formatında olmalıdır.
- **`templates`**: Sayfa oluştururken editörün seçebileceği şablon seçeneklerini belirler.

---

## 5. Ana İskelet: `layouts/main.liquid`

Tüm sayfaların temel HTML5 iskeletidir. `{{ seo_head_tags }}` etiketi ile sistem tüm meta, canonical, hreflang, GEO ve Schema.org JSON-LD etiketlerini otomatik basar:

```liquid
<!DOCTYPE html>
<html lang="{{ current_locale }}" dir="{{ current_language.direction | default: 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- e-RevizyonCMS SEO, GEO, AIO ve Schema.org JSON-LD Otomatik Enjeksiyonu -->
    {{ seo_head_tags }}

    <!-- Tema Statik Varlıkları -->
    <link rel="stylesheet" href="/themes/{{ site.theme }}/assets/css/theme.css">
</head>
<body>

    <!-- Üst Menü / Header Parçası -->
    {% include 'partials/header' %}

    <!-- Dinamik Sayfa İçeriği -->
    <main class="site-main">
        {% block content %}{% endblock %}
    </main>

    <!-- Alt Bilgi / Footer Parçası -->
    {% include 'partials/footer' %}

    <!-- Tema Scripti -->
    <script src="/themes/{{ site.theme }}/assets/js/theme.js"></script>
</body>
</html>
```

---

## 6. Sayfa Şablonları (`templates/`)

### 6.1 Anasayfa (`templates/index.liquid`)
Anasayfa; Hero vitrini, dinamik bloklar ve son eklenen gönderileri içerebilir:

```liquid
{% extends 'layouts/main' %}

{% block content %}
<!-- Hero Alanı -->
<section class="hero-section">
    <div class="container">
        {% if page.fields.announcement_banner %}
            <div class="announcement-pill">
                🚀 {{ page.fields.announcement_banner }}
            </div>
        {% endif %}
        <h1 class="hero-title">{{ page.title }}</h1>
        <p class="hero-subtitle">{{ page.summary }}</p>
    </div>
</section>

<!-- Yapay Zeka Doğrudan Yanıt Özeti (AIO) -->
{% if page.ai_summary %}
    <section class="container">
        <div class="ai-overview-box">
            <div class="ai-badge">✨ e-RevizyonCMS AI Doğrudan Yanıt Özeti</div>
            <p>{{ page.ai_summary }}</p>
        </div>
    </section>
{% endif %}

<!-- Sayfa İçerik Blokları Döngüsü -->
<div class="container">
    {% for block in page.blocks %}
        {% if block.type == 'features_grid' %}
            <section class="features-section">
                <h2>{{ block.title }}</h2>
                <div class="features-grid">
                    {% for item in block.features %}
                        <div class="feature-card">
                            <span class="icon">{{ item.icon }}</span>
                            <h3>{{ item.title }}</h3>
                            <p>{{ item.description }}</p>
                        </div>
                    {% endfor %}
                </div>
            </section>
        {% endif %}

        {% if block.type == 'text_card' %}
            <div class="text-card-box">
                <h2>{{ block.title }}</h2>
                <div>{{ block.content }}</div>
            </div>
        {% endif %}
    {% endfor %}

    <!-- Sıkça Sorulan Sorular (FAQ Accordion) -->
    {% if page.faq_items.size > 0 %}
        <section class="faq-section">
            <h2>Sıkça Sorulan Sorular</h2>
            <div class="faq-list">
                {% for faq in page.faq_items %}
                    <details class="faq-item">
                        <summary>{{ faq.question }}</summary>
                        <p>{{ faq.answer }}</p>
                    </details>
                {% endfor %}
            </div>
        </section>
    {% endif %}

    <!-- Dinamik Blog Listesi (AST Liquid Tag) -->
    <section class="recent-posts-section">
        <h2>Son Blog Gönderileri</h2>
        {% entries from="post" limit="3" as="latest_posts" %}
        <div class="posts-grid">
            {% for post in latest_posts %}
                <article class="post-card">
                    <span class="date">{{ post.published_at }}</span>
                    <h3><a href="{{ post.url }}">{{ post.title }}</a></h3>
                    <p>{{ post.summary }}</p>
                    <a href="{{ post.url }}" class="read-more">Devamını Oku &rarr;</a>
                </article>
            {% endfor %}
        </div>
    </section>
</div>
{% endblock %}
```

---

### 6.2 Standart Sayfa (`templates/page.liquid`)
Hakkımızda, Hizmetlerimiz veya İletişim gibi genel sayfaların şablonu:

```liquid
{% extends 'layouts/main' %}

{% block content %}
<div class="container page-content">
    <!-- Ekmek Kırıntısı (Breadcrumbs) -->
    {% if page.breadcrumbs.size > 0 %}
        <nav class="breadcrumb-nav">
            <a href="/{{ current_locale }}">Anasayfa</a>
            {% for crumb in page.breadcrumbs %}
                <span>/</span> <a href="{{ crumb.url }}">{{ crumb.title }}</a>
            {% endfor %}
            <span>/</span> <span>{{ page.title }}</span>
        </nav>
    {% endif %}

    <!-- Canlı Önizleme Uyarısı -->
    {% if page.is_preview %}
        <div class="preview-mode-alert">
            ⚠️ CANLI ÖNİZLEME MODU: Bu içerik henüz yayında değildir.
        </div>
    {% endif %}

    <header class="page-header">
        <h1>{{ page.title }}</h1>
        {% if page.summary %}
            <p class="lead">{{ page.summary }}</p>
        {% endif %}
    </header>

    <!-- İçerik Blokları -->
    <div class="blocks-container">
        {% for block in page.blocks %}
            {% if block.type == 'rich_text' %}
                <div class="rich-text-block">
                    {% if block.heading %}<h2>{{ block.heading }}</h2>{% endif %}
                    <div>{{ block.body }}</div>
                </div>
            {% endif %}

            {% if block.type == 'contact_box' %}
                <div class="contact-box">
                    <h3>{{ block.title }}</h3>
                    <p>{{ block.description }}</p>
                    <ul>
                        <li>📍 <strong>Adres:</strong> {{ block.address }}</li>
                        <li>📞 <strong>Telefon:</strong> {{ block.phone }}</li>
                        <li>✉️ <strong>E-Posta:</strong> {{ block.email | obfuscate_email }}</li>
                    </ul>
                </div>
            {% endif %}
        {% endfor %}
    </div>
</div>
{% endblock %}
```

---

### 6.3 Blog/Haber Detayı (`templates/post.liquid`)
Makaleler ve blog yazıları için Schema.org uyumlu detay şablonu:

```liquid
{% extends 'layouts/main' %}

{% block content %}
<article class="container post-detail" itemscope itemtype="https://schema.org/BlogPosting">
    <header class="post-header">
        <time itemprop="datePublished">{{ page.published_at }}</time>
        <h1 itemprop="headline">{{ page.title }}</h1>
        {% if page.summary %}
            <p class="lead" itemprop="description">{{ page.summary }}</p>
        {% endif %}
    </header>

    {% if page.ai_summary %}
        <div class="ai-overview-box">
            <strong>Yapay Zeka Makale Özeti:</strong>
            <p>{{ page.ai_summary }}</p>
        </div>
    {% endif %}

    <div class="post-body" itemprop="articleBody">
        {% for block in page.blocks %}
            {% if block.type == 'rich_text' %}
                {{ block.body }}
            {% endif %}
        {% endfor %}
    </div>
</article>
{% endblock %}
```

---

## 7. Parçalı Şablonlar (`partials/`) ve Menü Kullanımı

### `partials/header.liquid` (Üst Menü ve Dil Seçici)
```liquid
<header class="navbar">
    <div class="container navbar-inner">
        <!-- Logo -->
        <a href="/{{ current_locale }}" class="brand-logo">
            <span class="brand-name">{{ site.name }}</span>
        </a>

        <!-- Dinamik Menü Çağrısı -->
        <nav class="nav-links">
            {% menu placement="main" %}
        </nav>

        <!-- Çok Dilli Dil Değiştirici (Language Switcher) -->
        <div class="language-switcher">
            {% for lang in languages %}
                {% if page_translations[lang.code] %}
                    <a href="{{ page_translations[lang.code].url }}" class="lang-link {% if current_locale == lang.code %}active{% endif %}">
                        {{ lang.code | upcase }}
                    </a>
                {% else %}
                    <a href="/{{ lang.code }}" class="lang-link {% if current_locale == lang.code %}active{% endif %}">
                        {{ lang.code | upcase }}
                    </a>
                {% endif %}
            {% endfor %}
        </div>
    </div>
</header>
```

### `partials/footer.liquid` (Alt Bilgi)
```liquid
<footer class="footer">
    <div class="container footer-content">
        <p>&copy; {{ 'now' | date: '%Y' }} {{ site.name }}. Tüm hakları saklıdır.</p>
        <p class="powered-by">Powered by <strong>e-RevizyonCMS</strong></p>
    </div>
</footer>
```

---

## 8. Liquid Şablon Dili ve Özel e-RevizyonCMS Etiketleri

### 8.1 Özel AST Etiketleri
| Etiket | Açıklama | Kullanım Örneği |
| :--- | :--- | :--- |
| `{% entries %}` | Veritabanından belirli tipteki yayınlanmış içerikleri çeker | `{% entries from="post" limit="5" as="posts" %}` |
| `{% menu %}` | Aktif dilin hiyerarşik menüsünü otomatik `<ul><li>` listesi olarak derler | `{% menu placement="main" class="nav-menu" %}` |
| `{% extends %}` | Bir üst layout şablonunu miras alır | `{% extends 'layouts/main' %}` |
| `{% block %}` | Layout içindeki içerik alanını doldurur | `{% block content %}...{% endblock %}` |
| `{% include %}` | Alt şablonu çağırır | `{% include 'partials/header' %}` |

### 8.2 Özel Filtreler
| Filtre | Açıklama | Örnek | Çıktı |
| :--- | :--- | :--- | :--- |
| `obfuscate_email` | E-postayı spam botlarına karşı JS Hex/ASCII'ye çevirir | `{{ 'info@site.com' \| obfuscate_email }}` | `<script>...</script>` |
| `date` | Tarihi biçimlendirir | `{{ 'now' \| date: '%d.%m.%Y' }}` | `28.11.2026` |
| `truncate` | Metni belirli karakterde keser | `{{ page.summary \| truncate: 100 }}` | `Metin...` |
| `default` | Değer boşsa varsayılanı basar | `{{ page.image \| default: '/img/def.jpg' }}` | `/img/def.jpg` |

### 8.3 Kırık Link Koruması (`entity://`)
İçeriklerde başka bir sayfaya link verirken doğrudan slug yazmak yerine `entity://entry/{id}` formatı kullanılır:
```html
<a href="entity://entry/2">Hakkımızda Sayfamızı İnceleyin</a>
```
e-RevizyonCMS şablonu derlerken bu bağlantıyı aktif dile göre otomatik olarak `/tr/hakkimizda` veya `/en/about-us` adresine dönüştürür.

---

## 9. Temayı Paketleme (.ZIP) ve Admin Panelinden Yükleme

Geliştirdiğiniz temayı e-RevizyonCMS'e yüklemek için şu basit 3 adımı izleyin:

### Adım 1: Dosya ve Dizin Kontrolü
Tema klasörünüzün kökünde `theme.json` dosyasının bulunduğundan ve içerisinde `.php` dosyası kalmadığından emin olun.

### Adım 2: Zip Arşivini Oluşturma
Klasörün içine girip dosyaları doğrudan zip arşivine ekleyin (veya tema klasörünü sağ tıklayıp sıkıştırın):
```bash
# Windows PowerShell ile zip oluşturma örneği:
Compress-Archive -Path "themes/benim-temam/*" -DestinationPath "benim-temam.zip"
```

### Adım 3: Admin Panelinden Yükleme ve Aktifleştirme
1. **e-RevizyonCMS Yönetim Paneli**'ne giriş yapın: `http://localhost:8000/admin`
2. Sol menüden **🎨 Temalar (Liquid)** (`/admin/themes`) sayfasına gidin.
3. **"Yeni Tema Yükle (.ZIP)"** formunda hazırladığınız `.zip` dosyasını seçin.
4. **"Yükle ve Kur"** butonuna tıklayın.
5. Sistem otomatik güvenlik taraması yapacak, arşivdeki dosyaları doğrulayacak ve temayı kuracaktır.
6. Listede temanızın yanındaki **"Aktif Et"** butonuna basarak yeni temanızı hemen canlıya alabilirsiniz!

---

## 10. Hata Giderme ve En İyi Uygulamalar (Best Practices)

1. **"SecurityException: Arşivde izin verilmeyen dosya tespit edildi" Hatası:**
   - Zip içerisinde unutulmuş `.php`, gizli `.DS_Store` veya `.git` klasörleri olabilir. Temanızı ziplemeden önce temizleyin.
2. **Stillerin Yüklenmemesi:**
   - CSS dosyanızın `assets/css/` altında olduğundan ve `theme.json` slug'ı ile klasör adınızın eşleştiğinden emin olun.
3. **SEO ve AIO Etiketlerinin Görünmemesi:**
   - `layouts/main.liquid` şablonunuzun `<head>` etiketleri arasına mutlaka `{{ seo_head_tags }}` etiketini ekleyin.
4. **Çok Dilli Test:**
   - Hem `/tr` hem `/en` bağlantılarını test ederek dil değiştiricinizin çalıştığını doğrulayın.
