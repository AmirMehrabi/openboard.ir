@props(['locale', 'feed', 'feeds', 'title' => null, 'post' => null])

<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('home.'.$feed) }} · {{ __('home.brand') }}</title>
    <link rel="icon" href="{{ asset('brand/openboard.svg') }}" type="image/svg+xml">
    @unless (config('board.demo'))
        <link rel="alternate" type="application/rss+xml" title="OpenBoard" href="{{ route('rss') }}">
        @if ($post !== null)
            <link rel="canonical" href="{{ route('post.show', $post) }}">
            <meta property="og:title" content="{{ $title }}">
            <meta property="og:type" content="article">
            <meta property="og:url" content="{{ route('post.show', $post) }}">
        @endif
    @endunless
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-ink antialiased">
    @php
        $otherLocale = $locale === 'fa' ? 'en' : 'fa';
        $languageUrl = config('board.demo')
            ? ($post === null ? route('home', ['lang' => $otherLocale, 'feed' => $feed]) : route('post.show', ['lang' => $otherLocale, 'post' => $post]))
            : request()->fullUrlWithQuery(['lang' => $otherLocale]);
    @endphp
    <a href="#submissions" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:bg-white focus:p-3">{{ __('home.skip') }}</a>
    <header class="bg-wash">
        <div class="mx-auto flex min-h-11 max-w-feed items-center gap-3 px-3">
            <a href="{{ route('home', ['lang' => $locale]) }}" class="inline-flex shrink-0 items-center gap-1.5">
                <img src="{{ asset('brand/openboard.svg') }}" width="19" height="19" alt="">
                <span class="text-sm font-extrabold">{{ __('home.brand') }}</span>
            </a>
            <x-feed-navigation :$feeds :$feed :$locale class="hidden grow md:block" />
            <a href="{{ $languageUrl }}"
                lang="{{ $locale === 'fa' ? 'en' : 'fa' }}" dir="auto"
                class="ms-auto inline-flex min-h-8 items-center text-xs font-semibold text-brand-hover hover:underline">{{ $locale === 'fa' ? 'English' : 'فارسی' }}</a>
        </div>
        <details class="border-t border-line px-3 md:hidden">
            <summary class="flex min-h-9 cursor-pointer list-none items-center gap-2 text-xs font-semibold">
                <x-feed-icon name="menu" /> {{ __('home.menu') }}
            </summary>
            <x-feed-navigation :$feeds :$feed :$locale />
        </details>
    </header>

    {{ $slot }}

    <footer>
        <div class="mx-auto flex max-w-feed flex-wrap items-center gap-x-2 border-t border-line px-3 py-2 text-xs text-muted">
            @unless (config('board.demo'))
                <a class="underline" href="{{ route('about') }}">{{ __('community.about') }}</a>
                <a class="underline" href="{{ route('guidelines') }}">{{ __('community.guidelines') }}</a>
            @endunless
            <p>{{ __('home.sponsor') }}</p>
            <a href="https://aviato.ir" class="inline-flex min-h-8 items-center">
                <img src="{{ asset('brand/aviato.webp') }}" width="52" height="20" alt="{{ $locale === 'fa' ? 'آویاتو' : 'Aviato' }}" loading="lazy">
            </a>
        </div>
    </footer>
</body>
</html>
