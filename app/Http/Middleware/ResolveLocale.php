<?php

namespace App\Http\Middleware;

use App\Services\LocaleResolverService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveLocale
{
    public function __construct(private readonly LocaleResolverService $resolver)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolver->resolve($request);
        app()->setLocale($locale);

        return $next($request);
    }
}
