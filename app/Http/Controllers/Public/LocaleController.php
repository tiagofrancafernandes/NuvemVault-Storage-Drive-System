<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\LocaleResolverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request, LocaleResolverService $resolver): RedirectResponse
    {
        $request->validate([
            'locale' => ['required', 'string', 'max:20'],
        ]);

        $normalized = $resolver->normalize($request->string('locale')->toString()) ?? LocaleResolverService::PT_BR;

        $request->session()->put('locale', $normalized);

        if ($request->user()) {
            $request->user()->update(['locale' => $normalized]);
        }

        return back();
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:light,dark'],
        ]);

        $request->session()->put('theme', $validated['theme']);

        if ($request->user()) {
            $request->user()->update(['theme' => $validated['theme']]);
        }

        return back();
    }
}
