<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function index()
    {
        $languages = Language::withCount('translations')->get();
        return view('admin.languages.index', compact('languages'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:languages,code',
            'name' => 'required|string|max:50',
            'direction' => 'required|in:ltr,rtl',
            'status' => 'required|in:active,inactive',
        ]);

        Language::create($validated);

        return redirect()->route('admin.languages.index')
            ->with('success', "'{$validated['name']}' dili başarıyla eklendi.");
    }

    public function toggle(int $id)
    {
        $language = Language::findOrFail($id);
        if ($language->is_default) {
            return back()->with('error', 'Varsayılan dil pasif yapılamaz.');
        }

        $language->status = $language->status === 'active' ? 'inactive' : 'active';
        $language->save();

        return back()->with('success', 'Dil durumu güncellendi.');
    }

    public function setDefault(int $id)
    {
        $language = Language::findOrFail($id);
        Language::query()->update(['is_default' => false]);
        $language->update(['is_default' => true, 'status' => 'active']);

        return back()->with('success', "'{$language->name}' varsayılan dil olarak ayarlandı.");
    }
}
