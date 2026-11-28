@extends('admin.layouts.admin')

@section('title', 'Özel Alanlar')
@section('page_title', 'Özel Alan Tanımları (Custom Fields Meta)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Fields Table (2 cols) -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800">Tanımlı Özel Alanlar</h3>
            <span class="text-xs text-slate-400">Şablonlarda <code>page.fields.key</code> ile çağrılır</span>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
                <tr>
                    <th class="px-6 py-3 font-semibold">Hedef</th>
                    <th class="px-6 py-3 font-semibold">Alan Anahtarı (Key)</th>
                    <th class="px-6 py-3 font-semibold">Tip</th>
                    <th class="px-6 py-3 font-semibold">Çevrilebilir</th>
                    <th class="px-6 py-3 font-semibold text-right">İşlem</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($fields as $field)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-4">
                            <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">{{ $field->target_type }}</span>
                        </td>
                        <td class="px-6 py-4 font-mono text-xs font-bold text-blue-600">
                            {{ $field->field_key }}
                        </td>
                        <td class="px-6 py-4 text-xs font-semibold text-slate-700">
                            {{ $field->field_type }}
                        </td>
                        <td class="px-6 py-4">
                            @if($field->is_translatable)
                                <span class="text-xs font-semibold text-emerald-600">✓ Evet</span>
                            @else
                                <span class="text-xs font-semibold text-slate-400">Hayır (Global)</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <form action="{{ route('admin.custom_fields.destroy', $field->id) }}" method="POST" class="inline" onsubmit="return confirm('Bu alanı silmek istediğinize emin misiniz?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Sil</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-slate-400">Henüz özel alan tanımlanmamış.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Add Field Card (1 col) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
        <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-2">Yeni Alan Tanımla</h3>

        <form action="{{ route('admin.custom_fields.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Hedef Tipi</label>
                <select name="target_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm">
                    <option value="entry">entry (Sayfalar & Gönderiler)</option>
                    <option value="theme">theme (Tema Ayarları)</option>
                    <option value="global">global (Genel Ayarlar)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Alan Anahtarı (Key)</label>
                <input type="text" name="field_key" required placeholder="hero_badge_text"
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Alan Tipi</label>
                <select name="field_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-sm">
                    <option value="text">text (Tek Satır Metin)</option>
                    <option value="textarea">textarea (Çok Satırlı Metin)</option>
                    <option value="media">media (Görsel URL / Dosya)</option>
                    <option value="repeater">repeater (Tekrarlayan JSON)</option>
                    <option value="relation">relation (İçerik İlişkisi)</option>
                </select>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_translatable" id="is_translatable" value="1" checked class="rounded border-slate-300 text-blue-600">
                <label for="is_translatable" class="text-xs font-semibold text-slate-700">Dillere göre çevrilebilir olsun</label>
            </div>

            <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
                + Alanı Kaydet
            </button>
        </form>
    </div>

</div>
@endsection
