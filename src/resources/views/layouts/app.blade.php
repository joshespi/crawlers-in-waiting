<!DOCTYPE html>
<html lang="en" class="bg-stone-950 text-stone-200">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $siteName = config('podcast.title');
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle !== '' ? "{$pageTitle} · {$siteName}" : "{$siteName} — A Dungeon Crawler Carl Read-Along Podcast";
        $pageDescription = trim($__env->yieldContent('description')) ?: 'A Dungeon Crawler Carl read-along podcast.';
        $pageImage = trim($__env->yieldContent('og_image')) ?: asset('images/album.jpg');
    @endphp
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ url()->current() . (request()->integer('page') > 1 ? '?page=' . request()->integer('page') : '') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $siteName }}" href="{{ route('rss') }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle !== '' ? $pageTitle : $siteName }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $pageImage }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ $pageImage }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col font-mono">

    <header class="border-b border-amber-900/40 bg-stone-950/90 sticky top-0 z-10 backdrop-blur">
        <div class="max-w-4xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <a href="{{ route('home') }}" class="group flex items-center gap-3">
                <span class="text-amber-500 text-xl">⚔</span>
                <div>
                    <div class="text-amber-400 font-bold text-lg leading-tight tracking-wide">CRAWLERS IN WAITING</div>
                    <div class="hidden sm:block text-stone-500 text-xs">A Dungeon Crawler Carl Read-Along Podcast</div>
                </div>
            </a>
            <nav class="flex gap-6 text-sm text-stone-400">
                <a href="{{ route('home') }}" class="hover:text-amber-400 transition-colors">Episodes</a>
                <a href="{{ route('about') }}" class="hover:text-amber-400 transition-colors">About</a>
                <a href="{{ route('rss') }}" class="hover:text-amber-400 transition-colors" title="RSS Feed">RSS</a>
            </nav>
        </div>
    </header>

    <main class="flex-1 max-w-4xl mx-auto w-full px-4 py-8">
        @if(session('success'))
            <div class="mb-6 px-4 py-3 bg-amber-900/30 border border-amber-700/50 text-amber-300 text-sm rounded">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-stone-800 mt-auto">
        <div class="max-w-4xl mx-auto px-4 py-6 text-center text-stone-600 text-xs space-y-2">
            @include('partials.social-links')
            <p>Crawlers in Waiting is a fan podcast. Dungeon Crawler Carl is created by Matt Dinniman.</p>
            <p><a href="{{ route('rss') }}" class="hover:text-amber-500 transition-colors">RSS Feed</a></p>
        </div>
    </footer>

</body>
</html>
