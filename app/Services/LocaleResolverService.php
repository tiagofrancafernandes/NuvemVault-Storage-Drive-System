<?php

namespace App\Services;

use Illuminate\Http\Request;

class LocaleResolverService
{
    public const PT_BR = 'pt-BR';
    public const EN_US = 'en-US';

    public function normalize(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $cleaned = strtolower(trim(str_replace('_', '-', $raw)));
        // Strip quality values like ";q=0.9"
        $cleaned = explode(';', $cleaned)[0];
        $cleaned = trim($cleaned);

        if ($cleaned === '') {
            return null;
        }

        // Any pt* variant (pt, pt-br, pt-brr, pt_BR, pt--BR, pt-pt, etc.) resolves to pt-BR
        if (str_starts_with($cleaned, 'pt')) {
            return self::PT_BR;
        }

        if (str_starts_with($cleaned, 'en')) {
            return self::EN_US;
        }

        return null;
    }

    public function resolve(Request $request): string
    {
        // 1. Explicit session override
        if ($request->hasSession()) {
            $sessionLocale = $this->normalize($request->session()->get('locale'));

            if ($sessionLocale) {
                return $sessionLocale;
            }
        }

        // 2. Authenticated user preference
        $userLocale = $this->normalize($request->user()?->locale);

        if ($userLocale) {
            return $userLocale;
        }

        // 3. Accept-Language header negotiation
        $acceptLanguage = $request->header('Accept-Language');

        if ($acceptLanguage) {
            $candidates = explode(',', $acceptLanguage);

            foreach ($candidates as $candidate) {
                $normalized = $this->normalize($candidate);

                if ($normalized) {
                    return $normalized;
                }
            }
        }

        // 4. Default fallback
        return config('nuvemvault.default_locale', self::PT_BR);
    }
}
