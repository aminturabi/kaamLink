<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $locales = config('branding.locales', []);
        $dir = $locales[$locale]['dir'] ?? 'ltr';
        $user = $request->user();

        return [
            ...parent::share($request),
            'brand' => [
                'name' => config('branding.name'),
                'name_ur' => config('branding.name_ur'),
                'tagline' => config('branding.tagline')[$locale] ?? config('branding.tagline.en'),
                'colors' => config('branding.colors'),
            ],
            'locale' => $locale,
            'dir' => $dir,
            'supportedLocales' => $locales,
            'translations' => $this->loadTranslations($locale),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'preferred_locale' => $user->preferred_locale ?? $locale,
                    'roles' => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                    // Phase 6: unread database-notification count for the bell.
                    'unread_notifications_count' => $user->unreadNotifications()->count(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function loadTranslations(string $locale): array
    {
        $path = lang_path("{$locale}.json");
        if (! File::exists($path)) {
            $path = lang_path('en.json');
        }

        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
