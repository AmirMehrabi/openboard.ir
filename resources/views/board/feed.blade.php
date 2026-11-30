<x-feed-layout :locale="app()->getLocale()" :$feed :$feeds :title="__('home.'.$feed)">
    <main id="submissions" class="mx-auto max-w-feed px-3 pt-3 pb-5">
        <h1 class="sr-only">{{ __('home.'.$feed) }}</h1>
        @if ($feed === 'search')
            <form method="get" action="{{ route('home') }}" class="mb-3 flex flex-wrap items-end gap-2">
                <input type="hidden" name="feed" value="search">
                <label class="text-sm">{{ __('home.search') }} <input name="q" type="search" value="{{ $search }}" maxlength="100" class="block border border-slate-400 px-2 py-1"></label>
                <button class="pagination-link">{{ __('home.search') }}</button>
            </form>
        @endif
        <ol class="space-y-2" start="{{ $submissions->firstItem() ?? 1 }}" role="list">
            @foreach ($submissions as $item)
                <li class="grid grid-cols-[1.5rem_minmax(0,1fr)] gap-2">
                    <span class="text-end text-xs text-muted" aria-hidden="true">{{ Number::format($submissions->firstItem() + $loop->index, locale: app()->getLocale()) }}</span>
                    <div class="min-w-0">
                        <h2 class="inline text-sm font-bold wrap-anywhere"><a class="hover:text-brand-hover hover:underline" dir="auto" href="{{ $item->url ?? route('post.show', $item->id) }}">{{ $item->title }}</a></h2>
                        @if ($item->url)
                            <bdi class="ms-1 text-xs text-muted wrap-anywhere">{{ parse_url($item->url, PHP_URL_HOST) }}</bdi>
                        @endif
                        <div class="flex flex-wrap items-center gap-x-2 text-xs text-muted">
                            @if ($item->type !== 'link')
                                <span>{{ __('home.'.$item->type) }}</span>
                            @endif
                            @if (config('board.scores'))
                                <span>{{ __('home.score', ['count' => Number::format($item->score, locale: app()->getLocale())]) }}</span>
                            @endif
                            <bdi><a class="hover:underline" href="{{ route('profile', $item->name) }}">{{ $item->name }}</a></bdi>
                            <x-board-date :value="$item->created_at" />
                            <a class="underline hover:text-brand-hover" href="{{ route('post.show', $item->id) }}#discussion">{{ trans_choice('home.comments', $item->comment_count, ['count' => Number::format($item->comment_count, locale: app()->getLocale())]) }}</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
        @if ($submissions->isEmpty())
            <p class="text-sm text-muted">{{ __('home.empty') }}</p>
        @endif
        <x-board-pagination :pages="$submissions" />
    </main>
</x-feed-layout>
