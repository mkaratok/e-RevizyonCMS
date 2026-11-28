<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap | e-RevizyonCMS Yönetim Paneli</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">
        <!-- Logo Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-blue-600 text-white text-3xl shadow-lg shadow-blue-500/30 mb-4">
                ✨
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">e-RevizyonCMS</h1>
            <p class="text-sm text-slate-400 mt-1">Yönetim Paneli Oturum Açma</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-slate-800/10 p-8">
            @if($errors->any())
                <div class="mb-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            @if(session('info'))
                <div class="mb-5 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg text-sm">
                    {{ session('info') }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">E-Posta Adresi</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@cms.com') }}" required autofocus
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Şifre</label>
                    <input type="password" name="password" value="password123" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Beni hatırla</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-md shadow-blue-500/20 transition duration-150">
                    Giriş Yap &rarr;
                </button>
            </form>

            <!-- Quick Demo Credentials Hint Box -->
            <div class="mt-6 pt-5 border-t border-slate-100 bg-slate-50/80 -mx-8 -mb-8 p-6 rounded-b-2xl">
                <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Varsayılan Giriş Bilgileri:</span>
                <div class="text-xs text-slate-600 space-y-1">
                    <div class="flex justify-between"><span>E-posta:</span> <strong class="text-slate-800 font-mono">admin@cms.com</strong></div>
                    <div class="flex justify-between"><span>Şifre:</span> <strong class="text-slate-800 font-mono">password123</strong></div>
                </div>
            </div>
        </div>

        <div class="text-center mt-6 text-xs text-slate-500">
            &copy; 2026 Kurumsal CMS. Çok Dilli, Modüler ve Hibrit Mimari.
        </div>
    </div>

</body>
</html>
