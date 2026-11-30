@props(['item', 'rank'])

@php
    $age = $item['age'] < 24 ? $item['age'] : intdiv($item['age'], 24);
    $locale = app()->getLocale();
    $ageUnit = $item['age'] < 24 ? 'hours' : 'days';
@endphp

<li data-submission="{{ $item['type'] }}" x-data="{ voted: false, saved: false }" class="grid grid-cols-[1.5rem_1.5rem_minmax(0,1fr)] items-start gap-x-1">
    <span class="pt-1 text-end text-xs tabular-nums text-muted" aria-hidden="true">{{ Number::format($rank, locale: $locale) }}</span>
    <button type="button" class="icon-control" disabled x-bind:disabled="false" aria-pressed="false" x-bind:aria-pressed="voted.toString()" x-on:click="voted = !voted" aria-label="{{ __('home.vote') }}">
        <x-feed-icon name="vote" class="size-3.5" />
    </button>
    <div class="min-w-0">
        <h2 class="inline text-sm leading-snug font-bold wrap-anywhere">
            @if ($item['url'])
                <a class="hover:text-brand-hover hover:underline" href="{{ $item['url'] }}" dir="auto">{{ $item['title'] }}</a>
            @else
                <a class="hover:text-brand-hover hover:underline" href="{{ route('post.show', ['post' => $item['id'], 'lang' => $locale]) }}" dir="auto">{{ $item['title'] }}</a>
            @endif
        </h2>
        @if ($item['type'] !== 'link' || $item['domain'])
            <div class="ms-1 inline text-xs text-muted">
                @if ($item['type'] !== 'link')
                    <span class="text-brand-hover">{{ __('home.'.$item['type']) }}</span>
                @endif
                @if ($item['domain'])
                    <bdi dir="ltr" class="wrap-anywhere">{{ $item['domain'] }}</bdi>
                @endif
            </div>
        @endif
        <div class="flex min-h-6 flex-wrap items-center gap-x-1.5 text-xs text-muted">
            <span aria-live="polite">
                <span x-show="!voted">{{ __('home.score', ['count' => Number::format($item['score'], locale: $locale)]) }}</span>
                <span x-show="voted" style="display: none">{{ __('home.score', ['count' => Number::format($item['score'] + 1, locale: $locale)]) }}</span>
            </span>
            <span aria-hidden="true">·</span>
            <bdi dir="ltr" class="wrap-anywhere">{{ $item['author'] }}</bdi>
            <span aria-hidden="true">·</span>
            <span>{{ trans_choice('home.'.$ageUnit, $age, ['count' => Number::format($age, locale: $locale)]) }}</span>
            <span aria-hidden="true">·</span>
            <a href="{{ route('post.show', ['post' => $item['id'], 'lang' => $locale]) }}#discussion" class="inline-flex min-h-6 items-center gap-1 hover:text-brand-hover hover:underline"><x-feed-icon name="comment" class="size-3" />{{ trans_choice('home.comments', $item['comments'], ['count' => Number::format($item['comments'], locale: $locale)]) }}</a>
            <div class="flex items-center">
                <button type="button" class="icon-control" disabled x-bind:disabled="false" aria-pressed="false" x-bind:aria-pressed="saved.toString()" x-on:click="saved = !saved" aria-label="{{ __('home.bookmark') }}">
                    <x-feed-icon name="bookmark" class="size-3" />
                </button>
                @if ($item['reportable'])
                    <button type="button" class="icon-control" disabled aria-label="{{ __('home.report') }}"><x-feed-icon name="report" class="size-3" /></button>
                @endif
            </div>
        </div>
    </div>
</li>
