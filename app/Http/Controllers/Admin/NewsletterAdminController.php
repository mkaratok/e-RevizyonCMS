<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NewsletterAdminController extends Controller
{
    public function index()
    {
        $subscribers = collect();
        if (Schema::hasTable('newsletter_subscribers')) {
            $subscribers = DB::table('newsletter_subscribers')->latest()->paginate(20);
        }

        return view('admin.newsletter.index', compact('subscribers'));
    }
}
