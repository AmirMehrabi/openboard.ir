@php
    $status = $exception->getStatusCode();
    $queryLocale = request()->query('lang');
    $locale = in_array($queryLocale, ['en', 'fa'], true)
        ? $queryLocale
        : (request()->hasSession() ? request()->session()->get('board_locale', 'fa') : 'fa');
    $locale = $locale === 'en' ? 'en' : 'fa';
    $group = $status >= 500 ? '5xx' : '4xx';
    [$heading, $description] = \Illuminate\Support\Facades\Lang::hasForLocale("errors.$status", $locale)
        ? __("errors.$status", [], $locale)
        : __("errors.$group", [], $locale);
    $brand = __('home.brand', [], $locale);

    try {
        $stylesheet = \Illuminate\Support\Facades\Vite::asset('resources/css/app.css');
    } catch (\Illuminate\Foundation\ViteException) {
        $stylesheet = null;
    }
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $heading }} · {{ $brand }}</title>
    <link rel="icon" href="/brand/openboard.svg" type="image/svg+xml">
    @if ($stylesheet)
        <link rel="stylesheet" href="{{ $stylesheet }}">
    @endif
    <style>
        body { margin: 0; background: white; color: var(--color-ink, #000c1c); font: 1rem/1.65 var(--font-sans, system-ui, sans-serif); }
        header { background: var(--color-wash, #f5f8fd); }
        .error-shell { max-width: var(--container-feed, 60rem); margin-inline: auto; padding-inline: .75rem; }
        .error-header { display: flex; align-items: center; min-height: 2.75rem; }
        .error-brand { display: inline-flex; align-items: center; gap: .375rem; min-height: 2.75rem; color: inherit; font-size: .875rem; font-weight: 800; text-decoration: none; }
        main { padding-block: clamp(2rem, 6vw, 4rem); }
        .error-code { margin: 0; color: var(--color-muted, #475569); font-size: .875rem; font-variant-numeric: tabular-nums; }
        h1 { margin: .25rem 0; font-size: clamp(1.5rem, 4vw, 2rem); font-weight: 800; line-height: 1.35; }
        .error-description { max-width: 38rem; margin: .375rem 0 .875rem; color: var(--color-muted, #475569); }
        .error-home { display: inline-flex; align-items: center; min-height: 2.75rem; color: var(--color-brand-hover, #0050d0); font-weight: 600; text-decoration: underline; text-underline-offset: .2em; }
        a:focus-visible { outline: 2px solid var(--color-brand-hover, #0050d0); outline-offset: 2px; }
    </style>
</head>
<body>
<header>
    <div class="error-shell error-header">
        <a class="error-brand" href="/?lang={{ $locale }}">
            <img src="/brand/openboard.svg" width="19" height="19" alt="">
            {{ $brand }}
        </a>
    </div>
</header>
<main class="error-shell">
    <p class="error-code"><bdi>{{ \Illuminate\Support\Number::format($status, locale: $locale) }}</bdi></p>
    <h1>{{ $heading }}</h1>
    <p class="error-description">{{ $description }}</p>
    <a class="error-home" href="/?lang={{ $locale }}">{{ __('errors.home', [], $locale) }}</a>
</main>
</body>
</html>
