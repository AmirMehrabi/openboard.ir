@php($feeds = config('board.ranked') ? ['top', 'new', 'ask', 'show', 'active'] : ['new', 'ask', 'show', 'active'])
<x-feed-layout :locale="app()->getLocale()" :feed="null" :$feeds :title="$item->title" :post="$item->id">
    <main id="submissions" class="mx-auto max-w-feed px-3 pt-3 pb-6">
        <article class="max-w-2xl">
            <h1 dir="auto" class="text-base font-bold wrap-anywhere">
                @if ($item->url)
                    <a href="{{ $item->url }}" class="hover:text-brand-hover hover:underline">{{ $item->title }}</a>
                @else
                    {{ $item->title }}
                @endif
            </h1>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-muted">
                @if ($item->url)
                    <a href="{{ $item->url }}" class="underline"><bdi>{{ parse_url($item->url, PHP_URL_HOST) }}</bdi></a>
                @endif
                <bdi><a class="hover:underline" href="{{ route('profile', $item->name) }}">{{ $item->name }}</a></bdi>
                <x-board-date :value="$item->created_at" />
                <a href="{{ route('post.show', $item->id) }}" class="underline">{{ __('post.permalink') }}</a>
                <x-board-vote kind="submission" :$item :$vote />
                @if (auth()->user()?->hasVerifiedEmail())
                    <form method="post" action="{{ route('bookmark.update', $item->id) }}">
                        @csrf
                        <button class="icon-control" name="saved" value="{{ $saved ? 0 : 1 }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ __('home.bookmark') }}"><x-feed-icon name="bookmark" /></button>
                    </form>
                    <form method="post" action="{{ route('submission.hide', $item->id) }}">
                        @csrf
                        <button class="pagination-link" name="hidden" value="{{ $hidden ? 0 : 1 }}">{{ __('board.'.($hidden ? 'unhide' : 'hide')) }}</button>
                    </form>
                @endif
            </div>
            @if ($item->body)
                <p dir="auto" class="mt-2 text-sm leading-relaxed whitespace-pre-wrap wrap-anywhere">{{ $item->body }}</p>
            @endif
            <x-board-report :post="$item->id" />
            @if (session('status'))<p role="status" class="text-xs">{{ session('status') }}</p>@endif
        </article>

        <section id="discussion" class="mt-6 max-w-2xl border-t border-line pt-4" aria-labelledby="discussion-heading">
            <h2 id="discussion-heading" class="text-base font-bold">{{ __('post.discussion') }}</h2>
            @if ($item->locked_at)
                <p class="text-xs text-muted">{{ __('board.locked') }}</p>
            @elseif (auth()->user()?->hasVerifiedEmail())
                <x-board-comment-form :post="$item->id" />
            @else
                <a class="pagination-link text-xs" href="{{ route(auth()->check() ? 'verification.notice' : 'login') }}">{{ __('board.join_discussion') }}</a>
            @endif
            @if ($threads->has(0))
                <ol role="list" class="mt-5 divide-y divide-line [&>li]:py-3">
                    @foreach ($threads->get(0) as $comment)
                        <x-board-comment :$comment :$threads :$ballots :$canDownvote :depth="0" :$pageIds :locked="(bool) $item->locked_at" :page="$comments->currentPage()" />
                    @endforeach
                </ol>
            @else
                <p class="mt-2 text-sm text-muted">{{ __('post.empty') }}</p>
            @endif
            <x-board-pagination :pages="$comments" />
        </section>
    </main>
</x-feed-layout>
