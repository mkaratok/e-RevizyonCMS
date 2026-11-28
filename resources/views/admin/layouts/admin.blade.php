<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Yönetim Paneli') | e-RevizyonCMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0 border-r border-slate-800">
        <div class="h-16 flex items-center px-6 border-b border-slate-800 gap-3">
            <span class="text-2xl">✨</span>
            <div>
                <span class="text-white font-bold tracking-tight text-lg">e-RevizyonCMS</span>
                <span class="text-xs bg-blue-500/20 text-blue-400 font-semibold px-2 py-0.5 rounded ml-1">v2.0</span>
            </div>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>📊</span> Kontrol Paneli
            </a>
            <a href="{{ route('admin.entries.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.entries.*') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>📄</span> Sayfalar & İçerikler
            </a>
            <a href="{{ route('admin.languages.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.languages.*') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>🌍</span> Diller (Translations)
            </a>
            <a href="{{ route('admin.themes.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.themes.*') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>🎨</span> Temalar (Liquid)
            </a>
            <a href="{{ route('admin.modules.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.modules.*') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>📦</span> Dinamik Modüller
            </a>
            <a href="{{ route('admin.custom_fields.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.custom_fields.*') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>⚙️</span> Özel Alanlar (Fields)
            </a>
            <a href="{{ route('admin.newsletter.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.newsletter.*') ? 'bg-blue-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>✉️</span> E-Bülten Aboneleri
            </a>

            <div class="pt-6 mt-6 border-t border-slate-800">
                <span class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Hızlı Bağlantılar</span>
                <div class="mt-2 space-y-1">
                    <a href="/tr" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-400 hover:text-white hover:bg-slate-800">
                        <span>🚀</span> Canlı Siteyi Aç (TR)
                    </a>
                    <a href="/en" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-400 hover:text-white hover:bg-slate-800">
                        <span>🇬🇧</span> Canlı Siteyi Aç (EN)
                    </a>
                    <a href="/api/v1/tr/resolve?slug=anasayfa" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-400 hover:text-white hover:bg-slate-800">
                        <span>⚡</span> Headless JSON API
                    </a>
                </div>
            </div>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center font-bold text-white text-xs">
                        AD
                    </div>
                    <div>
                        <div class="text-sm font-semibold text-white leading-tight">{{ auth()->user()->name ?? 'Yönetici' }}</div>
                        <div class="text-xs text-slate-400">{{ auth()->user()->email ?? 'admin@cms.com' }}</div>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Çıkış Yap" class="text-slate-400 hover:text-red-400 p-1.5 rounded transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <!-- Top Navbar -->
        <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between shrink-0">
            <h1 class="text-xl font-bold text-slate-800">@yield('page_title', 'Yönetim Paneli')</h1>
            <div class="flex items-center gap-4">
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Çift Motor Aktif (Liquid + API)
                </span>
            </div>
        </header>

        <!-- Flash Messages -->
        <div class="px-8 pt-6">
            @if(session('success'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
                    <span class="text-emerald-500 font-bold">✓</span> {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
                    <span class="text-red-500 font-bold">⚠️</span> {{ session('error') }}
                </div>
            @endif
            @if(session('info'))
                <div class="mb-4 bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
                    <span class="text-blue-500 font-bold">ℹ️</span> {{ session('info') }}
                </div>
            @endif
        </div>

        <!-- Page Content -->
        <main class="flex-1 px-8 pb-12">
            @yield('content')
        </main>
    </div>

</body>
</html>
