<!DOCTYPE html>
@php
    $resolvedTheme = auth()->user()?->theme
        ?? session('theme')
        ?? request()->cookie('nv_theme', 'light');
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $resolvedTheme === 'dark' ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        <title inertia>{{ config('app.name', 'NuvemVault') }}</title>

        <!-- Zero-flicker preference hydration from localStorage / cookie -->
        <script>
            (function () {
                try {
                    const storedTheme = localStorage.getItem('nv_theme');
                    if (storedTheme === 'dark') {
                        document.documentElement.classList.add('dark');
                    } else if (storedTheme === 'light') {
                        document.documentElement.classList.remove('dark');
                    }
                } catch (_err) {}
            })();
        </script>

        <!-- Fonts: Outfit, Geist, Geist Mono -->
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Geist:wght@400;500;600;700&family=Outfit:wght@500;600;700&display=swap"
            rel="stylesheet"
        />

        @routes
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="bg-surface text-on-surface antialiased font-sans">
        @inertia
    </body>
</html>
