<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsModule;
use App\Services\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ModuleController extends Controller
{
    public function __construct(
        protected ModuleManager $moduleManager
    ) {}

    public function index()
    {
        // Scan modules directory to sync with DB
        $modulesDir = base_path('modules');
        if (File::isDirectory($modulesDir)) {
            foreach (File::directories($modulesDir) as $dir) {
                $name = basename($dir);
                $jsonFile = "{$dir}/module.json";
                if (file_exists($jsonFile)) {
                    $meta = json_decode(file_get_contents($jsonFile), true);
                    $slug = $meta['slug'] ?? strtolower($name);
                    CmsModule::firstOrCreate(
                        ['slug' => $slug],
                        [
                            'name' => $meta['name'] ?? $name,
                            'version' => $meta['version'] ?? '1.0.0',
                            'description' => $meta['description'] ?? '',
                            'author' => $meta['author'] ?? 'Unknown',
                            'is_active' => true,
                            'settings' => $meta,
                        ]
                    );
                }
            }
        }

        $modules = CmsModule::all();
        return view('admin.modules.index', compact('modules'));
    }

    public function toggle(string $slug)
    {
        $module = CmsModule::where('slug', $slug)->firstOrFail();

        if ($module->is_active) {
            $this->moduleManager->disableModule($slug);
            return back()->with('info', "'{$module->name}' modülü devre dışı bırakıldı.");
        } else {
            $this->moduleManager->enableModule($slug);
            return back()->with('success', "'{$module->name}' modülü etkinleştirildi ve migrasyonları çalıştırıldı.");
        }
    }

    public function upload(Request $request)
    {
        $request->validate([
            'module_zip' => 'required|file|mimes:zip|max:20480',
        ]);

        $file = $request->file('module_zip');
        $tempPath = $file->storeAs('temp/uploads', 'module_' . time() . '.zip');
        $fullPath = storage_path('app/' . $tempPath);

        try {
            $module = $this->moduleManager->installFromZip($fullPath);
            return back()->with('success', "'{$module->name}' modülü başarıyla yüklendi (Varsayılan olarak pasif).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Modül yükleme hatası: ' . $e->getMessage());
        } finally {
            @unlink($fullPath);
        }
    }
}
