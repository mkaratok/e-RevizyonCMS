@extends('admin.layouts.admin')

@section('title', $isEdit ? 'İçerik Düzenle' : 'Yeni İçerik Ekle')
@section('page_title', $isEdit ? 'İçerik Düzenle: #' . $entry->id : 'Yeni İçerik Oluştur')

@section('content')
<form action="{{ $isEdit ? route('admin.entries.update', $entry->id) : route('admin.entries.store') }}" method="POST" class="space-y-6">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left Column: Multi-Language Tabs & Content (2 cols) -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Language Tabs Container -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <!-- Tab Headers -->
                <div class="border-b border-slate-200 bg-slate-50/70 px-6 pt-3 flex gap-2">
                    @foreach($languages as $index => $lang)
                        <button type="button"
                                onclick="switchLocaleTab('{{ $lang->code }}')"
                                id="tab-btn-{{ $lang->code }}"
                                class="locale-tab-btn px-4 py-2 text-xs font-bold rounded-t-lg transition border-t-2 {{ $index === 0 ? 'bg-white text-blue-600 border-blue-600 shadow-sm' : 'text-slate-500 border-transparent hover:text-slate-700' }}">
                            {{ $lang->name }} ({{ strtoupper($lang->code) }})
                            @if($lang->is_default)
                                <span class="text-[10px] bg-blue-100 text-blue-800 px-1.5 py-0.2 rounded ml-1">Ana Dil</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <!-- Tab Panels -->
                <div class="p-6">
                    @foreach($languages as $index => $lang)
                        @php
                            $trans = $entry->translations->firstWhere('locale', $lang->code);
                        @endphp
                        <div id="locale-panel-{{ $lang->code }}" class="locale-tab-panel space-y-5 {{ $index === 0 ? '' : 'hidden' }}">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Başlık ({{ strtoupper($lang->code) }}) <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="translations[{{ $lang->code }}][title]"
                                       value="{{ old("translations.{$lang->code}.title", $trans->title ?? '') }}"
                                       required
                                       placeholder="Örn: Kurumsal Çözümler"
                                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                    URL Slug ({{ strtoupper($lang->code) }})
                                </label>
                                <div class="flex items-center">
                                    <span class="px-3 py-2.5 bg-slate-100 border border-r-0 border-slate-300 text-slate-500 text-xs rounded-l-lg font-mono">
                                        /{{ $lang->code }}/
                                    </span>
                                    <input type="text" name="translations[{{ $lang->code }}][slug]"
                                           value="{{ old("translations.{$lang->code}.slug", $trans->slug ?? '') }}"
                                           placeholder="bos-birakirsaniz-otomatik-olusturulur"
                                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-r-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition font-mono text-xs">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Kısa Özet / Spot Metin ({{ strtoupper($lang->code) }})
                                </label>
                                <textarea name="translations[{{ $lang->code }}][summary]" rows="3"
                                          placeholder="Sayfa hakkında kısa özet..."
                                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">{{ old("translations.{$lang->code}.summary", $trans->summary ?? '') }}</textarea>
                            </div>

                            <!-- Content Blocks Editor -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                        İçerik Blokları (Page Builder JSON)
                                    </label>
                                    <span class="text-xs text-slate-400">Hero, Features, Rich Text, Contact blokları</span>
                                </div>
                                <textarea name="translations[{{ $lang->code }}][content_blocks]" rows="10"
                                          placeholder='[{"type": "rich_text", "heading": "Blok Başlığı", "body": "<p>İçerik...</p>"}]'
                                          class="w-full px-3.5 py-2.5 bg-slate-900 text-emerald-400 font-mono text-xs border border-slate-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition">{{ old("translations.{$lang->code}.content_blocks", $trans && $trans->content_blocks ? json_encode($trans->content_blocks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '') }}</textarea>
                            </div>

                            <!-- SEO, GEO & AIO Meta Fields Accordion -->
                            <div class="border border-slate-200 rounded-xl p-5 bg-slate-50/70 space-y-5">
                                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-base">🎯</span>
                                        <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">SEO, GEO & AIO (Yapay Zeka & Arama Optimizasyonu)</span>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Tam Uyumlu</span>
                                </div>

                                <!-- 1. SEO Tab -->
                                <div class="space-y-3">
                                    <span class="text-xs font-bold text-blue-600 block">1. Klasik & Teknik SEO</span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">SEO Başlığı (Title)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][seo_title]"
                                                   value="{{ old("translations.{$lang->code}.seo_title", $trans->seo_title ?? '') }}"
                                                   placeholder="Örn: Kurumsal Yazılım Çözümleri"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Canonical URL</label>
                                            <input type="url" name="translations[{{ $lang->code }}][canonical_url]"
                                                   value="{{ old("translations.{$lang->code}.canonical_url", $trans->canonical_url ?? '') }}"
                                                   placeholder="https://..."
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs text-slate-600 mb-1">SEO Açıklaması (Meta Description)</label>
                                        <textarea name="translations[{{ $lang->code }}][seo_description]" rows="2"
                                                  placeholder="150-160 karakter arama motoru açıklaması..."
                                                  class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs">{{ old("translations.{$lang->code}.seo_description", $trans->seo_description ?? '') }}</textarea>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Open Graph / Sosyal Medya Görseli (og:image)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][og_image]"
                                                   value="{{ old("translations.{$lang->code}.og_image", $trans->og_image ?? '') }}"
                                                   placeholder="https://.../banner.jpg"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Robots Meta</label>
                                            <input type="text" name="translations[{{ $lang->code }}][robots]"
                                                   value="{{ old("translations.{$lang->code}.robots", $trans->robots ?? 'index, follow') }}"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono">
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. GEO Targeting & Local SEO -->
                                <div class="pt-3 border-t border-slate-200 space-y-3">
                                    <span class="text-xs font-bold text-amber-600 block">2. GEO Hedefleme & Yerel SEO (Local Business)</span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Bölge Kodu (geo.region)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][geo_region]"
                                                   value="{{ old("translations.{$lang->code}.geo_region", $trans->geo_region ?? ($lang->code === 'tr' ? 'TR-34' : 'US-NY')) }}"
                                                   placeholder="TR-34"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono">
                                        </div>
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Şehir / Konum (geo.placename)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][geo_placename]"
                                                   value="{{ old("translations.{$lang->code}.geo_placename", $trans->geo_placename ?? ($lang->code === 'tr' ? 'İstanbul' : 'New York')) }}"
                                                   placeholder="İstanbul"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs">
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Enlem (Latitude)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][geo_latitude]"
                                                   value="{{ old("translations.{$lang->code}.geo_latitude", $trans->geo_latitude ?? ($lang->code === 'tr' ? '41.078440' : '40.7128')) }}"
                                                   placeholder="41.078440"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono">
                                        </div>
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Boylam (Longitude)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][geo_longitude]"
                                                   value="{{ old("translations.{$lang->code}.geo_longitude", $trans->geo_longitude ?? ($lang->code === 'tr' ? '29.012520' : '-74.0060')) }}"
                                                   placeholder="29.012520"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono">
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. AIO (AI Engine Optimization / SGE / SearchGPT) -->
                                <div class="pt-3 border-t border-slate-200 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-purple-600 block">3. AIO & Yapay Zeka Optimizasyonu (SearchGPT, Claude, Perplexity)</span>
                                        <span class="text-[10px] text-purple-700 bg-purple-100 px-2 py-0.5 rounded font-semibold">Generative Engine Optimization</span>
                                    </div>

                                    <div>
                                        <label class="block text-xs text-slate-600 mb-1">
                                            Yapay Zeka Doğrudan Yanıt Özeti (AI Direct Answer / SGE Snippet)
                                        </label>
                                        <textarea name="translations[{{ $lang->code }}][ai_summary]" rows="2"
                                                  placeholder="Arama motorlarının yapay zekası (SearchGPT, Google AI Overview) için tasarlanmış net, doğrudan cevap niteliğinde 1-2 cümlelik özet..."
                                                  class="w-full px-3 py-2 bg-purple-50/40 border border-purple-200 rounded-lg text-xs focus:ring-purple-500">{{ old("translations.{$lang->code}.ai_summary", $trans->ai_summary ?? '') }}</textarea>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Schema.org Yapısal Veri Tipi</label>
                                            <select name="translations[{{ $lang->code }}][schema_type]" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs">
                                                <option value="WebPage" {{ old("translations.{$lang->code}.schema_type", $trans->schema_type ?? '') === 'WebPage' ? 'selected' : '' }}>WebPage (Standart Sayfa)</option>
                                                <option value="Article" {{ old("translations.{$lang->code}.schema_type", $trans->schema_type ?? '') === 'Article' ? 'selected' : '' }}>Article / BlogPosting (Makale / Yazı)</option>
                                                <option value="LocalBusiness" {{ old("translations.{$lang->code}.schema_type", $trans->schema_type ?? '') === 'LocalBusiness' ? 'selected' : '' }}>LocalBusiness (Yerel İşletme)</option>
                                                <option value="Organization" {{ old("translations.{$lang->code}.schema_type", $trans->schema_type ?? '') === 'Organization' ? 'selected' : '' }}>Organization (Kurum)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs text-slate-600 mb-1">Sıkça Sorulan Sorular (FAQ JSON)</label>
                                            <input type="text" name="translations[{{ $lang->code }}][faq_items]"
                                                   value="{{ old("translations.{$lang->code}.faq_items", $trans && $trans->faq_items ? json_encode($trans->faq_items, JSON_UNESCAPED_UNICODE) : '') }}"
                                                   placeholder='[{"question":"Soru?","answer":"Cevap."}]'
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono">
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <!-- Right Column: Settings & Meta (1 col) -->
        <div class="space-y-6">

            <!-- Publishing Settings Card -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
                <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-3">Yayın Ayarları</h3>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Durum</label>
                    <select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="published" {{ old('status', $entry->status) === 'published' ? 'selected' : '' }}>🟢 Yayında (Published)</option>
                        <option value="draft" {{ old('status', $entry->status) === 'draft' ? 'selected' : '' }}>🟡 Taslak (Draft)</option>
                        <option value="scheduled" {{ old('status', $entry->status) === 'scheduled' ? 'selected' : '' }}>🔵 Zamanlanmış (Scheduled)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">İçerik Tipi</label>
                    <select name="type" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="page" {{ old('type', $entry->type) === 'page' ? 'selected' : '' }}>Sayfa (Page)</option>
                        <option value="post" {{ old('type', $entry->type) === 'post' ? 'selected' : '' }}>Blog Yazısı (Post)</option>
                        <option value="product" {{ old('type', $entry->type) === 'product' ? 'selected' : '' }}>Ürün (Product)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Şablon (Liquid Template)</label>
                    <select name="template" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="default" {{ old('template', $entry->template) === 'default' ? 'selected' : '' }}>default (Varsayılan)</option>
                        <option value="index" {{ old('template', $entry->template) === 'index' ? 'selected' : '' }}>index (Anasayfa)</option>
                        <option value="page" {{ old('template', $entry->template) === 'page' ? 'selected' : '' }}>page (Standart Sayfa)</option>
                        <option value="post" {{ old('template', $entry->template) === 'post' ? 'selected' : '' }}>post (Blog Yazısı)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Üst Sayfa (Hiyerarşi)</label>
                    <select name="parent_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Üst Sayfa Yok (Kök) --</option>
                        @foreach($parentEntries as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $entry->parent_id) == $parent->id ? 'selected' : '' }}>
                                {{ $parent->translation('tr')?->title ?? $parent->translation('en')?->title }} (ID: {{ $parent->id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Sıralama (Sort Order)</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $entry->sort_order ?? 0) }}"
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm">
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-col gap-2">
                    <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow transition">
                        {{ $isEdit ? 'Değişiklikleri Kaydet' : 'İçeriği Oluştur' }}
                    </button>
                    <a href="{{ route('admin.entries.index') }}" class="w-full py-2 text-center text-slate-500 hover:text-slate-800 text-sm font-medium">
                        İptal
                    </a>
                </div>
            </div>

            <!-- Custom Fields Meta Card -->
            @if($customFields->isNotEmpty())
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-3">
                    <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-2">Özel Alanlar (Custom Fields)</h3>
                    @foreach($customFields as $cf)
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1 font-mono">
                                {{ $cf->field_key }}
                                <span class="text-[10px] text-slate-400 font-sans">({{ $cf->field_type }})</span>
                            </label>
                            @php
                                $val = $entry->customFieldValues->where('custom_field_id', $cf->id)->first()?->value ?? '';
                            @endphp
                            <input type="text" name="fields[{{ $cf->field_key }}]" value="{{ old("fields.{$cf->field_key}", $val) }}"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs">
                        </div>
                    @endforeach
                </div>
            @endif

        </div>

    </div>
</form>

<script>
function switchLocaleTab(locale) {
    document.querySelectorAll('.locale-tab-panel').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.locale-tab-btn').forEach(el => {
        el.classList.remove('bg-white', 'text-blue-600', 'border-blue-600', 'shadow-sm');
        el.classList.add('text-slate-500', 'border-transparent');
    });

    const activePanel = document.getElementById('locale-panel-' + locale);
    const activeBtn = document.getElementById('tab-btn-' + locale);
    if (activePanel) activePanel.classList.remove('hidden');
    if (activeBtn) {
        activeBtn.classList.add('bg-white', 'text-blue-600', 'border-blue-600', 'shadow-sm');
        activeBtn.classList.remove('text-slate-500', 'border-transparent');
    }
}
</script>
@endsection
