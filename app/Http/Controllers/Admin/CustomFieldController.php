<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomField;
use Illuminate\Http\Request;

class CustomFieldController extends Controller
{
    public function index()
    {
        $fields = CustomField::withCount('values')->latest()->get();
        return view('admin.custom_fields.index', compact('fields'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'target_type' => 'required|in:entry,theme,global',
            'field_key' => 'required|string|max:100|alpha_dash|unique:custom_fields,field_key',
            'field_type' => 'required|in:text,textarea,media,repeater,relation',
            'is_translatable' => 'boolean',
        ]);

        $validated['is_translatable'] = $request->boolean('is_translatable');

        CustomField::create($validated);

        return back()->with('success', "'{$validated['field_key']}' özel alanı oluşturuldu.");
    }

    public function destroy(int $id)
    {
        $field = CustomField::findOrFail($id);
        $field->delete();

        return back()->with('success', 'Özel alan silindi.');
    }
}
