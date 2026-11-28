@extends('admin.layouts.admin')

@section('title', 'Sayfalar ve İçerikler')
@section('page_title', 'İçerik Yönetimi (Sayfalar & Gönderiler)')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <!-- Filter Tabs -->
        <div class="flex gap-2">
            <a href="{{ route('admin.entries.index') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ !$type ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Tümü
            </a>
            <a href="{{ route('admin.entries.index', ['type' => 'page']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $type === 'page' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Sayfalar
            </a>
            <a href="{{ route('admin.entries.index', ['type' => 'post']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $type === 'post' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Blog Yazıları
            </a>
        </div>

        <a href="{{ route('admin.entries.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
            <span>+</span> Yeni İçerik Ekle
        </a>
    </div>

    <!-- Entries Table Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-3 font-semibold w-12">#</th>
                        <th class="px-6 py-3 font-semibold">Başlık & Slug</th>
                        <th class="px-6 py-3 font-semibold">Tip / Şablon</th>
                        <th class="px-6 py-3 font-semibold">Durum</th>
                        <th class="px-6 py-3 font-semibold">Diller</th>
                        <th class="px-6 py-3 font-semibold">Tarih</th>
                        <th class="px-6 py-3 font-semibold text-right">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($entries as $entry)
                        @php
                            $tr = $entry->translations->firstWhere('locale', 'tr');
                            $en = $entry->translations->firstWhere('locale', 'en');
                            $mainTrans = $tr ?? ($en ?? $entry->translations->first());
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="px-6 py-4 font-mono text-xs text-slate-400">
                                {{ $entry->id }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">
                                    {{ $mainTrans->title ?? 'İsimsiz' }}
                                </div>
                                <div class="text-xs text-slate-400 mt-0.5 font-mono">
                                    slug: {{ $mainTrans->slug ?? '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-xs font-semibold">
                                    {{ $entry->type }}
                                </span>
                                <span class="text-xs text-slate-400 block mt-0.5">
                                    {{ $entry->template }}
                                </span>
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
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $entry->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-1">
                                    @foreach($languages as $lang)
                                        @php $hasTrans = $entry->translations->firstWhere('locale', $lang->code); @endphp
                                        <span class="text-xs px-2 py-0.5 font-bold rounded uppercase {{ $hasTrans ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-300' }}">
                                            {{ $lang->code }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500">
                                {{ $entry->published_at ? $entry->published_at->format('d.m.Y H:i') : $entry->created_at->format('d.m.Y') }}
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <!-- Preview button -->
                                <a href="{{ route('admin.entries.preview', ['id' => $entry->id, 'locale' => 'tr']) }}" target="_blank"
                                   class="inline-block px-2.5 py-1 text-xs font-semibold rounded bg-purple-50 text-purple-700 hover:bg-purple-100 transition"
                                   title="Canlı Önizleme Modu">
                                    👁️ Önizle
                                </a>

                                <a href="{{ route('admin.entries.edit', $entry->id) }}"
                                   class="inline-block px-2.5 py-1 text-xs font-semibold rounded bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                                    Düzenle
                                </a>

                                <form action="{{ route('admin.entries.destroy', $entry->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Bu içeriği ve tüm çevirilerini silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold rounded bg-red-50 text-red-600 hover:bg-red-100 transition">
                                        Sil
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                Henüz içerik bulunmuyor.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($entries->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $entries->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
