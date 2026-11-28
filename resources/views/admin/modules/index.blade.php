@extends('admin.layouts.admin')

@section('title', 'Modüller')
@section('page_title', 'Dinamik Modül Yönetimi (Runtime PSR-4)')

@section('content')
<div class="space-y-8">

    <!-- Upload Module Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Yeni Modül Paketi Yükle (.ZIP)</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-xl">
                    Modüller `module.json` içeren bağımsız PHP paketleridir. Dinamik PSR-4 autoloader sayesinde `composer dump-autoload` komutuna gerek kalmadan sisteme eklenir ve panelden aktif edildiğinde migrasyonları otomatik çalışır.
                </p>
            </div>

            <form action="{{ route('admin.modules.upload') }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-3 shrink-0">
                @csrf
                <input type="file" name="module_zip" accept=".zip" required
                       class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    Modülü Kur
                </button>
            </form>
        </div>
    </div>

    <!-- Modules Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h3 class="font-bold text-slate-800">Yüklü Modüller</h3>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
                <tr>
                    <th class="px-6 py-3 font-semibold">Modül Adı</th>
                    <th class="px-6 py-3 font-semibold">Sürüm</th>
                    <th class="px-6 py-3 font-semibold">Açıklama</th>
                    <th class="px-6 py-3 font-semibold">Geliştirici</th>
                    <th class="px-6 py-3 font-semibold">Durum</th>
                    <th class="px-6 py-3 font-semibold text-right">İşlemler</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($modules as $module)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-900">{{ $module->name }}</div>
                            <div class="text-xs text-slate-400 font-mono">slug: {{ $module->slug }}</div>
                        </td>
                        <td class="px-6 py-4 font-mono text-xs">
                            v{{ $module->version }}
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-600 max-w-xs">
                            {{ $module->description }}
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500">
                            {{ $module->author }}
                        </td>
                        <td class="px-6 py-4">
                            @if($module->is_active)
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5 w-max">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Etkin
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 w-max block">
                                    Devre Dışı
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <form action="{{ route('admin.modules.toggle', $module->slug) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg border transition {{ $module->is_active ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' }}">
                                    {{ $module->is_active ? 'Devre Dışı Bırak' : 'Etkinleştir & Migrate Et' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">Yüklü modül bulunmuyor.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
