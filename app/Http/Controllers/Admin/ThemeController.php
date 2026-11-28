<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SecurityException;
use App\Http\Controllers\Controller;
use App\Models\CmsTheme;
use App\Services\ThemeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ThemeController extends Controller
{
    public function __construct(
        protected ThemeManager $themeManager
    ) {}

    public function index()
    {
        // Scan themes directory to sync with DB
        $themesDir = base_path('themes');
        if (File::isDirectory($themesDir)) {
            foreach (File::directories($themesDir) as $dir) {
                $slug = basename($dir);
                $jsonFile = "{$dir}/theme.json";
                if (file_exists($jsonFile)) {
                    $meta = json_decode(file_get_contents($jsonFile), true);
                    CmsTheme::firstOrCreate(
                        ['slug' => $slug],
                        [
                            'name' => $meta['name'] ?? ucfirst($slug),
                            'version' => $meta['version'] ?? '1.0.0',
                            'description' => $meta['description'] ?? '',
                            'author' => $meta['author'] ?? 'Unknown',
                            'is_active' => ($slug === 'default'),
                            'settings' => $meta,
                        ]
                    );
                }
            }
        }

        $themes = CmsTheme::all();
        $activeTheme = CmsTheme::getActiveTheme() ?? CmsTheme::first();

        return view('admin.themes.index', compact('themes', 'activeTheme'));
    }

    public function activate(string $slug)
    {
        $success = $this->themeManager->activateTheme($slug);
        if ($success) {
            return back()->with('success', "'{$slug}' teması başarıyla aktifleştirildi.");
        }

        return back()->with('error', "Tema aktifleştirilemedi.");
    }

    public function upload(Request $request)
    {
        $request->validate([
            'theme_zip' => 'required|file|mimes:zip|max:20480', // max 20MB
        ]);

        $file = $request->file('theme_zip');
        $tempPath = $file->storeAs('temp/uploads', 'theme_' . time() . '.zip');
        $fullPath = storage_path('app/' . $tempPath);

        try {
            $theme = $this->themeManager->installFromZip($fullPath);
            return back()->with('success', "'{$theme->name}' teması başarıyla yüklendi ve güvenlik testinden geçti.");
        } catch (SecurityException $e) {
            return back()->with('error', 'GÜVENLİK İHLALİ: ' . $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Tema yükleme hatası: ' . $e->getMessage());
        } finally {
            @unlink($fullPath);
        }
    }
}
