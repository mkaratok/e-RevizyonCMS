@extends('admin.layouts.admin')

@section('title', 'Temalar')
@section('page_title', 'Tema Yönetimi (Liquid Strict Sandbox)')

@section('content')
<div class="space-y-8">

    <!-- Upload Theme Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Yeni Tema Yükle (.ZIP)</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-xl">
                    Temalar kat'i güvenlik sandbox'ından geçirilir. Yalnızca <code>.liquid, .html, .json, .css, .js</code> ve medya uzantılarına izin verilir. PHP veya gizli betik tespit edildiğinde arşiv derhal imha edilir.
                </p>
            </div>

            <form action="{{ route('admin.themes.upload') }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-3 shrink-0">
                @csrf
                <input type="file" name="theme_zip" accept=".zip" required
                       class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-sm transition">
                    Yükle & Doğrula
                </button>
            </form>
        </div>
    </div>

    <!-- Themes Grid -->
    <div>
        <h3 class="font-bold text-slate-800 text-lg mb-4">Yüklü Temalar</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($themes as $theme)
                <div class="bg-white rounded-xl border {{ $theme->is_active ? 'border-blue-500 ring-2 ring-blue-500/20' : 'border-slate-200' }} shadow-sm overflow-hidden flex flex-col justify-between">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                                v{{ $theme->version }}
                            </span>
                            @if($theme->is_active)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span> Aktif Tema
                                </span>
                            @endif
                        </div>

                        <h4 class="font-bold text-slate-900 text-lg">{{ $theme->name }}</h4>
                        <div class="text-xs font-mono text-slate-400 mt-0.5">slug: {{ $theme->slug }}</div>
                        <p class="text-xs text-slate-500 mt-2 line-clamp-2">{{ $theme->description }}</p>

                        <div class="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-400">
                            Geliştirici: <strong class="text-slate-600">{{ $theme->author }}</strong>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs text-slate-400">Dizin: themes/{{ $theme->slug }}</span>
                        @if(!$theme->is_active)
                            <form action="{{ route('admin.themes.activate', $theme->slug) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-white border border-slate-300 hover:border-blue-500 hover:text-blue-600 text-xs font-semibold rounded-lg shadow-sm transition">
                                    Aktifleştir
                                </button>
                            </form>
                        @else
                            <span class="text-xs font-semibold text-emerald-600">Yayında</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
