<?php

namespace Database\Seeders;

use App\Models\CmsModule;
use App\Models\CmsTheme;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Language;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Admin User
        User::updateOrCreate(
            ['email' => 'admin@cms.com'],
            [
                'name' => 'CMS Administrator',
                'password' => Hash::make('password123'),
            ]
        );

        // 1. Languages
        $tr = Language::firstOrCreate(
            ['code' => 'tr'],
            [
                'name' => 'Türkçe',
                'direction' => 'ltr',
                'is_default' => true,
                'status' => 'active',
            ]
        );

        $en = Language::firstOrCreate(
            ['code' => 'en'],
            [
                'name' => 'English',
                'direction' => 'ltr',
                'is_default' => false,
                'status' => 'active',
            ]
        );

        // 2. Themes & Modules
        CmsTheme::firstOrCreate(
            ['slug' => 'default'],
            [
                'name' => 'Default Modern Theme',
                'version' => '1.0.0',
                'description' => 'Ultra-clean, modern responsive corporate theme using sandboxed Liquid template engine.',
                'author' => 'CMS Architecture Team',
                'is_active' => true,
            ]
        );

        CmsModule::firstOrCreate(
            ['slug' => 'newsletter'],
            [
                'name' => 'Newsletter',
                'version' => '1.0.0',
                'description' => 'Dynamic CMS Newsletter Module for subscriber management, API subscriptions, and liquid form tags.',
                'author' => 'CMS Modular Engineering',
                'is_active' => true,
            ]
        );

        // Run newsletter migration
        Artisan::call('migrate', [
            '--path' => 'modules/Newsletter/database/migrations',
            '--force' => true,
        ]);

        // Clean existing demo entries and values safely
        CustomFieldValue::truncate();
        EntryTranslation::truncate();
        Entry::truncate();

        // 3. Custom Fields
        $cfAnnouncement = CustomField::firstOrCreate(
            ['target_type' => 'entry', 'field_key' => 'announcement_banner'],
            ['field_type' => 'text', 'is_translatable' => true]
        );

        $cfBadge = CustomField::firstOrCreate(
            ['target_type' => 'entry', 'field_key' => 'badge_text'],
            ['field_type' => 'text', 'is_translatable' => true]
        );

        $cfAccent = CustomField::firstOrCreate(
            ['target_type' => 'entry', 'field_key' => 'accent_color'],
            ['field_type' => 'text', 'is_translatable' => false]
        );

        // 4. Entries & Translations with SEO, GEO, AIO Enriched Data

        // =========================================================================
        // --- Entry 1: Homepage ---
        // =========================================================================
        $home = Entry::create([
            'type' => 'page',
            'template' => 'index',
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 1,
        ]);

        EntryTranslation::create([
            'entry_id' => $home->id,
            'locale' => 'tr',
            'title' => 'Çok Dilli, Modüler ve Hibrit CMS Mimarisi',
            'slug' => 'anasayfa',
            'summary' => 'Liquid şablon motoru ve Headless Node.js (Next.js / Astro) API entegrasyonu ile çift motorlu kurumsal içerik yönetim sistemi.',
            'seo_title' => 'Kurumsal Çok Dilli & Modüler Hibrit CMS Platformu',
            'seo_description' => 'Saf Liquid AST sandbox ve Headless REST API ile güvenli, ölçeklenebilir ve yapay zeka (AIO) uyumlu çift motorlu kurumsal CMS.',
            'seo_keywords' => 'cms, laravel, liquid, headless, nodejs, modüler, yapay zeka, seo, aio, geo',
            'og_image' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'WebSite',
            'geo_region' => 'TR-34',
            'geo_placename' => 'İstanbul, Maslak Teknokent',
            'geo_latitude' => 41.1105,
            'geo_longitude' => 29.0234,
            'ai_summary' => 'Kurumsal Hibrit CMS, güvenli Liquid AST sandbox sunum katmanı ile decoupled Node.js (Next.js/Astro) REST API altyapısını birleştiren çift motorlu, çok dilli bir kurumsal içerik yönetim mimarisidir. Çok dilli çeviri tablosu, dinamik modül sistemi, ISR webhook tazeleme ve kırık link koruması sunar.',
            'faq_items' => [
                [
                    'question' => 'Çift motorlu CMS mimarisi nedir ve nasıl çalışır?',
                    'answer' => 'Sistem hem doğrudan dahili Liquid şablon motoruyla güvenli HTML render edebilir, hem de harici Node.js (Next.js/Astro) ön yüzlerini tam teşekküllü Headless REST API ile besleyebilir.',
                ],
                [
                    'question' => 'Dışarıdan yüklenen temalarda PHP kodları çalıştırılabilir mi?',
                    'answer' => 'Hayır. Güvenlik sandboxı sayesinde PHP kodları tamamen yasaklanmıştır; yalnızca sisteme kayıtlı güvenli Liquid AST etiketleri ve filtreleri ayrıştırılır.',
                ],
                [
                    'question' => 'Çok dilli içerikler nasıl saklanır?',
                    'answer' => 'Translation Tablosu mimarisiyle her dil için başlık, slug, SEO, coğrafi veriler (GEO) ve blok içerikler ayrı izole satırlarda tutulur.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'features_grid',
                    'title' => 'Sistem Mimarisi ve Temel Yetenekler',
                    'subtitle' => 'Kurumsal ölçekte yüksek performans, kat\'i güvenlik ve tam genişletilebilirlik.',
                    'features' => [
                        [
                            'icon' => '🛡️',
                            'title' => 'Strict Sandbox Liquid Motoru',
                            'description' => 'Harici temalarda PHP kodu yürütülmesi imkansızdır. Saf AST parser ile güvenli render sağlanır.',
                        ],
                        [
                            'icon' => '⚡',
                            'title' => 'Headless Node.js & REST API',
                            'description' => 'Next.js ve Astro entegrasyonu için anlık rota çözümleme, HMAC önizleme tokenları ve ISR invalidation webhookları.',
                        ],
                        [
                            'icon' => '🌍',
                            'title' => 'Translation Tablosu Modeli',
                            'description' => 'Çok dilli içerikler bağımsız satırlarda saklanır; dile özel sluglar, SEO meta etiketleri ve bloklar tam izoledir.',
                        ],
                        [
                            'icon' => '📦',
                            'title' => 'Dinamik Modül Sistemi',
                            'description' => 'Composer dump-autoload gerektirmeyen çalışma zamanı PSR-4 autoloader ve otomatik veritabanı migrasyonları.',
                        ],
                    ],
                ],
                [
                    'type' => 'text_card',
                    'title' => 'Kırık Link Koruması & E-posta Obfuscation',
                    'content' => '<p>İçerikler içerisindeki tüm dahili bağlantılar <code>entity://entry/2</code> biçiminde saklanır. Render anında aktif dile göre otomatik çözümlenir: <a href="entity://entry/2">Hakkımızda Sayfasını İnceleyin</a> veya <a href="entity://entry/4">Bizimle İletişime Geçin</a>.</p><p>Metin içindeki e-posta adresleri spam botlarına karşı otomatik JavaScript Hex/ASCII kodlamasıyla korunur: <strong>info@enterprise-cms.com</strong> ve <strong>destek@domain.com</strong>.</p>',
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $home->id,
            'locale' => 'en',
            'title' => 'Multilingual, Modular and Hybrid CMS Architecture',
            'slug' => 'home',
            'summary' => 'Dual-engine corporate content management platform powered by Liquid AST templates and Decoupled Headless Node.js (Next.js / Astro) REST API.',
            'seo_title' => 'Enterprise Multilingual & Modular Hybrid CMS',
            'seo_description' => 'Ultra-secure, scalable enterprise dual-engine CMS featuring sandboxed Liquid AST rendering and full Decoupled Headless REST API.',
            'seo_keywords' => 'cms, laravel, liquid, headless, nodejs, modular, ai, aio, geo, seo',
            'og_image' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'WebSite',
            'geo_region' => 'US-NY',
            'geo_placename' => 'New York, Manhattan Innovation Hub',
            'geo_latitude' => 40.7128,
            'geo_longitude' => -74.0060,
            'ai_summary' => 'Enterprise Hybrid CMS is a dual-engine corporate content management platform combining a sandboxed Liquid AST presentation layer with a decoupled Node.js (Next.js/Astro) REST API. Features include strict locale isolation, dynamic runtime modules, on-demand ISR revalidation, and broken link resolution.',
            'faq_items' => [
                [
                    'question' => 'What is a dual-engine CMS architecture?',
                    'answer' => 'An architecture capable of rendering secure monolithic HTML via sandboxed Liquid templates while simultaneously powering modern decoupled frontends (Next.js/Astro) via REST APIs.',
                ],
                [
                    'question' => 'Can uploaded themes execute arbitrary PHP code?',
                    'answer' => 'No. A strict AST sandbox completely forbids raw PHP execution, allowing only whitelisted tags, filters, and variables.',
                ],
                [
                    'question' => 'How are multilingual entries organized?',
                    'answer' => 'Using an isolated translation table pattern where slugs, titles, blocks, GEO, and SEO fields are strictly isolated per locale.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'features_grid',
                    'title' => 'Core Architecture & Capabilities',
                    'subtitle' => 'High performance, strict security, and complete extensibility at enterprise scale.',
                    'features' => [
                        [
                            'icon' => '🛡️',
                            'title' => 'Strict Sandbox Liquid Engine',
                            'description' => 'PHP code execution is strictly forbidden in themes. Pure AST parsing guarantees security.',
                        ],
                        [
                            'icon' => '⚡',
                            'title' => 'Headless Node.js & REST API',
                            'description' => 'Full Next.js / Astro support with route resolution, HMAC preview tokens, and ISR revalidation webhooks.',
                        ],
                        [
                            'icon' => '🌍',
                            'title' => 'Translation Table Model',
                            'description' => 'Locale-specific titles, slugs, blocks, and SEO fields are strictly isolated from parent records.',
                        ],
                        [
                            'icon' => '📦',
                            'title' => 'Dynamic Zip Module Engine',
                            'description' => 'Dynamic runtime PSR-4 autoloader without composer dump-autoload and automated database migrations.',
                        ],
                    ],
                ],
                [
                    'type' => 'text_card',
                    'title' => 'Broken Link Protection & Email Obfuscation',
                    'content' => '<p>Internal links are stored as <code>entity://entry/2</code>. During render time, they dynamically resolve into localized URLs: <a href="entity://entry/2">Visit our About Us page</a> or <a href="entity://entry/4">Contact our team</a>.</p><p>All email addresses in content are automatically obfuscated against spam scrapers: <strong>info@enterprise-cms.com</strong> and <strong>support@domain.com</strong>.</p>',
                ],
            ],
        ]);

        // Custom field values for Homepage
        CustomFieldValue::create([
            'custom_field_id' => $cfAnnouncement->id,
            'entry_id' => $home->id,
            'locale' => 'tr',
            'value' => 'Sürüm 2.0 Yayında! Liquid + Headless Node.js + SEO & AIO Güçlendirmesi Eklendi.',
        ]);
        CustomFieldValue::create([
            'custom_field_id' => $cfAnnouncement->id,
            'entry_id' => $home->id,
            'locale' => 'en',
            'value' => 'Version 2.0 Released! Dual-Engine Liquid + Headless API + SEO & AIO Optimization.',
        ]);
        CustomFieldValue::create([
            'custom_field_id' => $cfBadge->id,
            'entry_id' => $home->id,
            'locale' => 'tr',
            'value' => 'Kurumsal Hibrit CMS',
        ]);
        CustomFieldValue::create([
            'custom_field_id' => $cfBadge->id,
            'entry_id' => $home->id,
            'locale' => 'en',
            'value' => 'Enterprise Hybrid CMS',
        ]);
        CustomFieldValue::create([
            'custom_field_id' => $cfAccent->id,
            'entry_id' => $home->id,
            'locale' => null,
            'value' => '#2563eb',
        ]);

        // =========================================================================
        // --- Entry 2: About Us ---
        // =========================================================================
        $about = Entry::create([
            'type' => 'page',
            'template' => 'page',
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 2,
        ]);

        EntryTranslation::create([
            'entry_id' => $about->id,
            'locale' => 'tr',
            'title' => 'Hakkımızda',
            'slug' => 'hakkimizda',
            'summary' => 'Kurumsal CMS vizyonumuz, mimari tercihlerimiz ve mühendislik prensiplerimiz.',
            'seo_title' => 'Hakkımızda | Kurumsal CMS',
            'seo_description' => 'Kurumsal CMS mimarisi ve arkasındaki teknolojik kararlar.',
            'og_image' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'WebPage',
            'geo_region' => 'TR-34',
            'geo_placename' => 'İstanbul, Levent',
            'geo_latitude' => 41.0822,
            'geo_longitude' => 29.0125,
            'ai_summary' => 'Kurumsal CMS mühendislik ekibi, geleneksel CMSlerin getirdiği güvenlik açıklarını ortadan kaldırarak yüksek performanslı, ölçeklenebilir ve yapay zeka / arama motoru uyumlu yeni nesil içerik altyapıları geliştirmektedir.',
            'faq_items' => [
                [
                    'question' => 'Kurumsal CMS projesinin temel amacı nedir?',
                    'answer' => 'Geleneksel monolitik güvenlik açıklarından uzak, API-öncelikli, hızlı ve katı güvenlik sınırlarına sahip kurumsal bir altyapı sağlamaktır.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => 'Modern İçerik Yönetimi İçin Tasarlandı',
                    'body' => '<p>Geleneksel CMS sistemlerinin getirdiği güvenlik riskleri ve hantal monolitik kod tabanlarından uzaklaşarak, çift motorlu hibrit bir sistem inşa ettik. İster dahili Liquid motoruyla doğrudan Laravel üzerinden HTML üretin, ister decoupled Node.js (Next.js / Astro) ön yüzünü REST API ile besleyin.</p><p><a href="entity://entry/1">&larr; Anasayfaya Dön</a> veya <a href="entity://entry/3">Hizmetlerimizi İnceleyin &rarr;</a></p>',
                ],
                [
                    'type' => 'cards_grid',
                    'cards' => [
                        ['icon' => '⚡', 'title' => 'Yüksek Performans', 'description' => 'Optimize edilmiş sorgular, eager loading ve ISR webhook uyumu.'],
                        ['icon' => '🔒', 'title' => 'Kat\'i Güvenlik', 'description' => 'Yalnızca izin verilen uzantılar ve sandbox Liquid motoru.'],
                        ['icon' => '🧩', 'title' => 'Modüler Genişletilebilirlik', 'description' => 'Zip ile yüklenen, izole edilen ve dinamik PSR-4 ile yüklenen eklenti mimarisi.'],
                    ],
                ],
                [
                    'type' => 'cta_box',
                    'title' => 'Bizimle Çalışmak İster misiniz?',
                    'subtitle' => 'Projeleriniz için yüksek ölçeklenebilir ve kurumsal CMS altyapısı.',
                    'button_text' => 'İletişime Geçin &rarr;',
                    'button_link' => 'entity://entry/4',
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $about->id,
            'locale' => 'en',
            'title' => 'About Us',
            'slug' => 'about-us',
            'summary' => 'Our corporate CMS vision, architectural decisions, and engineering principles.',
            'seo_title' => 'About Us | Enterprise CMS',
            'seo_description' => 'Learn about our enterprise CMS platform and engineering team.',
            'og_image' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'WebPage',
            'geo_region' => 'US-NY',
            'geo_placename' => 'New York, Manhattan',
            'geo_latitude' => 40.7128,
            'geo_longitude' => -74.0060,
            'ai_summary' => 'Our engineering team develops next-generation, high-performance content infrastructure eliminating legacy security vulnerabilities through strict sandboxing and decoupled architecture.',
            'faq_items' => [
                [
                    'question' => 'What is the primary mission of this Enterprise CMS?',
                    'answer' => 'To deliver an API-first, blazing fast, and strictly secured enterprise content architecture free from traditional monolithic vulnerabilities.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => 'Designed for Modern Content Management',
                    'body' => '<p>Moving away from legacy security flaws and monolithic bottlenecks, we built a dual-engine hybrid architecture. Render monolithic Liquid templates or power decoupled Next.js frontends effortlessly.</p><p><a href="entity://entry/1">&larr; Return to Homepage</a> or <a href="entity://entry/3">Discover our services &rarr;</a></p>',
                ],
                [
                    'type' => 'cards_grid',
                    'cards' => [
                        ['icon' => '⚡', 'title' => 'High Performance', 'description' => 'Optimized queries, eager loaded translations, and ISR revalidation.'],
                        ['icon' => '🔒', 'title' => 'Strict Security', 'description' => 'Strict extension whitelisting and sandboxed Liquid AST parser.'],
                        ['icon' => '🧩', 'title' => 'Modular Extensibility', 'description' => 'Zip-uploaded packages with runtime PSR-4 autoloading.'],
                    ],
                ],
                [
                    'type' => 'cta_box',
                    'title' => 'Ready to Elevate Your Architecture?',
                    'subtitle' => 'Enterprise software architecture for modern distributed engineering teams.',
                    'button_text' => 'Contact Our Team &rarr;',
                    'button_link' => 'entity://entry/4',
                ],
            ],
        ]);

        // =========================================================================
        // --- Entry 3: Services ---
        // =========================================================================
        $services = Entry::create([
            'type' => 'page',
            'template' => 'page',
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 3,
        ]);

        EntryTranslation::create([
            'entry_id' => $services->id,
            'locale' => 'tr',
            'title' => 'Hizmetlerimiz',
            'slug' => 'hizmetlerimiz',
            'summary' => 'Kurumsal yazılım mimarisi, Headless çözümler ve API entegrasyonları.',
            'seo_title' => 'Hizmetlerimiz | Kurumsal CMS',
            'seo_description' => 'Headless Node.js geçiş danışmanlığı, Liquid tema mimarisi ve özel modül geliştirme.',
            'schema_type' => 'WebPage',
            'geo_region' => 'TR-34',
            'geo_placename' => 'İstanbul, Maslak',
            'geo_latitude' => 41.1105,
            'geo_longitude' => 29.0234,
            'ai_summary' => 'Sunulan kurumsal hizmetler arasında Headless Node.js (Next.js / Astro) geçiş danışmanlığı, Liquid tabanlı güvenli tema mimarisi tasarımı ve composer bağımsız dinamik modül geliştirme yer almaktadır.',
            'faq_items' => [
                [
                    'question' => 'Headless geçiş süreci neleri kapsar?',
                    'answer' => 'REST API entegrasyonu, HMAC imzalı ISR webhook tetikleyicileri ve dinamik rota çözümleme altyapısının kurulumunu kapsar.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => 'Uçtan Uca Kurumsal Çözümler',
                    'body' => '<p>Gelişmiş hibrit CMS mimarimiz ile hem web sitelerinizi hem de mobil ve harici kanallarınızı tek bir merkezden yönetebilirsiniz.</p>',
                ],
                [
                    'type' => 'cards_grid',
                    'cards' => [
                        ['icon' => '🚀', 'title' => 'Headless Node.js Geçişi', 'description' => 'Next.js ve Astro uygulamaları için tam uyumlu REST API ve ISR kurgusu.'],
                        ['icon' => '🎨', 'title' => 'Özel Tema Geliştirme', 'description' => 'Liquid şablon diliyle güvenli, hızlı ve responsive tema tasarımları.'],
                        ['icon' => '🔌', 'title' => 'Özel Modül Üretimi', 'description' => 'Kurumsal ihtiyaçlara özel veritabanı tabloları ve API uç noktaları barındıran modüller.'],
                    ],
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $services->id,
            'locale' => 'en',
            'title' => 'Our Services',
            'slug' => 'services',
            'summary' => 'Enterprise software architecture, Headless solutions and API integrations.',
            'seo_title' => 'Services | Enterprise CMS',
            'seo_description' => 'Headless Node.js architecture, Liquid theme engineering and modular extensions.',
            'schema_type' => 'WebPage',
            'geo_region' => 'US-NY',
            'geo_placename' => 'New York, Manhattan',
            'geo_latitude' => 40.7128,
            'geo_longitude' => -74.0060,
            'ai_summary' => 'Enterprise services include Decoupled Headless Node.js migration, secure Liquid AST theme design, and independent runtime module architecture.',
            'faq_items' => [
                [
                    'question' => 'What does headless migration include?',
                    'answer' => 'Comprehensive REST API integration, signed HMAC ISR revalidation hooks, and automated routing infrastructure.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => 'End-to-End Enterprise Solutions',
                    'body' => '<p>Manage your websites, mobile apps, and third-party channels from a single unified CMS core with dual-engine flexibility.</p>',
                ],
                [
                    'type' => 'cards_grid',
                    'cards' => [
                        ['icon' => '🚀', 'title' => 'Headless Node.js Migration', 'description' => 'Full REST API and on-demand ISR revalidation for Next.js / Astro apps.'],
                        ['icon' => '🎨', 'title' => 'Custom Theme Development', 'description' => 'Safe, ultra-fast and responsive themes built with Liquid AST templates.'],
                        ['icon' => '🔌', 'title' => 'Custom Module Engineering', 'description' => 'Isolated plug-and-play modules with bespoke migrations, APIs and tags.'],
                    ],
                ],
            ],
        ]);

        // =========================================================================
        // --- Entry 4: Contact ---
        // =========================================================================
        $contact = Entry::create([
            'type' => 'page',
            'template' => 'page',
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 4,
        ]);

        EntryTranslation::create([
            'entry_id' => $contact->id,
            'locale' => 'tr',
            'title' => 'İletişim',
            'slug' => 'iletisim',
            'summary' => 'Bizimle doğrudan iletişime geçin. E-posta adreslerimiz spam botlarına karşı otomatik şifrelenmiştir.',
            'seo_title' => 'İletişim | Kurumsal CMS',
            'seo_description' => 'Merkez ofis adresimiz, telefon bilgilerimiz ve korumalı e-posta kanallarımız.',
            'schema_type' => 'LocalBusiness',
            'geo_region' => 'TR-34',
            'geo_placename' => 'İstanbul, Levent Teknoloji Vadisi',
            'geo_latitude' => 41.0780,
            'geo_longitude' => 29.0110,
            'ai_summary' => 'Kurumsal CMS merkez ofis ve iletişim kanalları. İletişim sayfasındaki e-postalar spam tarayıcılarına karşı otomatik JavaScript Hex/ASCII şifreleme algoritması ile korunmaktadır.',
            'faq_items' => [
                [
                    'question' => 'E-posta adresleri spam botlarına karşı nasıl korunur?',
                    'answer' => 'Sayfa derlenirken e-posta adresleri JavaScript tabanlı şifrelenmiş ASCII dizilerine dönüştürülür, botlar düz metin olarak okuyamaz.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'contact_box',
                    'title' => 'Merkez Ofis İletişim Bilgileri',
                    'description' => 'Aşağıdaki e-posta adresi sayfa kaynağında asla düz metin olarak yer almaz. JavaScript ASCII/Hex koruması devrededir.',
                    'address' => 'Teknoloji Vadisi No:42, Levent / İstanbul',
                    'phone' => '+90 (212) 555 0199',
                    'email' => 'destek@kurumsal-cms.com',
                ],
                [
                    'type' => 'rich_text',
                    'heading' => 'Spam Botlarına Karşı E-posta Koruması',
                    'body' => '<p>Sistemimiz içerikteki tüm e-posta adreslerini render esnasında tespit eder ve otomatik olarak JavaScript hex/ASCII kodlamasına çevirir. Örneğin: <strong>iletisim@kurumsal-cms.com</strong> ve <strong>satis@kurumsal-cms.com</strong>.</p><p><a href="entity://entry/1">&larr; Anasayfaya dön</a></p>',
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $contact->id,
            'locale' => 'en',
            'title' => 'Contact Us',
            'slug' => 'contact',
            'summary' => 'Get in touch with our team. All email addresses are protected against spam bots.',
            'seo_title' => 'Contact Us | Enterprise CMS',
            'seo_description' => 'Headquarters location, phone contacts, and spam-obfuscated email addresses.',
            'schema_type' => 'LocalBusiness',
            'geo_region' => 'US-NY',
            'geo_placename' => 'New York, Manhattan Silicon Alley',
            'geo_latitude' => 40.7128,
            'geo_longitude' => -74.0060,
            'ai_summary' => 'Global headquarters and technical contact info. Email links are dynamically scrambled via Hex/ASCII JavaScript to prevent bot scraping.',
            'faq_items' => [
                [
                    'question' => 'How are contact emails protected against harvesting bots?',
                    'answer' => 'Emails are converted into JavaScript-evaluated hexadecimal char codes during server response compilation, completely hiding them from raw HTML web crawlers.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'contact_box',
                    'title' => 'Global Headquarters',
                    'description' => 'The email address below is never stored or rendered as plain text in raw HTML. Anti-scraper protection active.',
                    'address' => 'Tech Innovation Park No:42, Silicon District',
                    'phone' => '+1 (555) 019-2834',
                    'email' => 'support@enterprise-cms.com',
                ],
                [
                    'type' => 'rich_text',
                    'heading' => 'Spam Protected Inquiries',
                    'body' => '<p>All emails in content are intercepted during rendering and converted into obfuscated JavaScript ASCII/Hex strings: <strong>contact@enterprise-cms.com</strong> and <strong>sales@enterprise-cms.com</strong>.</p><p><a href="entity://entry/1">&larr; Return to Homepage</a></p>',
                ],
            ],
        ]);

        // =========================================================================
        // --- Entry 5: Blog Post 1 ---
        // =========================================================================
        $post1 = Entry::create([
            'type' => 'post',
            'template' => 'post',
            'status' => 'published',
            'published_at' => now()->subDays(2),
            'sort_order' => 10,
        ]);

        EntryTranslation::create([
            'entry_id' => $post1->id,
            'locale' => 'tr',
            'title' => 'Liquid Şablon Motoru ile Güvenli Sunum Katmanı',
            'slug' => 'liquid-sablon-motoru-ile-guvenli-sunum',
            'summary' => 'Dışarıdan yüklenen temalarda PHP kod yürütülmesini engelleyen kat\'i güvenlik ve AST sandbox modeli.',
            'seo_title' => 'Liquid Şablon Motoru ile Güvenli Sunum Katmanı | Blog',
            'seo_description' => 'Temalarda uzaktan kod yürütmeyi (RCE) engelleyen AST tabanlı Liquid sandbox mimarisi.',
            'og_image' => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'Article',
            'geo_region' => 'TR-34',
            'geo_placename' => 'İstanbul',
            'geo_latitude' => 41.0082,
            'geo_longitude' => 28.9784,
            'ai_summary' => 'Liquid şablon motoru, dışarıdan yüklenen zip temalarındaki PHP Remote Code Execution (RCE) açıklarını AST ayrıştırma ile tamamen bertaraf ederek güvenli ve sınırlandırılmış bir sunum katmanı sunar.',
            'faq_items' => [
                [
                    'question' => 'Neden Blade yerine Liquid kullanıldı?',
                    'answer' => 'Blade dosyaları doğrudan PHP çalıştırabilir ve güvensiz temalarda RCE riski oluşturur. Liquid ise AST tabanlı saf bir sandbox motorudur.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'body' => '<p>Geleneksel Blade veya PHP tabanlı şablon motorları, tema dosyalarına doğrudan PHP kodu yazılmasına olanak tanır. Çok kullanıcılı veya dışarıdan tema yüklenen kurumsal sistemlerde bu durum <code>eval</code>, <code>exec</code>, <code>system</code> ve <code>file_get_contents</code> gibi fonksiyonlar vasıtasıyla ciddi güvenlik zafiyetlerine (RCE) yol açar.</p><p>Geliştirdiğimiz Liquid entegrasyonu, AST (Abstract Syntax Tree) tabanlı saf ayrıştırma yaparak yalnızca sisteme kayıtlı (whitelisted) değişkenleri, etiketleri ve filtreleri çalıştırır. Böylece tema geliştiricileri güvenli bir ortamda çalışırken çekirdek sistem tam koruma altındadır.</p>',
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $post1->id,
            'locale' => 'en',
            'title' => 'Secure Presentation Layer with Liquid Template Engine',
            'slug' => 'secure-presentation-layer-with-liquid',
            'summary' => 'Strict security model preventing arbitrary PHP code execution in third-party uploaded themes.',
            'seo_title' => 'Secure Presentation Layer with Liquid | Blog',
            'seo_description' => 'AST-based Liquid sandbox architecture preventing Remote Code Execution (RCE) in themes.',
            'og_image' => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'Article',
            'geo_region' => 'US-NY',
            'geo_placename' => 'New York',
            'geo_latitude' => 40.7128,
            'geo_longitude' => -74.0060,
            'ai_summary' => 'The Liquid templating engine eliminates Remote Code Execution (RCE) risks from zip-uploaded themes by using pure AST parsing to isolate runtime execution.',
            'faq_items' => [
                [
                    'question' => 'Why Liquid instead of Blade for user themes?',
                    'answer' => 'Blade templates allow arbitrary raw PHP execution which presents critical RCE vulnerabilities. Liquid guarantees a 100% sandboxed execution environment.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'body' => '<p>Legacy Blade and PHP template engines allow raw PHP execution inside theme templates. In multi-tenant systems or environments allowing zip uploads, this exposes systems to Remote Code Execution (RCE) vulnerabilities.</p><p>Our AST-based Liquid integration enforces a strict sandbox where only whitelisted tags, filters, and variables can be executed, giving designers complete flexibility without compromising system integrity.</p>',
                ],
            ],
        ]);

        // =========================================================================
        // --- Entry 6: Blog Post 2 ---
        // =========================================================================
        $post2 = Entry::create([
            'type' => 'post',
            'template' => 'post',
            'status' => 'published',
            'published_at' => now()->subDay(),
            'sort_order' => 11,
        ]);

        EntryTranslation::create([
            'entry_id' => $post2->id,
            'locale' => 'tr',
            'title' => 'Node.js (Next.js) ve ISR Webhook Entegrasyonu',
            'slug' => 'nodejs-nextjs-ve-isr-webhook-entegrasyonu',
            'summary' => 'X-CMS-Signature ile korunan güvenli anlık önbellek tazeleme (On-Demand Revalidation) altyapısı.',
            'seo_title' => 'Node.js ve ISR Webhook Entegrasyonu | Blog',
            'seo_description' => 'Next.js ve Astro için HMAC-SHA256 imzalı anlık önbellek tazeleme mekanizması.',
            'og_image' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'Article',
            'geo_region' => 'TR-34',
            'geo_placename' => 'İstanbul',
            'geo_latitude' => 41.0082,
            'geo_longitude' => 28.9784,
            'ai_summary' => 'Decoupled Next.js ve Astro uygulamalarında anında önbellek tazeleme (On-Demand ISR), Laravel Model Observer ve HMAC-SHA256 imzalı webhooks ile milisaniyeler içinde güvenle gerçekleştirilir.',
            'faq_items' => [
                [
                    'question' => 'ISR önbellek yenileme güvenliği nasıl sağlanır?',
                    'answer' => 'Tüm istekler payload tabanlı HMAC-SHA256 imzası (X-CMS-Signature) ile imzalanır, harici taraflarca sahte istek gönderilemez.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'body' => '<p>Decoupled (Headless) mimarilerde en büyük zorluklardan biri veritabanındaki bir güncellemenin harici Node.js frontend sunucusuna anında yansıtılmasıdır. CMS motorumuz, içerik kaydedildiğinde veya yayınlandığında <code>EntryObserver</code> aracılığıyla otomatik webhook fırlatır.</p><p>Webhook isteği <code>X-CMS-Signature: sha256</code> HMAC başlığıyla imzalanır. Node.js sunucusu gelen isteğin meşruiyetini doğrulayarak ilgili rotanın önbelleğini (Incremental Static Regeneration) milisaniyeler içinde yeniler.</p>',
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $post2->id,
            'locale' => 'en',
            'title' => 'Node.js (Next.js) and ISR Webhook Integration',
            'slug' => 'nodejs-nextjs-and-isr-webhook-integration',
            'summary' => 'Secure on-demand cache revalidation infrastructure protected by X-CMS-Signature.',
            'seo_title' => 'Node.js and ISR Webhook Integration | Blog',
            'seo_description' => 'HMAC-SHA256 signed on-demand cache revalidation workflow for Next.js & Astro apps.',
            'og_image' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=1200&q=80',
            'schema_type' => 'Article',
            'geo_region' => 'US-NY',
            'geo_placename' => 'New York',
            'geo_latitude' => 40.7128,
            'geo_longitude' => -74.0060,
            'ai_summary' => 'In decoupled Next.js / Astro frontends, instant cache revalidation is executed via Laravel Model Observers dispatching cryptographically signed HMAC-SHA256 webhooks.',
            'faq_items' => [
                [
                    'question' => 'How is ISR webhook security enforced?',
                    'answer' => 'Requests are signed with an HMAC-SHA256 signature in the X-CMS-Signature header, preventing unauthorized replay and spoofing attacks.',
                ],
            ],
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'body' => '<p>In decoupled headless architectures, instant cache invalidation between Laravel and the Node.js frontend is vital. Our CMS leverages model observers to fire signed webhooks whenever content is created, updated, or published.</p><p>The webhook payload is signed with <code>X-CMS-Signature: sha256</code>. The receiving Next.js server validates the signature and triggers On-Demand Revalidation immediately.</p>',
                ],
            ],
        ]);

        // =========================================================================
        // --- Entry 7: Draft Page (For Preview Mode Testing) ---
        // =========================================================================
        $draft = Entry::create([
            'type' => 'page',
            'template' => 'page',
            'status' => 'draft',
            'published_at' => null,
            'sort_order' => 20,
        ]);

        EntryTranslation::create([
            'entry_id' => $draft->id,
            'locale' => 'tr',
            'title' => 'Gelecek Özellikler (Taslak Sayfa)',
            'slug' => 'gelecek-ozellikler',
            'summary' => 'Henüz yayınlanmamış taslak sayfa (Önizleme modu testi için hazırlanmıştır).',
            'seo_title' => 'Gelecek Özellikler | Taslak',
            'seo_description' => 'Taslak önizleme sayfası testi.',
            'schema_type' => 'WebPage',
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => 'Önizleme Modu Başarıyla Çalışıyor',
                    'body' => '<p>Bu sayfa henüz canlıda yayında değildir (status=draft). Yalnızca geçerli bir <code>preview_token</code> ile görüntülenebilir. Token süresi dolduğunda veya imza uyuşmadığında erişim otomatik engellenir.</p>',
                ],
            ],
        ]);

        EntryTranslation::create([
            'entry_id' => $draft->id,
            'locale' => 'en',
            'title' => 'Upcoming Features (Draft Page)',
            'slug' => 'upcoming-features',
            'summary' => 'Unpublished draft page (Prepared for preview mode testing).',
            'seo_title' => 'Upcoming Features | Draft',
            'seo_description' => 'Draft preview page testing.',
            'schema_type' => 'WebPage',
            'content_blocks' => [
                [
                    'type' => 'rich_text',
                    'heading' => 'Preview Mode Working Successfully',
                    'body' => '<p>This content is in draft status and not publicly available. It can only be viewed with a signed <code>preview_token</code>. Expired or forged tokens are strictly blocked.</p>',
                ],
            ],
        ]);
    }
}
