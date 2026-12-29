<!DOCTYPE html>
<html lang="{{ Taal::hreflang(Taal::current()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#254F6E">
    {{-- Vroeg verbinden met de font- en icoonservers: snellere eerste weergave (Core Web Vitals). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{-- Extra scripts per pagina, bijv. de teksteditor op /post-a-job. --}}
        @stack('head')
    @else
        <style>
            body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; }
        </style>
    @endif
</head>
<body class="min-h-screen">
    @include('partials.navigation')

    @php
        $isHome = request()->routeIs('home', 'vacancies.*');
        $isFullWidth = trim($__env->yieldContent('main_mode')) === 'full';
    @endphp

    <main class="{{ $isHome || $isFullWidth ? 'w-full p-0' : 'mx-auto w-full max-w-6xl px-6 py-10' }}">
        @yield('content')
    </main>

    @include('partials.footer')
</body>
</html>
