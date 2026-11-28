@extends('admin.layouts.admin')

@section('title', 'E-Bülten Aboneleri')
@section('page_title', 'E-Bülten Abone Listesi (Newsletter Modülü)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-800">Kayıtlı Aboneler</h3>
            <span class="text-xs text-slate-400">Newsletter modülü REST API ve web formları üzerinden toplanan kayıtlar</span>
        </div>
        <span class="text-xs font-bold px-2.5 py-1 rounded bg-blue-50 text-blue-700">
            {{ $subscribers->total() ?? $subscribers->count() }} Toplam Abone
        </span>
    </div>

    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
            <tr>
                <th class="px-6 py-3 font-semibold w-12">#</th>
                <th class="px-6 py-3 font-semibold">E-Posta Adresi</th>
                <th class="px-6 py-3 font-semibold">Kayıt Dili</th>
                <th class="px-6 py-3 font-semibold">Durum</th>
                <th class="px-6 py-3 font-semibold">IP Adresi</th>
                <th class="px-6 py-3 font-semibold">Kayıt Tarihi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($subscribers as $sub)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-6 py-4 font-mono text-xs text-slate-400">{{ $sub->id }}</td>
                    <td class="px-6 py-4 font-semibold text-slate-900">{{ $sub->email }}</td>
                    <td class="px-6 py-4">
                        <span class="text-xs px-2 py-0.5 bg-blue-50 text-blue-700 font-bold rounded uppercase">
                            {{ $sub->locale }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ $sub->status }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-xs font-mono text-slate-500">{{ $sub->ip_address ?? '-' }}</td>
                    <td class="px-6 py-4 text-xs text-slate-500">{{ \Carbon\Carbon::parse($sub->created_at)->format('d.m.Y H:i') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-400">Henüz abone kaydı bulunmuyor.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(method_exists($subscribers, 'hasPages') && $subscribers->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $subscribers->links() }}
        </div>
    @endif
</div>
@endsection
