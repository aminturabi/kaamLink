<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('branding.locales', ['en' => []]));

        $locale = $request->user()?->preferred_locale
            ?? $request->session()->get('locale')
            ?? $request->cookie('kaamlink_locale')
            ?? config('branding.default_locale', 'en');

        if (! in_array($locale, $supported, true)) {
            $locale = config('branding.default_locale', 'en');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
