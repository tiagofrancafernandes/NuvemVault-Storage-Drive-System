<?php

namespace App\Http\Middleware;

use App\Services\QuotaService;
use Illuminate\Http\Request;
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
        $user = $request->user();
        $quota = null;

        if ($user) {
            $quota = app(QuotaService::class)->summary($user);
        }

        return [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'supportedLocales' => config('nuvemvault.locales', ['pt-BR', 'en-US']),
            'theme' => $user?->theme ?? $request->session()->get('theme', 'light'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value ?? 'user',
                    'status' => $user->status,
                    'is_demo' => $user->isDemo(),
                    'locale' => $user->locale,
                    'theme' => $user->theme,
                    'is_superadmin' => $user->isSuperadmin(),
                ] : null,
            ],
            'demoPolicy' => $user?->isDemo() ? [
                'max_upload_size_mb' => (int) config('nuvemvault.demo.max_upload_size_mb', 5),
                'allowed_extensions' => config('nuvemvault.demo.allowed_extensions', []),
            ] : null,
            'quota' => $quota,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
