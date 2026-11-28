@extends('admin.layouts.admin')

@section('title', 'Diller')
@section('page_title', 'Dil Yönetimi (Translation Modeli)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Languages Table (2 cols) -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800">Sistem Dilleri</h3>
            <span class="text-xs text-slate-400">Her dil için slug ve içerikler izole saklanır</span>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
                <tr>
                    <th class="px-6 py-3 font-semibold">Kod</th>
                    <th class="px-6 py-3 font-semibold">Dil Adı</th>
                    <th class="px-6 py-3 font-semibold">Yön</th>
                    <th class="px-6 py-3 font-semibold">Çeviri Sayısı</th>
                    <th class="px-6 py-3 font-semibold">Durum</th>
                    <th class="px-6 py-3 font-semibold text-right">İşlemler</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($languages as $lang)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-4 font-bold font-mono text-xs text-blue-600">
                            {{ $lang->code }}
                        </td>
                        <td class="px-6 py-4 font-semibold text-slate-900">
                            {{ $lang->name }}
                            @if($lang->is_default)
                                <span class="text-[10px] bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full ml-1 font-bold">Varsayılan</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-xs font-mono text-slate-500 uppercase">
                            {{ $lang->direction }}
                        </td>
                        <td class="px-6 py-4 text-xs font-semibold text-slate-700">
                            {{ $lang->translations_count }} kayıt
                        </td>
                        <td class="px-6 py-4">
                            @if($lang->status === 'active')
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">Pasif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right space-x-2">
                            @if(!$lang->is_default)
                                <form action="{{ route('admin.languages.default', $lang->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-blue-600 hover:underline">Varsayılan Yap</button>
                                </form>
                                <form action="{{ route('admin.languages.toggle', $lang->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold {{ $lang->status === 'active' ? 'text-amber-600' : 'text-emerald-600' }} hover:underline">
                                        {{ $lang->status === 'active' ? 'Pasife Al' : 'Aktif Et' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Add Language Card (1 col) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
        <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-2">Yeni Dil Ekle</h3>

        <form action="{{ route('admin.languages.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Dil Kodu (Örn: de, fr, es)</label>
                <input type="text" name="code" required maxlength="10" placeholder="de"
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Dil Adı</label>
                <input type="text" name="name" required placeholder="Deutsch"
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Yazım Yönü</label>
                <select name="direction" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm">
                    <option value="ltr">LTR (Soldan Sağa)</option>
                    <option value="rtl">RTL (Sağdan Sola)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Başlangıç Durumu</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm">
                    <option value="active">Aktif</option>
                    <option value="inactive">Pasif</option>
                </select>
            </div>

            <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
                + Dili Kaydet
            </button>
        </form>
    </div>

</div>
@endsection
