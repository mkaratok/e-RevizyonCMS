# e-RevizyonCMS - Dinamik Modül Geliştirme Rehberi (.ZIP Yaşam Döngüsü & PSR-4)

Bu rehber, **e-RevizyonCMS** için bağımsız, tak-çalıştır PHP paketleri (modüller) geliştirme adımlarını, yaşam döngüsünü ve mimari prensiplerini açıklamaktadır.

---

## 1. DİNAMİK MODÜL SİSTEMİ NEDİR?

Modüller; CMS çekirdeğine yeni veritabanı tabloları, REST API uç noktaları, web rotaları, yönetim paneli menüleri ve Liquid şablon etiketleri ekleyen bağımsız PHP paketleridir.

### Temel Özellikler:
- **İzole Yapı:** Her modül `modules/{ModuleName}/` altında tamamen bağımsız olarak yaşar.
- **Dinamik PSR-4 Kaydı:** Composer'a bağımlı kalmadan (`composer dump-autoload` komutuna ihtiyaç duymadan) anında devreye giren özel autoloader.
- **Otomatik Migrasyon:** Modül panelden aktif edildiğinde kendi veritabanı tablolarını otomatik olarak oluşturur (`php artisan migrate --path=...`).
- **Web & API Rotaları:** Modüle ait `api.php` ve `web.php` rotaları otomatik olarak sisteme dahil edilir.

---

## 2. MODÜL DİZİN YAPISI

Bir modülün kök dizini aşağıdaki standart mimariye sahip olmalıdır:

```
modules/
└── {ModuleName}/
    ├── module.json                      # Modül tanımlayıcı meta verisi (Zorunlu)
    ├── src/                             # Modül PHP kaynak kodları (Modules\{ModuleName}\...)
    │   ├── Providers/
    │   │   └── {ModuleName}ServiceProvider.php   # Modül Servis Sağlayıcısı (Zorunlu)
    │   ├── Http/
    │   │   ├── Controllers/             # Modüle ait controller sınıfları
    │   │   └── Middleware/              # Modüle ait özel ara yazılımlar
    │   └── Models/                      # Eloquent veritabanı modelleri
    ├── database/
    │   └── migrations/                  # Modüle ait bağımsız migration dosyaları
    └── routes/
        ├── api.php                      # Modülün REST API rotaları
        └── web.php                      # Modülün Web rotaları
```

---

## 3. `module.json` SPESİFİKASYONU

Modülün kök dizininde yer alan `module.json`, sistemin modülü tanıması ve bağımlılıkları denetlemesi için gereklidir:

```json
{
    "name": "Newsletter",
    "slug": "newsletter",
    "version": "1.0.0",
    "description": "E-bülten abone yönetimi, REST API kayıtları ve form desteği.",
    "author": "CMS Modular Engineering",
    "cms_version": "^1.0.0",
    "dependencies": [],
    "providers": [
        "Modules\\Newsletter\\Providers\\NewsletterServiceProvider"
    ]
}
```

**Alanlar:**
- `name`: Modülün StudlyCase adı (Örn: `Newsletter`, `Ecommerce`, `CustomerSupport`).
- `slug`: URL ve veritabanı referansı için benzersiz slug (Örn: `newsletter`).
- `version`: Semantik sürümleme (`1.0.0`).
- `description`: Modül işlevini açıklayan kısa metin.
- `providers`: Modül aktifleştirildiğinde Laravel konteynerine yüklenecek ServiceProvider listesi.

---

## 4. DİNAMİK PSR-4 AUTOLOADING MEKANİZMASI

CMS, modüllerin yüklenmesi ve çalışması sırasında terminale girip `composer dump-autoload` çalıştırma zorunluluğunu ortadan kaldırmak için dinamik bir çalışma zamanı (runtime) autoloader içerir:

```php
spl_autoload_register(function ($class) {
    $prefix = 'Modules\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $parts = explode('\\', $relative, 2);
        $moduleName = $parts[0];
        $subPath = isset($parts[1]) ? str_replace('\\', '/', $parts[1]) : '';

        // 1. Standart Modül Kaynak Yolu: modules/{ModuleName}/src/{SubPath}.php
        $srcPath = base_path("modules/{$moduleName}/src/{$subPath}.php");
        if (file_exists($srcPath)) {
            require_once $srcPath;
            return;
        }

        // 2. Doğrudan Modül Yolu: modules/{RelativePath}.php
        $directPath = base_path('modules/' . str_replace('\\', '/', $relative) . '.php');
        if (file_exists($directPath)) {
            require_once $directPath;
            return;
        }
    }
});
```

Bu sayede:
`Modules\Newsletter\Http\Controllers\NewsletterController` çağrıldığında sistem dosyayı doğrudan `modules/Newsletter/src/Http/Controllers/NewsletterController.php` yolundan bulur ve yükler.

---

## 5. SERVICE PROVIDER GELİŞTİRME

Her modül en az bir ServiceProvider sınıfına sahip olmalıdır. Bu sınıf `src/Providers/{ModuleName}ServiceProvider.php` içinde yer alır ve standart `Illuminate\Support\ServiceProvider` sınıfından türer:

```php
<?php

namespace Modules\Newsletter\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class NewsletterServiceProvider extends ServiceProvider
{
    /**
     * Servis konteyneri kayıtları (Bindings).
     */
    public function register(): void
    {
        // Gerekirse singleton veya interface binding'leri burada tanımlanır.
    }

    /**
     * Modül bileşenlerinin sisteme dahil edilmesi (Boot).
     */
    public function boot(): void
    {
        // 1. Modülün bağımsız veritabanı migrasyonlarını yükle
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // 2. Modül rotalarını sisteme kaydet
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        // REST API Rotaları (/api/...)
        $apiRoutes = __DIR__ . '/../../routes/api.php';
        if (file_exists($apiRoutes)) {
            Route::prefix('api')
                ->middleware('api')
                ->group($apiRoutes);
        }

        // Web Rotaları
        $webRoutes = __DIR__ . '/../../routes/web.php';
        if (file_exists($webRoutes)) {
            Route::middleware('web')
                ->group($webRoutes);
        }
    }
}
```

---

## 6. VERİTABANI MİGRASYONLARI

Modüle ait tüm tablo oluşturma veya güncelleme işlemleri `modules/{ModuleName}/database/migrations/` dizini altında standart Laravel migration dosyaları olarak saklanır:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 10)->default('tr');
            $table->enum('status', ['subscribed', 'unsubscribed'])->default('subscribed');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
    }
};
```

---

## 7. MODÜL YAŞAM DÖNGÜSÜ (.ZIP LIFECYCLE)

```
[1. .ZIP Yükleme] ──> [2. Doğrulama & Metadata] ──> [3. modules/{Name} Konumlandırma]
                                                               │
                                                               ▼
[5. Migration & Boot] <── [4. Panelden Aktifleştirme (Enable)]
```

### 1. Yükleme (Upload):
- Modül `.zip` dosyası yönetici paneli üzerinden yüklenir.
- Arşiv `storage/app/temp/modules/{uuid}` geçici dizinine açılır.

### 2. Doğrulama:
- `module.json` varlığı ve zorunlu alanlar (`name`, `version`) kontrol edilir.
- CMS sürüm uyumluluğu ve bağımlılıklar denetlenir.

### 3. Konumlandırma:
- Modül dosyaları `modules/{ModuleName}/` hedef dizinine taşınır.
- `cms_modules` veritabanı tablosuna **pasif (is_active = false)** olarak kaydedilir.

### 4. Etkinleştirme (Enable):
- Yönetici modülü aktif ettiğinde `ModuleManager::enableModule($slug)` çalışır.
- Modüle ait migrasyonlar otomatik tetiklenir:
  `Artisan::call('migrate', ['--path' => 'modules/{ModuleName}/database/migrations'])`
- Modülün ServiceProvider sınıfı boot edilir.
- `cms_modules` tablosundaki `is_active` değeri `true` yapılır.

### 5. Devre Dışı Bırakma (Disable):
- `is_active` değeri `false` yapılır. Sonraki HTTP isteklerinde modülün ServiceProvider'ı yüklenmez, rotaları devre dışı kalır.

---

## 8. TAM ÇALIŞAN ÖRNEK: `NEWSLETTER` MODÜLÜ

Projede hazır bulunan örnek `modules/Newsletter/` modülünün sunduğu kabiliyetler:

1. **Model:** `Modules\Newsletter\Models\NewsletterSubscriber`
2. **API Endpoint:** `POST /api/v1/newsletter/subscribe`
   - İstek: `{"email": "user@example.com", "locale": "tr"}`
   - Yanıt: `{"success": true, "subscriber": {"id": 1, "email": "user@example.com"}}`
3. **Abone Listeleme API:** `GET /api/v1/newsletter/subscribers` (Sayfalanmış JSON yanıtı)
4. **Web Form Rotası:** `POST /newsletter/subscribe`

Yeni bir modül geliştirmek istediğinizde `Newsletter` modülünü şablon olarak kopyalayabilir ve kendi iş mantığınızı ekleyebilirsiniz.
