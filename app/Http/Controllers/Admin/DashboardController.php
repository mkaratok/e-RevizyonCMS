<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsModule;
use App\Models\CmsTheme;
use App\Models\Entry;
use App\Models\Language;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $totalPages = Entry::count();
        $publishedCount = Entry::where('status', 'published')->count();
        $draftCount = Entry::where('status', 'draft')->count();
        $languagesCount = Language::count();
        $activeTheme = CmsTheme::getActiveTheme() ?? CmsTheme::first();
        $activeModulesCount = CmsModule::active()->count();

        $subscribersCount = 0;
        if (Schema::hasTable('newsletter_subscribers')) {
            $subscribersCount = \Illuminate\Support\Facades\DB::table('newsletter_subscribers')->count();
        }

        $recentEntries = Entry::with('translations')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalPages',
            'publishedCount',
            'draftCount',
            'languagesCount',
            'activeTheme',
            'activeModulesCount',
            'subscribersCount',
            'recentEntries'
        ));
    }
}
