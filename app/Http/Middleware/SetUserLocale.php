<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    /**
     * Set the application locale with priority:
     * 1. Session (language switcher clicked this request)
     * 2. Cookie  (persistent language switcher preference)
     * 3. DB      (user's saved profile preference)
     * 4. App default from config
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale')
            ?? $request->cookie('filament_language_switch_locale')
            ?? (auth()->check() ? auth()->user()->locale : null)
            ?? config('app.locale');

        \Log::info("Locale Debug: session=" . session('locale') . ", cookie=" . $request->cookie('filament_language_switch_locale') . ", user=" . (auth()->check() ? auth()->user()->locale : 'null') . ", final=" . $locale);

        if ($locale) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

