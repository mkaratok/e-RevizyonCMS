@extends('admin.layouts.admin')

@section('title', 'Kontrol Paneli')
@section('page_title', 'Genel Bakış & Kontrol Paneli')

@section('content')
<div class="space-y-8">

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Toplam İçerik</span>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalPages }}</div>
                <div class="text-xs text-emerald-600 font-medium mt-1">{{ $publishedCount }} yayında, {{ $draftCount }} taslak</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                📄
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Aktif Diller</span>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $languagesCount }}</div>
                <div class="text-xs text-slate-500 font-medium mt-1">Translation Tablosu Modeli</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                🌍
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Aktif Tema</span>
                <div class="text-lg font-bold text-slate-900 mt-1 truncate max-w-[130px]">{{ $activeTheme->name ?? 'default' }}</div>
                <div class="text-xs text-purple-600 font-medium mt-1">Liquid AST Sandbox</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                🎨
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Modül & Aboneler</span>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $subscribersCount }}</div>
                <div class="text-xs text-amber-600 font-medium mt-1">{{ $activeModulesCount }} aktif dinamik modül</div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                📦
            </div>
        </div>
    </div>

    <!-- Quick Action Banner -->
    <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 rounded-2xl p-6 text-white shadow-md flex flex-col md:flex-row items-center justify-between gap-6">
        <div>
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-blue-500/20 text-blue-300 text-xs font-semibold uppercase tracking-wider mb-2">Çift Motorlu Mimari</span>
            <h2 class="text-xl font-bold">Monolitik Liquid + Headless REST API</h2>
            <p class="text-slate-300 text-sm mt-1 max-w-xl">
                Sayfalarınızı doğrudan Laravel üzerinden Liquid şablon motoruyla görüntüleyebilir veya ayrı sunucuda barınan Node.js frontend uygulamanızdan REST API ile çekebilirsiniz.
            </p>
        </div>
        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ route('admin.entries.create') }}" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm rounded-lg shadow transition">
                + Yeni Sayfa Ekle
            </a>
            <a href="/api/v1/tr/resolve?slug=anasayfa" target="_blank" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white font-semibold text-sm rounded-lg backdrop-blur transition">
                JSON API Gör ⚡
            </a>
        </div>
    </div>

    <!-- Recent Entries Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800">Son Güncellenen İçerikler</h3>
            <a href="{{ route('admin.entries.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Tümünü Gör &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Başlık (TR / EN)</th>
                        <th class="px-6 py-3 font-semibold">Tip & Şablon</th>
                        <th class="px-6 py-3 font-semibold">Durum</th>
                        <th class="px-6 py-3 font-semibold">Çeviriler</th>
                        <th class="px-6 py-3 font-semibold text-right">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentEntries as $entry)
                        @php
                            $tr = $entry->translations->firstWhere('locale', 'tr');
                            $en = $entry->translations->firstWhere('locale', 'en');
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900">{{ $tr->title ?? ($en->title ?? 'Başlıksız') }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">Slug: {{ $tr->slug ?? $en->slug ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-medium">{{ $entry->type }}</span>
                                <span class="text-xs text-slate-400 block mt-0.5">Şablon: {{ $entry->template }}</span>
                            </td>
                            <td class="px-6 py-4">
                                @if($entry->status === 'published')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Yayında
                                    </span>
                                @elseif($entry->status === 'draft')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Taslak
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $entry->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-1.5">
                                    @foreach($entry->translations as $t)
                                        <span class="text-xs px-2 py-0.5 bg-blue-50 text-blue-700 font-bold rounded uppercase">
                                            {{ $t->locale }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('admin.entries.preview', ['id' => $entry->id, 'locale' => 'tr']) }}" target="_blank" class="text-xs font-semibold text-purple-600 hover:text-purple-800">
                                    Önizle
                                </a>
                                <a href="{{ route('admin.entries.edit', $entry->id) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                    Düzenle
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-400">Henüz içerik eklenmemiş.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
