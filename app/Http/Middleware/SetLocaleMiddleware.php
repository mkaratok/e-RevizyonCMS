<?php

namespace App\Http\Middleware;

use App\Models\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if ($locale) {
            $language = Language::where('code', $locale)->where('status', 'active')->first();
            if ($language) {
                App::setLocale($locale);
                $request->attributes->set('cms_language', $language);
            } else {
                // If locale parameter looks invalid, fallback to default language
                $default = Language::getDefault();
                if ($default) {
                    App::setLocale($default->code);
                }
            }
        } else {
            $default = Language::getDefault();
            if ($default) {
                App::setLocale($default->code);
            }
        }

        return $next($request);
    }
}
