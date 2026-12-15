<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#15406A">

        {{-- Meta & Open Graph dirender di server: crawler WhatsApp/Facebook tidak menjalankan JS (docs/teknis/modul/01-landing.md) --}}
        @php
            $meta = array_merge([
                'title' => config('app.name'),
                'og_title' => config('lpk.meta.title'),
                'description' => config('lpk.meta.description'),
                'robots' => 'noindex, nofollow',
            ], $meta ?? []);
        @endphp
        <meta name="description" content="{{ $meta['description'] }}">
        <meta name="robots" content="{{ $meta['robots'] }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="id_ID">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="{{ $meta['og_title'] }}">
        <meta property="og:description" content="{{ $meta['description'] }}">
        <meta property="og:image" content="{{ asset(config('lpk.meta.image')) }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ config('lpk.meta.image_alt') }}">
        <meta name="twitter:card" content="summary_large_image">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.18 0.04 251);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.png" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @php
            // Layout area login dimuat lazy di app.tsx; preload di sini agar halaman tidak menunggu.
            $component = $page['component'];
            $layouts = match (true) {
                str_starts_with($component, 'landing/'), str_starts_with($component, 'auth/') => [],
                str_starts_with($component, 'settings/') => ['resources/js/layouts/app-layout.tsx', 'resources/js/layouts/settings/layout.tsx'],
                default => ['resources/js/layouts/app-layout.tsx'],
            };
        @endphp
        @vite(['resources/css/app.css', 'resources/js/app.tsx', ...$layouts, "resources/js/pages/{$component}.tsx"])
        <x-inertia::head>
            <title>{{ $meta['title'] }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
